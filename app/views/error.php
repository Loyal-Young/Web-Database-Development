<?php
echo page_title(
    '状态码 ' . ($code ?? '404'),
    '访问提示',
    $error ?? '当前请求无法完成。'
);
?>
<div style="margin-top:16px;">
    <a class="btn btn-primary" href="<?= h(url('home')) ?>">返回首页 →</a>
</div>
