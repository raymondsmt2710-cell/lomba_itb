<?php
/**
 * Pantau Api — Component Library
 *
 * Small, composable renderers. Each one owns its markup and its copy so pages
 * stay declarative and every instance of a card/empty state/badge looks and
 * sounds the same.
 *
 * Conventions:
 *   - Functions that return markup start with a noun (card, badge) and an
 *     `fg_` prefix.
 *   - `$html` parameters accept trusted, already-escaped markup.
 *   - `$text` parameters are raw strings and get escaped here.
 */

/* ─────────────────────────────────────────────────────────────────────────
   Badges
   ───────────────────────────────────────────────────────────────────────── */

function fgStatusLabel(string $status): string
{
    $known = ['pending', 'verified', 'handled', 'resolved', 'false'];
    return in_array($status, $known, true)
        ? fg_text('status.' . $status)
        : ucfirst($status);
}

function fgStatusHelp(string $status): string
{
    $known = ['pending', 'verified', 'handled', 'resolved', 'false'];
    return in_array($status, $known, true) ? fg_text('status.' . $status . '.help') : '';
}

function fgStatusBadge(string $status, bool $withDot = true): string
{
    $known = ['pending', 'verified', 'handled', 'resolved', 'false'];
    $cls = in_array($status, $known, true) ? 'badge-' . $status : 'badge-false';
    return '<span class="badge ' . $cls . ($withDot ? '' : ' badge-no-dot') . '">'
        . e(fgStatusLabel($status)) . '</span>';
}

function fgSeverityLabel(string $severity): string
{
    $known = ['low', 'medium', 'high', 'critical'];
    return in_array($severity, $known, true)
        ? fg_text('severity.' . $severity)
        : ucfirst($severity);
}

function fgSeverityHelp(string $severity): string
{
    $known = ['low', 'medium', 'high', 'critical'];
    return in_array($severity, $known, true) ? fg_text('severity.' . $severity . '.help') : '';
}

function fgSeverityBadge(string $severity): string
{
    $known = ['low', 'medium', 'high', 'critical'];
    $cls = in_array($severity, $known, true) ? 'badge-' . $severity : 'badge-false';
    return '<span class="badge ' . $cls . '">' . e(fgSeverityLabel($severity)) . '</span>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Formatting
   ───────────────────────────────────────────────────────────────────────── */

/** Relative time in plain words. */
function fgTimeAgo(string $datetime): string
{
    $then = strtotime($datetime);
    if ($then === false) {
        return $datetime;
    }
    $diff = max(0, time() - $then);

    if ($diff < 60)     return fg_text('time.just_now');
    if ($diff < 3600)   return fg_text('time.minutes', ['count' => (int)floor($diff / 60)]);
    if ($diff < 86400)  return fg_text('time.hours', ['count' => (int)floor($diff / 3600)]);
    if ($diff < 604800) return fg_text('time.days', ['count' => (int)floor($diff / 86400)]);
    return date('j M Y', $then);
}

/** Coordinates for humans: fixed precision, grouped, readable. */
function fgCoord(float $lat, float $lng): string
{
    return sprintf('%.5f, %.5f', $lat, $lng);
}

/** Distance in the unit that fits: metres under 1 km, else kilometres. */
function fgKm(?float $km): string
{
    if ($km === null) {
        return fg_text('distance.unknown');
    }
    return $km < 1
        ? number_format($km * 1000, 0) . ' m'
        : number_format($km, 2) . ' km';
}

/* ─────────────────────────────────────────────────────────────────────────
   Card
   ───────────────────────────────────────────────────────────────────────── */

/**
 * @param array $o 'head' => html, 'meta' => html, 'body' => html,
 *                 'pad' => bool, 'class' => string, 'id' => string
 */
function fgCard(array $o): string
{
    $head = $o['head'] ?? '';
    $meta = $o['meta'] ?? '';
    $body = $o['body'] ?? '';
    $pad  = $o['pad'] ?? false;
    $id   = isset($o['id']) ? ' id="' . e($o['id']) . '"' : '';
    $cls  = 'card' . (!empty($o['class']) ? ' ' . $o['class'] : '');

    $html = '<section class="' . e($cls) . '"' . $id . '>';

    if ($head !== '') {
        $html .= '<div class="card-head"><h2 class="t-h3">' . $head . '</h2>'
               . ($meta !== '' ? '<div class="card-head-meta">' . $meta . '</div>' : '')
               . '</div>';
    }
    $html .= '<div class="' . ($pad ? 'card-body-pad' : 'card-body') . '">' . $body . '</div>';
    $html .= '</section>';

    return $html;
}

/* ─────────────────────────────────────────────────────────────────────────
   Alert
   ───────────────────────────────────────────────────────────────────────── */

/**
 * Inline message. Icons carry meaning; tone drives colour.
 *
 * @param string $tone 'success' | 'danger' | 'info' | 'warning'
 */
function fgAlert(string $tone, string $html, array $o = []): string
{
    $icons = ['success' => 'check-circle', 'danger' => 'alert-circle', 'warning' => 'alert', 'info' => 'info'];
    $icon  = $icons[$tone] ?? 'info';
    $id    = isset($o['id']) ? ' id="' . e($o['id']) . '"' : '';
    $live  = $o['live'] ?? ($tone === 'danger' ? 'assertive' : 'polite');
    $role  = $tone === 'danger' ? 'alert' : 'status';
    $hidden = !empty($o['hidden']) ? ' hidden' : '';
    $title = $o['title'] ?? '';

    return '<div class="alert alert-' . e($tone) . '"' . $id . $hidden
        . ' role="' . $role . '" aria-live="' . e($live) . '">'
        . '<span class="alert-icon">' . fg_icon($icon) . '</span>'
        . '<div class="alert-content">'
        . ($title !== '' ? '<p class="alert-title">' . e($title) . '</p>' : '')
        . '<div class="alert-body">' . $html . '</div>'
        . '</div></div>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Empty state — the humanist core
   ───────────────────────────────────────────────────────────────────────── */

/**
 * A friendly illustrated placeholder. Never show a bare blank area.
 *
 * @param array $o 'icon','title','body','cta'=>['href','label'],'tone','compact'
 */
function fgEmptyState(array $o): string
{
    $icon    = $o['icon'] ?? 'info';
    $title   = $o['title'] ?? '';
    $body    = $o['body'] ?? '';
    $cta     = $o['cta'] ?? null;
    $compact = !empty($o['compact']);
    $cls     = 'empty-state' . ($compact ? ' empty-state-compact' : '');

    $html = '<div class="' . $cls . '">'
        . '<span class="empty-art" aria-hidden="true">' . fg_icon($icon) . '</span>'
        . '<p class="empty-title">' . e($title) . '</p>'
        . ($body !== '' ? '<p class="empty-body">' . e($body) . '</p>' : '');

    if ($cta !== null && !empty($cta['href'])) {
        $html .= '<a class="btn btn-secondary btn-sm mt-3" href="' . e($cta['href']) . '">'
               . e($cta['label'] ?? 'Continue') . '</a>';
    }
    return $html . '</div>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Stat tile
   ───────────────────────────────────────────────────────────────────────── */

/**
 * @param array $o 'label','value','key','href','active','total'
 */
function fgStatTile(array $o): string
{
    $key    = $o['key'] ?? '';
    $label  = $o['label'] ?? '';
    $value  = $o['value'] ?? 0;
    $href   = $o['href'] ?? null;
    $active = !empty($o['active']);

    $cls = 'tile' . ($key !== '' ? ' tile-' . e($key) : '') . ($active ? ' is-active' : '');
    $inner = '<p class="tile-value">' . e((string)$value) . '</p>'
           . '<p class="tile-label">' . e($label) . '</p>';

    if ($href === null) {
        return '<div class="' . $cls . '">' . $inner . '</div>';
    }
    return '<a class="' . $cls . '" href="' . e($href) . '"'
        . ($active ? ' aria-current="true"' : '') . '>' . $inner . '</a>';
}

/** The public-facing stat strip (4 numbers over the hero). */
function fgStatStrip(array $stats): string
{
    $html = '<div class="stats-strip" role="status" aria-live="polite" aria-label="Report summary">';
    foreach ($stats as $s) {
        $html .= '<div class="stat stat-' . e($s['key']) . '">'
               . '<p class="stat-value" id="stat-' . e($s['key']) . '">' . e((string)($s['value'] ?? '—')) . '</p>'
               . '<p class="stat-label">' . e($s['label']) . '</p>'
               . '</div>';
    }
    return $html . '</div>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Key/value list
   ───────────────────────────────────────────────────────────────────────── */

/**
 * Definition list of labelled facts, e.g. coordinates + nearest post.
 *
 * @param array $items [['label'=>'','value'=>'','mono'=>bool,'icon'=>'']]
 */
function fgMetaGrid(array $items): string
{
    $html = '<dl class="meta-grid">';
    foreach ($items as $it) {
        $valueCls = 'meta-value' . (!empty($it['mono']) ? ' t-mono t-small' : '');
        $html .= '<div class="meta-item">'
               . '<dt class="meta-label">' . e($it['label']) . '</dt>'
               . '<dd class="' . $valueCls . '">' . ($it['html'] ?? e((string)$it['value'])) . '</dd>'
               . '</div>';
    }
    return $html . '</dl>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Data table
   ───────────────────────────────────────────────────────────────────────── */

/**
 * @param array  $columns [['label'=>'','sr'=>bool]]
 * @param array  $rows    [['cells'=>[html,...],'click'=>js,'href'=>url]]
 * @param string $emptyHtml rendered when $rows is empty
 * @param array  $o       'tbodyId' => string, 'class' => string
 */
function fgTable(array $columns, array $rows, string $emptyHtml = '', array $o = []): string
{
    $tbodyId = isset($o['tbodyId']) ? ' id="' . e($o['tbodyId']) . '"' : '';
    $cls     = 'table' . (!empty($o['class']) ? ' ' . $o['class'] : '');

    $html = '<div class="table-wrap"><table class="' . e($cls) . '"><thead><tr>';
    foreach ($columns as $c) {
        $label = $c['label'] ?? '';
        $html .= '<th scope="col">'
               . (!empty($c['sr']) ? '<span class="sr-only">' . e($label) . '</span>' : e($label))
               . '</th>';
    }
    $html .= '</tr></thead><tbody' . $tbodyId . '>';

    if (empty($rows)) {
        $html .= '<tr><td colspan="' . count($columns) . '" class="table-empty-cell">'
               . $emptyHtml . '</td></tr>';
    } else {
        foreach ($rows as $r) {
            $attrs = '';
            $cls = '';

            if (!empty($r['click'])) {
                $cls = ' class="is-clickable" tabindex="0" role="button"';
                $attrs = ' onclick="' . e($r['click']) . '"'
                       . ' onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();' . e($r['click']) . '}"';
            }
            if (!empty($r['href'])) {
                $cls = ' class="is-clickable"';
                $attrs = ' onclick="location.href=\'' . e($r['href']) . '\'"';
            }
            if (!empty($r['attrs'])) {
                $attrs .= ' ' . $r['attrs'];
            }

            $html .= '<tr' . $cls . $attrs . '>';
            foreach ($r['cells'] as $cell) {
                $html .= '<td>' . $cell . '</td>';
            }
            $html .= '</tr>';
        }
    }
    return $html . '</tbody></table></div>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Buttons
   ───────────────────────────────────────────────────────────────────────── */

/**
 * @param array $o 'label','href','tone','size','icon','block','attrs','type'
 */
function fgButton(array $o): string
{
    $tone = $o['tone'] ?? 'primary';
    $size = $o['size'] ?? '';
    $cls = 'btn btn-' . $tone . ($size !== '' ? ' btn-' . $size : '') . (!empty($o['block']) ? ' btn-block' : '');
    $icon = !empty($o['icon']) ? fg_icon($o['icon']) : '';
    $label = e($o['label'] ?? '');
    $attrs = $o['attrs'] ?? '';
    $inner = $icon . '<span>' . $label . '</span>';

    if (!empty($o['href'])) {
        return '<a class="' . e($cls) . '" href="' . e($o['href']) . '"' . ($attrs ? ' ' . $attrs : '') . '>'
             . $inner . '</a>';
    }
    $type = $o['type'] ?? 'button';
    return '<button type="' . e($type) . '" class="' . e($cls) . '"' . ($attrs ? ' ' . $attrs : '') . '>'
         . $inner . '</button>';
}

/* ─────────────────────────────────────────────────────────────────────────
   Map legend
   ───────────────────────────────────────────────────────────────────────── */

function fgMapLegend(bool $showPost = true): string
{
    $items = [
        ['pending', 'swatch-pending', false],
        ['verified', 'swatch-verified', false],
        ['handled', 'swatch-handled', false],
        ['resolved', 'swatch-resolved', false],
        ['false', 'swatch-false', false],
    ];
    $html = '<div class="legend" role="list" aria-label="' . fg_t('map.legend.title') . '">';
    foreach ($items as [$key, $swatch]) {
        $html .= '<span class="legend-item" role="listitem">'
               . '<span class="legend-swatch ' . $swatch . '"></span>'
               . e(fgStatusLabel($key)) . '</span>';
    }
    if ($showPost) {
        $html .= '<span class="legend-item" role="listitem">'
               . '<span class="legend-swatch square swatch-post"></span>'
               . fg_t('map.post') . '</span>';
    }
    return $html . '</div>';
}
