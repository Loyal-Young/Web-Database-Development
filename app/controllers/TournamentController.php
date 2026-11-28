<?php
/**
 * NKU观球台 · TournamentController.php
 * 所属模块：赛程检索。
 * MVC 层级：Controller（控制器）。
 * 实际职责：解析赛程筛选条件，装配赛程选择项和比赛列表。
 */

declare(strict_types=1);

final class TournamentController
{
    public function __construct(private TournamentModel $model, private CommunityModel $community)
    {
    }

    public function show(): void
    {
        $filters = [
            'country' => (isset($_GET['country']) && $_GET['country'] !== '') ? request_int($_GET, 'country', 0) : 0,
            'stage' => (isset($_GET['stage']) && $_GET['stage'] !== '') ? request_int($_GET, 'stage', 0) : 0,
            'q' => request_text($_GET, 'q', 80, false),
        ];
        render('matches', [
            'team' => $this->community->team(),
            'overview' => $this->model->filterOptions(),
            'filters' => $filters,
            'rows' => $this->model->matches($filters),
        ]);
    }
}
