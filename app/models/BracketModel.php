<?php
/**
 * NKU观球台 · BracketModel.php
 * 所属模块：淘汰赛。
 * MVC 层级：Model（模型）。
 * 实际职责：按球队出场序列推导淘汰赛来路与去向，结合比分和点球结果确定胜方。
 */
declare(strict_types=1);

final class BracketModel
{
    public function __construct(private PDO $db) {}

    public function matches(): array
    {
        // 半决赛两支队都会再出场。按球队取前后场次可同时得到决赛和季军赛两条支线。
        $sql = <<<'SQL'
            WITH entries AS (
                SELECT number, home_id AS team_id FROM matches WHERE stage_id > 1
                UNION ALL
                SELECT number, away_id FROM matches WHERE stage_id > 1
            ), paths AS (
                SELECT number, team_id,
                       lag(number)  OVER team_games AS previous_match,
                       lead(number) OVER team_games AS next_match
                FROM entries
                WINDOW team_games AS (PARTITION BY team_id ORDER BY number)
            )
            SELECT m.number, m.stage_id, s.name AS stage, m.match_date, m.kickoff, v.name AS venue,
                   h.name AS home, h.code AS home_code, a.name AS away, a.code AS away_code,
                   m.home_score, m.away_score, m.home_penalties, m.away_penalties,
                   hp.previous_match AS home_previous, ap.previous_match AS away_previous,
                   hp.next_match AS home_next, ap.next_match AS away_next
            FROM matches m
            JOIN paths hp ON hp.number=m.number AND hp.team_id=m.home_id
            JOIN paths ap ON ap.number=m.number AND ap.team_id=m.away_id
            JOIN national_teams h ON h.id=m.home_id
            JOIN national_teams a ON a.id=m.away_id
            JOIN stages s ON s.id=m.stage_id
            JOIN venues v ON v.id=m.venue_id
            ORDER BY m.number
            SQL;
        $games = [];
        foreach ($this->db->query($sql) as $game) {
            $home = $game['home_penalties'] ?? $game['home_score'];
            $away = $game['away_penalties'] ?? $game['away_score'];
            $game['winner_side'] = $home > $away ? 'home' : 'away';
            $games[(int)$game['number']] = $game;
        }
        return $games;
    }
}
