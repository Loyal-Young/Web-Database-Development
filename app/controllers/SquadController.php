<?php
/**
 * NKU观球台 · SquadController.php
 * 所属模块：球队阵容。
 * MVC 层级：Controller（控制器）。
 * 实际职责：校验球队参数，组合阵容与比赛征程，输出独立页面或详情面板片段。
 */
declare(strict_types=1);

final class SquadController
{
    public function __construct(private SquadModel $squads, private JourneyModel $journeys, private CommunityModel $community) {}

    public function show(): void
    {
        $code = strtoupper(request_text($_GET, 'team', 3, false));
        if ($code === '') {
            $code = 'ESP';
        }
        if (!preg_match('/^[A-Z]{3}$/D', $code)) {
            fail(400, '球队代码格式有误，请从球队列表中选择。');
        }
        $fragment = request_text($_GET, 'fragment', 1, false);
        if (!in_array($fragment, ['', '0', '1'], true)) {
            fail(400, '球队资料显示方式无效。');
        }
        $nation = $this->squads->nation($code);
        if ($nation === null) {
            fail(404, '未收录该球队，请选择本届世界杯参赛球队。');
        }
        $squad = $this->squads->profile((int)$nation['id']);
        $team = $this->community->team();
        $campaign = $this->journeys->campaign((int)$nation['id']);
        if ($squad['description'] === '') {
            $squad['description'] = $nation['name'] . '参加 2026 年世界杯'
                . ($nation['group_name'] ? '，小组赛分在 ' . $nation['group_name'] . ' 组' : '')
                . '。本站已收录 ' . count($campaign['games']) . ' 场比赛，可从球队征程查看逐场记录。';
        }
        $data = compact('nation', 'squad', 'team') + $campaign + ['isFragment'=>$fragment === '1'];
        if ($fragment === '1') {
            extract($data, EXTR_SKIP);
            require_once PROJECT_ROOT . '/app/views/components.php';
            require PROJECT_ROOT . '/app/views/squad.php';
            return;
        }
        render('squad', $data);
    }
}
