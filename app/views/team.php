<?php
/**
 * NKU观球台 · team.php
 * 所属模块：团队展示与资料下载。
 * MVC 层级：View（视图）。
 * 实际职责：以卷轴结构展示团队与成员信息，并列出课程资料下载入口。
 */
?><section class="team-scroll-stage" aria-label="关于团队">
    <article class="team-scroll" data-team-scroll>
        <div class="scroll-rod is-top" aria-hidden="true"></div>
        <div class="scroll-viewport" data-scroll-viewport>
            <div class="scroll-paper">
                <div class="scroll-inner">
                    <header class="scroll-header">
                        <p class="scroll-kicker">互联网数据库开发 · 课程团队志</p>
                        <h1 class="scroll-title"><?= h($team['name'] ?? SITE_NAME) ?></h1>
                        <p class="scroll-subtitle">2026 美加墨世界杯数字档案</p>
                    </header>

                    <section class="scroll-section" aria-label="团队成员与分工">
                        <h2 class="scroll-section-label">团队成员</h2>
                        <ul class="scroll-member-list">
                            <?php foreach ($members ?? [] as $m): ?>
                                <?php $w = max(0, min(100, (int)($m['workload'] ?? 0))); ?>
                                <li class="scroll-member-row">
                                    <div class="scroll-member-top">
                                        <span class="scroll-member-name"><?= h($m['display_name']) ?></span>
                                        <span class="scroll-member-role"><?= h($m['role']) ?> · <?= $w ?>%</span>
                                    </div>
                                    <p class="scroll-member-bio"><?= h($m['bio']) ?></p>
                                    <p class="scroll-member-resp">主要职责：<?= h($m['responsibility']) ?></p>
                                </li>
                            <?php endforeach ?>
                        </ul>
                    </section>

                    <section class="scroll-section scroll-thanks" aria-label="课程致谢">
                        <h2 class="scroll-section-label">课程致谢</h2>
                        <p>通过《互联网数据库开发》这门课程，我们系统学习了数据库设计、Web 后端开发与前后端交互的完整知识体系，理解了从需求分析、表结构建模到数据查询与页面呈现之间的内在联系。</p>
                        <p>在项目实践过程中，我们在分工协作、编码调试与功能打磨中，掌握了数据库应用开发、问题排查与团队配合的实际方法，把课堂所学真正落地到了一个完整的作品之中。最后，衷心感谢老师半个学期以来的悉心讲授与耐心指导。</p>
                    </section>

                    <footer class="scroll-colophon">
                        <span class="scroll-signoff"><?= h($team['name'] ?? SITE_NAME) ?>小组 · 2026</span>
                        <span class="scroll-seal" aria-hidden="true"><span class="scroll-seal-en">NKU</span><span class="scroll-seal-zh">观球台</span></span>
                    </footer>
                </div>
            </div>
        </div>
        <div class="scroll-rod is-bottom" data-scroll-rod-toggle title="点击收起或展开卷轴" aria-hidden="true"></div>
        <div class="scroll-controls">
            <button type="button" class="scroll-toggle-btn" data-scroll-toggle aria-expanded="true">收起卷轴</button>
        </div>
    </article>
</section>

<section id="course-archives" class="course-archives" aria-labelledby="archives-title">
    <div class="section-head"><h2 id="archives-title">作业下载</h2></div>
    <?php foreach (['团队作业' => $files, '个人作业' => $personalFiles] as $groupName => $documents): ?>
        <h3><?= h($groupName) ?></h3>
        <?php if ($documents): ?>
            <div class="archive-list">
                <?php foreach ($documents as $document): ?>
                    <a class="archive-item" href="<?= h($document['url']) ?>" download>
                        <span><?= h($document['name']) ?></span>
                        <?= sport_icon('download') ?>
                    </a>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p>暂无可下载的<?= h($groupName) ?>。</p>
        <?php endif ?>
    <?php endforeach ?>
</section>
