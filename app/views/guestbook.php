<?php
/**
 * NKU观球台 · guestbook.php
 * 所属模块：球迷留言。
 * MVC 层级：View（视图）。
 * 实际职责：展示留言提交表单、一次性提交令牌和经审核的公开留言。
 */
$subTabs = '<div class="subtab-bar" role="tablist" aria-label="看台社区切换">'
    . '<a class="subtab" href="' . h(url('news')) . '">看台手记</a>'
    . '<a class="subtab is-active" href="' . h(url('guestbook')) . '" aria-current="page">球迷留言</a>'
    . '</div>';

echo page_title(
    '手记与社区',
    '球迷留言与观赛记忆',
    '留下你对 2026 美加墨世界杯 48 支球队或北美赛场的印象，经管理员审核后公开展示。',
    $subTabs
);
?>

<div class="guestbook-layout">
    <section class="card" aria-label="发布新留言">
        <h2 style="margin:0 0 6px;font-size:18px;font-weight:800;">写下你的观赛感受</h2>
        <p style="margin:0 0 16px;font-size:13px;color:var(--muted);">新提交留言默认进入待审核队列，审核通过后将在右侧留言墙显示。</p>
        <form class="form-grid" method="post" action="<?= h(url('guestbook')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="message">
            <input type="hidden" name="message_token" value="<?= h($messageToken ?? '') ?>">
            <div class="field">
                <label for="gb-nickname">球迷昵称</label>
                <input id="gb-nickname" name="nickname" type="text" maxlength="24" required placeholder="例如：阿兹特克夜风">
            </div>
            <div class="field">
                <label for="gb-body">留言内容</label>
                <textarea id="gb-body" name="body" maxlength="300" required placeholder="聊聊令你印象最深的场次或球队…"></textarea>
            </div>
            <button class="btn btn-primary" type="submit">提交留言</button>
        </form>
    </section>

    <section aria-label="已审核留言列表">
        <div class="section-head">
            <h2><span class="section-tag">已过审</span>精选看台回响（<?= count($messages ?? []) ?> 条）</h2>
        </div>
        <?php if (empty($messages)): ?>
            <div class="card-soft"><p style="margin:0;color:var(--muted);">目前暂无公开留言，成为第一位留言的球迷吧！</p></div>
        <?php else: ?>
            <div class="message-list">
                <?php foreach ($messages as $m): ?>
                    <article class="message-card">
                        <div class="message-meta">
                            <span class="message-author"><?= h($m['nickname']) ?></span>
                            <span class="message-time"><?= h(substr((string)$m['created_at'], 0, 16)) ?></span>
                        </div>
                        <p class="message-body"><?= h($m['body']) ?></p>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
</div>
