<?php
/**
 * 北美看台 · 管理端写操作与事务审计。
 */
declare(strict_types=1);

final class AdminModel
{
    public function __construct(private PDO $db) {}

    public function authenticate(string $user, string $password): ?int
    {
        $stmt = $this->db->prepare('SELECT id,password_hash FROM admin_users WHERE username=?');
        $stmt->execute([$user]);
        $row = $stmt->fetch();
        return $row && password_verify($password, $row['password_hash']) ? (int)$row['id'] : null;
    }

    public function save(int $adminId, string $action, array $data): void
    {
        $this->db->beginTransaction();
        try {
            switch ($action) {
                case 'team':
                    $stmt = $this->db->prepare('UPDATE project_team SET name=?,tagline=?,bio=? WHERE id=1');
                    $stmt->execute([request_text($data,'name',60),request_text($data,'tagline',120),request_text($data,'bio',2000)]);
                    $id = 1;
                    break;
                case 'member':
                    $id = request_int($data,'id');
                    $stmt = $this->db->prepare('UPDATE members SET display_name=?,role=?,bio=?,responsibility=?,workload=? WHERE id=?');
                    $stmt->execute([request_text($data,'display_name',60),request_text($data,'role',40),
                        request_text($data,'bio',2000),request_text($data,'responsibility',1000),
                        request_int($data,'workload',0,100),$id]);
                    break;
                case 'article':
                    $category = request_text($data,'category',40);
                    $status = request_text($data,'status',12);
                    if (!in_array($status,['published','draft'],true)) {
                        throw new InvalidArgumentException('发布状态无效。');
                    }
                    $stmt = $this->db->prepare('INSERT INTO article_categories(name) VALUES(?) ON CONFLICT(name) DO NOTHING');
                    $stmt->execute([$category]);
                    $stmt = $this->db->prepare('INSERT INTO articles(category_id,author_id,title,summary,body,status,published_at)
                        VALUES((SELECT id FROM article_categories WHERE name=?),?,?,?,?,?,?)');
                    $stmt->execute([$category,$adminId,request_text($data,'title',120),request_text($data,'summary',400),
                        request_text($data,'body',12000),$status,$status==='published' ? date('Y-m-d H:i:s') : null]);
                    $id = (int)$this->db->lastInsertId();
                    break;
                case 'publish':
                    $id = request_int($data,'id');
                    $stmt = $this->db->prepare("UPDATE articles SET status='published',published_at=? WHERE id=? AND status='draft'");
                    $stmt->execute([date('Y-m-d H:i:s'),$id]);
                    break;
                case 'moderation':
                    $id = request_int($data,'id');
                    $status = request_text($data,'status',12);
                    if (!in_array($status,['approved','rejected'],true)) {
                        throw new InvalidArgumentException('审核状态无效。');
                    }
                    $stmt = $this->db->prepare('UPDATE guest_messages SET status=? WHERE id=?');
                    $stmt->execute([$status,$id]);
                    break;
                default:
                    throw new InvalidArgumentException('未知的管理操作。');
            }
            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('记录不存在或状态已变化。');
            }
            $stmt = $this->db->prepare('INSERT INTO audit_log(admin_id,action,target_id,created_at) VALUES(?,?,?,?)');
            $stmt->execute([$adminId,$action,$id,date('Y-m-d H:i:s')]);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
