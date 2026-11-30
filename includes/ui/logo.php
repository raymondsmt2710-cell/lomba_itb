<?php
/**
 * Pantau Api — Logo
 *
 * The mark is the supplied artwork: a shield of flame around a camera, which
 * says "watch" (pantau) and "capture what you see" in one shape. It is a
 * raster PNG, so it is rendered as an <img> and never stretched: the source is
 * a 512px master and the site only ever asks for 32–96px.
 *
 * Why not inline SVG: the original is a painted illustration with gradients
 * and highlights. Tracing it to SVG would either lose that character or cost
 * far more bytes than the PNG, which matters on weak rural connections.
 */

/**
 * The bare mark. `$size` is a logical px size used for width/height so the
 * browser can reserve space and never reflow around the logo.
 *
 * @param int    $size     rendered size in px (32 = navbar, 64 = login)
 * @param string $label    accessible name; empty = decorative
 * @param string $class    extra classes
 */
function fgLogo(int $size = 32, string $label = '', string $class = ''): string
{
    $src = $size <= 96 ? '/img/logo-mark-' . (int)($size <= 64 ? 64 : 96) . '.png' : '/img/logo-mark.png';
    $cls = 'logo-mark' . ($class !== '' ? ' ' . $class : '');
    $aria = $label === ''
        ? 'alt="" aria-hidden="true"'
        : 'alt="' . e($label) . '"';

    return '<img class="' . e($cls) . '" src="' . e($src) . '" '
        . 'width="' . (int)$size . '" height="' . (int)$size . '" '
        . $aria . ' decoding="async" fetchpriority="high">';
}

/**
 * The mark plus the wordmark, used in the navbar and footer.
 *
 * The wordmark is real text, not part of the image: it stays crisp at any zoom,
 * is selectable, is readable by screen readers, and can be restyled without
 * touching the artwork. "Pantau" is ink, "Api" is ember — matching the logo.
 *
 * @param array $o 'size','tagline'(bool),'href'
 */
function fgLogoLockup(array $o = []): string
{
    $size = $o['size'] ?? 36;
    $showTagline = $o['tagline'] ?? true;

    $html = '<span class="lockup">'
        . fgLogo($size, '')
        . '<span class="lockup-text">'
        . '<span class="lockup-name">Pantau<span class="lockup-name-accent"> Api</span></span>';

    if ($showTagline) {
        $html .= '<span class="lockup-tag">' . fg_t('app.tagline') . '</span>';
    }
    return $html . '</span></span>';
}
