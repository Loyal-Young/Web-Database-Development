<?php
/**
 * 北美看台 · 首页、赛程筛选及可视化数据控制器。
 */
declare(strict_types=1);

final class TournamentController
{
    public function __construct(private TournamentModel $tournament, private CommunityModel $community) {}

    public function show(string $page): void
    {
        $data = $this->tournament->overview();
        $data['team'] = $this->community->team();
        if ($page === 'home') {
            $data['members'] = $this->community->members();
            $data['articles'] = $this->community->articles();
            $data['matches'] = $this->tournament->highlights();
            $data['chart'] = array_map(static fn ($item) => [
                'name'=>$item['name'],'count'=>$item['venue_count'],
            ],$data['countries']);
        } else {
            $filters = ['q'=>request_text($_GET,'q',100,false)];
            foreach (['country','stage'] as $key) {
                $filters[$key] = empty($_GET[$key]) ? 0 : request_int($_GET,$key);
            }
            $data['filters'] = $filters;
            $data['matches'] = $this->tournament->matches($filters);
            $counts = array_count_values(array_column($data['matches'],'country'));
            $data['chart'] = array_map(static fn ($item) => [
                'name'=>$item['name'],'count'=>$counts[$item['name']] ?? 0,
            ],$data['countries']);
        }
        render($page,$data);
    }
}
