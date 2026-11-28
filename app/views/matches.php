<?php
/**
 * NKU观球台 · matches.php
 * 所属模块：赛程检索。
 * MVC 层级：View（视图）。
 * 实际职责：展示赛程筛选表单和比赛结果，提供球队档案与淘汰赛页面入口。
 */
$subTabs = '<div class="subtab-bar" role="tablist" aria-label="赛程视图切换">'
    . '<a class="subtab" href="' . h(url('bracket')) . '">32强至决赛全景</a>'
    . '<a class="subtab is-active" href="' . h(url('matches')) . '" aria-current="page">全部 104 场赛程</a>'
    . '</div>';

echo page_title(
    '完整赛程档案',
    '全部 104 场赛果检索',
    '支持按美加墨主办国、赛事阶段与球队或城市名称联合筛选，点击任意球队直达球队档案。',
    $subTabs
);
?>

<form class="filter-bar" method="get" action="index.php">
    <input type="hidden" name="page" value="matches">
    <div class="field">
        <label for="f-country">主办国家</label>
        <select id="f-country" name="country">
            <option value="0">全部三国球场</option>
            <?php foreach ($overview['countries'] as $c): ?>
                <option value="<?= (int)$c['id'] ?>"<?= ((int)$filters['country'] === (int)$c['id']) ? ' selected' : '' ?>>
                    <?= h($c['name']) ?>（<?= (int)$c['venue_count'] ?> 座球场）
                </option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="field">
        <label for="f-stage">赛事阶段</label>
        <select id="f-stage" name="stage">
            <option value="0">全部阶段</option>
            <?php foreach ($overview['stages'] as $s): ?>
                <option value="<?= (int)$s['id'] ?>"<?= ((int)$filters['stage'] === (int)$s['id']) ? ' selected' : '' ?>>
                    <?= h($s['name']) ?>
                </option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="field">
        <label for="f-q">关键词搜索</label>
        <input id="f-q" name="q" type="search" value="<?= h((string)($filters['q'] ?? '')) ?>" placeholder="队名 / 三位码 / 城市 / 球场">
    </div>

    <div style="display:flex;gap:8px;">
        <button class="btn btn-primary" type="submit">筛选赛程</button>
        <a class="btn btn-secondary" href="<?= h(url('matches')) ?>">重置</a>
    </div>
</form>

<p class="filter-count">当前共检索到 <?= count($rows) ?> 场比赛</p>

<?= render_match_list($rows) ?>
