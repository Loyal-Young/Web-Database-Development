<?php
/**
 * 北美看台 · 球队征程控制器
 * 验证球队代号，载入该队的比赛记录与累计进失球。
 */
declare(strict_types=1);

final class JourneyController
{
    public function __construct(private JourneyModel $journeys, private CommunityModel $community) {}

    public function show(): void
    {
        $team = $this->community->team();
        $roster = $this->journeys->roster();
        $directory = array_column($roster, null, 'code');
        $code = strtoupper(request_text($_GET,'team',3,false));
        if ($code === '') {
            $code = isset($directory['ESP']) ? 'ESP' : (array_key_first($directory) ?? '');
        }
        if ($code !== '' && !isset($directory[$code])) {
            fail(404,'未收录该球队，请从球队征程中选择参赛队伍。');
        }
        $nation = $directory[$code] ?? null;
        $data = compact('team','roster','nation');
        if ($nation) {
            $data += $this->journeys->campaign((int)$nation['id']);
        }
        render('journey',$data);
    }
}
