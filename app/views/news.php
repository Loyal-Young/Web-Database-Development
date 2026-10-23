<?php
/**
 * 北美看台 · 看台手记
 * 展示已发布文章列表及正文。
 */
?>
<?php if ($article): ?>
<article class="article-detail"><a class="text-link" href="<?= h(url('news')) ?>">← 返回看台手记</a><div class="article-meta"><span><?= h($article['category']) ?></span><time><?= h(substr($article['published_at'],0,10)) ?></time></div><h1><?= h($article['title']) ?></h1><p class="article-lead"><?= h($article['summary']) ?></p><div class="article-body preserve"><?= h($article['body']) ?></div></article>
<?php else: ?>
<?php page_title('FROM THE STAND','看台手记','阅读编辑团队发布的赛事观察、数据札记与项目动态。'); ?>
<div class="article-list"><?php foreach ($articles as $item): ?><a class="article-row" href="<?= h(url('news',['id'=>$item['id']])) ?>"><div><div class="article-meta"><span><?= h($item['category']) ?></span><time><?= h(substr($item['published_at'],0,10)) ?></time></div><h2><?= h($item['title']) ?></h2><p><?= h($item['summary']) ?></p></div><?= sport_icon('diagonal',21) ?></a><?php endforeach ?>
<?php if (!$articles): ?><p class="empty">编辑团队正在准备第一篇手记。</p><?php endif ?></div>
<?php endif ?>
