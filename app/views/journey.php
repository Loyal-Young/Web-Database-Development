<?php
/**
 * 北美看台 · 球队征程视图
 * 球队选择、可访问的累计进失球图，以及按指定球队视角阅读的比赛时间线。
 */
?>
<article class="journey">
    <header class="journey-heading">
        <h1>球队征程</h1>
        <?php if ($nation): ?>
        <form class="journey-switch" action="index.php" method="get">
            <input type="hidden" name="page" value="journey">
            <label for="journey-team">切换球队</label>
            <select id="journey-team" name="team">
                <?php foreach ($roster as $entry): ?>
                <option value="<?= h($entry['code']) ?>" <?= $entry['code'] === $nation['code'] ? 'selected' : '' ?>><?= h($entry['group_name'] ? $entry['group_name'].' 组 · ' : '') ?><?= h($entry['name'].' / '.$entry['code']) ?></option>
                <?php endforeach ?>
            </select>
            <button type="submit">查看 <span aria-hidden="true">↗</span></button>
        </form>
        <?php endif ?>
    </header>
    <?php if (!$nation): ?>
    <p class="journey-empty">暂未收录参赛球队。</p>
    <?php else: ?>
    <section class="journey-profile" aria-label="<?= h($nation['name']) ?>队赛事档案">
        <div class="journey-identity">
            <div class="journey-teamcode"><?= h($nation['code']) ?> <i></i> <span><?= h($nation['group_name'] ? $nation['group_name'].' 组' : '世界杯') ?></span></div>
            <h2><?= h($nation['name']) ?></h2>
            <a class="journey-squad-link" data-squad-team="<?= h($nation['code']) ?>" href="<?= h(url('squad',['team'=>$nation['code']])) ?>"><?= sport_icon('people',17) ?> 球队资料与阵容 <span aria-hidden="true">↗</span></a>
            <p class="journey-finish"><?= h($finish) ?><span>2026 世界杯</span></p>
            <?php if ($games): ?>
            <p class="journey-dates">
                <time datetime="<?= h($games[0]['match_date']) ?>"><?= h(str_replace('-', '.', $games[0]['match_date'])) ?></time>
                <span aria-hidden="true">—</span>
                <time datetime="<?= h($games[array_key_last($games)]['match_date']) ?>"><?= h(str_replace('-','.',substr($games[array_key_last($games)]['match_date'],5))) ?></time>
            </p>
            <?php endif ?>
        </div>
        <?php if ($games):
            $n = count($games);
            $ceiling = max(2, (int)(ceil(max($record['gf'], $record['ga']) / 2) * 2));
            $plotX = static fn (int $i): int => $n === 1 ? 238 : (int)round(34 + $i * 410 / ($n - 1));
            $plotY = static fn (int $goals): int => (int)round(132 - 115 * $goals / $ceiling);
            $lines = [];
            foreach (['gf','ga'] as $metric) {
                $points = [];
                foreach ($games as $i => $game) {
                    $points[] = $plotX($i).','.$plotY($game['running_'.$metric]);
                }
                $lines[$metric] = implode(' ', $points);
            }
            ?>
        <figure class="journey-chart">
            <figcaption>累计进失球</figcaption>
            <div class="journey-legend"><span>进球 <b><?= h($record['gf']) ?></b></span><span>失球 <b><?= h($record['ga']) ?></b></span></div>
            <svg viewBox="0 0 470 162" role="group" aria-labelledby="journey-plot-title">
                <title id="journey-plot-title">累计进失球趋势，选择场次查看对应比赛</title>
                <?php foreach ([0, intdiv($ceiling,2), $ceiling] as $tick): ?>
                <line class="journey-rule" x1="34" x2="444" y1="<?= $plotY($tick) ?>" y2="<?= $plotY($tick) ?>"/>
                <text x="22" y="<?= $plotY($tick) + 4 ?>" text-anchor="end"><?= $tick ?></text>
                <?php endforeach ?>
                <polyline class="journey-line-scored" points="<?= h($lines['gf']) ?>"/>
                <polyline class="journey-line-allowed" points="<?= h($lines['ga']) ?>"/>
                <?php foreach ($games as $i => $game):
                    $x = $plotX($i);
                    $target = 'journey-match-'.$game['number'];
                    $tip = '第 '.($i + 1).' 场，对阵'.$game['opponent'].'，累计进 '.$game['running_gf'].' 球、失 '.$game['running_ga'].' 球';
                    ?>
                <a href="#<?= h($target) ?>" aria-label="<?= h($tip) ?>" class="journey-plot-link">
                    <title><?= h($tip) ?></title>
                    <rect x="<?= $x - 16 ?>" y="10" width="32" height="150" rx="2"/>
                    <circle class="journey-point-for" cx="<?= $x ?>" cy="<?= $plotY($game['running_gf']) ?>" r="3"/>
                    <circle class="journey-point-against" cx="<?= $x ?>" cy="<?= $plotY($game['running_ga']) ?>" r="2.5"/>
                    <text x="<?= $x ?>" y="153" text-anchor="middle"><?= $i+1 ?></text>
                </a>
                <?php endforeach ?>
            </svg>
            <span class="journey-chart-note">横轴为出场顺序，可选场次查看赛果</span>
        </figure>
        <?php endif ?>
    </section>
    <?php if ($games): ?>
    <dl class="journey-stats">
        <div><dt>出场</dt><dd><?= count($games) ?><small>场</small></dd></div>
        <div><dt>胜 / 平 / 负</dt><dd><?= $record['wins'] ?><i>/</i><?= $record['draws'] ?><i>/</i><?= $record['losses'] ?></dd></div>
        <div><dt>进球 / 失球</dt><dd><?= $record['gf'] ?><i>/</i><?= $record['ga'] ?></dd></div>
        <div><dt>净胜球</dt><dd><?= sprintf('%+d', $record['gf'] - $record['ga']) ?></dd></div>
    </dl>
    <section class="journey-ledger" aria-labelledby="journey-results">
        <div class="journey-ledger-head">
            <h2 id="journey-results">逐场赛果</h2>
            <div class="journey-phases" hidden aria-label="筛选比赛阶段" role="group">
                <button type="button" data-phase="all" aria-pressed="true">全部</button>
                <button type="button" data-phase="group" aria-pressed="false">小组赛</button>
                <button type="button" data-phase="knockout" aria-pressed="false">淘汰赛</button>
            </div>
        </div>
        <p class="journey-context">比分按<?= h($nation['name']) ?>在前显示。点球大战单列，胜平负按比赛比分统计。开球时间为球场当地时间。</p>
        <ol class="journey-list">
            <?php foreach ($games as $game):
                $phase = $game['group_name'] === null ? 'knockout' : 'group';
                ?>
            <li id="journey-match-<?= h($game['number']) ?>" data-journey-phase="<?= $phase ?>">
                <div class="journey-match-date">
                    <time datetime="<?= h($game['match_date']) ?>"><?= h(str_replace('-','.',substr($game['match_date'],5))) ?></time>
                    <span><?= h($game['kickoff']) ?></span>
                </div>
                <div class="journey-match-stage">
                    <span class="journey-dot"></span><b><?= h($game['stage']) ?></b>
                    <small><?= h($game['group_name'] ? $game['group_name'].' 组 · ' : '') ?>第 <?= h($game['number']) ?> 场</small>
                </div>
                <div class="journey-match-score">
                    <b><?= h($game['gf']) ?><i>:</i><?= h($game['ga']) ?></b>
                    <?php if ($game['pens_for'] !== null): ?><small>点球 <?= h($game['pens_for']) ?> : <?= h($game['pens_against']) ?></small><?php endif ?>
                </div>
                <div class="journey-match-other">
                    <a data-squad-team="<?= h($game['opponent_code']) ?>" href="<?= h(url('squad',['team'=>$game['opponent_code']])) ?>" aria-label="<?= h('查看'.$game['opponent'].'球队资料与阵容') ?>"><?= h($game['opponent']) ?> <span aria-hidden="true">↗</span></a>
                    <small><?= h($game['venue']) ?></small>
                </div>
                <span class="journey-result <?= $game['decision'] > 0 ? 'won' : ($game['decision'] < 0 ? 'lost' : 'drew') ?>"><?= h($game['pens_for'] === null ? $game['result'] : ($game['decision'] > 0 ? '点胜' : '点负')) ?></span>
            </li>
            <?php endforeach ?>
        </ol>
        <p class="journey-no-games" hidden>这支球队没有该阶段的出场记录。</p>
        <p class="journey-showing" aria-live="polite">显示 <?= count($games) ?> 场比赛</p>
    </section>
    <?php else: ?><p class="journey-empty">这支球队暂未收录比赛。</p><?php endif ?>
    <?php endif ?>
</article>
