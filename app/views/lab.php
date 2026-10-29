<?php
/**
 * 北美看台 · 数据实验室。把每个统计结果与实际运行的 SQL 放在同一页。
 */
$goals = $report === 'goals';
$peak = max([1, ...array_column($rows, $goals ? 'cumulative' : 'games')]);
$last = $rows ? $rows[count($rows)-1] : null;
$total = $goals ? (int)($last['cumulative'] ?? 0) : array_sum(array_column($rows,'games'));
?>
<section class="sql-lab">
<header class="lab-intro"><div><small>DATA LAB &nbsp; / &nbsp; SQL</small><h1>数据实验室</h1><p>从逐场记录复算进球和场馆负荷。展开查询，可核对每一行结果的来源。</p></div><span class="lab-engine">SQLite · 只读查询</span></header>
<nav class="lab-reports" aria-label="选择统计报表">
    <a href="<?= h(url('lab',['report'=>'goals'])) ?>" <?= $goals ? 'aria-current="page"' : '' ?>>球队累计进球</a>
    <a href="<?= h(url('lab',['report'=>'venues'])) ?>" <?= !$goals ? 'aria-current="page"' : '' ?>>场馆承办负荷</a>
</nav>
<div class="lab-summary">
    <div><div class="lab-kicker"><?= $goals ? 'GOALS BY MATCH' : 'MATCHES BY VENUE' ?></div><h2><?= $goals ? h($selectedName).'的进球轨迹' : '16 座球场的比赛分布' ?></h2>
    <p><?= $goals ? '沿赛程累加比赛进球，点球大战单列于赛事档案。' : '按举办场次降序排名。承办同样多场比赛的球场并列。' ?></p></div>
    <div class="lab-number"><strong><?= h($total) ?></strong><span><?= $goals ? '总进球' : '总场次' ?></span></div>
</div>
<?php if ($goals): ?>
<form class="lab-form" method="get" action="index.php"><input type="hidden" name="page" value="lab"><input type="hidden" name="report" value="goals">
<label for="lab-team">参赛球队</label><select id="lab-team" name="team"><?php foreach ($teams as $row): ?><option value="<?= h($row['code']) ?>" <?= $row['code'] === $code ? 'selected' : '' ?>><?= h($row['code'].' · '.$row['name']) ?></option><?php endforeach ?></select><button type="submit">执行查询</button>
<a href="<?= h(url('journey',['team'=>$code])) ?>">查看球队征程 ↗</a></form>
<?php endif ?>
<div class="lab-tablewrap"><table><caption>查询返回 <?= count($rows) ?> 行</caption>
<thead><tr><?php foreach ($goals ? ['场次','日期','对手','单场进球','累计进球'] : ['排名','球场','主办国','进球','承办场次'] as $label): ?><th scope="col"><?= h($label) ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach ($rows as $r): $meter=(int)$r[$goals?'cumulative':'games']; ?><tr>
<td><?= h($goals ? '#'.$r['number'] : $r['position']) ?></td>
<td><?= h($goals ? substr($r['match_date'],5) : $r['venue']) ?></td>
<td><?= h($goals ? $r['opponent'] : $r['country']) ?></td>
<td><?= h($r['goals']) ?></td>
<td><div class="lab-value"><b><?= $meter ?></b><i style="width:<?= h(round(100*$meter/$peak,2)) ?>%"></i></div></td>
</tr><?php endforeach ?></tbody></table></div>
<details class="lab-query"><summary>查看本次执行的 SQL <span><?= $goals ? 'SUM · OVER' : 'GROUP BY · DENSE_RANK' ?></span></summary>
<?php if ($bindings): ?><p>绑定参数　<code>:team = <?= h($code) ?></code></p><?php endif ?>
<pre><code><?= h($sql) ?></code></pre></details>
</section>
