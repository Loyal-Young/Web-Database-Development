<?php
/**
 * 北美看台 · 公共布局
 * 根据当前路由输出导航、高亮与状态提示，载入对应业务视图。
 */
require_once __DIR__.'/components.php';
$nav = ['home'=>'首页', 'matches'=>'赛程档案', 'news'=>'看台手记', 'team'=>'关于团队', 'guestbook'=>'球迷留言', 'downloads'=>'作业下载'];
$siteName = $team['name'] ?? '北美看台';
$pageName = $nav[$page] ?? ($page === 'admin' ? '管理中心' : '访问提示');
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#104538">
    <title><?= h($pageName) ?> · <?= h($siteName) ?> | 2026 世界杯</title>
    <link rel="icon" href="assets/mark.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/site.css">
    <script defer src="assets/site.js"></script>
</head>
<body>
<a class="skip" href="#main">跳至正文</a>
<header class="site-header">
    <div class="head-inner wrap">
        <a class="brand" href="<?= h(url('home')) ?>"><?= brand_mark() ?><span><b><?= h($siteName) ?></b><small>NORTH STAND</small></span></a>
        <nav class="nav" id="navigation" aria-label="主导航"><?php foreach ($nav as $key=>$label): ?><a <?= $page === $key ? 'aria-current="page"' : '' ?> href="<?= h(url($key)) ?>"><?= h($label) ?></a><?php endforeach ?></nav>
        <div class="head-actions"><a class="manage-link" href="<?= h(url('admin')) ?>"><?= sport_icon('grid', 14) ?><span>管理中心</span></a><button class="menu-toggle" type="button" aria-label="主导航菜单" aria-controls="navigation" aria-expanded="false"><?= sport_icon('menu') ?></button></div>
    </div>
</header>
<main id="main" class="wrap">
<?php if ($flash ?? ''): ?><div class="notice" role="status"><?= h($flash) ?></div><?php endif ?>
<?php require $viewPath; ?>
</main>
<footer><div class="wrap foot-inner"><a class="brand foot-brand" href="<?= h(url('home')) ?>"><?= brand_mark() ?><span><b><?= h($siteName) ?></b><small>NORTH STAND</small></span></a><p>2026 世界杯专题<span>互联网数据库开发 · 团队课程设计</span></p><a class="text-link" href="<?= h(url('downloads')) ?>">下载中心 <?= sport_icon('diagonal',15) ?></a></div></footer>
</body>
</html>
