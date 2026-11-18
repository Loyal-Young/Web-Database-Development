<?php
/**
 * 北美看台 · 公共布局
 * 根据当前路由输出导航、高亮与状态提示，载入对应业务视图。
 */
require_once __DIR__.'/components.php';
$nav = ['home'=>'首页','matches'=>'赛程档案','journey'=>'球队征程','bracket'=>'淘汰赛图谱','news'=>'看台手记'];
$additional = ['lab'=>'数据实验室', 'team'=>'关于团队', 'guestbook'=>'球迷留言', 'downloads'=>'作业下载'];
$siteName = $team['name'] ?? '北美看台';
$pageName = $nav[$page] ?? $additional[$page] ?? ($page === 'admin' ? '管理中心' : ($page === 'squad' ? '球队档案' : '访问提示'));
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#191816">
    <title><?= h($pageName) ?> · <?= h($siteName) ?> | 2026 世界杯</title>
    <link rel="icon" href="assets/mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/site.css">
    <link rel="stylesheet" href="assets/annual.css">
    <link rel="stylesheet" href="assets/squad.css">
    <script defer src="assets/squad.js"></script>
    <?php if ($page === 'home'): ?>
    <link rel="stylesheet" href="assets/home-replay.css">
    <script defer src="assets/home-replay.js"></script>
    <script defer src="assets/atlas-renderer.js"></script>
    <script defer src="assets/atlas-motion.js"></script>
    <?php endif ?>
    <?php if (in_array($page,['journey','bracket'],true)): ?>
    <link rel="stylesheet" href="assets/<?= h($page) ?>.css">
    <script defer src="assets/<?= h($page) ?>.js"></script>
    <?php endif ?>
    <?php if ($page === 'lab'): ?><link rel="stylesheet" href="assets/lab.css"><?php endif ?>
    <script defer src="assets/site.js"></script>
</head>
<body class="edition-annual page-<?= h($page) ?>">
<a class="skip" href="#main">跳至正文</a>
<header class="site-header">
    <div class="head-inner wrap">
        <a class="brand" href="<?= h(url('home')) ?>"><?= brand_mark() ?><span><b><?= h($siteName) ?></b><small>NORTH STAND</small></span></a>
        <nav class="nav" id="navigation" aria-label="主导航">
            <?php foreach ($nav as $key=>$label): ?><a <?= $page === $key ? 'aria-current="page"' : '' ?> href="<?= h(url($key)) ?>"><?= h($label) ?></a><?php endforeach ?>
            <details class="nav-more" <?= isset($additional[$page]) ? 'data-current' : '' ?>>
                <summary>更多<?= sport_icon('chevron',12) ?></summary>
                <div class="nav-popover"><?php foreach ($additional as $key=>$label): ?><a <?= $page === $key ? 'aria-current="page"' : '' ?> href="<?= h(url($key)) ?>"><?= h($label) ?></a><?php endforeach ?></div>
            </details>
        </nav>
        <div class="head-actions"><a class="manage-link" href="<?= h(url('admin')) ?>"><?= sport_icon('grid', 14) ?><span>管理中心</span></a><button class="menu-toggle" type="button" aria-label="主导航菜单" aria-controls="navigation" aria-expanded="false"><?= sport_icon('menu') ?></button></div>
    </div>
</header>
<main id="main" class="<?= $page === 'home' ? 'annual-main' : 'wrap' ?>">
<?php if ($flash ?? ''): ?><div class="notice" role="status"><?= h($flash) ?><button type="button" class="notice-close" data-dismiss-notice aria-label="关闭提示">×</button></div><?php endif ?>
<?php if ($formErrors): ?><div class="notice notice-error" role="alert" tabindex="-1" data-form-error><strong>尚未提交成功</strong><?php foreach ($formErrors as $message): ?><p><?= h($message) ?></p><?php endforeach ?><small>已保留填写内容，请检查后重新提交。</small></div><?php endif ?>
<?php require $viewPath; ?>
<?php if ($oldInput): ?><script type="application/json" id="form-recovery"><?= json_encode($oldInput, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script><?php endif ?>
</main>
<footer><div class="wrap foot-inner"><a class="brand foot-brand" href="<?= h(url('home')) ?>"><?= brand_mark() ?><span><b><?= h($siteName) ?></b><small>NORTH STAND</small></span></a><p>2026 世界杯年鉴<span>互联网数据库开发 · 团队课程设计</span></p><nav class="foot-nav" aria-label="团队服务"><a href="<?= h(url('team')) ?>">团队介绍</a><a href="<?= h(url('guestbook')) ?>">球迷留言</a><a href="<?= h(url('downloads')) ?>">作业下载 <?= sport_icon('diagonal',14) ?></a></nav></div></footer>
<dialog class="squad-dialog" id="squad-dialog" aria-labelledby="squad-dialog-title">
    <div class="squad-dialog-toolbar"><p id="squad-dialog-title">球队档案</p><button class="squad-close" data-squad-close type="button" aria-label="关闭球队档案"><svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="m4 4 12 12M16 4 4 16"/></svg></button></div>
    <div class="squad-dialog-content" data-squad-content></div>
</dialog>
<dialog class="player-photo-dialog" id="player-photo-dialog" aria-labelledby="player-photo-title">
    <div class="player-photo-toolbar"><span>PLAYER PORTRAIT</span><button class="squad-close" data-player-photo-close type="button" aria-label="关闭球员照片"><svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="m4 4 12 12M16 4 4 16"/></svg></button></div>
    <figure class="player-photo-figure">
        <div class="player-photo-stage" data-player-photo-stage><img data-player-photo-full alt="" hidden><p data-player-photo-status role="status">正在载入照片…</p></div>
        <figcaption class="player-photo-details"><p data-player-photo-meta></p><h2 id="player-photo-title">球员照片</h2><p class="player-photo-caption" data-player-photo-caption hidden></p><div class="player-photo-source"><span data-player-photo-credit></span><a data-player-photo-source target="_blank" rel="noopener noreferrer" hidden>查看照片来源 ↗</a></div></figcaption>
    </figure>
</dialog>
</body>
</html>
