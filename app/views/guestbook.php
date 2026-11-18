<?php
/**
 * 北美看台 · 球迷留言
 * 展示已审核留言并发送带防伪令牌的留言请求。
 */
page_title('SUPPORTERS’ BOOK','球迷留言','哪一场比赛让你印象最深？在看台上留下你的观赛记忆。');
?>
<div class="two-col">
    <section><div class="section-head"><?php section_title('FROM THE FANS','看台上的声音'); ?><span class="count"><?= h(count($messages)) ?> 条</span></div>
    <?php foreach ($messages as $msg): ?><article class="fan-note"><div class="fan-avatar"><?= sport_icon('message',18) ?></div><div><div class="note-meta"><b><?= h($msg['nickname']) ?></b><time><?= h(substr($msg['created_at'],0,16)) ?></time></div><p class="preserve"><?= h($msg['body']) ?></p></div></article><?php endforeach ?>
    <?php if (!$messages): ?><p class="empty">这里还没有公开留言，欢迎留下第一条观赛记忆。</p><?php endif ?></section>
    <section class="form-panel"><div class="eyebrow">LEAVE A MESSAGE</div><h2>写下你的留言</h2><p class="hint">提交后由管理员审核，通过后展示。</p>
        <form method="post" action="<?= h(url('guestbook')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="message">
            <input type="hidden" name="message_token" value="<?= h($messageToken) ?>">
            <label>昵称<input name="nickname" required maxlength="30" autocomplete="nickname" placeholder="你的看台昵称"></label>
            <label><span class="message-heading">留言内容<small class="field-help" id="message-help">最多500字<span data-character-count aria-hidden="true"></span></small></span><textarea name="body" rows="5" required maxlength="500" aria-describedby="message-help" placeholder="分享一段看球记忆…" ></textarea></label>
            <button class="btn dark" type="submit">提交留言 <?= sport_icon('arrow',16) ?></button>
        </form>
    </section>
</div>
