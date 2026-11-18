<?php
/**
 * 北美看台 · 管理中心
 * 管理员登录、团队资料维护、文章发布与留言审核。
 */
$adminUrl = url('admin');
?>
<?php if (!$loggedIn): ?>
<div class="login-grid">
    <div class="login-banner"><div class="eyebrow">NORTH STAND / EDITORIAL</div><h1>看台编辑室</h1><p>管理团队资料、发布看台手记与审核球迷留言。</p><div class="mini-pitch" aria-hidden="true"><i></i><b></b><em></em></div></div>
    <section class="form-panel login-form"><div class="eyebrow">STAFF ACCESS</div><h2>管理员登录</h2><form method="post" action="<?= h($adminUrl) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="login"><label>账号<input name="username" type="text" autocomplete="username" required autofocus maxlength="80"></label><label>密码<input name="password" type="password" autocomplete="current-password" required></label><button class="btn dark">登录管理中心 <?= sport_icon('arrow',16) ?></button></form></section>
</div>
<?php else: ?>
<div class="admin-heading"><?php page_title('EDITORIAL DESK','管理中心','维护团队资料、发布专题内容、审核球迷留言。'); ?><form method="post" action="<?= h($adminUrl) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn outline" type="submit">退出登录</button></form></div>
<section class="admin-overview" aria-label="内容概览">
<?php foreach ([['待审留言',count(array_filter($allMessages,static fn($m)=>$m['status']==='pending')),'moderation'],['文章草稿',count(array_filter($allArticles,static fn($a)=>$a['status']==='draft')),'article-editor'],['已发布手记',count(array_filter($allArticles,static fn($a)=>$a['status']==='published')),'article-editor'],['团队成员',count($members),'member-editor']] as [$label,$count,$anchor]): ?>
<a href="#<?= h($anchor) ?>"><span><?= h($label) ?></span><strong><?= h($count) ?></strong><small>前往管理 →</small></a>
<?php endforeach ?>
</section>
<nav class="admin-nav" aria-label="管理模块"><a href="#team-editor">团队资料</a><a href="#member-editor">成员分工</a><a href="#article-editor">手记发布</a><a href="#moderation">留言审核</a></nav>
<section id="team-editor" class="editor-section"><div class="section-head"><?php section_title('TEAM PROFILE','团队资料'); ?></div>
<form class="form-panel" method="post" action="<?= h($adminUrl.'#team-editor') ?>"><?= csrf_field() ?><input name="action" type="hidden" value="team"><div class="form-grid"><label>队名<input name="name" required value="<?= h($team['name']) ?>" maxlength="60"></label><label>团队标语<input name="tagline" required value="<?= h($team['tagline']) ?>" maxlength="120"></label></div><label>团队简介<textarea name="bio" rows="3" required maxlength="2000"><?= h($team['bio']) ?></textarea></label><button class="btn dark">保存团队资料</button></form>
</section>
<section id="member-editor" class="editor-section"><div class="section-head"><?php section_title('MEMBER PROFILES','成员资料与分工'); ?></div>
<p class="allocation-note">初始展示为建议分工，待成员确认。可在此填写真实成员资料并调整拟定比例。</p>
<?php foreach ($members as $p): ?><details class="editor-details"><summary><span><?= h($p['display_name']) ?></span><small><?= h($p['role']) ?> · <?= h($p['workload']) ?>%</small></summary><form method="post" action="<?= h($adminUrl.'#member-editor') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="member"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><div class="form-grid"><label>展示名<input name="display_name" required value="<?= h($p['display_name']) ?>" maxlength="60"></label><label>角色<input name="role" required value="<?= h($p['role']) ?>" maxlength="40"></label></div><label>个人介绍<textarea name="bio" rows="2" required maxlength="2000"><?= h($p['bio']) ?></textarea></label><label>负责内容<textarea name="responsibility" rows="2" required maxlength="1000"><?= h($p['responsibility']) ?></textarea></label><label>工作量（%）<input type="number" name="workload" min="0" max="100" step="1" required value="<?= h($p['workload']) ?>"></label><button class="btn dark">保存成员资料</button></form></details><?php endforeach ?>
</section>
<section id="article-editor" class="editor-section"><div class="section-head"><?php section_title('PUBLISHING','手记发布'); ?></div>
<form class="form-panel" method="post" action="<?= h($adminUrl.'#article-editor') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="article"><div class="form-grid"><label>标题<input name="title" required maxlength="120"></label><label>分类<input name="category" list="article-categories" required placeholder="例如：赛事观察" maxlength="40"><datalist id="article-categories"><option value="赛事观察"><option value="数据札记"><option value="团队动态"></datalist></label></div><label>摘要<textarea name="summary" rows="2" required maxlength="400"></textarea></label><label>正文<textarea name="body" rows="5" required maxlength="12000"></textarea></label><div class="buttons"><button class="btn dark" name="status" value="published">发布手记</button><button class="btn outline" name="status" value="draft">保存草稿</button></div></form>
<div class="admin-list"><?php if (!$allArticles): ?><p class="empty">还没有手记，从上方保存第一篇草稿。</p><?php endif ?><?php foreach ($allArticles as $item): ?><div class="admin-item"><div><b><?= h($item['title']) ?></b><small><?= h($item['category']) ?> · <?= $item['status'] === 'published' ? '已发布' : '草稿' ?></small></div><?php if ($item['status'] === 'draft'): ?><form method="post" action="<?= h($adminUrl.'#article-editor') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="publish"><input type="hidden" name="id" value="<?= h($item['id']) ?>"><button class="btn outline">发布草稿</button></form><?php else: ?><a class="text-link" href="<?= h(url('news',['id'=>$item['id']])) ?>">查看 <?= sport_icon('diagonal',14) ?></a><?php endif ?></div><?php endforeach ?></div>
</section>
<section id="moderation" class="editor-section"><div class="section-head"><?php section_title('MODERATION','留言审核'); ?></div>
<?php foreach ($allMessages as $msg): ?><article class="moderation-card"><div class="note-meta"><b><?= h($msg['nickname']) ?></b><span><?= h(['pending'=>'待审核','approved'=>'已通过','rejected'=>'已拒绝'][$msg['status']] ?? $msg['status']) ?> · <?= h(substr($msg['created_at'],0,16)) ?></span></div><p class="preserve"><?= h($msg['body']) ?></p>
<form class="buttons" action="<?= h($adminUrl.'#moderation') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="moderation"><input type="hidden" name="id" value="<?= h($msg['id']) ?>"><?php if ($msg['status'] !== 'approved'): ?><button class="btn dark" name="status" value="approved">通过留言</button><?php endif ?><?php if ($msg['status'] !== 'rejected'): ?><button class="btn outline" name="status" value="rejected">拒绝留言</button><?php endif ?></form></article><?php endforeach ?>
<?php if (!$allMessages): ?><p class="empty">暂无留言需要审核。</p><?php endif ?>
</section>
<?php endif ?>
