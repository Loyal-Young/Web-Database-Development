<?php
/**
 * 北美看台 · 世界杯年鉴
 * 展示决赛、赛事总览以及可深入查询的三个档案入口。
 */
$highlights = array_column($matches, null, 'number');
$final = $highlights[104] ?? null;
$opening = $highlights[1] ?? null;
$statsIndex = [
    'total_matches'=>['场比赛','比赛场次'],
    'teams'=>['支球队','参赛球队'],
    'venues'=>['座场馆','比赛场馆'],
    'countries'=>['个主办国','主办国家'],
];
?>
<?php require __DIR__ . '/home-replay.php'; ?>
<div class="wrap annual-content">
    <section class="annual-index" aria-labelledby="index-title">
        <div class="index-title">
            <div class="folio-label">TOURNAMENT INDEX</div>
            <h2 id="index-title">赛事索引</h2>
            <div class="index-period"><?php if ($opening && $final): ?><time datetime="<?= h($opening['match_date']) ?>"><?= h(str_replace('-','.',substr($opening['match_date'],5))) ?></time><span aria-label="至"></span><time datetime="<?= h($final['match_date']) ?>"><?= h(str_replace('-','.',substr($final['match_date'],5))) ?></time><?php endif ?></div>
            <a class="ink-link" href="<?= h(url('matches')) ?>">浏览完整赛程 <?= sport_icon('arrow',15) ?></a>
        </div>
        <div class="index-entries">
            <?php foreach ([
                ['bracket',[],'bracket','淘汰赛图谱','查看每轮对手、比分与晋级路径。'],
                ['journey',['team'=>'ESP'],'route','球队征程','选择一支球队，逐场回看它的进球与失球。'],
                ['lab',[],'chart','数据实验室','复算冠军进球与场馆承办场次。']
            ] as [$route,$args,$icon,$name,$summary]): ?>
            <a class="index-entry" href="<?= h(url($route,$args)) ?>">
                <span class="index-icon"><?= sport_icon($icon,24) ?></span>
                <h3><?= h($name) ?></h3><p><?= h($summary) ?></p>
                <span class="index-arrow"><?= sport_icon('diagonal',19) ?></span>
            </a>
            <?php endforeach ?>
        </div>
    </section>
    <section class="annual-numbers" aria-label="世界杯规模">
        <?php foreach ($statsIndex as $key=>[$label,$longLabel]): ?>
        <div aria-label="<?= h($longLabel.' '.$stats[$key]) ?>"><b><?= h($stats[$key]) ?></b><span><?= h($label) ?></span></div>
        <?php endforeach ?>
    </section>
    <div class="overview-grid annual-recap">
        <section><div class="section-head"><?php section_title('SELECTED RESULTS','焦点赛果'); ?><a class="text-link" href="<?= h(url('matches')) ?>">完整赛程 <?= sport_icon('diagonal',14) ?></a></div>
            <?php render_match_list($matches); ?>
        </section>
        <?php render_chart($chart); ?>
    </div>
    <section class="annual-notes">
        <div class="section-head"><?php section_title('FIELD NOTES','看台手记'); ?><a class="text-link" href="<?= h(url('news')) ?>">全部手记 <?= sport_icon('diagonal',14) ?></a></div>
        <div class="notes-list">
        <?php foreach (array_slice($articles,0,3) as $item): ?>
            <a class="note-entry" href="<?= h(url('news',['id'=>$item['id']])) ?>"><div class="article-meta"><span><?= h($item['category']) ?></span><time><?= h(substr($item['published_at'],0,10)) ?></time></div><h3><?= h($item['title']) ?></h3><p><?= h($item['summary']) ?></p><span class="ink-link">阅读全文 <?= sport_icon('arrow',14) ?></span></a>
        <?php endforeach ?>
        <?php if (!$articles): ?><p class="empty">编辑团队正在准备第一篇手记。</p><?php endif ?>
        </div>
    </section>
</div>
