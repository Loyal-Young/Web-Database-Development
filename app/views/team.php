<?php
/**
 * 北美看台 · 项目团队
 * 呈现团队简介、个人介绍、职责与工作量分配。
 */
page_title('OUR TEAM','关于团队','认识世界杯专题站背后的课程设计团队。');
?>
<section class="team-banner"><div><div class="eyebrow">NORTH STAND</div><h2><?= h($team['name']) ?></h2><p class="tagline"><?= h($team['tagline']) ?></p><p class="preserve"><?= h($team['bio']) ?></p></div><div class="mini-pitch" aria-hidden="true"><i></i><b></b><em></em></div></section>
<section class="section-spaced"><div class="section-head"><?php section_title('THE CONTRIBUTORS','成员与分工'); ?></div>
<p class="allocation-note">初始展示为建议分工，待成员确认。百分比表示各岗位拟承担的工作量。</p>
<div class="member-grid"><?php foreach ($members as $person): ?><article class="member-card"><div class="member-top"><?= sport_icon('people',22) ?><span><?= h($person['role']) ?></span></div><h3><?= h($person['display_name']) ?></h3><p class="preserve"><?= h($person['bio']) ?></p><dl><dt>负责内容</dt><dd><?= h($person['responsibility']) ?></dd><dt>工作量分配</dt><dd><?= h($person['workload']) ?>%</dd></dl></article><?php endforeach ?></div>
</section>
