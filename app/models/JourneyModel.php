<?php
/**
 * NKU观球台 · JourneyModel.php
 * 所属模块：球队征程。
 * MVC 层级：Model（模型）。
 * 实际职责：读取球队和比赛记录，按所选球队视角计算赛果、累计进失球及最终成绩。
 */
declare(strict_types=1);

final class JourneyModel
{
    public function __construct(private PDO $db) {}

    public function roster(): array
    {
        return $this->db->query(
            'SELECT t.id,t.code,t.name,MIN(m.group_name) AS group_name
             FROM national_teams t LEFT JOIN matches m
               ON m.group_name IS NOT NULL AND (m.home_id=t.id OR m.away_id=t.id)
             GROUP BY t.id ORDER BY group_name,t.code'
        )->fetchAll();
    }

    public function campaign(int $teamId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.number,m.match_date,m.kickoff,m.stage_id,s.name AS stage,m.group_name,
                    v.city,v.name AS venue,o.name AS opponent,o.code AS opponent_code,
                    CASE WHEN m.home_id=:id THEN m.home_score ELSE m.away_score END AS gf,
                    CASE WHEN m.home_id=:id THEN m.away_score ELSE m.home_score END AS ga,
                    CASE WHEN m.home_id=:id THEN m.home_penalties ELSE m.away_penalties END AS pens_for,
                    CASE WHEN m.home_id=:id THEN m.away_penalties ELSE m.home_penalties END AS pens_against
             FROM matches m JOIN stages s ON s.id=m.stage_id JOIN venues v ON v.id=m.venue_id
             JOIN national_teams o ON o.id=CASE WHEN m.home_id=:id THEN m.away_id ELSE m.home_id END
             WHERE m.home_id=:id OR m.away_id=:id
             ORDER BY m.match_date,m.kickoff,m.number'
        );
        $stmt->execute(['id'=>$teamId]);
        $games = $stmt->fetchAll();
        $record = ['wins'=>0,'draws'=>0,'losses'=>0,'gf'=>0,'ga'=>0];
        foreach ($games as $i => $game) {
            $gf = (int)$game['gf'];
            $ga = (int)$game['ga'];
            $result = $gf <=> $ga;
            $record[match ($result) { 1=>'wins', 0=>'draws', -1=>'losses' }]++;
            $record['gf'] += $gf;
            $record['ga'] += $ga;
            $games[$i]['running_gf'] = $record['gf'];
            $games[$i]['running_ga'] = $record['ga'];
            $games[$i]['result'] = match ($result) { 1=>'胜', 0=>'平', -1=>'负' };
            $games[$i]['decision'] = $game['pens_for'] === null
                ? $result
                : ((int)$game['pens_for'] <=> (int)$game['pens_against']);
        }
        $finish = '暂无赛果';
        if ($games) {
            $last = $games[array_key_last($games)];
            $finish = match ((int)$last['stage_id']) {
                7 => $last['decision'] > 0 ? '冠军' : '亚军',
                6 => $last['decision'] > 0 ? '季军' : '第四名',
                default => $last['stage'],
            };
        }
        return compact('games','record','finish');
    }
}
