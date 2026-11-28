<?php
/**
 * NKU观球台 · JourneyController.php
 * 所属模块：球队档案。
 * MVC 层级：Controller（控制器）。
 * 实际职责：选择球队，组合比赛征程与阵容资料，提供球队档案页所需数据。
 */

declare(strict_types=1);

final class JourneyController
{
    public function __construct(
        private JourneyModel $model,
        private SquadModel $squadModel,
        private CommunityModel $community
    ) {
    }

    public function show(): void
    {
        $teams = $this->model->roster();
        $code = strtoupper(request_text($_GET, 'team', 12, false));
        $selected = null;
        foreach ($teams as $t) {
            if ($t['code'] === $code) {
                $selected = $t;
                break;
            }
        }
        if ($selected === null) {
            foreach ($teams as $t) {
                if ($t['code'] === 'ESP') {
                    $selected = $t;
                    break;
                }
            }
        }
        if ($selected === null && $teams) {
            $selected = $teams[0];
        }

        $campaign = $selected ? $this->model->campaign((int)$selected['id']) : ['games' => [], 'record' => [], 'finish' => ''];
        $squad = $selected ? $this->squadModel->profile((int)$selected['id']) : ['coach' => '', 'confederation' => '', 'description' => '', 'status' => '', 'players' => []];
        if ($selected && empty($squad['confederation'])) {
            $confedMap = [
                'ALG'=>'CAF · 非洲足联','CIV'=>'CAF · 非洲足联','COD'=>'CAF · 非洲足联','CPV'=>'CAF · 非洲足联','EGY'=>'CAF · 非洲足联',
                'GHA'=>'CAF · 非洲足联','MAR'=>'CAF · 非洲足联','RSA'=>'CAF · 非洲足联','SEN'=>'CAF · 非洲足联','TUN'=>'CAF · 非洲足联',
                'AUS'=>'AFC · 亚足联','IRN'=>'AFC · 亚足联','IRQ'=>'AFC · 亚足联','JOR'=>'AFC · 亚足联','JPN'=>'AFC · 亚足联',
                'KOR'=>'AFC · 亚足联','KSA'=>'AFC · 亚足联','QAT'=>'AFC · 亚足联','UZB'=>'AFC · 亚足联','NZL'=>'OFC · 大洋洲足联',
                'ARG'=>'CONMEBOL · 南美足联','BRA'=>'CONMEBOL · 南美足联','COL'=>'CONMEBOL · 南美足联','ECU'=>'CONMEBOL · 南美足联',
                'PAR'=>'CONMEBOL · 南美足联','URU'=>'CONMEBOL · 南美足联',
                'CAN'=>'CONCACAF · 中北美及加勒比足联','CUW'=>'CONCACAF · 中北美及加勒比足联','HAI'=>'CONCACAF · 中北美及加勒比足联',
                'MEX'=>'CONCACAF · 中北美及加勒比足联','PAN'=>'CONCACAF · 中北美及加勒比足联','USA'=>'CONCACAF · 中北美及加勒比足联',
            ];
            $squad['confederation'] = $confedMap[$selected['code']] ?? 'UEFA · 欧足联';
        }

        render('journey', [
            'team' => $this->community->team(),
            'teams' => $teams,
            'selected' => $selected,
            'campaign' => $campaign,
            'squad' => $squad,
        ]);
    }
}
