<?php
/**
 * 北美看台 · 赛程档案
 * 使用 GET 条件筛选比赛，展示结果及对应举办地统计。
 */
page_title('MATCH ARCHIVE','赛程档案','按举办地、比赛阶段或关键词查阅赛果。比赛日期按球场当地时间显示。');
?>
<form class="filter-bar" action="index.php" method="get">
    <input type="hidden" name="page" value="matches">
    <label class="query">关键词<div class="search-wrap"><?= sport_icon('search',16) ?><input type="search" maxlength="100" name="q" placeholder="球队、城市或球场" value="<?= h($filters['q']) ?>"></div></label>
    <label>主办国家<select name="country"><option value="">全部国家</option><?php foreach ($countries as $item): ?><option value="<?= h($item['id']) ?>" <?= (string)$filters['country'] === (string)$item['id'] ? 'selected' : '' ?>><?= h($item['name']) ?></option><?php endforeach ?></select></label>
    <label>比赛阶段<select name="stage"><option value="">全部阶段</option><?php foreach ($stages as $item): ?><option value="<?= h($item['id']) ?>" <?= (string)$filters['stage'] === (string)$item['id'] ? 'selected' : '' ?>><?= h($item['name']) ?></option><?php endforeach ?></select></label>
    <button class="btn dark" type="submit">筛选 <?= sport_icon('arrow',16) ?></button><a class="reset-link" href="<?= h(url('matches')) ?>">重置</a>
</form>
<div class="overview-grid matches-grid">
    <section><div class="section-head"><?php section_title('FIXTURES & RESULTS','比赛列表'); ?><span class="count"><?= h(count($matches)) ?> 场</span></div><?php render_match_list($matches); ?></section>
    <aside><?php render_chart($chart,true); ?><p class="source-note">赛果数据来自 FIFA 公开赛程。点球大战单独列示。<a href="https://api.fifa.com/api/v3/calendar/matches?idcompetition=17&amp;idseason=285023&amp;count=120" target="_blank" rel="noopener">查看数据源 ↗</a></p></aside>
</div>
