<?php
/**
 * NKU观球台 · HomeController.php
 * 所属模块：赛事首页。
 * MVC 层级：Controller（控制器）。
 * 实际职责：装配赛事总览、轮播、地球数据和公开社区动态，渲染首页。
 */

declare(strict_types=1);

final class HomeController
{
    public function __construct(private HomeModel $model, private CommunityModel $community)
    {
    }

    public function show(): void
    {
        $globe = $this->model->globe();
        render('home', [
            'team' => $this->community->team(),
            'stats' => $this->model->stats(),
            'highlights' => $this->model->highlights(),
            'globeTeams' => $globe['teams'],
            'continentCounts' => $globe['counts'],
            'articles' => $this->community->articles(true),
            'messages' => $this->community->messages(true),
        ]);
    }
}
