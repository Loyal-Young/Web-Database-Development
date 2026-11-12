<?php
/**
 * 北美看台 · 淘汰赛晋级树、比赛定位及球队征程入口。
 */
if (!$games): ?>
    <h1>淘汰赛图谱</h1><p>尚无淘汰赛场次。</p>
<?php return; endif;
$fixtureUrl = static fn($n) => url('bracket',['match'=>$n]);
$renderCard = static function (array $game, string $activeId = '') use ($selected,$fixtureUrl,$fullOpeningRound): void {
    $active = $game['number'] === $selected['number'];
    $href = $fixtureUrl($game['number']);
    if ($fullOpeningRound && $game['stage_id'] === $selected['stage_id']) {
        $href .= '#bk-detail';
    }
    ?>
    <article class="bk-game<?= $active ? ' bk-selected' : '' ?>" <?php if ($active && $activeId): ?>id="<?= h($activeId) ?>"<?php endif ?> data-bk-teams="<?= h($game['home_code'].' '.$game['away_code']) ?>">
        <span class="bk-game-meta"><a class="bk-match-link" href="<?= h($href) ?>" <?= $active ? 'aria-current="true"' : '' ?> aria-label="<?= h('查看第'.$game['number'].'场：'.$game['home'].'对'.$game['away']) ?>">M<?= h(str_pad((string)$game['number'],3,'0',STR_PAD_LEFT)) ?> <span aria-hidden="true">↗</span></a><time datetime="<?= h($game['match_date']) ?>"><?= h(str_replace('-','.',substr($game['match_date'],5))) ?></time></span>
        <?php foreach (['home','away'] as $side): $won = $game['winner_side'] === $side; ?>
        <span class="bk-team-row <?= $won ? 'bk-winner' : '' ?>">
            <span class="bk-code"><?= h($game[$side.'_code']) ?></span><a class="bk-team-name" data-squad-team="<?= h($game[$side.'_code']) ?>" href="<?= h(url('squad',['team'=>$game[$side.'_code']])) ?>" aria-label="<?= h('查看'.$game[$side].'球队资料与阵容') ?>"><?= h($game[$side]) ?></a>
            <span class="bk-score"><?= h($game[$side.'_score']) ?><?= $won ? '<span class="bk-sr">，胜方</span>' : '' ?></span>
        </span>
        <?php endforeach ?>
        <?php if ($game['home_penalties'] !== null): ?><span class="bk-penalties">点球 <?= h($game['home_penalties'].'–'.$game['away_penalties']) ?></span><?php endif ?>
    </article>
<?php };
$penaltyCount = count(array_filter($games,static fn($g) => $g['home_penalties'] !== null));
$selectedLabel = 'M'.str_pad((string)$selected['number'],3,'0',STR_PAD_LEFT);
if ($fullOpeningRound) {
    $openingRound = $rounds[$selected['stage_id']];
    $teamCount = count(array_unique(array_merge(array_column($openingRound,'home_code'), array_column($openingRound,'away_code'))));
}
?>
<section class="bk-page" aria-labelledby="bk-title">
    <header class="bk-heading">
        <div><span class="bk-eyebrow" lang="en">KNOCKOUT BRACKET</span><h1 id="bk-title">淘汰赛图谱</h1><p>沿连线回看晋级路径，点击队名查看球队资料与阵容。</p></div>
        <div class="bk-summary"><div><b><?= h(count($games)) ?></b><small>淘汰赛场次</small></div><div><b><?= h(str_pad((string)$penaltyCount,2,'0',STR_PAD_LEFT)) ?></b><small>点球决胜</small></div></div>
    </header>
    <div class="bk-controls">
        <nav class="bk-rounds" aria-label="选择淘汰赛轮次">
            <?php foreach ($rounds as $stageId=>$round): $isCurrent=$stageId===$selected['stage_id']; ?>
            <a href="<?= h($fixtureUrl($isCurrent ? $selected['number'] : $round[0]['number'])) ?>" <?= $isCurrent ? 'aria-current="page"' : '' ?>><?= h($round[0]['stage']) ?></a>
            <?php endforeach ?>
        </nav>
        <form class="bk-locate" method="get" action="index.php">
            <input type="hidden" name="page" value="bracket">
            <label for="bk-match">定位场次</label>
            <select name="match" id="bk-match">
                <?php foreach ($rounds as $round): ?><optgroup label="<?= h($round[0]['stage']) ?>">
                    <?php foreach ($round as $game): ?><option value="<?= h($game['number']) ?>" <?= $game['number'] === $selected['number'] ? 'selected' : '' ?>>M<?= h(str_pad((string)$game['number'],3,'0',STR_PAD_LEFT).' · '.$game['home'].' / '.$game['away']) ?></option><?php endforeach ?>
                </optgroup><?php endforeach ?>
            </select>
            <button type="submit">查看</button>
        </form>
    </div>
    <div class="bk-board" id="bk-board">
        <div class="bk-board-title">
            <?php if ($fullOpeningRound): ?>
            <div class="bk-overview-heading"><h2><?= h($selected['stage']) ?></h2><p><?= h(count($openingRound)) ?> 场比赛 · <?= h($teamCount) ?> 支球队</p></div>
            <div class="bk-overview-jumps">
                <a class="bk-board-note bk-jump-tree" href="#bk-current-tree"><i></i>定位 <?= h($selectedLabel) ?></a>
                <a class="bk-board-note bk-jump-list" href="#bk-current-list"><i></i>定位 <?= h($selectedLabel) ?></a>
                <a href="#bk-detail">场次详情 ↓</a>
            </div>
            <?php else: ?>
            <h2 class="bk-desktop-heading"><?= h($columns[0][0]['stage']) ?><?php if (count($columns)>1): ?><span aria-hidden="true">→</span><?= h($columns[count($columns)-1][0]['stage']) ?><?php endif ?></h2>
            <h2 class="bk-mobile-heading"><?php if ($selected['home_previous']): ?><?= h($games[$selected['home_previous']]['stage']) ?><span aria-hidden="true">→</span><?php endif ?><?= h($selected['stage']) ?></h2>
            <span class="bk-board-note"><i></i>当前场次 <?= h($selectedLabel) ?></span>
            <?php endif ?>
        </div>
        <div class="bk-tree" style="--bk-columns:<?= count($columns) ?>">
            <?php foreach ($columns as $i=>$round): ?>
            <div class="bk-round <?= $i===0 ? 'bk-first' : '' ?> <?= $i === count($columns)-1 ? 'bk-last' : '' ?>">
                <h3><?= h($round[0]['stage']) ?></h3>
                <div class="bk-slots" style="--bk-count:<?= count($round) ?>">
                    <?php foreach ($round as $game): ?><div class="bk-slot"><?php $renderCard($game,'bk-current-tree'); ?></div><?php endforeach ?>
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <div class="bk-mobile-tree">
            <?php if ($fullOpeningRound): ?>
                <div class="bk-mobile-all"><?php foreach ($openingRound as $game) { $renderCard($game,'bk-current-list'); } ?></div>
            <?php else: ?>
            <?php if ($selected['home_previous']): ?>
                <h3>晋级来源<span><?= h($games[$selected['home_previous']]['stage']) ?></span></h3>
                <div class="bk-mobile-feeds"><?php $renderCard($games[$selected['home_previous']]); $renderCard($games[$selected['away_previous']]); ?></div>
            <?php endif ?>
            <h3>当前场次<span><?= h($selected['stage']) ?></span></h3>
            <?php $renderCard($selected); ?>
            <?php endif ?>
        </div>
        <?php if ($selected['stage_id'] === 6): ?><p class="bk-branch-note">季军赛的两支球队来自两场半决赛的负方。</p><?php endif ?>
    </div>
    <section class="bk-inspector" id="bk-detail" aria-label="当前比赛详情" tabindex="-1">
        <div class="bk-inspector-heading"><span class="bk-eyebrow">MATCH <?= h(str_pad((string)$selected['number'],3,'0',STR_PAD_LEFT)) ?></span><h2><?= h($selected['stage']) ?>场次档案</h2><p><?= h($selected['match_date'].' · '.$selected['kickoff']) ?> 当地时间</p><p><?= h($selected['venue']) ?></p><?php if ($fullOpeningRound): ?><a class="bk-back" href="#bk-board">返回全轮对阵 ↑</a><?php endif ?></div>
        <div class="bk-paths">
        <?php foreach (['home','away'] as $side):
            $won = $selected['winner_side'] === $side;
            $next = $selected[$side.'_next'];
            $place = $selected['stage_id']===7 ? ($won?'冠军':'亚军') : ($selected['stage_id']===6 ? ($won?'季军':'第四名') : '止步'.$selected['stage']); ?>
            <div class="bk-path">
                <a class="bk-path-team" data-squad-team="<?= h($selected[$side.'_code']) ?>" href="<?= h(url('squad',['team'=>$selected[$side.'_code']])) ?>"><small><?= h($selected[$side.'_code']) ?></small><b><?= h($selected[$side]) ?></b><span>资料与阵容 ↗</span></a>
                <?php if ($next): ?><a class="bk-next" href="<?= h($fixtureUrl($next)) ?>"><?= $won ? '晋级' : '转入' ?><?= h($games[$next]['stage']) ?> <b>M<?= h(str_pad((string)$next,3,'0',STR_PAD_LEFT)) ?> →</b></a>
                <?php else: ?><span class="bk-place"><?= h($place) ?></span><?php endif ?>
            </div>
        <?php endforeach ?>
        </div>
    </section>
</section>
