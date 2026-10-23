<?php
/**
 * 北美看台 · 赛事资料读取及数据库统计。
 */
declare(strict_types=1);

final class TournamentModel
{
    public function __construct(private PDO $db) {}

    private const FIXTURE = 'SELECT m.number,m.match_date,m.kickoff,s.name AS stage,m.group_name,
        h.name AS home,h.code AS home_code,a.name AS away,a.code AS away_code,
        m.home_score,m.away_score,m.home_penalties,m.away_penalties,
        v.name AS venue,v.city,c.name AS country,c.id AS country_id
        FROM matches m JOIN stages s ON m.stage_id=s.id JOIN venues v ON m.venue_id=v.id
        JOIN host_countries c ON v.country_id=c.id JOIN national_teams h ON m.home_id=h.id
        JOIN national_teams a ON m.away_id=a.id';

    public function overview(): array
    {
        $stats = $this->db->query('SELECT (SELECT COUNT(*) FROM venues) AS venues,
            (SELECT COUNT(*) FROM host_countries) AS countries,
            (SELECT COUNT(*) FROM matches) AS matches,
            (SELECT COUNT(*) FROM national_teams) AS teams')->fetch();
        $stats['total_matches'] = $stats['matches'];
        $countries = $this->db->query('SELECT c.*,COUNT(v.id) AS venue_count FROM host_countries c
            LEFT JOIN venues v ON v.country_id=c.id GROUP BY c.id ORDER BY c.id')->fetchAll();
        $stages = $this->db->query('SELECT id,name FROM stages ORDER BY id')->fetchAll();
        return compact('stats','countries','stages');
    }

    public function highlights(): array
    {
        return $this->db->query(self::FIXTURE . ' WHERE m.number IN (104,103,1) ORDER BY m.number DESC')->fetchAll();
    }

    public function matches(array $filters): array
    {
        $clauses = [];
        $values = [];
        foreach (['country'=>'c.id','stage'=>'s.id'] as $field=>$column) {
            if ($filters[$field]) {
                $clauses[] = $column . '=?';
                $values[] = $filters[$field];
            }
        }
        if ($filters['q'] !== '') {
            $search = '%' . strtr($filters['q'], ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
            $parts = [];
            foreach (['h.name','h.code','a.name','a.code','v.name','v.city','c.name','m.match_date'] as $column) {
                $parts[] = $column . " LIKE ? ESCAPE '!'";
                $values[] = $search;
            }
            $clauses[] = '(' . implode(' OR ', $parts) . ')';
        }
        $sql = self::FIXTURE . ($clauses ? ' WHERE ' . implode(' AND ', $clauses) : '') . ' ORDER BY m.match_date,m.number';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetchAll();
    }
}
