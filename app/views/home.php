<?php
/**
 * 北美看台 · 首页
 * 聚合赛事实绩、重点比赛、场馆统计和编辑手记。
 */
?>
<div class="edition-line"><span><i></i> WORLD CUP ARCHIVE</span><span>世界杯赛事档案 <b>/</b> 2026</span></div>
<section class="hero" aria-labelledby="hero-title">
    <div class="hero-copy">
        <div class="hero-kicker"><i></i> FIFA WORLD CUP 2026</div>
        <h1 id="hero-title"><em>2026</em><span>世界杯看台</span></h1>
        <p>从揭幕战到决赛，重访北美三国的足球盛夏。</p>
        <a class="btn lime" href="<?= h(url('matches')) ?>">查阅赛程与赛果 <?= sport_icon('arrow',17) ?></a>
    </div>
    <div class="hero-caption">CANADA <i></i> MÉXICO <i></i> USA</div>
</section>
<section class="stat-strip" aria-label="赛事规模">
    <?php foreach ([['countries','主办国家','HOSTS'],['venues','比赛场馆','VENUES'],['teams','参赛球队','TEAMS'],['total_matches','比赛场次','MATCHES']] as [$key,$label,$en]): ?>
    <div class="stat"><strong><?= h(str_pad((string)$stats[$key],2,'0',STR_PAD_LEFT)) ?></strong><span><?= h($label) ?><small><?= h($en) ?></small></span></div>
    <?php endforeach ?>
</section>
<div class="overview-grid">
    <section>
        <div class="section-head"><?php section_title('MATCH CENTRE','焦点赛果'); ?><a class="text-link" href="<?= h(url('matches')) ?>">完整赛程 <?= sport_icon('diagonal',14) ?></a></div>
        <?php render_match_list($matches); ?>
    </section>
    <?php render_chart($chart); ?>
</div>
<section class="section-spaced"><div class="section-head"><?php section_title('FROM THE STAND','看台手记'); ?><a class="text-link" href="<?= h(url('news')) ?>">查看全部 <?= sport_icon('diagonal',14) ?></a></div>
    <div class="news-grid">
    <?php foreach (array_slice($articles,0,3) as $item): ?>
        <a class="news-card" href="<?= h(url('news',['id'=>$item['id']])) ?>"><div class="article-meta"><span><?= h($item['category']) ?></span><time><?= h(substr($item['published_at'],0,10)) ?></time></div><h3><?= h($item['title']) ?></h3><p><?= h($item['summary']) ?></p><span class="card-link">阅读全文 <?= sport_icon('arrow',15) ?></span></a>
    <?php endforeach ?>
    <?php if (!$articles): ?><p class="empty">编辑团队正在准备第一篇手记。</p><?php endif ?>
    </div>
</section>
