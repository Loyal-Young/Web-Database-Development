<?php
/**
 * NKU观球台 · squad.php
 * 所属模块：球队阵容。
 * MVC 层级：View（视图局部）。
 * 实际职责：展示球队球员名单与本地照片，并提供完整球队档案的访问链接。
 */
$players = $squad['players'] ?? [];
?>
<div class="hub-roster-section">
    <div class="hub-sec-head">
        <h2><?= h($selected['name'] ?? '') ?> · <?= count($players) ?> 人大名单</h2>
        <a class="btn btn-primary btn-sm" href="<?= h(url('journey', ['team' => $selected['code'] ?? 'ESP'])) ?>">打开完整球队档案</a>
    </div>
    <div class="squad-grid">
        <?php foreach ($players as $p): ?>
            <?php $numStr = str_pad((string)(int)($p['number'] ?? 0), 2, '0', STR_PAD_LEFT); ?>
            <div class="player-card" style="cursor:default;">
                <div class="player-portrait">
                    <?php if (!empty($p['photo'])): ?>
                        <img src="<?= h($p['photo']) ?>" alt="<?= h($p['name'] ?? '') ?>" loading="lazy">
                    <?php else: ?>
                        <span class="player-fallback-num"><?= h($numStr) ?></span>
                    <?php endif ?>
                </div>
                <div class="player-info">
                    <div class="player-line-main">
                        <span class="player-num"><?= h($numStr) ?></span>
                        <span class="player-name"><?= h($p['name'] ?? '') ?></span>
                    </div>
                    <div class="player-line-sub"><?= h($p['position'] ?? '') ?><?= !empty($p['club']) ? ' · ' . h($p['club']) : '' ?></div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
