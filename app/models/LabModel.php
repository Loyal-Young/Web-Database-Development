<?php
/**
 * 北美看台 · 可复算的统计查询。
 * 从逐场赛果执行预设 SQL，返回同一份查询文本、绑定参数及结果。
 */
declare(strict_types=1);

final class LabModel
{
    public function __construct(private PDO $db) {}

    private const TEAM_GOALS = <<<'SQL'
WITH appearances AS (
    SELECT m.number, m.match_date, s.name AS stage,
           CASE WHEN m.home_id = t.id THEN away.name ELSE home.name END AS opponent,
           CASE WHEN m.home_id = t.id THEN m.home_score ELSE m.away_score END AS goals
    FROM matches AS m
    JOIN national_teams AS t ON t.id IN (m.home_id, m.away_id)
    JOIN national_teams AS home ON home.id = m.home_id
    JOIN national_teams AS away ON away.id = m.away_id
    JOIN stages AS s ON s.id = m.stage_id
    WHERE t.code = :team
)
SELECT number, match_date, stage, opponent, goals,
       SUM(goals) OVER (
           ORDER BY match_date, number ROWS UNBOUNDED PRECEDING
       ) AS cumulative
FROM appearances
ORDER BY match_date, number
SQL;

    private const VENUE_LOAD = <<<'SQL'
WITH loads AS (
    SELECT v.id, v.name AS venue, v.city, c.name AS country,
           COUNT(m.number) AS games,
           SUM(m.home_score + m.away_score) AS goals
    FROM venues AS v
    JOIN host_countries AS c ON c.id = v.country_id
    JOIN matches AS m ON m.venue_id = v.id
    GROUP BY v.id, v.name, v.city, c.name
)
SELECT DENSE_RANK() OVER (ORDER BY games DESC) AS position,
       venue, city, country, games, goals
FROM loads
ORDER BY games DESC, venue
SQL;

    public function teams(): array
    {
        return $this->db->query('SELECT code,name FROM national_teams ORDER BY code')->fetchAll();
    }

    public function result(string $report,string $code): array
    {
        $sql = $report === 'goals' ? self::TEAM_GOALS : self::VENUE_LOAD;
        $bindings = $report === 'goals' ? ['team'=>$code] : [];
        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);
        return ['sql'=>$sql,'bindings'=>$bindings,'rows'=>$statement->fetchAll()];
    }
}
