<?php
/**
 * NKU观球台 · CommunityModel.php
 * 所属模块：团队与社区。
 * MVC 层级：Model（模型）。
 * 实际职责：查询团队、成员、已发布文章和公开留言，并持久化待审核留言。
 */
declare(strict_types=1);

final class CommunityModel
{
    private const ARTICLES = 'SELECT a.*,c.name AS category FROM articles a JOIN article_categories c ON a.category_id=c.id';
    public function __construct(private PDO $db) {}

    public function team(): array
    {
        return $this->db->query('SELECT * FROM project_team WHERE id=1')->fetch();
    }

    public function members(): array
    {
        return $this->db->query('SELECT * FROM members WHERE team_id=1 ORDER BY id')->fetchAll();
    }

    public function articles(bool $publishedOnly = true): array
    {
        $filter = $publishedOnly ? " WHERE status='published'" : '';
        return $this->db->query(self::ARTICLES . $filter . ' ORDER BY published_at DESC,a.id DESC')->fetchAll();
    }

    public function article(int $id): array
    {
        $stmt = $this->db->prepare(self::ARTICLES . " WHERE a.id=? AND status='published'");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            fail(404,'文章不存在或尚未发布。');
        }
        return $row;
    }

    public function messages(bool $publicOnly = true): array
    {
        $filter = $publicOnly ? " WHERE status='approved'" : '';
        return $this->db->query('SELECT * FROM guest_messages' . $filter . ' ORDER BY id DESC')->fetchAll();
    }

    public function submitMessage(string $name, string $body): void
    {
        $stmt = $this->db->prepare('INSERT INTO guest_messages(nickname,body,created_at) VALUES(?,?,?)');
        $stmt->execute([$name,$body,date('Y-m-d H:i:s')]);
    }
}
