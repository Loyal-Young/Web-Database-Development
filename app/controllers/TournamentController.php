<?php
/**
 * 北美看台 · TournamentController.php
 * 所属模块：赛事总览与赛程。
 * MVC 层级：Controller（控制器）。
 * 实际职责：组织首页概览、重点赛事和地球数据，处理赛程筛选并装配对应页面。
 */

declare(strict_types=1);

final class TournamentController
{
    public function __construct(private TournamentModel $model, private CommunityModel $community)
    {
    }

    public function show(string $page): void
    {
        $overview = $this->model->overview();
        if ($page === 'matches') {
            $filters = [
                'country' => (isset($_GET['country']) && $_GET['country'] !== '') ? request_int($_GET, 'country', 0) : 0,
                'stage' => (isset($_GET['stage']) && $_GET['stage'] !== '') ? request_int($_GET, 'stage', 0) : 0,
                'q' => request_text($_GET, 'q', 80, false),
            ];
            render('matches', [
                'team' => $this->community->team(),
                'overview' => $overview,
                'filters' => $filters,
                'rows' => $this->model->matches($filters),
            ]);
            return;
        }

        render('home', [
            'team' => $this->community->team(),
            'overview' => $overview,
            'highlights' => $this->model->highlights(),
            'globeTeams' => $this->model->globeTeams(),
            'articles' => $this->community->articles(true),
            'messages' => $this->community->messages(true),
        ]);
    }
}
