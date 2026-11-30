<?php
/**
 * Pantau Api — Icon Set
 *
 * Inline SVG, drawn on a 24×24 grid with 1.75px strokes so icons feel like
 * pen marks rather than a corporate icon font. No network request, no FOUT,
 * and they inherit currentColor so a single `color` styles them.
 *
 * Usage:  fg_icon('map')                 // decorative, hidden from AT
 *         fg_icon('map', 'Map of reports') // labelled, announced
 */

function fg_icon(string $name, string $label = '', string $class = ''): string
{
    $paths = [
        'flame'     => '<path d="M12 3c.3 3-1.4 4.4-2.8 6C7.6 10.8 6.5 12.7 6.5 15a5.5 5.5 0 0 0 11 0c0-1.5-.5-2.8-1.2-3.9-.4.9-1 1.6-1.9 1.9.9-2.4.2-5.5-2.4-7.4 0 1-.4 1.9-.9 2.4C10.8 6.4 11.6 4.6 12 3Z"/>',
        'map'       => '<path d="M9 3 3 5.5v15L9 18l6 3 6-2.5v-15L15 6 9 3Z"/><path d="M9 3v15M15 6v15"/>',
        'locate'    => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
        'pin'       => '<path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'camera'    => '<path d="M3 8h3l2-3h8l2 3h3v11H3V8Z"/><circle cx="12" cy="13" r="3.5"/>',
        'list'      => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'check'     => '<path d="m4 12.5 5 5L20 6.5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.5 2.5L16 9.5"/>',
        'alert'     => '<path d="M12 3.5 21 20H3l9-16.5Z"/><path d="M12 10v4M12 17h.01"/>',
        'alert-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.8h.01"/>',
        'arrow-right' => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'arrow-left'  => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
        'external'  => '<path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M18 14v5H5V6h5"/>',
        'print'     => '<path d="M7 9V3h10v6"/><path d="M5 9h14a2 2 0 0 1 2 2v5h-4v4H7v-4H3v-5a2 2 0 0 1 2-2Z"/>',
        'box'       => '<path d="M3 8.5 12 4l9 4.5v7L12 20l-9-4.5v-7Z"/><path d="m3 8.5 9 4.5 9-4.5M12 13v7"/>',
        'truck'     => '<path d="M2 6h11v10H2V6Z"/><path d="M13 9h4l4 4v3h-8V9Z"/><circle cx="6.5" cy="18" r="1.75"/><circle cx="17" cy="18" r="1.75"/>',
        'users'     => '<circle cx="9" cy="8" r="3.25"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 5.2a3.25 3.25 0 0 1 0 6.3M17.5 20a6.4 6.4 0 0 0-2-4.6"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.3l3.4 2"/>',
        'ruler'     => '<path d="m3.5 14.5 11-11 6 6-11 11-6-6Z"/><path d="M7 11l2 2M10 8l2 2M13 5l2 2"/>',
        'phone'     => '<path d="M7 3h3l1.5 4.5-2 1.5a12 12 0 0 0 5.5 5.5l1.5-2L21 14v3a2.5 2.5 0 0 1-2.7 2.5C10.6 18.9 5.1 13.4 4.5 5.7A2.5 2.5 0 0 1 7 3Z"/>',
        'shield'    => '<path d="M12 3 5 6v6c0 4.4 3 7.6 7 9 4-1.4 7-4.6 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
        'lock'      => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
        'user'      => '<circle cx="12" cy="8" r="3.75"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'github'    => '<path d="M9 19c-4.5 1.4-4.5-2.2-6-2.8m12 5.3v-3.4c0-1 .1-1.4-.5-2 2.3-.3 4.5-1.1 4.5-5a3.9 3.9 0 0 0-1.1-2.7 3.6 3.6 0 0 0-.1-2.7s-.9-.3-2.9 1.1a10 10 0 0 0-5.2 0C7.7 4.4 6.8 4.7 6.8 4.7a3.6 3.6 0 0 0-.1 2.7A3.9 3.9 0 0 0 5.6 10c0 3.9 2.2 4.7 4.5 5-.6.6-.6 1.2-.5 2V21"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'x'         => '<path d="M6 6l12 12M18 6 6 18"/>',
        'refresh'   => '<path d="M20 11a8 8 0 1 0-.6 4"/><path d="M20 5v6h-6"/>',
        'smoke'     => '<path d="M4 16c0-2 1.6-3.5 3.5-3.5.3-2.3 2.2-4 4.5-4 2 0 3.7 1.2 4.3 2.9.2 0 .4-.1.7-.1A3 3 0 0 1 20 14.3"/><path d="M4 20h13M7 16.5V20M12 17v3"/>',
    ];

    $path = $paths[$name] ?? $paths['info'];

    $isDecorative = $label === '';
    $aria = $isDecorative
        ? 'aria-hidden="true" focusable="false"'
        : 'role="img" aria-label="' . e($label) . '"';
    $cls = 'icon' . ($class !== '' ? ' ' . $class : '');

    return '<svg class="' . e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" '
        . $aria . '>' . $path . '</svg>';
}
