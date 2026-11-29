<?php
/**
 * NKU观球台 · layout.php
 * 所属模块：公共页面布局。
 * MVC 层级：View（视图布局）。
 * 实际职责：输出页面外壳、导航、状态反馈及输入恢复数据，载入当前业务视图和资源。
 */
require_once __DIR__.'/components.php';
$nav = ['home'=>'首页','bracket'=>'赛程与淘汰赛','journey'=>'球队档案','news'=>'手记与社区'];
$navMatch = [
    'home' => ['home'],
    'bracket' => ['bracket', 'matches'],
    'journey' => ['journey', 'squad'],
    'news' => ['news', 'guestbook'],
];
$pageLabels = [
    'home' => '首页',
    'bracket' => '淘汰赛全景图谱',
    'matches' => '全部 104 场赛程',
    'journey' => '球队档案',
    'squad' => '球队档案',
    'news' => '看台手记',
    'guestbook' => '球迷留言',
    'team' => '关于团队',
    'admin' => '管理中心',
];
$isActive = static function (string $key) use ($page, $navMatch): bool {
    return in_array($page, $navMatch[$key] ?? [$key], true);
};
$siteName = $team['name'] ?? SITE_NAME;
$pageName = $pageLabels[$page] ?? '访问提示';
$iconVer = substr((string)(@md5_file(PROJECT_ROOT . '/public/assets/mark.svg') ?: '2'), 0, 8);
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title><?= h($pageName) ?> · <?= h($siteName) ?> | 2026 世界杯</title>
    <link rel="icon" href="favicon.ico?v=<?= h($iconVer) ?>" sizes="32x32">
    <link rel="icon" href="assets/favicon.png?v=<?= h($iconVer) ?>" type="image/png" sizes="128x128">
    <link rel="icon" href="assets/mark.svg?v=<?= h($iconVer) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="assets/favicon.png?v=<?= h($iconVer) ?>">
    <link rel="stylesheet" href="assets/site.css">
    <link rel="stylesheet" href="assets/annual.css">
    <?php if ($page === 'home'): ?>
    <link rel="stylesheet" href="assets/home-replay.css">
    <link rel="stylesheet" href="assets/globe.css">
    <script defer src="assets/home-replay.js"></script>
    <script defer src="assets/globe.js"></script>
    <?php elseif ($page === 'journey' || $page === 'squad'): ?>
    <link rel="stylesheet" href="assets/journey.css">
    <link rel="stylesheet" href="assets/squad.css">
    <script defer src="assets/journey.js"></script>
    <script defer src="assets/squad.js"></script>
    <?php elseif ($page === 'bracket'): ?>
    <link rel="stylesheet" href="assets/bracket.css">
    <script defer src="assets/bracket.js"></script>
    <?php elseif ($page === 'team'): ?>
    <link rel="stylesheet" href="assets/team.css">
    <script defer src="assets/team.js"></script>
    <?php endif ?>
    <script defer src="assets/site.js"></script>
</head>
<body class="page-<?= h($page) ?>">
<a class="sr-only" href="#main">跳至正文</a>
<header class="site-header">
    <div class="nav-inner">
        <a class="brand" href="<?= h(url('home')) ?>">
            <?= brand_mark() ?>
            <span class="brand-text">
                <span class="brand-title"><?= h($siteName) ?></span>
                <span class="brand-year">2026</span>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="展开或收起导航" aria-controls="navigation" aria-expanded="false" data-nav-toggle>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div class="nav-menu" id="navigation" data-nav-menu>
            <nav class="nav-links" aria-label="主导航">
                <?php foreach ($nav as $key => $label): ?>
                    <a class="nav-link<?= $isActive($key) ? ' is-active' : '' ?>" <?= $isActive($key) ? 'aria-current="page"' : '' ?> href="<?= h(url($key)) ?>"><?= h($label) ?></a>
                <?php endforeach ?>
            </nav>
            <div class="nav-actions">
                <a class="nav-util<?= $page === 'team' ? ' is-active' : '' ?>" href="<?= h(url('team')) ?>">关于团队</a>
                <a class="nav-admin<?= $page === 'admin' ? ' is-active' : '' ?>" href="<?= h(url('admin')) ?>">管理中心</a>
            </div>
        </div>
    </div>
</header>
<main id="main" class="<?= in_array($page, ['home', 'journey'], true) ? 'site-main' : 'site-main page-shell' ?>">
<?php if ($flash ?? ''): ?>
<div class="flash-wrap"><div class="flash-banner" role="status"><span><?= h($flash) ?></span><button type="button" class="dialog-close" data-dismiss-notice aria-label="关闭提示">×</button></div></div>
<?php endif ?>
<?php if ($formErrors): ?>
<div class="flash-wrap"><div class="flash-banner is-error" role="alert" tabindex="-1" data-form-error><div><strong>尚未提交成功：</strong><?= h(implode('；', $formErrors)) ?></div></div></div>
<?php endif ?>
<?php require $viewPath; ?>
<?php if ($oldInput): ?><script type="application/json" id="form-recovery"><?= json_encode($oldInput, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script><?php endif ?>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a class="footer-title" href="<?= h(url('home')) ?>"><?= brand_mark() ?><span><?= h($siteName) ?> · 2026 美加墨世界杯数字档案</span></a>
            <p class="footer-desc">互联网数据库开发课程项目 · 48 支参赛队 · 104 场完整赛果 · 16 座主办球场</p>
        </div>
        <nav class="footer-links" aria-label="快捷导航">
            <a href="<?= h(url('bracket')) ?>">淘汰赛全景</a>
            <a href="<?= h(url('matches')) ?>">全部 104 场</a>
            <a href="<?= h(url('journey', ['team' => 'ESP'])) ?>">球队档案</a>
            <a href="<?= h(url('news')) ?>">看台手记</a>
            <a href="<?= h(url('guestbook')) ?>">球迷留言</a>
            <a href="<?= h(url('team')) ?>">关于团队</a>
            <a href="<?= h(url('team')) ?>#course-archives">作业下载</a>
        </nav>
    </div>
</footer>
<dialog class="player-photo-dialog" id="player-photo-dialog" aria-labelledby="player-photo-title">
    <div class="dialog-head">
        <h2 class="dialog-title" id="player-photo-title">球员定妆照</h2>
        <button class="dialog-close" data-player-photo-close type="button" aria-label="关闭球员照片">×</button>
    </div>
    <div class="photo-dialog-stage" data-player-photo-stage>
        <button class="photo-nav-btn is-prev" type="button" data-player-photo-prev aria-label="上一位球员">‹</button>
        <img data-player-photo-full alt="" hidden>
        <p data-player-photo-status role="status" style="margin:0;color:var(--muted);font-size:13.5px;">正在载入照片…</p>
        <button class="photo-nav-btn is-next" type="button" data-player-photo-next aria-label="下一位球员">›</button>
    </div>
    <div class="photo-dialog-meta">
        <div>
            <p class="photo-dialog-sub" data-player-photo-meta></p>
            <p class="photo-dialog-sub" data-player-photo-caption hidden style="margin-top:2px;"></p>
        </div>
        <span class="photo-dialog-count" data-player-photo-count></span>
    </div>
</dialog>
</body>
</html>
