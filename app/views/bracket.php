<?php
/**
 * NKU观球台 · bracket.php
 * 所属模块：淘汰赛。
 * MVC 层级：View（视图）。
 * 实际职责：渲染淘汰赛卡片、晋级分支、季军赛以及缩放和区域切换控件。
 */
$renderCard = static function (array $m, string $branch, string $variant = 'normal'): void {
    $winner = (string)($m['winner_side'] ?? 'home');
    $homeWon = $winner === 'home';
    $awayWon = $winner === 'away';
    $hs = (int)$m['home_score'];
    $as = (int)$m['away_score'];
    $hasPen = $m['home_penalties'] !== null && $m['home_penalties'] !== '';
    $classes = 'b-card' . ($variant === 'final' ? ' is-final' : ($variant === 'third' ? ' is-third' : ''));
    $titleTip = trim($m['stage'] . ' · ' . $m['match_date'] . ' ' . $m['kickoff'] . ' · ' . $m['venue']);
    ?>
    <article
        class="<?= $classes ?>"
        title="<?= h($titleTip) ?>"
        data-match-card
        data-match-number="<?= (int)$m['number'] ?>"
        data-branch="<?= h($branch) ?>"
        data-home-prev="<?= $variant === 'third' ? '' : h((string)($m['home_previous'] ?? '')) ?>"
        data-away-prev="<?= $variant === 'third' ? '' : h((string)($m['away_previous'] ?? '')) ?>"
    >
        <div class="b-card-rows">
            <div class="b-row <?= $homeWon ? 'is-winner' : 'is-loser' ?>">
                <a class="b-team-link" href="<?= h(url('journey', ['team' => $m['home_code']])) ?>">
                    <span><?= h($m['home']) ?></span>
                </a>
                <span class="b-score"><?= $hs ?></span>
            </div>
            <div class="b-row <?= $awayWon ? 'is-winner' : 'is-loser' ?>">
                <a class="b-team-link" href="<?= h(url('journey', ['team' => $m['away_code']])) ?>">
                    <span><?= h($m['away']) ?></span>
                </a>
                <span class="b-score"><?= $as ?></span>
            </div>
        </div>
        <?php if ($hasPen): ?>
            <div class="b-pen-foot">点球 <?= (int)$m['home_penalties'] ?> - <?= (int)$m['away_penalties'] ?></div>
        <?php endif ?>
    </article>
    <?php
};

$leftTitles = [1 => '1/16决赛', 2 => '1/8决赛', 3 => '1/4决赛', 4 => '半决赛'];
$rightTitles = [4 => '半决赛', 3 => '1/4决赛', 2 => '1/8决赛', 1 => '1/16决赛'];

$champ = $finalMatch ? (($finalMatch['winner_side'] === 'home') ? ['name' => $finalMatch['home'], 'code' => $finalMatch['home_code']] : ['name' => $finalMatch['away'], 'code' => $finalMatch['away_code']]) : ['name' => '西班牙', 'code' => 'ESP'];
$runner = $finalMatch ? (($finalMatch['winner_side'] === 'home') ? ['name' => $finalMatch['away'], 'code' => $finalMatch['away_code']] : ['name' => $finalMatch['home'], 'code' => $finalMatch['home_code']]) : ['name' => '阿根廷', 'code' => 'ARG'];
$thirdPlace = $thirdMatch ? (($thirdMatch['winner_side'] === 'home') ? ['name' => $thirdMatch['home'], 'code' => $thirdMatch['home_code']] : ['name' => $thirdMatch['away'], 'code' => $thirdMatch['away_code']]) : ['name' => '英格兰', 'code' => 'ENG'];
$fourthPlace = $thirdMatch ? (($thirdMatch['winner_side'] === 'home') ? ['name' => $thirdMatch['away'], 'code' => $thirdMatch['away_code']] : ['name' => $thirdMatch['home'], 'code' => $thirdMatch['home_code']]) : ['name' => '法国', 'code' => 'FRA'];
$finalDateShort = $finalMatch ? str_replace('-', '.', substr((string)$finalMatch['match_date'], 5)) : '07.19';
?>

<section class="bracket-head-bar">
    <div class="bracket-head-left">
        <h1>赛程与淘汰赛</h1>
        <div class="subtab-bar" role="tablist" aria-label="赛程视图切换">
            <a class="subtab is-active" href="<?= h(url('bracket')) ?>" aria-current="page">全景淘汰赛</a>
            <a class="subtab" href="<?= h(url('matches')) ?>">全部 104 场赛程</a>
        </div>
    </div>
</section>

<section class="bracket-window" aria-label="32强至决赛交互式缩放视图窗口">
    <header class="bracket-win-bar">
        <div class="bracket-win-focus" role="group" aria-label="快速视角定位">
            <button class="win-pill is-active" type="button" data-bracket-focus="fit">全景视野</button>
            <button class="win-pill" type="button" data-bracket-focus="left">左半区</button>
            <button class="win-pill" type="button" data-bracket-focus="center">半决赛与决赛</button>
            <button class="win-pill" type="button" data-bracket-focus="right">右半区</button>
        </div>

        <div class="bracket-win-legend">
            <span><i class="legend-dot is-win"></i>胜方高亮</span>
            <span class="win-tip">支持滚轮 / 双指缩放与拖拽</span>
        </div>

        <div class="bracket-win-zoom" aria-label="窗口缩放控制">
            <button class="zoom-btn" type="button" data-zoom-action="out" aria-label="缩小">−</button>
            <span class="zoom-readout" id="bracket-zoom-label">100%</span>
            <button class="zoom-btn" type="button" data-zoom-action="in" aria-label="放大">+</button>
            <span class="zoom-sep" aria-hidden="true"></span>
            <button class="zoom-btn" type="button" data-zoom-action="fit">适应窗口</button>
        </div>
    </header>

    <div class="bracket-viewport" id="bracket-viewport">
        <div class="bracket-canvas" id="bracket-canvas">
            <svg class="bracket-wires" id="bracket-wires" aria-hidden="true"></svg>
            <div class="bracket-board">
                <?php foreach ([1, 2, 3, 4] as $d): ?>
                    <div class="bracket-col">
                        <div class="bracket-col-head"><?= h($leftTitles[$d]) ?></div>
                        <div class="bracket-slots">
                            <?php foreach ($leftRounds[$d] ?? [] as $m) { $renderCard($m, 'left', 'normal'); } ?>
                        </div>
                    </div>
                <?php endforeach ?>

                <div class="bracket-col is-center-col">
                    <div class="bracket-col-head">决赛 · 季军赛</div>
                    <div class="bracket-center-slots">
                        <?php if ($finalMatch): ?>
                            <div class="center-stage-block">
                                <span class="center-stage-label">决赛</span>
                                <?php $renderCard($finalMatch, 'center', 'final'); ?>
                                <p class="center-champ-line">2026 冠军 · <?= h($champ['name']) ?> · <?= h($finalDateShort) ?></p>
                            </div>
                        <?php endif ?>

                        <?php if ($thirdMatch): ?>
                            <div class="center-stage-block">
                                <span class="center-stage-label is-bronze">季军赛</span>
                                <?php $renderCard($thirdMatch, 'center', 'third'); ?>
                            </div>
                        <?php endif ?>
                    </div>
                </div>

                <?php foreach ([4, 3, 2, 1] as $d): ?>
                    <div class="bracket-col">
                        <div class="bracket-col-head"><?= h($rightTitles[$d]) ?></div>
                        <div class="bracket-slots">
                            <?php foreach ($rightRounds[$d] ?? [] as $m) { $renderCard($m, 'right', 'normal'); } ?>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>

<section class="bracket-podium-strip" aria-label="本届四强最终名次">
    <a class="podium-item is-gold" href="<?= h(url('journey', ['team' => $champ['code']])) ?>">
        <span class="podium-rank">冠军</span>
        <strong><?= h($champ['name']) ?></strong>
    </a>
    <a class="podium-item" href="<?= h(url('journey', ['team' => $runner['code']])) ?>">
        <span class="podium-rank">亚军</span>
        <strong><?= h($runner['name']) ?></strong>
    </a>
    <a class="podium-item" href="<?= h(url('journey', ['team' => $thirdPlace['code']])) ?>">
        <span class="podium-rank">季军</span>
        <strong><?= h($thirdPlace['name']) ?></strong>
    </a>
    <a class="podium-item" href="<?= h(url('journey', ['team' => $fourthPlace['code']])) ?>">
        <span class="podium-rank">第四名</span>
        <strong><?= h($fourthPlace['name']) ?></strong>
    </a>
</section>
