<?php
/**
 * 北美看台 · TournamentModel.php
 * 所属模块：赛事总览与赛程。
 * MVC 层级：Model（模型）。
 * 实际职责：查询赛事统计、重点比赛和筛选赛程，汇总地球展示所需的球队战绩。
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

    private const TEAM_GEO = [
        'ALG' => ['africa', '非洲', 'CAF', false, 28.0, 2.6],
        'CIV' => ['africa', '非洲', 'CAF', false, 7.5, -5.5],
        'COD' => ['africa', '非洲', 'CAF', false, -2.9, 23.7],
        'CPV' => ['africa', '非洲', 'CAF', false, 15.1, -23.6],
        'EGY' => ['africa', '非洲', 'CAF', false, 26.8, 30.8],
        'GHA' => ['africa', '非洲', 'CAF', false, 7.9, -1.0],
        'MAR' => ['africa', '非洲', 'CAF', false, 31.8, -7.1],
        'RSA' => ['africa', '非洲', 'CAF', false, -29.0, 24.0],
        'SEN' => ['africa', '非洲', 'CAF', false, 14.5, -14.5],
        'TUN' => ['africa', '非洲', 'CAF', false, 33.9, 9.5],
        'AUS' => ['asia_oceania', '亚大', 'AFC', false, -25.3, 133.8],
        'IRN' => ['asia_oceania', '亚大', 'AFC', false, 32.4, 53.7],
        'IRQ' => ['asia_oceania', '亚大', 'AFC', false, 33.2, 43.7],
        'JOR' => ['asia_oceania', '亚大', 'AFC', false, 31.2, 36.5],
        'JPN' => ['asia_oceania', '亚大', 'AFC', false, 36.2, 138.3],
        'KOR' => ['asia_oceania', '亚大', 'AFC', false, 36.5, 127.9],
        'KSA' => ['asia_oceania', '亚大', 'AFC', false, 23.9, 45.1],
        'NZL' => ['asia_oceania', '亚大', 'OFC', false, -41.5, 172.8],
        'QAT' => ['asia_oceania', '亚大', 'AFC', false, 25.3, 51.2],
        'UZB' => ['asia_oceania', '亚大', 'AFC', false, 41.4, 64.6],
        'ARG' => ['americas', '美洲', 'CONMEBOL', false, -34.6, -64.0],
        'BRA' => ['americas', '美洲', 'CONMEBOL', false, -14.2, -51.9],
        'CAN' => ['americas', '美洲', 'CONCACAF', true, 56.1, -106.3],
        'COL' => ['americas', '美洲', 'CONMEBOL', false, 4.6, -74.1],
        'CUW' => ['americas', '美洲', 'CONCACAF', false, 12.2, -69.0],
        'ECU' => ['americas', '美洲', 'CONMEBOL', false, -1.8, -78.2],
        'HAI' => ['americas', '美洲', 'CONCACAF', false, 19.0, -72.3],
        'MEX' => ['americas', '美洲', 'CONCACAF', true, 23.6, -102.5],
        'PAN' => ['americas', '美洲', 'CONCACAF', false, 8.5, -80.8],
        'PAR' => ['americas', '美洲', 'CONMEBOL', false, -23.4, -58.4],
        'URU' => ['americas', '美洲', 'CONMEBOL', false, -32.5, -55.8],
        'USA' => ['americas', '美洲', 'CONCACAF', true, 39.8, -98.6],
        'AUT' => ['europe', '欧洲', 'UEFA', false, 47.5, 14.6],
        'BEL' => ['europe', '欧洲', 'UEFA', false, 50.5, 4.5],
        'BIH' => ['europe', '欧洲', 'UEFA', false, 43.9, 17.7],
        'CRO' => ['europe', '欧洲', 'UEFA', false, 45.1, 15.2],
        'CZE' => ['europe', '欧洲', 'UEFA', false, 49.8, 15.5],
        'ENG' => ['europe', '欧洲', 'UEFA', false, 52.8, -1.5],
        'ESP' => ['europe', '欧洲', 'UEFA', false, 40.4, -3.7],
        'FRA' => ['europe', '欧洲', 'UEFA', false, 46.2, 2.2],
        'GER' => ['europe', '欧洲', 'UEFA', false, 51.2, 10.4],
        'NED' => ['europe', '欧洲', 'UEFA', false, 52.1, 5.3],
        'NOR' => ['europe', '欧洲', 'UEFA', false, 61.5, 9.0],
        'POR' => ['europe', '欧洲', 'UEFA', false, 39.4, -8.2],
        'SCO' => ['europe', '欧洲', 'UEFA', false, 56.8, -4.2],
        'SUI' => ['europe', '欧洲', 'UEFA', false, 46.8, 8.2],
        'SWE' => ['europe', '欧洲', 'UEFA', false, 60.1, 16.6],
        'TUR' => ['europe', '欧洲', 'UEFA', false, 39.0, 35.2],
    ];

    public function __construct(private PDO $db)
    {
    }

    public function overview(): array
    {
        return [
            'stats' => $this->db->query(
                'SELECT (SELECT COUNT(*) FROM venues) AS venues,'
                . ' (SELECT COUNT(*) FROM host_countries) AS countries,'
                . ' (SELECT COUNT(*) FROM matches) AS matches,'
                . ' (SELECT COUNT(*) FROM national_teams) AS teams,'
                . ' (SELECT COUNT(*) FROM matches) AS total_matches,'
                . ' (SELECT COALESCE(SUM(home_score + away_score), 0) FROM matches) AS goals'
            )->fetch(),
            'countries' => $this->db->query(
                'SELECT c.id, c.code, c.name, COUNT(v.id) AS venue_count'
                . ' FROM host_countries c LEFT JOIN venues v ON v.country_id = c.id'
                . ' GROUP BY c.id ORDER BY c.id'
            )->fetchAll(),
            'stages' => $this->db->query('SELECT id, name FROM stages ORDER BY id')->fetchAll(),
        ];
    }

    public function highlights(): array
    {
        return $this->db->query(
            self::FIXTURE . ' WHERE m.number IN (104, 103, 1) ORDER BY CASE m.number WHEN 104 THEN 1 WHEN 103 THEN 2 ELSE 3 END'
        )->fetchAll();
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

    public function globeTeams(): array
    {
        $teams = $this->db->query('SELECT id, code, name FROM national_teams ORDER BY id')->fetchAll();
        $matches = $this->db->query(
            'SELECT number, stage_id, group_name, home_id, away_id, home_score, away_score, home_penalties, away_penalties'
            . ' FROM matches ORDER BY stage_id ASC, number ASC'
        )->fetchAll();

        $agg = [];
        foreach ($teams as $t) {
            $agg[(int)$t['id']] = [
                'id' => (int)$t['id'],
                'code' => $t['code'],
                'name' => $t['name'],
                'group_name' => '',
                'played' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'gf' => 0,
                'ga' => 0,
                'max_stage' => 1,
                'max_stage_won' => false,
            ];
        }

        foreach ($matches as $m) {
            $sides = [
                [(int)$m['home_id'], (int)$m['home_score'], (int)$m['away_score'], $m['home_penalties'], $m['away_penalties']],
                [(int)$m['away_id'], (int)$m['away_score'], (int)$m['home_score'], $m['away_penalties'], $m['home_penalties']],
            ];
            $stageId = (int)$m['stage_id'];
            foreach ($sides as [$tid, $gf, $ga, $pf, $pa]) {
                if (!isset($agg[$tid])) {
                    continue;
                }
                if ($stageId === 1 && $m['group_name'] !== null && $m['group_name'] !== '') {
                    $agg[$tid]['group_name'] = (string)$m['group_name'];
                }
                $agg[$tid]['played']++;
                $agg[$tid]['gf'] += $gf;
                $agg[$tid]['ga'] += $ga;
                if ($gf > $ga) {
                    $agg[$tid]['wins']++;
                } elseif ($gf === $ga) {
                    $agg[$tid]['draws']++;
                } else {
                    $agg[$tid]['losses']++;
                }
                $wonTie = $gf > $ga || ($gf === $ga && $pf !== null && $pa !== null && (int)$pf > (int)$pa);
                if ($stageId >= $agg[$tid]['max_stage']) {
                    $agg[$tid]['max_stage'] = $stageId;
                    $agg[$tid]['max_stage_won'] = $wonTie;
                }
            }
        }

        $result = [];
        foreach ($agg as $row) {
            $row['gd'] = $row['gf'] - $row['ga'];
            $row['finish'] = match ($row['max_stage']) {
                7 => $row['max_stage_won'] ? '冠军' : '亚军',
                6 => $row['max_stage_won'] ? '季军' : '第四名',
                5 => '四强',
                4 => '八强',
                3 => '十六强',
                2 => '三十二强',
                default => '小组赛',
            };
            unset($row['max_stage'], $row['max_stage_won']);
            $meta = self::TEAM_GEO[$row['code']] ?? ['europe', '欧洲', 'UEFA', false, 45.0, 10.0];
            $row['continent'] = $meta[0];
            $row['continent_label'] = $meta[1];
            $row['confederation'] = $meta[2];
            $row['is_host'] = $meta[3];
            $row['lat'] = $meta[4];
            $row['lon'] = $meta[5];
            $result[] = $row;
        }

        usort($result, static function (array $a, array $b): int {
            $rank = ['冠军' => 8, '亚军' => 7, '季军' => 6, '第四名' => 5, '八强' => 4, '十六强' => 3, '三十二强' => 2, '小组赛' => 1];
            $diff = ($rank[$b['finish']] ?? 0) <=> ($rank[$a['finish']] ?? 0);
            if ($diff !== 0) {
                return $diff;
            }
            $winDiff = $b['wins'] <=> $a['wins'];
            if ($winDiff !== 0) {
                return $winDiff;
            }
            return ($b['gd'] <=> $a['gd']) ?: strcmp($a['code'], $b['code']);
        });

        return $result;
    }
}
