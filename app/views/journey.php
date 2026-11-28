<?php
/**
 * NKU观球台 · journey.php
 * 所属模块：球队档案。
 * MVC 层级：View（视图）。
 * 实际职责：展示球队成绩、累计进失球走势、阵容照片与逐场比赛，并提供切队和筛选控件。
 */
$games = $campaign['games'] ?? [];
$rec = $campaign['record'] ?? ['wins' => 0, 'draws' => 0, 'losses' => 0, 'gf' => 0, 'ga' => 0];
$finish = (string)($campaign['finish'] ?? '小组赛');
$players = $squad['players'] ?? [];

$playedCount = count($games);
$gd = (int)$rec['gf'] - (int)$rec['ga'];
$gdText = ($gd > 0 ? '+' : '') . $gd;

$posLabels = ['GK' => '门将', 'DF' => '后卫', 'MF' => '中场', 'FW' => '前锋'];
$posCounts = ['ALL' => count($players), 'GK' => 0, 'DF' => 0, 'MF' => 0, 'FW' => 0];
foreach ($players as $p) {
    $posKey = strtoupper((string)($p['position'] ?? ''));
    if (isset($posCounts[$posKey])) {
        $posCounts[$posKey]++;
    }
}

$maxGoal = 4;
foreach ($games as $g) {
    $maxGoal = max($maxGoal, (int)$g['running_gf'], (int)$g['running_ga']);
}
$maxGoal = (int)(ceil($maxGoal / 2) * 2);
$midGoal = (int)round($maxGoal / 2);

$svgW = 480;
$svgH = 122;
$padL = 28;
$padR = 14;
$padT = 14;
$padB = 22;
$plotW = $svgW - $padL - $padR;
$plotH = $svgH - $padT - $padB;

$gfPoints = [];
$gaPoints = [];
$plotNodes = [];
$nGames = count($games);
foreach ($games as $i => $g) {
    $x = $nGames <= 1
        ? $padL + $plotW / 2
        : $padL + ($plotW * $i / ($nGames - 1));
    $yGf = $padT + $plotH * (1 - ((int)$g['running_gf'] / max(1, $maxGoal)));
    $yGa = $padT + $plotH * (1 - ((int)$g['running_ga'] / max(1, $maxGoal)));
    $gfPoints[] = round($x, 1) . ',' . round($yGf, 1);
    $gaPoints[] = round($x, 1) . ',' . round($yGa, 1);
    $plotNodes[] = [
        'x' => round($x, 1),
        'yGf' => round($yGf, 1),
        'yGa' => round($yGa, 1),
        'short' => (string)($i + 1),
        'label' => '第 ' . ($i + 1) . ' 场 vs ' . $g['opponent'] . ' · 累计进 ' . (int)$g['running_gf'] . ' / 失 ' . (int)$g['running_ga'],
    ];
}
$areaPoints = $gfPoints
    ? $plotNodes[0]['x'] . ',' . ($padT + $plotH) . ' ' . implode(' ', $gfPoints) . ' ' . $plotNodes[$nGames - 1]['x'] . ',' . ($padT + $plotH)
    : '';
$defaultTip = $plotNodes ? $plotNodes[$nGames - 1]['label'] : '暂无比赛统计';
?>

<section class="hub-band" aria-label="球队档案总览">
    <div class="hub-band-stripes" aria-hidden="true"></div>
    <div class="hub-band-inner">
        <div class="hub-band-left">
            <h1 class="hub-team-name"><?= h($selected['name'] ?? '') ?></h1>
            <p class="hub-team-meta">
                <?= h($selected['code'] ?? '') ?><?= !empty($selected['group_name']) ? ' · ' . h($selected['group_name']) . ' 组' : '' ?> · 2026 <?= h($finish) ?><?= !empty($squad['coach']) ? ' · 主教练 ' . h($squad['coach']) : '' ?>
            </p>
            <div class="hub-inline-stats" aria-label="本届比赛汇总数据">
                <span><?= $playedCount ?> 场</span>
                <i class="hub-sep" aria-hidden="true"></i>
                <span><?= (int)$rec['wins'] ?> 胜 <?= (int)$rec['draws'] ?> 平 <?= (int)$rec['losses'] ?> 负</span>
                <i class="hub-sep" aria-hidden="true"></i>
                <span>进 <?= (int)$rec['gf'] ?> / 失 <?= (int)$rec['ga'] ?></span>
                <i class="hub-sep" aria-hidden="true"></i>
                <span>净胜球 <?= h($gdText) ?></span>
            </div>
        </div>

        <div class="hub-band-right">
            <div class="hub-switcher-row">
                <div class="team-switcher" data-team-switcher>
                    <button
                        id="team-switcher-btn"
                        class="switcher-trigger"
                        type="button"
                        aria-expanded="false"
                        aria-controls="team-switcher-panel"
                    >
                        <span>切换球队：<?= h($selected['name'] ?? '') ?> / <?= h($selected['code'] ?? '') ?></span>
                        <span aria-hidden="true">▾</span>
                    </button>
                    <div id="team-switcher-panel" class="switcher-panel" hidden>
                        <div class="switcher-search-wrap">
                            <input
                                id="team-switcher-search"
                                class="switcher-search-input"
                                type="search"
                                placeholder="搜索国家队、简称或小组…"
                                aria-label="搜索参赛球队"
                            >
                        </div>
                        <div class="switcher-list" role="listbox" aria-label="48支参赛队列表">
                            <?php foreach ($teams as $t): ?>
                                <?php $isCurrent = $selected && $t['code'] === $selected['code']; ?>
                                <a
                                    class="switcher-item<?= $isCurrent ? ' is-selected' : '' ?>"
                                    href="<?= h(url('journey', ['team' => $t['code']])) ?>"
                                    data-switcher-item
                                    data-search-text="<?= h($t['name'] . ' ' . $t['code'] . ' ' . $t['group_name'] . '组') ?>"
                                >
                                    <span><?= h($t['name']) ?></span>
                                    <span class="switcher-item-meta"><?= h($t['code']) ?><?= $t['group_name'] ? ' · ' . h($t['group_name']) . '组' : '' ?></span>
                                </a>
                            <?php endforeach ?>
                            <p class="switcher-empty" data-switcher-empty hidden>没有匹配的参赛球队</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hub-curve-box" aria-label="累计进失球曲线图">
                <div class="hub-curve-head">
                    <span>累计进失球曲线图</span>
                    <span class="hub-curve-pill" data-curve-tip><?= h($defaultTip) ?></span>
                </div>
                <?php if ($plotNodes): ?>
                    <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" style="display:block;width:100%;height:auto;" role="img" aria-label="累积进球与失球折线图">
                        <defs>
                            <linearGradient id="hubEmeraldFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#34D399" stop-opacity="0.45"/>
                                <stop offset="100%" stop-color="#34D399" stop-opacity="0.02"/>
                            </linearGradient>
                        </defs>
                        <?php foreach ([0, $midGoal, $maxGoal] as $val): ?>
                            <?php $gy = round($padT + $plotH * (1 - ($val / max(1, $maxGoal))), 1); ?>
                            <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>" stroke="rgba(255,255,255,0.16)" stroke-width="1"/>
                            <text x="<?= $padL - 7 ?>" y="<?= $gy + 3.5 ?>" text-anchor="end" font-size="10.5" fill="rgba(255,255,255,0.7)"><?= $val ?></text>
                        <?php endforeach ?>

                        <?php if ($nGames > 1 && $areaPoints !== ''): ?>
                            <polygon points="<?= $areaPoints ?>" fill="url(#hubEmeraldFill)"/>
                            <polyline points="<?= implode(' ', $gaPoints) ?>" fill="none" stroke="rgba(255,255,255,0.72)" stroke-width="1.6" stroke-dasharray="4 4" stroke-linecap="round"/>
                            <polyline points="<?= implode(' ', $gfPoints) ?>" fill="none" stroke="#34D399" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <?php endif ?>

                        <?php foreach ($plotNodes as $pn): ?>
                            <text x="<?= $pn['x'] ?>" y="<?= $svgH - 5 ?>" text-anchor="middle" font-size="10.5" fill="rgba(255,255,255,0.72)"><?= h($pn['short']) ?></text>
                            <circle cx="<?= $pn['x'] ?>" cy="<?= $pn['yGa'] ?>" r="3" fill="#FFFFFF" data-curve-node data-curve-label="<?= h($pn['label']) ?>"/>
                            <circle cx="<?= $pn['x'] ?>" cy="<?= $pn['yGf'] ?>" r="4.5" fill="#34D399" stroke="#FFFFFF" stroke-width="1.5" data-curve-node data-curve-label="<?= h($pn['label']) ?>" tabindex="0"/>
                        <?php endforeach ?>
                    </svg>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>

<div class="hub-body">
    <section class="hub-roster-section" aria-label="球队官方阵容">
        <div class="hub-sec-head">
            <h2><?= count($players) ?> 人官方阵容</h2>
            <input id="roster-search-input" class="hub-search-input" type="search" placeholder="搜索姓名、号码或俱乐部" aria-label="搜索球队阵容">
        </div>

        <div class="roster-tabs" role="tablist" aria-label="按场上位置筛选球员">
            <button class="roster-tab is-active" type="button" data-roster-pos="ALL">全部 <?= $posCounts['ALL'] ?></button>
            <button class="roster-tab" type="button" data-roster-pos="GK">门将 <?= $posCounts['GK'] ?></button>
            <button class="roster-tab" type="button" data-roster-pos="DF">后卫 <?= $posCounts['DF'] ?></button>
            <button class="roster-tab" type="button" data-roster-pos="MF">中场 <?= $posCounts['MF'] ?></button>
            <button class="roster-tab" type="button" data-roster-pos="FW">前锋 <?= $posCounts['FW'] ?></button>
        </div>

        <div class="squad-grid">
            <?php foreach ($players as $p): ?>
                <?php
                $posCode = strtoupper((string)($p['position'] ?? ''));
                $posCn = $posLabels[$posCode] ?? $posCode;
                $num = (int)($p['number'] ?? 0);
                $numStr = str_pad((string)$num, 2, '0', STR_PAD_LEFT);
                $photo = (string)($p['photo'] ?? '');
                ?>
                <button
                    class="player-card"
                    type="button"
                    data-player-card
                    data-pos="<?= h($posCode) ?>"
                    data-pos-label="<?= h($posCn . ' ' . $posCode) ?>"
                    data-number="<?= $num ?>"
                    data-name="<?= h($p['name'] ?? '') ?>"
                    data-club="<?= h($p['club'] ?? '') ?>"
                    data-photo="<?= h($photo) ?>"
                    data-search="<?= h(($p['name'] ?? '') . ' ' . ($p['club'] ?? '') . ' ' . $num . ' ' . $numStr) ?>"
                >
                    <div class="player-portrait">
                        <?php if ($photo !== ''): ?>
                            <img src="<?= h($photo) ?>" alt="<?= h($p['name'] ?? '') ?>" loading="lazy">
                        <?php else: ?>
                            <span class="player-fallback-num"><?= h($numStr) ?></span>
                        <?php endif ?>
                    </div>
                    <div class="player-info">
                        <div class="player-line-main">
                            <span class="player-num"><?= h($numStr) ?></span>
                            <span class="player-name"><?= h($p['name'] ?? '') ?></span>
                        </div>
                        <div class="player-line-sub"><?= h($posCn) ?><?= !empty($p['club']) ? ' · ' . h($p['club']) : '' ?></div>
                    </div>
                </button>
            <?php endforeach ?>
        </div>
        <p class="roster-empty" data-roster-empty hidden>当前位置或关键词下没有匹配的球员。</p>
    </section>

    <aside class="hub-matches-section" aria-label="本届逐场赛果">
        <div class="hub-sec-head is-tight">
            <h2>本届逐场赛果</h2>
        </div>

        <div class="match-stage-tabs" role="tablist" aria-label="按赛程阶段筛选">
            <button class="stage-tab is-active" type="button" data-stage-filter="all">全部</button>
            <button class="stage-tab" type="button" data-stage-filter="group">小组赛</button>
            <button class="stage-tab" type="button" data-stage-filter="knockout">淘汰赛</button>
        </div>

        <?php if (!$games): ?>
            <p style="margin:12px 0 0;color:var(--muted);">暂无已收录场次。</p>
        <?php else: ?>
            <div class="hub-match-list">
                <?php foreach ($games as $g): ?>
                    <?php
                    $isGroup = (int)($g['stage_id'] ?? 1) === 1;
                    $resClass = $g['result'] === '胜' ? 'is-win' : ($g['result'] === '平' ? 'is-draw' : 'is-loss');
                    $shortDate = str_replace('-', '.', substr((string)$g['match_date'], 5));
                    $pen = ($g['pens_for'] !== null && $g['pens_against'] !== null)
                        ? '点' . (int)$g['pens_for'] . '-' . (int)$g['pens_against']
                        : '';
                    ?>
                    <div class="hub-match-row" data-match-row data-stage-group="<?= $isGroup ? 'group' : 'knockout' ?>">
                        <div class="hm-left">
                            <span class="hm-date"><?= h($shortDate) ?></span>
                            <span class="hm-dot">·</span>
                            <span class="hm-stage"><?= h($g['stage']) ?></span>
                            <span class="hm-dot">·</span>
                            <a class="hm-opp" href="<?= h(url('journey', ['team' => $g['opponent_code']])) ?>"><?= h($g['opponent']) ?></a>
                        </div>
                        <div class="hm-right">
                            <?php if ($pen !== ''): ?>
                                <span class="hm-pen"><?= h($pen) ?></span>
                            <?php endif ?>
                            <span class="hm-score"><?= (int)$g['gf'] ?> : <?= (int)$g['ga'] ?></span>
                            <span class="hm-badge <?= $resClass ?>"><?= h($g['result']) ?></span>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </aside>
</div>
