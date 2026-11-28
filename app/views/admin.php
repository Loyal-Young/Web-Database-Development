<?php
/**
 * NKU观球台 · admin.php
 * 所属模块：后台管理。
 * MVC 层级：View（视图）。
 * 实际职责：展示登录表单、统计概览、团队与成员编辑、文章管理、留言审核和审计记录。
 */
$loggedIn = !empty($_SESSION['admin_id']);
$pendingMessages = 0;
foreach ($allMessages ?? [] as $msg) {
    if (($msg['status'] ?? '') === 'pending') {
        $pendingMessages++;
    }
}
$publishedArticles = 0;
foreach ($allArticles ?? [] as $art) {
    if (($art['status'] ?? '') === 'published') {
        $publishedArticles++;
    }
}
$totalWorkload = 0;
foreach ($members ?? [] as $m) {
    $totalWorkload += (int)($m['workload'] ?? 0);
}

$actionLabels = [
    'moderation_approved' => ['留言审核通过', 'badge-green'],
    'moderation_rejected' => ['留言已屏蔽', 'badge-red'],
    'moderation' => ['留言状态变更', 'badge-blue'],
    'publish_published' => ['文章公开发布', 'badge-green'],
    'publish_draft' => ['文章撤回草稿', 'badge-gold'],
    'publish' => ['文章状态变更', 'badge-blue'],
    'article_create' => ['新建手记文章', 'badge-green'],
    'article' => ['新建手记文章', 'badge-green'],
    'article_edit' => ['编辑手记文章', 'badge-blue'],
    'article_delete' => ['删除手记文章', 'badge-red'],
    'team' => ['更新团队资料', 'badge-blue'],
    'member' => ['更新成员资料', 'badge-blue'],
    'member_add' => ['新增团队成员', 'badge-green'],
];

$logoutAction = $loggedIn
    ? '<form method="post" action="' . h(url('admin')) . '" class="logout-form" style="margin:0;">'
        . csrf_field()
        . '<input type="hidden" name="action" value="logout">'
        . '<button class="btn btn-secondary btn-sm" type="submit">退出登录</button>'
        . '</form>'
    : '';

echo page_title(
    '内容管理与审计',
    '管理中心',
    $loggedIn ? '维护团队档案、成员分工、看台手记发布及球迷留言审核，所有有效变更均写入审计日志。' : '请使用管理员凭据登录后维护站点资料与社区审核。',
    $logoutAction
);
?>

<?php if (!$loggedIn): ?>
    <section class="card" style="max-width:440px;margin:28px auto;" aria-label="管理员登录">
        <h2 style="margin:0 0 6px;font-size:19px;font-weight:800;">管理员登录</h2>
        <p style="margin:0 0 18px;font-size:13px;color:var(--muted);">初始管理员凭据保存在本地运行时文件 <code>data/runtime/initial-admin.txt</code> 中。</p>
        <form class="form-grid" method="post" action="<?= h(url('admin')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">
            <div class="field">
                <label for="adm-user">用户名</label>
                <input id="adm-user" name="username" type="text" required autocomplete="username">
            </div>
            <div class="field">
                <label for="adm-pass">密码</label>
                <input id="adm-pass" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn-primary" type="submit">登录管理中心</button>
        </form>
    </section>
<?php else: ?>
    <section class="kpi-grid-4" aria-label="后台概览指标">
        <div class="kpi-box">
            <div class="kpi-num"><?= count($members ?? []) ?> 位</div>
            <div class="kpi-label">在编团队成员</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-num"><?= $publishedArticles ?> / <?= count($allArticles ?? []) ?></div>
            <div class="kpi-label">已发布 / 全部手记文章</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-num" style="color:<?= $pendingMessages > 0 ? 'var(--crimson)' : 'var(--pitch)' ?>;"><?= $pendingMessages ?> 条</div>
            <div class="kpi-label">待审核球迷留言</div>
        </div>
        <div class="kpi-box">
            <div class="kpi-num"><?= (int)($auditLogTotal ?? count($auditLogs ?? [])) ?> 条</div>
            <div class="kpi-label">累计操作审计记录</div>
        </div>
    </section>

    <section id="team-editor" class="card" style="margin-bottom:24px;">
        <div class="section-head">
            <h2><span class="section-tag">基础资料</span>站点名称与团队介绍</h2>
        </div>
        <form class="form-grid" method="post" action="<?= h(url('admin')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="team">
            <div class="form-grid-2">
                <div class="field">
                    <label for="team-name">站点名称</label>
                    <input id="team-name" name="name" type="text" maxlength="60" required value="<?= h($team['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="team-tagline">副标题标语</label>
                    <input id="team-tagline" name="tagline" type="text" maxlength="120" required value="<?= h($team['tagline'] ?? '') ?>">
                </div>
            </div>
            <div class="field">
                <label for="team-bio">团队简介</label>
                <textarea id="team-bio" name="bio" maxlength="1000" required><?= h($team['bio'] ?? '') ?></textarea>
            </div>
            <div><button class="btn btn-primary" type="submit">保存团队介绍</button></div>
        </form>
    </section>

    <section id="member-editor" class="card" style="margin-bottom:24px;">
        <div class="section-head">
            <h2><span class="section-tag">人员管理</span>团队成员资料与工作量分配</h2>
            <span class="badge <?= $totalWorkload === 100 ? 'badge-green' : 'badge-gold' ?>">当前工作量合计：<?= $totalWorkload ?>%</span>
        </div>
        <div class="team-members-grid" style="margin-bottom:20px;">
            <?php foreach ($members ?? [] as $m): ?>
                <form class="card-soft form-grid" method="post" action="<?= h(url('admin')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="member">
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <div class="form-grid-2">
                        <div class="field">
                            <label>成员姓名 / 学号</label>
                            <input name="display_name" type="text" maxlength="40" required value="<?= h($m['display_name']) ?>">
                        </div>
                        <div class="field">
                            <label>角色 / 占比（%）</label>
                            <div style="display:grid;grid-template-columns:1fr 78px;gap:6px;">
                                <input name="role" type="text" maxlength="40" required value="<?= h($m['role']) ?>">
                                <input name="workload" type="number" min="1" max="100" required value="<?= (int)$m['workload'] ?>">
                            </div>
                        </div>
                    </div>
                    <div class="field">
                        <label>简介</label>
                        <input name="bio" type="text" maxlength="600" required value="<?= h($m['bio']) ?>">
                    </div>
                    <div class="field">
                        <label>核心负责内容</label>
                        <input name="responsibility" type="text" maxlength="400" required value="<?= h($m['responsibility']) ?>">
                    </div>
                    <div><button class="btn btn-secondary btn-sm" type="submit">更新该成员</button></div>
                </form>
            <?php endforeach ?>
        </div>

        <details class="card-soft">
            <summary style="cursor:pointer;font-weight:800;color:var(--ink);">+ 新增团队成员</summary>
            <form class="form-grid" method="post" action="<?= h(url('admin')) ?>" style="margin-top:14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="member_add">
                <div class="form-grid-2">
                    <div class="field">
                        <label for="new-mem-name">成员姓名 / 学号</label>
                        <input id="new-mem-name" name="display_name" type="text" maxlength="40" required placeholder="例如：张三 · 2410000">
                    </div>
                    <div class="field">
                        <label for="new-mem-role">分工角色</label>
                        <input id="new-mem-role" name="role" type="text" maxlength="40" required placeholder="例如：组员">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="field">
                        <label for="new-mem-bio">成员简介</label>
                        <input id="new-mem-bio" name="bio" type="text" maxlength="600" required>
                    </div>
                    <div class="field">
                        <label for="new-mem-work">工作量占比（1-100）</label>
                        <input id="new-mem-work" name="workload" type="number" min="1" max="100" required value="20">
                    </div>
                </div>
                <div class="field">
                    <label for="new-mem-resp">负责范围</label>
                    <input id="new-mem-resp" name="responsibility" type="text" maxlength="400" required>
                </div>
                <div><button class="btn btn-primary btn-sm" type="submit">添加新成员</button></div>
            </form>
        </details>
    </section>

    <section id="article-editor" class="card" style="margin-bottom:24px;">
        <div class="section-head">
            <h2><span class="section-tag">看台手记</span><?= !empty($editArticle) ? '编辑手记文章 #' . (int)$editArticle['id'] : '撰写新文章与状态管理' ?></h2>
            <?php if (!empty($editArticle)): ?>
                <a class="btn btn-secondary btn-sm" href="<?= h(url('admin')) ?>#article-editor">取消编辑，切换至新建</a>
            <?php endif ?>
        </div>
        <?php if (isset($articleError)): ?>
            <p class="flash-banner is-error" role="alert" tabindex="-1" data-form-error><?= h($articleError) ?></p>
        <?php endif ?>

        <form class="form-grid" method="post" action="<?= h(url('admin')) ?>" style="margin-bottom:22px;">
            <?= csrf_field() ?>
            <?php if (!empty($editArticle)): ?>
                <input type="hidden" name="action" value="article_edit">
                <input type="hidden" name="id" value="<?= (int)$editArticle['id'] ?>">
            <?php else: ?>
                <input type="hidden" name="action" value="article">
            <?php endif ?>
            <div class="form-grid-2">
                <div class="field">
                    <label for="art-title">文章标题</label>
                    <input id="art-title" name="title" type="text" maxlength="120" required value="<?= h($editArticle['title'] ?? '') ?>">
                </div>
                <div class="form-grid-2">
                    <div class="field">
                        <label for="art-cat">分类</label>
                        <select id="art-cat" name="category">
                            <?php foreach ($categories ?? [] as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>"<?= !empty($editArticle) && (int)$editArticle['category_id'] === (int)$cat['id'] ? ' selected' : '' ?>><?= h($cat['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="art-status">发布状态</label>
                        <select id="art-status" name="status">
                            <option value="published"<?= ($editArticle['status'] ?? 'published') === 'published' ? ' selected' : '' ?>>立即公开发布</option>
                            <option value="draft"<?= ($editArticle['status'] ?? '') === 'draft' ? ' selected' : '' ?>>存为草稿</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="field">
                <label for="art-summary">摘要导语</label>
                <input id="art-summary" name="summary" type="text" maxlength="300" required value="<?= h($editArticle['summary'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="art-body">正文内容</label>
                <textarea id="art-body" name="body" rows="5" maxlength="8000" required><?= h($editArticle['body'] ?? '') ?></textarea>
            </div>
            <div><button class="btn btn-primary" type="submit"><?= !empty($editArticle) ? '保存文章修改' : '发布 / 保存文章' ?></button></div>
        </form>

        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>标题</th>
                        <th>分类</th>
                        <th>状态</th>
                        <th>最新更新 / 发布时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allArticles ?? [] as $a): ?>
                        <?php $isPub = ($a['status'] ?? '') === 'published'; ?>
                        <tr>
                            <td><strong><?= h($a['title']) ?></strong></td>
                            <td><span class="badge"><?= h($a['category']) ?></span></td>
                            <td><span class="badge <?= $isPub ? 'badge-green' : 'badge-gold' ?>"><?= $isPub ? '已发布' : '草稿' ?></span></td>
                            <td><?= $isPub && !empty($a['published_at']) ? h(substr((string)$a['published_at'], 0, 16)) : '<span style="color:var(--muted);">草稿（未发布）</span>' ?></td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <a class="btn btn-secondary btn-sm" href="<?= h(url('admin', ['edit_article' => $a['id']])) ?>#article-editor">编辑</a>
                                    <form method="post" action="<?= h(url('admin')) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="publish">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="status" value="<?= $isPub ? 'draft' : 'published' ?>">
                                        <button class="btn btn-secondary btn-sm" type="submit"><?= $isPub ? '撤回草稿' : '公开发布' ?></button>
                                    </form>
                                    <form method="post" action="<?= h(url('admin')) ?>" style="margin:0;" onsubmit="return window.confirm('确认彻底删除该篇文章吗？此操作不可撤销。');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="article_delete">
                                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                        <button class="btn btn-danger btn-sm" type="submit">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <section id="moderation" class="card" style="margin-bottom:24px;">
        <div class="section-head">
            <h2><span class="section-tag">社区审核</span>球迷留言审核队列（<?= count($allMessages ?? []) ?> 条）</h2>
        </div>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>昵称</th>
                        <th>留言内容</th>
                        <th>提交时间</th>
                        <th>当前状态</th>
                        <th>审核操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allMessages ?? [] as $msg): ?>
                        <?php
                        $st = (string)($msg['status'] ?? 'pending');
                        $stLabel = $st === 'approved' ? '已公开' : ($st === 'rejected' ? '已屏蔽' : '待审核');
                        $stClass = $st === 'approved' ? 'badge-green' : ($st === 'rejected' ? 'badge-red' : 'badge-gold');
                        ?>
                        <tr>
                            <td><strong><?= h($msg['nickname']) ?></strong></td>
                            <td style="max-width:440px;"><?= h($msg['body']) ?></td>
                            <td><?= h(substr((string)$msg['created_at'], 0, 16)) ?></td>
                            <td><span class="badge <?= $stClass ?>"><?= $stLabel ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <?php if ($st === 'approved'): ?>
                                        <button class="btn btn-primary btn-sm" type="button" disabled aria-disabled="true">已通过</button>
                                    <?php else: ?>
                                        <form method="post" action="<?= h(url('admin')) ?>" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="moderation">
                                            <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <button class="btn btn-primary btn-sm" type="submit"><?= $st === 'rejected' ? '重新通过' : '通过' ?></button>
                                        </form>
                                    <?php endif ?>

                                    <?php if ($st === 'rejected'): ?>
                                        <button class="btn btn-danger btn-sm" type="button" disabled aria-disabled="true">已屏蔽</button>
                                    <?php else: ?>
                                        <form method="post" action="<?= h(url('admin')) ?>" style="margin:0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="moderation">
                                            <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button class="btn btn-danger btn-sm" type="submit">屏蔽</button>
                                        </form>
                                    <?php endif ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php
    $logTotal = (int)($auditLogTotal ?? count($auditLogs ?? []));
    $logSummary = $logTotal > 15 ? '显示最近 15 条 / 共 ' . $logTotal . ' 条' : '共 ' . $logTotal . ' 条';
    ?>
    <section id="audit-log" class="card">
        <div class="section-head">
            <h2><span class="section-tag">操作追溯</span>管理员审计日志（<?= h($logSummary) ?>）</h2>
        </div>
        <?php if (empty($auditLogs)): ?>
            <p style="margin:0;color:var(--muted);">当前尚无后台写操作记录。</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>日志编号</th>
                            <th>管理员</th>
                            <th>动作描述</th>
                            <th>目标记录 ID</th>
                            <th>记录时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($auditLogs as $log): ?>
                            <?php
                            $act = (string)($log['action'] ?? '');
                            $meta = $actionLabels[$act] ?? [$act, 'badge-blue'];
                            ?>
                            <tr>
                                <td>#<?= (int)$log['id'] ?></td>
                                <td><?= h($log['username']) ?></td>
                                <td><span class="badge <?= h($meta[1]) ?>"><?= h($meta[0]) ?></span></td>
                                <td>#<?= (int)$log['target_id'] ?></td>
                                <td><?= h($log['created_at']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
<?php endif ?>
