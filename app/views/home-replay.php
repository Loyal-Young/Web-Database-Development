<?php
/**
 * 北美看台 · 首页赛事回顾。互动球体与逐场比分、场馆及详情入口共用首屏。
 */
$editions = [
    104 => ['shot'=>'final','image'=>'final-atlas.webp','label'=>'决赛','en'=>'THE FINAL','heading'=>'世界杯年鉴'],
    103 => ['shot'=>'bronze','image'=>'bronze-atlas.webp','label'=>'季军赛','en'=>'THE BRONZE MATCH','heading'=>'季军争夺战'],
    1 => ['shot'=>'opening','image'=>'stadium.webp','label'=>'揭幕战','en'=>'OPENING MATCH','heading'=>'从墨西哥城开场'],
];
$editions = array_intersect_key($editions, $highlights);
?>
<?php if (!$editions): ?>
    <header class="wrap"><h1>2026 世界杯年鉴</h1><a href="<?= h(url('matches')) ?>">浏览赛程档案 →</a></header>
<?php else: ?>
<section data-replay data-playing="false" aria-label="世界杯赛事回顾">
    <?php foreach ($editions as $number=>$edition):
        $game = $highlights[$number];
        $first = $number === array_key_first($editions);
        $teamUrl = url('journey',['team'=>$game['home_code']]);
        $matchUrl = $number === 1 ? $teamUrl.'#journey-match-1' : url('bracket',['match'=>$number]);
    ?>
    <div id="replay-<?= $number ?>" data-replay-panel <?= $first ? 'data-current' : 'hidden' ?>>
        <div class="atlas-cover" data-shot="<?= h($edition['shot']) ?>">
            <?php if ($first): ?>
            <div class="replay-backdrops" aria-hidden="true">
                <?php foreach ($editions as $backdrop): ?>
                <div class="replay-plate" data-shot="<?= h($backdrop['shot']) ?>">
                    <div class="replay-print"><img src="assets/<?= h($backdrop['image']) ?>" alt="" decoding="async" draggable="false"></div>
                </div>
                <?php endforeach ?>
            </div>
            <?php endif ?>
            <div class="atlas-theatre">
                <div class="atlas-orbit atlas-orbit-wide" aria-hidden="true"></div>
                <div class="atlas-orbit atlas-orbit-polar" aria-hidden="true"></div>
                <div class="atlas-orb" data-atlas-orb>
                    <img class="atlas-poster" src="assets/atlas-ball.webp" width="800" height="800" alt="带有大陆轮廓、经纬线和足球拼缝的球体" draggable="false">
                </div>
            </div>
            <div class="wrap cover-inside">
                <div class="cover-copy">
                    <p class="cover-imprint"><i aria-hidden="true"></i> <?= h($edition['en']) ?> · M<?= str_pad((string)$number,3,'0',STR_PAD_LEFT) ?></p>
                    <h1><em>2026</em><span><?= h($edition['heading']) ?></span></h1>
                    <p class="cover-desc"><?php if ($number === 104): ?>
                        从揭幕战到决赛，<?= h($stats['teams']) ?> 支球队留下 <?= h($stats['total_matches']) ?> 场赛果。<br>从最后一场，回看冠军的晋级路线。
                    <?php elseif ($number === 103): ?>
                        <?= h($game['home']) ?>与<?= h($game['away']) ?>在<?= h($game['city']) ?>交手。<br>两队合计打入 <?= (int)$game['home_score'] + (int)$game['away_score'] ?> 球，决出本届世界杯季军。
                    <?php else: ?>
                        <?= h($game['match_date']) ?>，<?= h($game['city']) ?>。<br><?= h($game['home']) ?>与<?= h($game['away']) ?>踢响本届世界杯的第一场比赛。
                    <?php endif ?></p>
                    <div class="cover-actions">
                        <a class="cover-primary" href="<?= h($matchUrl) ?>"><?= $number === 1 ? '查看揭幕战' : ($number === 104 ? '打开淘汰赛图谱' : '查看季军赛对阵') ?> <?= sport_icon('arrow',17) ?></a>
                        <a class="cover-secondary" href="<?= h($teamUrl) ?>">追踪<?= h($game['home']) ?>征程 <?= sport_icon('diagonal',14) ?></a>
                    </div>
                </div>
                <div class="cover-notes"><span><i aria-hidden="true"></i> 加拿大 · 墨西哥 · 美国</span><span class="atlas-hint"><span class="atlas-desktop-hint">按住左键拖动球面</span><span class="atlas-touch-hint">横向拖动球面</span></span></div>
            </div>
        </div>
        <div class="final-slip" role="group" aria-label="<?= h($edition['label']) ?>赛果">
            <div class="wrap slip-inner">
                <div class="slip-title"><span><?= h($edition['en']) ?></span><strong><?= h($edition['label']) ?>赛果</strong></div>
                <div class="slip-sides">
                    <a href="<?= h($teamUrl) ?>"><small><?= h($game['home_code']) ?></small><b><?= h($game['home']) ?></b></a>
                    <strong class="slip-score"><?= h($game['home_score']) ?><i>:</i><?= h($game['away_score']) ?></strong>
                    <a href="<?= h(url('journey',['team'=>$game['away_code']])) ?>"><small><?= h($game['away_code']) ?></small><b><?= h($game['away']) ?></b></a>
                </div>
                <div class="slip-location"><time datetime="<?= h($game['match_date']) ?>"><?= h(str_replace('-','.',$game['match_date'])) ?></time><span><?= h($game['venue']) ?></span></div>
                <a class="slip-detail" href="<?= h($matchUrl) ?>"><?= $number === 1 ? '查看赛果' : '查看对阵' ?> <?= sport_icon('diagonal',15) ?></a>
            </div>
        </div>
    </div>
    <?php endforeach ?>
    <div class="replay-desk" hidden>
        <div class="replay-controls wrap">
            <span class="replay-heading">赛事回顾</span>
            <div class="replay-picks" role="group" aria-label="选择场次">
                <?php foreach ($editions as $number=>$edition): ?>
                <button type="button" data-replay-pick aria-controls="replay-<?= $number ?>" aria-pressed="<?= $number === array_key_first($editions) ? 'true' : 'false' ?>"><?= h($edition['label']) ?></button>
                <?php endforeach ?>
            </div>
            <button type="button" data-replay-toggle data-state="paused"><span data-replay-label>播放</span></button>
        </div>
    </div>
    <span class="replay-sr-only" data-replay-status role="status" aria-live="polite"></span>
</section>
<?php endif ?>
