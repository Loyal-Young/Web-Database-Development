<?php
echo page_title(
    '课程团队与文档',
    $team['name'] ?? '北美看台',
    ($team['tagline'] ?? '') . ' — ' . ($team['bio'] ?? '')
);
?>

<section style="margin-bottom:36px;" aria-label="团队成员分工">
    <div class="section-head">
        <h2><span class="section-tag">四人协作</span>核心团队分工（共 <?= count($members ?? []) ?> 名成员）</h2>
    </div>
    <div class="team-members-grid">
        <?php foreach ($members ?? [] as $m): ?>
            <?php $w = max(0, min(100, (int)($m['workload'] ?? 0))); ?>
            <article class="member-card">
                <div class="member-head">
                    <div>
                        <span class="member-name"><?= h($m['display_name']) ?></span>
                        <span class="badge badge-blue" style="margin-left:8px;"><?= h($m['role']) ?></span>
                    </div>
                    <span class="badge badge-green">占比 <?= $w ?>%</span>
                </div>
                <p style="margin:0;font-size:14px;color:var(--ink-2);"><?= h($m['bio']) ?></p>
                <p style="margin:0;font-size:13px;color:var(--muted);"><strong>主要职责：</strong><?= h($m['responsibility']) ?></p>
                <div class="member-bar" aria-label="工作量占比 <?= $w ?>%"><span style="width:<?= $w ?>%;"></span></div>
            </article>
        <?php endforeach ?>
    </div>
</section>

<section id="course-archives" aria-label="课程文档与作业下载">
    <div class="section-head">
        <h2><span class="section-tag">课程材料</span>项目文档与作业归档</h2>
        <span style="font-size:13px;color:var(--muted);">需求、设计、实现、部署手册与展示文稿离线下载</span>
    </div>

    <?php if (empty($files)): ?>
        <div class="card-soft"><p style="margin:0;color:var(--muted);">当前文档目录下未发现可下载文件。</p></div>
    <?php else: ?>
        <div class="archive-list">
            <?php foreach ($files as $f): ?>
                <?php
                $kb = round(((int)($f['size'] ?? 0)) / 1024, 1);
                $ext = strtoupper(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                ?>
                <div class="archive-item">
                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                        <span class="badge <?= $ext === 'PPTX' ? 'badge-gold' : 'badge-green' ?>" style="flex-shrink:0;"><?= h($ext ?: 'DOC') ?></span>
                        <div style="min-width:0;">
                            <div style="font-size:14px;font-weight:800;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($f['name']) ?></div>
                            <div style="font-size:12px;color:var(--muted);margin-top:2px;">文件大小：<?= $kb ?> KB</div>
                        </div>
                    </div>
                    <a class="btn btn-secondary btn-sm" href="<?= h($f['url']) ?>" download>下载 ↓</a>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <?php if (!empty($personalFiles)): ?>
        <h3 style="margin:24px 0 12px;font-size:16px;font-weight:800;">个人课程材料</h3>
        <div class="archive-list">
            <?php foreach ($personalFiles as $pf): ?>
                <?php
                $kb = round(((int)($pf['size'] ?? 0)) / 1024, 1);
                $ext = strtoupper(pathinfo((string)$pf['name'], PATHINFO_EXTENSION));
                ?>
                <div class="archive-item">
                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                        <span class="badge badge-blue" style="flex-shrink:0;"><?= h($ext ?: 'DOC') ?></span>
                        <div style="min-width:0;">
                            <div style="font-size:14px;font-weight:800;color:var(--ink);"><?= h($pf['name']) ?></div>
                            <div style="font-size:12px;color:var(--muted);margin-top:2px;">文件大小：<?= $kb ?> KB</div>
                        </div>
                    </div>
                    <a class="btn btn-secondary btn-sm" href="<?= h($pf['url']) ?>" download>下载 ↓</a>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
