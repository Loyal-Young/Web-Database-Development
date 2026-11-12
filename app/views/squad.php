<?php
/**
 * 北美看台 · 球队档案视图
 * 同时用于独立页面和侧栏面板，按实际收录位置展示球员名册及来源。
 */
$squadUid = 'squad-' . bin2hex(random_bytes(4));
$players = $squad['players'] ?? [];
$positions = ['GK'=>'门将','DF'=>'后卫','MF'=>'中场','FW'=>'前锋','UNK'=>'位置待补充'];
$positionEnglish = ['GK'=>'GOALKEEPERS','DF'=>'DEFENDERS','MF'=>'MIDFIELDERS','FW'=>'FORWARDS','UNK'=>'PLAYERS'];
$groups = array_fill_keys(array_keys($positions), []);
foreach ($players as $player) {
    $position = isset($positions[$player['position'] ?? '']) ? $player['position'] : 'UNK';
    $groups[$position][] = $player;
}
$sourceUrl = (string)($squad['source_url'] ?? '');
$sourceIsLink = preg_match('~^https?://~i', $sourceUrl) === 1;
$sourceTitle = $squad['source_title'] ?? '';
$squadStatus = $squad['status'] ?? '';
$statusLabels = ['official'=>'FIFA 官方参赛名单','verified'=>'已核验名册','complete'=>'已收录名册','partial'=>'部分收录','unavailable'=>'名册暂未收录','missing'=>'名册暂未收录'];
$squadStatus = $statusLabels[$squadStatus] ?? $squadStatus;
?>
<article class="squad-profile" data-squad-profile data-squad-name="<?= h($nation['name']) ?>">
    <header class="squad-hero">
        <div class="squad-watermark" aria-hidden="true"><?= h($nation['code']) ?></div>
        <div class="squad-kicker"><span>NATIONAL TEAM</span><span>2026</span></div>
        <div class="squad-identity">
            <div>
                <div class="squad-codeline"><span><?= h($nation['code']) ?></span><i></i><span><?= h($nation['group_name'] ? $nation['group_name'].' 组' : '世界杯') ?></span><?php if (!empty($squad['confederation'])): ?><i></i><span><?= h($squad['confederation']) ?></span><?php endif ?></div>
                <h1><?= h($nation['name']) ?></h1>
                <p class="squad-finish"><span><?= h($finish) ?></span>2026 世界杯赛事档案</p>
            </div>
            <svg class="squad-crest" viewBox="0 0 84 106" fill="none" aria-hidden="true"><path d="M42 3 76 15v42c0 20-16 34-34 46C24 91 8 77 8 57V15Z" stroke="currentColor"/><path d="M42 10 69 20v37c0 16-13 29-27 39C28 86 15 73 15 57V20Z" stroke="currentColor" stroke-opacity=".35"/><circle cx="42" cy="48" r="18" stroke="currentColor"/><path d="m42 37 10 7-4 12H36l-4-12Zm0-7v7m10 7 8-2M48 56l5 7M36 56l-5 7m1-19-8-2M32 78h20" stroke="currentColor"/></svg>
        </div>
        <dl class="squad-hero-stats">
            <div><dt>比赛场次</dt><dd><?= count($games) ?><small>场</small></dd></div>
            <div><dt>进球 / 失球</dt><dd><?= h($record['gf']) ?><i>/</i><?= h($record['ga']) ?></dd></div>
            <div><dt>收录球员</dt><dd><?= count($players) ?><small>人</small></dd></div>
        </dl>
    </header>
    <div class="squad-content">
        <div class="squad-tabs" role="group" aria-label="球队档案内容" hidden>
            <button type="button" data-squad-tab="roster" aria-pressed="true" aria-controls="<?= $squadUid ?>-roster">球队阵容 <span><?= count($players) ?></span></button>
            <button type="button" data-squad-tab="overview" aria-pressed="false" aria-controls="<?= $squadUid ?>-overview">球队概览</button>
        </div>
        <section class="squad-section" data-squad-section="roster" id="<?= $squadUid ?>-roster" aria-labelledby="<?= $squadUid ?>-roster-title">
            <div class="squad-section-heading"><div><span class="squad-eyebrow">SQUAD LIST</span><h2 id="<?= $squadUid ?>-roster-title">球员名册</h2></div><?php if (!empty($squad['coach'])): ?><div class="squad-coach"><span>主教练</span><strong><?= h($squad['coach']) ?></strong></div><?php endif ?></div>
            <?php if ($players): ?>
            <p class="squad-roster-note"><?= $squadStatus ? h($squadStatus).' · ' : '' ?>非单场首发。球员姓名保留官方拼写，俱乐部以报名名单为准。</p>
            <?php if (array_filter($players, static fn($player) => !empty($player['photo']))): ?><p class="squad-photo-note">点击球员头像可放大查看照片。</p><?php endif ?>
            <div class="squad-tools" hidden>
                <label class="squad-search" for="<?= $squadUid ?>-search"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg><span class="squad-sr">搜索球员、号码或俱乐部</span><input id="<?= $squadUid ?>-search" type="search" data-squad-search placeholder="搜索球员、号码或俱乐部" autocomplete="off" maxlength="100"></label>
                <div class="squad-positions" role="group" aria-label="按球员位置筛选"><button type="button" data-squad-position="all" aria-pressed="true">全部</button><?php foreach ($positions as $key=>$label): if (!$groups[$key]) continue; ?><button type="button" data-squad-position="<?= $key ?>" aria-pressed="false"><?= h($label) ?><span><?= count($groups[$key]) ?></span></button><?php endforeach ?></div>
            </div>
            <div class="squad-roster">
                <?php foreach ($groups as $position=>$entries): if (!$entries) continue; ?>
                <section class="squad-player-group" data-squad-group="<?= $position ?>" aria-labelledby="<?= $squadUid.'-'.$position ?>">
                    <h3 id="<?= $squadUid.'-'.$position ?>"><span><?= h($positions[$position]) ?> <small><?= h($positionEnglish[$position]) ?></small></span><b><?= count($entries) ?></b></h3>
                    <ul>
                    <?php foreach ($entries as $player): ?>
                        <li class="squad-player" data-squad-player data-position="<?= $position ?>" data-search="<?= h(($player['number'] ?? '').' '.$player['name'].' '.($player['club'] ?? '')) ?>">
                            <span class="squad-portrait" data-player-photo-slot>
                                <span class="squad-shirt" data-player-photo-fallback tabindex="-1" <?= !empty($player['photo']) ? 'aria-hidden="true"' : '' ?> aria-label="<?= isset($player['number']) ? h('球衣号码 '.$player['number']) : '号码未收录' ?>"><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="m16 5-11 7 5 11 6-3v23h24V20l6 3 5-11-11-7-7 5h-10Z" transform="translate(-4) scale(.98 1)" stroke="currentColor"/></svg><b><?= isset($player['number']) ? h($player['number']) : '—' ?></b></span>
                                <?php if (!empty($player['photo'])): ?>
                                <a class="squad-photo-link" href="<?= h($player['photo']) ?>" data-player-photo data-photo-name="<?= h($player['name']) ?>" data-photo-meta="<?= h($nation['name'].' · '.(isset($player['number']) ? $player['number'].' 号 · ' : '').$positions[$position]) ?>" data-photo-source="<?= h($player['photo_source'] ?? '') ?>" data-photo-credit="<?= h($player['photo_credit'] ?? '') ?>" data-photo-caption="<?= h($player['photo_caption'] ?? '') ?>" aria-label="<?= h('放大查看'.$player['name'].'的球员照片') ?>">
                                    <img data-player-thumb src="<?= h($player['photo']) ?>" alt="<?= h($player['name'].'球员照片') ?>" width="52" height="78" loading="lazy" decoding="async"><b class="squad-photo-number" aria-label="球衣号码"><?= isset($player['number']) ? h($player['number']) : '—' ?></b><span class="squad-photo-expand" aria-hidden="true">↗</span>
                                </a>
                                <?php endif ?>
                            </span>
                            <span class="squad-player-identity"><strong><?= h($player['name']) ?></strong><span><?= h($player['club'] ?: '原名单未注明俱乐部') ?></span></span>
                            <span class="squad-player-position"><?= h($position === 'UNK' ? '—' : $position) ?></span>
                        </li>
                    <?php endforeach ?>
                    </ul>
                </section>
                <?php endforeach ?>
            </div>
            <p class="squad-filter-empty" hidden>没有找到匹配球员，请调整搜索词或位置筛选。</p>
            <p class="squad-showing" aria-live="polite" hidden>显示全部 <?= count($players) ?> 名球员</p>
            <?php else: ?>
            <div class="squad-empty"><span aria-hidden="true">—</span><h3>球员名册暂未收录</h3><p>这支球队的赛事记录已可查看。取得可核验的名单后，将在此展示球员号码、位置和俱乐部。</p></div>
            <?php endif ?>
        </section>
        <section class="squad-section squad-overview" data-squad-section="overview" id="<?= $squadUid ?>-overview" aria-labelledby="<?= $squadUid ?>-overview-title">
            <div class="squad-section-heading"><div><span class="squad-eyebrow">TOURNAMENT RECORD</span><h2 id="<?= $squadUid ?>-overview-title">本届赛事表现</h2></div><span class="squad-result-label"><?= h($finish) ?></span></div>
            <?php if (!empty($squad['description'])): ?><p class="squad-description"><?= h($squad['description']) ?></p><?php endif ?>
            <dl class="squad-record"><div><dt>胜</dt><dd><?= h($record['wins']) ?></dd></div><div><dt>平</dt><dd><?= h($record['draws']) ?></dd></div><div><dt>负</dt><dd><?= h($record['losses']) ?></dd></div><div><dt>净胜球</dt><dd><?= sprintf('%+d', $record['gf'] - $record['ga']) ?></dd></div></dl>
            <p class="squad-record-note">胜平负按比赛比分统计，点球大战单独列示。</p>
            <div class="squad-fixtures-heading"><h3>赛事足迹</h3><a href="<?= h(url('journey',['team'=>$nation['code']])) ?>">完整征程 ↗</a></div>
            <ol class="squad-fixtures">
                <?php foreach ($games as $game): ?>
                <li><time datetime="<?= h($game['match_date']) ?>"><?= h(str_replace('-','.',substr($game['match_date'],5))) ?><small><?= h($game['stage']) ?></small></time><span class="squad-fixture-opponent">对阵 <b><?= h($game['opponent']) ?></b></span><span class="squad-fixture-score"><?= h($game['gf']) ?><i>:</i><?= h($game['ga']) ?><?php if ($game['pens_for'] !== null): ?><small>点球 <?= h($game['pens_for'].' : '.$game['pens_against']) ?></small><?php endif ?></span><span class="squad-fixture-result <?= $game['decision'] > 0 ? 'is-won' : '' ?>"><?= h($game['pens_for'] === null ? $game['result'] : ($game['decision'] > 0 ? '点胜' : '点负')) ?></span></li>
                <?php endforeach ?>
            </ol>
            <?php if (!$games): ?><p class="squad-description">暂未收录本届比赛记录。</p><?php endif ?>
        </section>
        <?php if ($sourceTitle || !empty($squad['retrieved_at'])): ?>
        <aside class="squad-source" aria-label="名册资料来源"><span>名册来源</span><p><?php if ($sourceIsLink): ?><a href="<?= h($sourceUrl) ?>" target="_blank" rel="noopener noreferrer"><?= h($sourceTitle ?: '查看原始资料') ?> ↗</a><?php else: ?><?= h($sourceTitle) ?><?php endif ?><?php if (!empty($squad['retrieved_at'])): ?><small>收录于 <?= h(substr($squad['retrieved_at'],0,10)) ?></small><?php endif ?></p></aside>
        <?php endif ?>
        <div class="squad-bottom"><span>北美看台 · 球队档案</span><a href="<?= h(url('journey',['team'=>$nation['code']])) ?>">查看球队征程 <span aria-hidden="true">↗</span></a></div>
    </div>
</article>
