<?php
/**
 * 北美看台 · 访问提示
 * 安全展示请求状态并提供返回入口。
 */
page_title('REQUEST STATUS '.($code ?? ''),'访问提示',$error ?? '当前请求无法完成。');
?>
<a class="btn dark" href="<?= h(url('home')) ?>">返回首页 <?= sport_icon('arrow',16) ?></a>
