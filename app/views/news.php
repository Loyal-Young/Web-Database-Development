<?php
/**
 * NKU观球台 · news.php
 * 所属模块：看台手记。
 * MVC 层级：View（视图）。
 * 实际职责：展示已发布文章列表或文章详情，并提供社区页面切换入口。
 */
$subTabs = '<div class="subtab-bar" role="tablist" aria-label="看台社区切换">'
    . '<a class="subtab is-active" href="' . h(url('news')) . '" aria-current="page">看台手记</a>'
    . '<a class="subtab" href="' . h(url('guestbook')) . '">球迷留言</a>'
    . '</div>';

if (!empty($article)):
    echo page_title(
        $article['category'] ?? '看台手记',
        $article['title'] ?? '手记详情',
        $article['summary'] ?? '',
        $subTabs
    );
    ?>
    <article class="article-detail">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="badge badge-green"><?= h($article['category'] ?? '看台手记') ?></span>
                <?php if (!empty($article['author_name'])): ?>
                    <span style="font-size:13px;color:var(--muted);">作者：<?= h($article['author_name']) ?></span>
                <?php endif ?>
                <span style="font-size:13px;color:var(--muted);">更新于 <?= h(substr((string)($article['published_at'] ?? ''), 0, 16)) ?></span>
            </div>
            <a class="btn btn-secondary btn-sm" href="<?= h(url('news')) ?>">← 返回手记列表</a>
        </div>
        <div class="article-detail-body"><?= h($article['body'] ?? '') ?></div>
    </article>
<?php else:
    echo page_title(
        '手记与社区',
        '看台手记与赛事观察',
        '记录从 48 强扩容赛制、北美三地主办城市到冠军路径的深度观察与观赛指南。',
        $subTabs
    );
    ?>
    <?php if (empty($articles)): ?>
        <div class="card-soft"><p style="margin:0;color:var(--muted);">暂未发布公开手记文章，管理员可在管理中心编写并发布。</p></div>
    <?php else: ?>
        <div class="article-grid">
            <?php foreach ($articles as $a): ?>
                <a class="article-card" href="<?= h(url('news', ['id' => $a['id']])) ?>">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <span class="badge badge-green"><?= h($a['category']) ?></span>
                        <span style="font-size:12px;color:var(--muted);"><?= h(substr((string)($a['published_at'] ?? ''), 0, 16)) ?></span>
                    </div>
                    <h3><?= h($a['title']) ?></h3>
                    <p><?= h($a['summary']) ?></p>
                    <span class="section-more" style="margin-top:auto;padding-top:8px;">阅读全文 →</span>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
<?php endif ?>
