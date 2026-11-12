<?php
/**
 * 北美看台 · 视图组件
 * 统一页面标题、图标、比赛行与统计图的无障碍输出。
 */
function sport_icon(string $name, int $size = 18): string
{
    $paths = [
        'chevron'=>'<path d="m5 8 7 7 7-7"/>',
        'bracket'=>'<path d="M3 3h5v4h4v5h5M3 11h5V7M3 16h5v4h4v-8M3 23h5v-3"/><circle cx="19" cy="12" r="2"/>',
        'route'=>'<circle cx="5" cy="18" r="2"/><circle cx="18" cy="5" r="2"/><path d="M5 16v-4a4 4 0 0 1 4-4h5m2-2-2 2 2 2"/>',
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'diagonal' => '<path d="M5 19 18 6M7 6h11v11"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'pin' => '<path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'search' => '<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',
        'file' => '<path d="M5 2h9l5 5v15H5zM14 2v6h5M8 13h8m-8 4h6"/>',
        'chart' => '<path d="M3 3v18h18M7 16v-4m5 4V8m5 8V5"/>',
        'people' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-3a7 7 0 0 1 14 0v3m0-16a4 4 0 0 1 0 8m2 2q4 1 4 6"/>',
        'message' => '<path d="M3 4h18v13H9l-6 4z"/><path d="M7 9h10m-10 4h7"/>',
        'ball' => '<circle cx="12" cy="12" r="9"/><path d="m12 7 5 4-2 5H9l-2-5zM12 7V3m5 8 4-1m-6 6 3 3m-9-3-3 3m1-8-4-1"/>',
    ];
    return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name] ?? '').'</svg>';
}

function brand_mark(): string
{
    return '<svg class="brand-mark" viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M24 2 41 8v18c0 8-8 15-17 20C15 41 7 34 7 26V8Z" stroke="currentColor" stroke-width="1.6"/><path d="M24 5.5 38 10v16c0 6.3-6.2 12.5-14 17-7.8-4.5-14-10.7-14-17V10Z" stroke="currentColor" stroke-opacity=".6" stroke-width=".7"/><path d="M15 31V15h3.8l10 13V15h3v18h-4L18 20v11Z" fill="currentColor"/><path d="M18 36h12M19 11h10" stroke="currentColor"/></svg>';
}

function section_title(string $english, string $title): void
{
    echo '<div class="title-block"><div class="eyebrow">'.h($english).'</div><h2>'.h($title).'</h2></div>';
}

function page_title(string $english, string $title, string $description): void
{
    echo '<header class="page-title"><div class="eyebrow">'.h($english).'</div><h1>'.h($title).'</h1><p>'.h($description).'</p></header>';
}

function render_match_list(array $rows): void
{
    if (!$rows) {
        echo '<p class="empty">没有符合条件的比赛。请调整筛选条件。</p>';
        return;
    }
    echo '<div class="match-list">';
    foreach ($rows as $row) {
        $date = substr($row['match_date'], 5);
        $localTime = isset($row['kickoff']) ? substr($row['kickoff'],0,5).' 当地' : '当地日期';
        $group = empty($row['group_name']) ? '' : ' · '.$row['group_name'].'组';
        echo '<article class="match-row"><div class="match-date"><strong>'.h(str_replace('-', '.', $date)).'</strong><span>'.h($localTime).'</span></div>';
        echo '<div class="match-body"><div class="match-meta"><span>'.h($row['stage'].$group).'</span><span>场次 '.h(str_pad((string)$row['number'], 3, '0', STR_PAD_LEFT)).'</span></div>';
        $score = isset($row['home_score'], $row['away_score']) ? $row['home_score'].' : '.$row['away_score'] : 'VS';
        echo '<h3><a class="match-team-link" data-squad-team="'.h($row['home_code']).'" href="'.h(url('squad',['team'=>$row['home_code']])).'" aria-label="查看'.h($row['home']).'球队资料与阵容">'.h($row['home']).'</a><small>'.h($score).'</small><a class="match-team-link" data-squad-team="'.h($row['away_code']).'" href="'.h(url('squad',['team'=>$row['away_code']])).'" aria-label="查看'.h($row['away']).'球队资料与阵容">'.h($row['away']).'</a></h3>';
        if (isset($row['home_penalties'], $row['away_penalties'])) {
            echo '<div class="penalties">点球 '.h($row['home_penalties']).' : '.h($row['away_penalties']).'</div>';
        }
        echo '<div class="location">'.sport_icon('pin', 14).h($row['city']).' · '.h($row['venue']).'</div></div></article>';
    }
    echo '</div>';
}

function render_chart(array $chart, bool $isSchedule = false): void
{
    $unit = $isSchedule ? '场' : '座';
    $total = array_sum(array_column($chart, 'count'));
    $max = $chart ? max(array_column($chart, 'count')) : 0;
    ?>
    <section class="chart-card" data-chart data-unit="<?= $unit ?>">
        <div class="chart-head"><div><div class="eyebrow"><?= $isSchedule ? 'MATCH DISTRIBUTION' : 'VENUE DISTRIBUTION' ?></div><h2><?= $isSchedule ? '比赛举办地分布' : '主办国场馆分布' ?></h2></div><?= sport_icon('chart', 26) ?></div>
        <div class="chart-controls" role="group" aria-label="图表显示方式"><button type="button" aria-pressed="true" data-mode="count"><?= $isSchedule ? '比赛数' : '场馆数' ?></button><button type="button" aria-pressed="false" data-mode="share">占比</button></div>
        <div class="bars" aria-live="polite">
        <?php foreach ($chart as $row): $count = (int)$row['count']; $share = $total ? round(100 * $count / $total, 1) : 0; $width = $max ? 100 * $count / $max : 0; ?>
            <div class="bar-row" data-count="<?= h($count) ?>" data-share="<?= h($share) ?>" data-width="<?= h(round($width, 1)) ?>"><div class="bar-label"><span><?= h($row['name']) ?></span><b><?= h($count) ?> <?= $unit ?></b></div><div class="bar-track"><i style="width:<?= h(round($width, 1)) ?>%"></i></div></div>
        <?php endforeach ?>
        <?php if (!$chart): ?><p>当前条件下没有数据。</p><?php endif ?>
        </div>
        <div class="chart-foot"><span class="dot"></span>统计范围内共 <?= h($total) ?> <?= $isSchedule ? '场比赛' : '座场馆' ?></div>
    </section>
    <?php
}
