<?php
/**
 * 北美看台 · 淘汰赛场次定位及三轮晋级树的投影视图。
 */
declare(strict_types=1);

final class BracketController
{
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
        // 开局轮缺少上游场次。以其所在的四分之一决赛为终点，使前两轮仍有上下文。
        $root = $selected;
        while ($root['stage_id'] < 4) {
            $next = $root[$root['winner_side'].'_next'];
            if (!isset($games[$next])) {
                break;
            }
            $root = $games[$next];
        }
        $parents = $this->previousMatches([$root], $games);
        $columns = array_values(array_filter([$this->previousMatches($parents, $games), $parents, [$root]]));
        $rounds = [];
        foreach ($games as $game) {
            $rounds[$game['stage_id']][] = $game;
        }
        render('bracket', compact('team','games','selected','columns','rounds'));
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
