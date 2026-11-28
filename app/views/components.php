<?php
/**
 * NKU观球台 · components.php
 * 所属模块：公共界面组件。
 * MVC 层级：View（视图辅助）。
 * 实际职责：提供图标、品牌标记、标题、比赛列表与图表的公共 HTML 渲染函数。
 */

declare(strict_types=1);

function sport_icon(string $name, int $size = 18): string
{
    $paths = [
        'trophy' => '<path d="M6 4h12v4a6 6 0 0 1-12 0V4Z"/><path d="M6 6H4a2 2 0 0 0 0 4h2"/><path d="M18 6h2a2 2 0 0 1 0 4h-2"/><path d="M12 14v5"/><path d="M8 21h8"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16.5 14a5 5 0 0 1 4.5 5"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'message' => '<path d="M21 14a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'download' => '<path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 21h16"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'shield' => '<path d="M12 3 5 6v6c0 5 3.5 8 7 9 3.5-1 7-4 7-9V6l-7-3z"/>',
    ];
    $d = $paths[$name] ?? '<circle cx="12" cy="12" r="8"/>';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function brand_mark(): string
{
    return '<span class="brand-mark" aria-hidden="true">'
        . '<svg width="34" height="38" viewBox="0 0 36 40" fill="none" xmlns="http://www.w3.org/2000/svg">'
        . '<path d="M18 2L33 8V19C33 28.5 26.6 35.6 18 38.5C9.4 35.6 3 28.5 3 19V8L18 2Z" fill="#008751"/>'
        . '<path d="M18 4.4L30.6 9.5V19C30.6 27.1 25.1 33.2 18 35.9C10.9 33.2 5.4 27.1 5.4 19V9.5L18 4.4Z" fill="#0B1F3A"/>'
        . '<path d="M12 27.5V12.5H15.2L20.8 21.8V12.5H24V27.5H20.8L15.2 18.2V27.5H12Z" fill="#FFFFFF"/>'
        . '<circle cx="24.2" cy="12.5" r="2.2" fill="#EAF8F0"/>'
        . '</svg></span>';
}

function section_title(string $kicker, string $title): string
{
    $tag = trim($kicker) !== '' ? '<span class="section-tag">' . h($kicker) . '</span>' : '';
    return '<div class="section-head"><h2>' . $tag . h($title) . '</h2></div>';
}

function page_title(string $kicker, string $title, string $description = '', string $rightHtml = ''): string
{
    $kickerHtml = trim($kicker) !== '' ? '<span class="page-kicker">' . h($kicker) . '</span>' : '';
    $descHtml = trim($description) !== '' ? '<p class="page-lead">' . h($description) . '</p>' : '';
    return '<section class="page-title-band"><div>' . $kickerHtml . '<h1 class="page-heading">' . h($title) . '</h1>' . $descHtml . '</div>'
        . ($rightHtml !== '' ? '<div>' . $rightHtml . '</div>' : '')
        . '</section>';
}

function render_match_list(array $rows): string
{
    if (!$rows) {
        return '<div class="card-soft"><p style="margin:0;color:var(--muted);">当前筛选条件下没有匹配场次，请调整条件后再试。</p></div>';
    }
    $out = '<div class="match-list">';
    foreach ($rows as $row) {
        $hs = (int)$row['home_score'];
        $as = (int)$row['away_score'];
        $hp = $row['home_penalties'] !== null && $row['home_penalties'] !== '' ? (int)$row['home_penalties'] : null;
        $ap = $row['away_penalties'] !== null && $row['away_penalties'] !== '' ? (int)$row['away_penalties'] : null;
        $homeWon = $hs > $as || ($hs === $as && $hp !== null && $ap !== null && $hp > $ap);
        $awayWon = $as > $hs || ($hs === $as && $hp !== null && $ap !== null && $ap > $hp);

        $stageBadge = (string)$row['stage'];
        if (!empty($row['group_name'])) {
            $stageBadge .= ' · ' . $row['group_name'] . '组';
        }
        $penText = ($hp !== null && $ap !== null) ? '<span class="match-pen">点球 ' . $hp . '-' . $ap . '</span>' : '';

        $out .= '<article class="match-card">';
        $out .= '<div class="match-card-meta"><span class="badge badge-green">' . h($stageBadge) . '</span><span>' . h($row['match_date'] . ' · ' . $row['kickoff']) . '</span></div>';
        $out .= '<div class="match-teams">';
        $out .= '<a class="match-side' . ($homeWon ? ' is-winner' : '') . '" href="' . h(url('journey', ['team' => $row['home_code']])) . '"><span>' . h($row['home']) . '</span><span class="match-code">' . h($row['home_code']) . '</span></a>';
        $out .= '<div class="match-score-pill">' . $hs . ' - ' . $as . $penText . '</div>';
        $out .= '<a class="match-side is-away' . ($awayWon ? ' is-winner' : '') . '" href="' . h(url('journey', ['team' => $row['away_code']])) . '"><span class="match-code">' . h($row['away_code']) . '</span><span>' . h($row['away']) . '</span></a>';
        $out .= '</div>';
        $out .= '<div class="match-card-foot"><span>' . h($row['venue']) . '</span><span>' . h($row['city'] . ' · ' . $row['country']) . '</span></div>';
        $out .= '</article>';
    }
    $out .= '</div>';
    return $out;
}

function render_chart(array $chart, bool $isSchedule = false): string
{
    return '';
}
