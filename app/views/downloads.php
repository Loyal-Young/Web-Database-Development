<?php
/**
 * 北美看台 · 作业下载
 * 根据服务端白名单展示真实文件及下载入口。
 */
page_title('PROJECT LIBRARY','作业下载','查阅课程设计成果，下载项目文档与展示材料。');
?>
<?php foreach (['team'=>['TEAM MATERIALS','团队作业'],'personal'=>['INDIVIDUAL MATERIALS','个人作业']] as $scope=>[$english,$label]): ?>
<section class="download-section"><div class="section-head"><?php section_title($english,$label); ?><span class="count"><?= h(count($files[$scope])) ?> 份</span></div>
<?php foreach ($files[$scope] as $f): ?><a class="download-row" href="<?= h($f['url']) ?>" download><span class="file-icon"><?= sport_icon('file',22) ?></span><span class="file-name"><b><?= h($f['name']) ?></b><small><?= h(strtoupper(pathinfo($f['name'],PATHINFO_EXTENSION))) ?> · <?= h($f['size'] >= 1048576 ? number_format($f['size']/1048576,1).' MB' : max(1,round($f['size']/1024)).' KB') ?></small></span><span class="download-arrow" aria-label="下载"><?= sport_icon('download',19) ?></span></a><?php endforeach ?>
<?php if (!$files[$scope]): ?><p class="empty"><?= $scope === 'personal' ? '组员提交个人作业后，可在此下载。' : '团队文档尚未归档。' ?></p><?php endif ?>
</section>
<?php endforeach ?>
