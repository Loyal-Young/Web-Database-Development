<?php
/**
 * NKU观球台 · home-replay.php
 * 所属模块：首页赛事轮播。
 * MVC 层级：View（视图局部）。
 * 实际职责：组织重点赛事的图片与文案，渲染轮播画面、场次切换及播放控制。
 */
$slideMeta = [
    104 => [
        'img' => 'assets/hero-final.jpg',
        'alt' => '西班牙夺冠决赛现场红黄斗牛主题 TIFO、球迷拼图看台与金色纸屑画面',
        'kicker' => '决赛 · 2026-07-19',
        'chapter' => '决赛',
        'headline' => '西班牙一球问鼎北美之巅',
        'lead' => '纽约 / 新泽西体育场日光与漫天金雨之下，西班牙 1-0 击败阿根廷加冕 2026 世界杯冠军。',
        'winner' => 'ESP',
        'cta' => '查看冠军球队档案',
    ],
    103 => [
        'img' => 'assets/hero-bronze.jpg',
        'alt' => '季军赛前锋劲射破门得分瞬间',
        'kicker' => '季军赛 · 2026-07-18',
        'chapter' => '季军赛',
        'headline' => '英格兰六球拿下季军收官战',
        'lead' => '迈阿密体育场掀起对攻风暴，英格兰 6-4 力压法国登上本届赛事季军领奖台。',
        'winner' => 'ENG',
        'cta' => '查看英格兰档案',
    ],
    1 => [
        'img' => 'assets/hero-opening.jpg',
        'alt' => '墨西哥城太阳光影下的揭幕战中圈开球特写，墨西哥前锋于中线开球点静候开球哨',
        'kicker' => '揭幕战 · 2026-06-11',
        'chapter' => '揭幕战',
        'headline' => '墨西哥城哨响，四十八强启程',
        'lead' => '东道主墨西哥 2-0 战胜南非，史上首次 48 支国家队、104 场比赛的北美夏日盛会正式开球。',
        'winner' => 'MEX',
        'cta' => '查看东道主档案',
    ],
];
?>
<section class="hero-festival" data-hero-carousel aria-label="本届重点时刻">
    <div class="hero-tricolor"></div>
    <div class="hero-viewport">
        <div class="hero-slides">
            <?php foreach ($highlights as $idx => $m): ?>
                <?php
                $num = (int)$m['number'];
                $meta = $slideMeta[$num] ?? $slideMeta[104];
                $hs = (int)$m['home_score'];
                $as = (int)$m['away_score'];
                $homeWon = $hs > $as;
                $awayWon = $as > $hs;
                ?>
                <article class="hero-slide<?= $idx === 0 ? ' is-active' : '' ?>" data-hero-slide aria-hidden="<?= $idx === 0 ? 'false' : 'true' ?>">
                    <div class="hero-backdrop">
                        <img src="<?= h($meta['img']) ?>" alt="<?= h($meta['alt']) ?>" loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>">
                    </div>
                    <div class="hero-inner">
                        <div class="hero-copy">
                            <span class="hero-pill"><?= h($meta['kicker']) ?> · <?= h($m['city']) ?></span>
                            <h1 class="hero-title"><?= h($meta['headline']) ?></h1>
                            <p class="hero-subtitle"><?= h($meta['lead']) ?></p>
                            <div class="hero-scorecard">
                                <a class="hero-team<?= $homeWon ? ' is-winner' : '' ?>" href="<?= h(url('journey', ['team' => $m['home_code']])) ?>">
                                    <span><?= h($m['home']) ?></span>
                                    <span class="hero-team-code"><?= h($m['home_code']) ?></span>
                                </a>
                                <div class="hero-score-num"><?= $hs ?> - <?= $as ?></div>
                                <a class="hero-team is-away<?= $awayWon ? ' is-winner' : '' ?>" href="<?= h(url('journey', ['team' => $m['away_code']])) ?>">
                                    <span class="hero-team-code"><?= h($m['away_code']) ?></span>
                                    <span><?= h($m['away']) ?></span>
                                </a>
                            </div>
                            <div class="hero-actions">
                                <a class="btn btn-primary" href="<?= h(url('journey', ['team' => $meta['winner']])) ?>">
                                    <?= h($meta['cta']) ?> →
                                </a>
                                <a class="btn btn-secondary" href="<?= h(url('bracket')) ?>">查看淘汰赛全景</a>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach ?>
        </div>

        <button class="hero-arrow is-prev" type="button" data-hero-prev aria-label="上一场焦点赛">‹</button>
        <button class="hero-arrow is-next" type="button" data-hero-next aria-label="下一场焦点赛">›</button>

        <div class="hero-rail-wrap">
            <div class="hero-rail">
                <div class="hero-chapters" role="tablist" aria-label="焦点战役切换">
                    <?php foreach ($highlights as $idx => $m): ?>
                        <?php $meta = $slideMeta[(int)$m['number']] ?? $slideMeta[104]; ?>
                        <button
                            class="hero-chapter-btn<?= $idx === 0 ? ' is-active' : '' ?>"
                            type="button"
                            role="tab"
                            aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
                            data-hero-tab="<?= $idx ?>"
                        >
                            <span class="hero-chapter-num">0<?= $idx + 1 ?></span>
                            <span><?= h($meta['chapter']) ?> · <?= h($m['home']) ?> <?= (int)$m['home_score'] ?>-<?= (int)$m['away_score'] ?> <?= h($m['away']) ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
                <div class="hero-rail-tools">
                    <button class="hero-pause-btn" type="button" data-hero-pause aria-pressed="false">暂停轮播</button>
                    <a class="hero-scroll-cta" href="#world-atlas">↓ 探索 48 强世界版图</a>
                </div>
            </div>
        </div>
    </div>
</section>
