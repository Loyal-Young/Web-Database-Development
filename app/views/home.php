<?php
/**
 * 北美看台 · home.php
 * 所属模块：赛事首页。
 * MVC 层级：View（视图）。
 * 实际职责：组合赛事轮播、统计概览、球队地球交互区域及社区内容入口。
 */
require __DIR__ . '/home-replay.php';

$stats = $overview['stats'] ?? [];
$continentCounts = ['all' => count($globeTeams), 'europe' => 0, 'americas' => 0, 'asia_oceania' => 0, 'africa' => 0, 'hosts' => 0];
foreach ($globeTeams as $gt) {
    $continentCounts[$gt['continent']] = ($continentCounts[$gt['continent']] ?? 0) + 1;
    if (!empty($gt['is_host'])) {
        $continentCounts['hosts']++;
    }
}
?>

<section class="festival-ticker" aria-label="赛事总览数据">
    <div class="festival-ticker-inner">
        <div class="ticker-cell">
            <span class="ticker-accent is-green" aria-hidden="true"></span>
            <div class="ticker-num"><?= (int)($stats['teams'] ?? 48) ?><span>支</span></div>
            <div class="ticker-meta">
                <strong>五大足联代表队</strong>
                <small>12 个小组全覆盖</small>
            </div>
        </div>
        <div class="ticker-cell">
            <span class="ticker-accent is-blue" aria-hidden="true"></span>
            <div class="ticker-num"><?= (int)($stats['total_matches'] ?? 104) ?><span>场</span></div>
            <div class="ticker-meta">
                <strong>完整赛事档案</strong>
                <small>小组赛至决赛全录</small>
            </div>
        </div>
        <div class="ticker-cell">
            <span class="ticker-accent is-red" aria-hidden="true"></span>
            <div class="ticker-num"><?= (int)($stats['venues'] ?? 16) ?><span>座</span></div>
            <div class="ticker-meta">
                <strong>美加墨 <?= (int)($stats['countries'] ?? 3) ?> 国球场</strong>
                <small>跨三国联合承办</small>
            </div>
        </div>
        <div class="ticker-cell">
            <span class="ticker-accent is-navy" aria-hidden="true"></span>
            <div class="ticker-num"><?= (int)($stats['goals'] ?? 0) ?><span>球</span></div>
            <div class="ticker-meta">
                <strong>常规时段总进球</strong>
                <small>104 场完整统计</small>
            </div>
        </div>
    </div>
</section>

<section class="globe-band" id="world-atlas" aria-labelledby="globe-section-heading">
    <div class="globe-shell">
        <div class="globe-header">
            <div>
                <span class="globe-kicker">交互世界版图 · 48 强分布</span>
                <h2 class="globe-title" id="globe-section-heading">拖拽地球旋转大洲，悬停高亮国家直接进入档案</h2>
                <p class="globe-subtitle">薄荷绿标注的 48 个参赛国家与地区支持实时轮廓识别；点击国家边界或右侧卡片直达赛果与 26 人大名单。</p>
            </div>
            <div class="globe-legend" aria-label="地图图例">
                <span class="legend-item"><span class="legend-swatch is-team"></span><span>参赛国家</span></span>
                <span class="legend-item"><span class="legend-swatch is-hover"></span><span>当前悬停</span></span>
                <span class="legend-item"><span class="legend-swatch is-other"></span><span>未参赛国家</span></span>
            </div>
        </div>

        <div class="globe-grid">
            <div class="globe-stage">
                <canvas id="world-globe-canvas" class="globe-canvas" aria-label="2026 世界杯参赛国家交互地球仪"></canvas>
                <div class="globe-stage-hint">
                    <span>拖拽旋转全球国家轮廓 · 点击高亮国家跳转球队档案</span>
                </div>
                <div id="globe-tooltip" class="globe-tooltip" role="status" hidden>
                    <div class="globe-tip-top">
                        <div>
                            <span class="globe-tip-name" data-tip-name></span>
                            <span class="globe-tip-code" data-tip-code></span>
                        </div>
                        <span class="globe-tip-badge" data-tip-badge></span>
                    </div>
                    <div class="globe-tip-stats" data-tip-stats></div>
                    <div class="globe-tip-cta">点击进入球队档案 →</div>
                </div>
            </div>

            <aside class="globe-panel" aria-label="大洲筛选与球队直达">
                <div class="globe-tabs" role="tablist" aria-label="按大洲浏览参赛队">
                    <button class="globe-tab is-active" type="button" data-globe-filter="all">全部 <?= $continentCounts['all'] ?></button>
                    <button class="globe-tab" type="button" data-globe-filter="europe">欧洲 <?= $continentCounts['europe'] ?></button>
                    <button class="globe-tab" type="button" data-globe-filter="americas">美洲 <?= $continentCounts['americas'] ?></button>
                    <button class="globe-tab" type="button" data-globe-filter="asia_oceania">亚大 <?= $continentCounts['asia_oceania'] ?></button>
                    <button class="globe-tab" type="button" data-globe-filter="africa">非洲 <?= $continentCounts['africa'] ?></button>
                    <button class="globe-tab" type="button" data-globe-filter="hosts">主办三国 <?= $continentCounts['hosts'] ?></button>
                </div>

                <div class="globe-search-box">
                    <input id="globe-team-search" type="search" placeholder="输入球队中文名或三位代码（如 西班牙 / ESP）">
                </div>

                <div class="globe-team-grid">
                    <?php foreach ($globeTeams as $gt): ?>
                        <?php $isPodium = in_array($gt['finish'], ['冠军', '亚军', '季军', '第四名'], true); ?>
                        <a class="globe-team-chip" data-globe-team="<?= h($gt['code']) ?>" href="<?= h(url('journey', ['team' => $gt['code']])) ?>">
                            <span class="chip-main">
                                <span class="chip-name"><?= h($gt['name']) ?> · <?= h($gt['code']) ?></span>
                                <span class="chip-sub"><?= h($gt['group_name'] ? $gt['group_name'] . '组' : '') ?> · <?= (int)$gt['wins'] ?>胜<?= (int)$gt['draws'] ?>平<?= (int)$gt['losses'] ?>负</span>
                            </span>
                            <span class="chip-finish<?= $isPodium ? ' is-podium' : '' ?>"><?= h($gt['finish']) ?></span>
                        </a>
                    <?php endforeach ?>
                </div>
            </aside>
        </div>
    </div>
</section>

<section class="home-community-band" aria-label="看台手记与球迷留言精选">
    <div class="home-community-inner">
        <div>
            <div class="section-head">
                <h2><span class="section-tag">观点与长评</span>看台手记</h2>
                <a class="section-more" href="<?= h(url('news')) ?>">阅读全部手记 →</a>
            </div>
            <div class="article-grid" style="grid-template-columns:1fr;">
                <?php foreach (array_slice($articles, 0, 3) as $a): ?>
                    <a class="article-card" href="<?= h(url('news', ['id' => $a['id']])) ?>">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <span class="badge badge-green"><?= h($a['category']) ?></span>
                            <span style="font-size:12px;color:var(--muted);"><?= h(substr((string)($a['published_at'] ?? ''), 0, 16)) ?></span>
                        </div>
                        <h3><?= h($a['title']) ?></h3>
                        <p><?= h($a['summary']) ?></p>
                    </a>
                <?php endforeach ?>
            </div>
        </div>

        <div>
            <div class="section-head">
                <h2><span class="section-tag">看台回响</span>球迷留言</h2>
                <a class="section-more" href="<?= h(url('guestbook')) ?>">前往留言墙 →</a>
            </div>
            <div class="message-list">
                <?php if (!$messages): ?>
                    <div class="card-soft"><p style="margin:0;color:var(--muted);">暂无公开留言，欢迎去留言墙写下你的观赛记忆。</p></div>
                <?php else: ?>
                    <?php foreach (array_slice($messages, 0, 3) as $msg): ?>
                        <article class="message-card">
                            <div class="message-meta">
                                <span class="message-author"><?= h($msg['nickname']) ?></span>
                                <span class="message-time"><?= h(substr((string)$msg['created_at'], 0, 16)) ?></span>
                            </div>
                            <p class="message-body"><?= h($msg['body']) ?></p>
                        </article>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
            <div style="margin-top:14px;">
                <a class="btn btn-secondary" href="<?= h(url('guestbook')) ?>" style="width:100%;">发布一条观赛留言</a>
            </div>
        </div>
    </div>
</section>

<script type="application/json" id="globe-teams-data"><?= json_encode($globeTeams, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
