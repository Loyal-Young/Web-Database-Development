<?php
/**
 * 北美看台 · 数据实验室请求处理。
 * 校验报表与球队代码，只允许执行模型中定义的只读查询。
 */
declare(strict_types=1);

final class LabController
{
    public function __construct(private LabModel $model, private CommunityModel $community) {}

    public function show(): void
    {
        $report = request_text($_GET + ['report'=>'goals'],'report',12);
        if (!in_array($report,['goals','venues'],true)) {
            fail(404,'找不到这份统计报表。');
        }
        $code = strtoupper(request_text($_GET + ['team'=>'ESP'],'team',3));
        $teams = $this->model->teams();
        $names = array_column($teams,'name','code');
        if ($report === 'goals' && !isset($names[$code])) {
            fail(404,'球队代码不在本届参赛名单中。');
        }
        render('lab',$this->model->result($report,$code) + [
            'report'=>$report,'code'=>$code,'teams'=>$teams,'selectedName'=>$names[$code] ?? '',
            'team'=>$this->community->team(),
        ]);
    }
}
