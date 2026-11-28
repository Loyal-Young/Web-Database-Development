<?php
/**
 * NKU观球台 · AdminModel.php
 * 所属模块：后台管理。
 * MVC 层级：Model（模型）。
 * 实际职责：查询管理员与审计记录，在事务内维护团队、成员、文章和留言状态并记录有效变更。
 */

declare(strict_types=1);

final class AdminModel
{
    public function __construct(private PDO $db)
    {
    }

    public function authenticate(string $user, string $password): ?int
    {
        $stmt = $this->db->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([trim($user)]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, (string)$row['password_hash'])) {
            return null;
        }
        return (int)$row['id'];
    }

    public function categories(): array
    {
        return $this->db->query('SELECT id, name FROM article_categories ORDER BY id')->fetchAll();
    }

    public function auditLogCount(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    }

    public function recentAuditLogs(int $limit = 15): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.id, l.action, l.target_id, l.created_at, COALESCE(u.username, "admin") AS username'
            . ' FROM audit_log l LEFT JOIN admin_users u ON u.id = l.admin_id'
            . ' ORDER BY l.id DESC LIMIT ?'
        );
        $stmt->execute([max(1, $limit)]);
        return $stmt->fetchAll();
    }

    public function save(int $adminId, string $action, array $data): array
    {
        // 先取得 SQLite 写锁，再读取原状态，保证同时提交的审核按顺序判重。
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $this->applyChange($adminId, $action, $data);
            $this->db->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->exec('ROLLBACK');
            }
            throw $error;
        }
    }

    private function applyChange(int $adminId, string $action, array $data): array
    {
        $now = date('Y-m-d H:i:s');
        $targetId = 1;
        $auditAction = $action;
        $message = '更改已保存。';

        switch ($action) {
            case 'team':
                $name = request_text($data, 'name', 60);
                $tagline = request_text($data, 'tagline', 120);
                $bio = request_text($data, 'bio', 1000);
                $cur = $this->db->query('SELECT name, tagline, bio FROM project_team WHERE id = 1')->fetch();
                if ($cur && $cur['name'] === $name && $cur['tagline'] === $tagline && $cur['bio'] === $bio) {
                    return ['changed' => false, 'message' => '团队资料未发生变化，未重复记录日志。'];
                }
                $stmt = $this->db->prepare('UPDATE project_team SET name = ?, tagline = ?, bio = ? WHERE id = 1');
                $stmt->execute([$name, $tagline, $bio]);
                $message = '团队介绍已保存。';
                break;

            case 'member':
                $id = request_int($data, 'id', 1);
                $curStmt = $this->db->prepare('SELECT display_name, role, bio, responsibility, workload FROM members WHERE id = ?');
                $curStmt->execute([$id]);
                $cur = $curStmt->fetch();
                if (!$cur) {
                    throw new HttpError(404, '成员记录不存在。');
                }
                $displayName = request_text($data, 'display_name', 40);
                $role = request_text($data, 'role', 40);
                $bio = request_text($data, 'bio', 600);
                $responsibility = request_text($data, 'responsibility', 400);
                $workload = request_int($data, 'workload', 1, 100);
                if (
                    $cur['display_name'] === $displayName
                    && $cur['role'] === $role
                    && $cur['bio'] === $bio
                    && $cur['responsibility'] === $responsibility
                    && (int)$cur['workload'] === $workload
                ) {
                    return ['changed' => false, 'message' => '该成员资料未发生变化，未重复记录日志。'];
                }
                $stmt = $this->db->prepare(
                    'UPDATE members SET display_name = ?, role = ?, bio = ?, responsibility = ?, workload = ? WHERE id = ?'
                );
                $stmt->execute([$displayName, $role, $bio, $responsibility, $workload, $id]);
                $targetId = $id;
                $message = '成员资料已更新。';
                break;

            case 'member_add':
                $displayName = request_text($data, 'display_name', 40);
                $role = request_text($data, 'role', 40);
                $bio = request_text($data, 'bio', 600);
                $responsibility = request_text($data, 'responsibility', 400);
                $workload = request_int($data, 'workload', 1, 100);
                $stmt = $this->db->prepare(
                    'INSERT INTO members (team_id, display_name, role, bio, responsibility, workload) VALUES (1, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$displayName, $role, $bio, $responsibility, $workload]);
                $targetId = (int)$this->db->lastInsertId();
                $message = '已添加新团队成员。';
                break;

            case 'article':
                $cat = request_int($data, 'category', 1);
                $catCheck = $this->db->prepare('SELECT 1 FROM article_categories WHERE id = ?');
                $catCheck->execute([$cat]);
                if (!$catCheck->fetchColumn()) {
                    throw new InvalidArgumentException('文章分类无效。');
                }
                $title = request_text($data, 'title', 120);
                $summary = request_text($data, 'summary', 300);
                $body = request_text($data, 'body', 8000);
                $status = in_array($data['status'] ?? 'draft', ['draft', 'published'], true) ? (string)$data['status'] : 'draft';
                $publishedAt = $status === 'published' ? $now : null;
                $stmt = $this->db->prepare(
                    'INSERT INTO articles (category_id, author_id, title, summary, body, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$cat, $adminId, $title, $summary, $body, $status, $publishedAt]);
                $targetId = (int)$this->db->lastInsertId();
                $auditAction = 'article_create';
                $message = $status === 'published' ? '文章已创建并公开发布。' : '文章草稿已保存。';
                break;

            case 'article_edit':
                $id = request_int($data, 'id', 1);
                $curStmt = $this->db->prepare('SELECT category_id, title, summary, body, status FROM articles WHERE id = ?');
                $curStmt->execute([$id]);
                $cur = $curStmt->fetch();
                if (!$cur) {
                    fail(404, '文章不存在。');
                }
                $cat = request_int($data, 'category', 1);
                $catCheck = $this->db->prepare('SELECT 1 FROM article_categories WHERE id = ?');
                $catCheck->execute([$cat]);
                if (!$catCheck->fetchColumn()) {
                    throw new InvalidArgumentException('文章分类无效。');
                }
                $title = request_text($data, 'title', 120);
                $summary = request_text($data, 'summary', 300);
                $body = request_text($data, 'body', 8000);
                $status = in_array($data['status'] ?? 'draft', ['draft', 'published'], true) ? (string)$data['status'] : 'draft';
                if (
                    (int)$cur['category_id'] === $cat
                    && $cur['title'] === $title
                    && $cur['summary'] === $summary
                    && $cur['body'] === $body
                    && $cur['status'] === $status
                ) {
                    return ['changed' => false, 'message' => '文章内容与状态未发生变化，未重复记录日志。'];
                }
                $publishedAt = $status === 'published' ? $now : null;
                $stmt = $this->db->prepare(
                    'UPDATE articles SET category_id = ?, title = ?, summary = ?, body = ?, status = ?, published_at = ? WHERE id = ?'
                );
                $stmt->execute([$cat, $title, $summary, $body, $status, $publishedAt, $id]);
                $targetId = $id;
                $message = $status === 'published' ? '文章已更新并刷新最新修改时间。' : '文章已更新为草稿。';
                break;

            case 'article_delete':
                $id = request_int($data, 'id', 1);
                $stmt = $this->db->prepare('DELETE FROM articles WHERE id = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() === 0) {
                    throw new HttpError(404, '文章不存在。');
                }
                $targetId = $id;
                $message = '文章已删除。';
                break;

            case 'publish':
                $id = request_int($data, 'id', 1);
                $curStmt = $this->db->prepare('SELECT status FROM articles WHERE id = ?');
                $curStmt->execute([$id]);
                $curStatus = $curStmt->fetchColumn();
                if ($curStatus === false) {
                    throw new HttpError(404, '文章不存在。');
                }
                $rawStatus = (string)($data['status'] ?? '');
                if (!in_array($rawStatus, ['published', 'draft'], true)) {
                    throw new InvalidArgumentException('无效的文章发布状态。');
                }
                if ($curStatus === $rawStatus) {
                    return ['changed' => false, 'message' => '文章已处于当前发布状态，无需重复操作。'];
                }
                $publishedAt = $rawStatus === 'published' ? $now : null;
                $stmt = $this->db->prepare('UPDATE articles SET status = ?, published_at = ? WHERE id = ?');
                $stmt->execute([$rawStatus, $publishedAt, $id]);
                $targetId = $id;
                $auditAction = 'publish_' . $rawStatus;
                $message = $rawStatus === 'published' ? '文章已公开发布。' : '文章已撤回为草稿。';
                break;

            case 'moderation':
                $id = request_int($data, 'id', 1);
                $curStmt = $this->db->prepare('SELECT status FROM guest_messages WHERE id = ?');
                $curStmt->execute([$id]);
                $curStatus = $curStmt->fetchColumn();
                if ($curStatus === false) {
                    throw new HttpError(404, '留言不存在。');
                }
                $rawStatus = (string)($data['status'] ?? '');
                if (!in_array($rawStatus, ['approved', 'rejected'], true)) {
                    throw new InvalidArgumentException('无效的留言审核状态。');
                }
                if ($curStatus === $rawStatus) {
                    return ['changed' => false, 'message' => '该留言已处于当前审核状态，无需重复操作。'];
                }
                $stmt = $this->db->prepare('UPDATE guest_messages SET status = ? WHERE id = ?');
                $stmt->execute([$rawStatus, $id]);
                $targetId = $id;
                $auditAction = 'moderation_' . $rawStatus;
                $message = $rawStatus === 'approved' ? '留言已审核通过并公开。' : '留言已屏蔽处理。';
                break;

            default:
                throw new InvalidArgumentException('未知后台操作。');
        }

        $log = $this->db->prepare(
            'INSERT INTO audit_log (admin_id, action, target_id, created_at) VALUES (?, ?, ?, ?)'
        );
        $log->execute([$adminId, $auditAction, $targetId, $now]);

        return ['changed' => true, 'message' => $message];
    }
}
