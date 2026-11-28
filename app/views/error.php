<?php
/**
 * NKU观球台 · error.php
 * 所属模块：请求错误提示。
 * MVC 层级：View（视图）。
 * 实际职责：展示请求状态码、错误说明与返回首页链接。
 */
echo page_title(
    '状态码 ' . ($code ?? '404'),
    '访问提示',
    $error ?? '当前请求无法完成。'
);
?>
<div style="margin-top:16px;">
    <a class="btn btn-primary" href="<?= h(url('home')) ?>">返回首页 →</a>
</div>
