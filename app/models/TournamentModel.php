<?php
/**
 * NKU观球台 · TournamentModel.php
 * 所属模块：赛程检索。
 * MVC 层级：Model（模型）。
 * 实际职责：提供赛程筛选选项，查询符合主办国、阶段和关键词的比赛。
 */

declare(strict_types=1);

final class TournamentModel
{
    private const FIXTURE = <<<'SQL'
        SELECT
            m.number, m.match_date, m.kickoff, s.name AS stage, m.group_name,
            h.name AS home, h.code AS home_code, a.name AS away, a.code AS away_code,
            m.home_score, m.away_score, m.home_penalties, m.away_penalties,
            v.name AS venue, v.city, c.name AS country, c.id AS country_id
        FROM matches m
        JOIN stages s ON s.id = m.stage_id
        JOIN venues v ON v.id = m.venue_id
        JOIN host_countries c ON c.id = v.country_id
        JOIN national_teams h ON h.id = m.home_id
        JOIN national_teams a ON a.id = m.away_id
    SQL;

    public function __construct(private PDO $db)
    {
    }

    public function filterOptions(): array
    {
        return [
            'countries' => $this->db->query(
                'SELECT c.id, c.code, c.name, COUNT(v.id) AS venue_count'
                . ' FROM host_countries c LEFT JOIN venues v ON v.country_id = c.id'
                . ' GROUP BY c.id ORDER BY c.id'
            )->fetchAll(),
            'stages' => $this->db->query('SELECT id, name FROM stages ORDER BY id')->fetchAll(),
        ];
    }

    public function matches(array $filters): array
    {
        $country = (int)($filters['country'] ?? 0);
        $stage = (int)($filters['stage'] ?? 0);
        $q = trim((string)($filters['q'] ?? ''));

        $where = [];
        $params = [];
        if ($country > 0) {
            $where[] = 'v.country_id = ?';
            $params[] = $country;
        }
        if ($stage > 0) {
            $where[] = 'm.stage_id = ?';
            $params[] = $stage;
        }
        if ($q !== '') {
            $like = '%' . strtr($q, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
            $where[] = '(h.name LIKE ? ESCAPE "\\" OR a.name LIKE ? ESCAPE "\\" OR v.city LIKE ? ESCAPE "\\" OR v.name LIKE ? ESCAPE "\\" OR h.code LIKE ? ESCAPE "\\" OR a.code LIKE ? ESCAPE "\\")';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        $sql = self::FIXTURE . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.number ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
