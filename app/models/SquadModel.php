<?php
/**
 * NKU观球台 · SquadModel.php
 * 所属模块：球队阵容。
 * MVC 层级：Model（模型）。
 * 实际职责：读取球队基本资料和离线阵容，按姓名与号码匹配经路径校验的本地照片。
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
        $stmt = $this->db->prepare('SELECT t.code AS team_code,p.coach,p.confederation,p.description,p.status,p.source_title,p.source_url,p.retrieved_at
            FROM team_profiles p JOIN national_teams t ON t.id=p.team_id WHERE p.team_id=?');
        $stmt->execute([$teamId]);
        $profile = $stmt->fetch() ?: ['coach'=>null,'confederation'=>null,'description'=>'',
            'status'=>'暂未收录','source_title'=>null,'source_url'=>null,'retrieved_at'=>null];
        $stmt = $this->db->prepare("SELECT shirt_number AS number,name,position,club FROM squad_players
            WHERE team_id=? ORDER BY CASE position WHEN 'GK' THEN 1 WHEN 'DF' THEN 2
                WHEN 'MF' THEN 3 WHEN 'FW' THEN 4 ELSE 5 END,shirt_number IS NULL,shirt_number,ordinal");
        $stmt->execute([$teamId]);
        $profile['players'] = $stmt->fetchAll();
        $photos = $this->photoIndex();
        foreach ($profile['players'] as &$player) {
            $player['photo'] = null;
            $entry = $photos[($profile['team_code'] ?? '').':'.$player['number']] ?? null;
            if (!is_array($entry) || ($entry['name'] ?? null) !== $player['name']
                || ($entry['team'] ?? null) !== ($profile['team_code'] ?? '')
                || ($entry['number'] ?? null) !== (int)$player['number']) {
                continue;
            }
            $path = $entry['path'] ?? null;
            if (!is_string($path) || !preg_match('~^assets/players/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$~D', $path)
                || !is_readable(PROJECT_ROOT.'/public/'.$path)) {
                continue;
            }
            $player['photo'] = $path;
            $source = $entry['source_url'] ?? '';
            $player['photo_source'] = is_string($source) && filter_var($source, FILTER_VALIDATE_URL)
                && parse_url($source, PHP_URL_SCHEME) === 'https' ? $source : '';
            $player['photo_credit'] = is_string($entry['credit'] ?? null) ? $entry['credit'] : '';
            $player['photo_caption'] = is_string($entry['caption'] ?? null) ? $entry['caption'] : '';
        }
        unset($player, $profile['team_code']);
        $profile['photo_count'] = count(array_filter($profile['players'], static fn($player) => $player['photo'] !== null));
        return $profile;
    }

    /** 照片资料不完整时保留名册和号码图标；图片路径只能位于本地头像目录。 */
    private function photoIndex(): array
    {
        static $index = null;
        if ($index !== null) {
            return $index;
        }
        $file = DATA_PATH.'/player-photos.json';
        if (!is_readable($file)) {
            return $index = [];
        }
        $json = file_get_contents($file);
        $data = $json === false ? null : json_decode($json, true);
        return $index = is_array($data) && ($data['version'] ?? null) === 1 && is_array($data['players'] ?? null)
            ? $data['players'] : [];
    }
}
