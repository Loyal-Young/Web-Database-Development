<?php
/**
 * 北美看台 · 球队资料模型
 * 通过球队代码查询基本信息、离线阵容及数据出处，按场上位置整理名单。
 */
declare(strict_types=1);

final class SquadModel
{
    public function __construct(private PDO $db) {}

    public function nation(string $code): ?array
    {
        $stmt = $this->db->prepare('SELECT t.id,t.code,t.name,MIN(m.group_name) AS group_name
            FROM national_teams t LEFT JOIN matches m
                ON m.group_name IS NOT NULL AND (m.home_id=t.id OR m.away_id=t.id)
            WHERE t.code=? GROUP BY t.id');
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }

    public function profile(int $teamId): array
    {
        $stmt = $this->db->prepare('SELECT coach,confederation,description,status,source_title,source_url,retrieved_at
            FROM team_profiles WHERE team_id=?');
        $stmt->execute([$teamId]);
        $profile = $stmt->fetch() ?: ['coach'=>null,'confederation'=>null,'description'=>'',
            'status'=>'暂未收录','source_title'=>null,'source_url'=>null,'retrieved_at'=>null];
        $stmt = $this->db->prepare("SELECT shirt_number AS number,name,position,club FROM squad_players
            WHERE team_id=? ORDER BY CASE position WHEN 'GK' THEN 1 WHEN 'DF' THEN 2
                WHEN 'MF' THEN 3 WHEN 'FW' THEN 4 ELSE 5 END,shirt_number IS NULL,shirt_number,ordinal");
        $stmt->execute([$teamId]);
        $profile['players'] = $stmt->fetchAll();
        return $profile;
    }
}
