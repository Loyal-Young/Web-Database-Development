<?php
/**
 * 北美看台 · 淘汰赛场次定位、全轮对阵及晋级路径。
 */
declare(strict_types=1);

final class BracketController
{
    private const ROUND_OF_32 = 2;
    private const ROUND_OF_16 = 3;
    private const QUARTER_FINAL = 4;

    public function __construct(private BracketModel $bracket, private CommunityModel $community) {}

    public function show(): void
    {
        $games = $this->bracket->matches();
        $team = $this->community->team();
        if (!$games) {
            render('bracket', compact('team','games'));
            return;
        }
        $selectedId = isset($_GET['match']) ? request_int($_GET,'match') : array_key_last($games);
        if (!isset($games[$selectedId])) {
            fail(404,'该场比赛不在淘汰赛档案中。');
        }
        $selected = $games[$selectedId];
        $rounds = [];
        foreach ($games as $game) {
            $rounds[$game['stage_id']][] = $game;
        }
        $stage = (int)$selected['stage_id'];
        $fullOpeningRound = $stage === self::ROUND_OF_32;
        $roots = [$selected];
        if ($fullOpeningRound) {
            // 从四个八强对阵向前展开。每一对相邻卡片都对应同一场下轮比赛。
            $roots = $rounds[self::QUARTER_FINAL] ?? $rounds[self::ROUND_OF_16] ?? $rounds[$stage];
        } elseif ($stage === self::ROUND_OF_16) {
            $next = $selected[$selected['winner_side'].'_next'];
            if (isset($games[$next])) {
                $roots = [$games[$next]];
            }
        }
        $parents = $this->previousMatches($roots, $games);
        $columns = array_values(array_filter([$this->previousMatches($parents, $games), $parents, $roots]));
        if ($fullOpeningRound && count($columns[0]) !== count($rounds[$stage])) {
            // 下轮记录不完整时，优先列出所有已入库的首轮比赛。
            $columns = [$rounds[$stage]];
        }
        render('bracket', compact('team','games','selected','columns','rounds','fullOpeningRound'));
    }

    private function previousMatches(array $round, array $games): array
    {
        $previous = [];
        foreach ($round as $game) {
            foreach (['home_previous','away_previous'] as $side) {
                if (isset($games[$game[$side]])) {
                    $previous[] = $games[$game[$side]];
                }
            }
        }
        return $previous;
    }
}
