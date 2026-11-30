<?php
/**
 * Pantau Api — Copy Layer
 *
 * Every human-facing string that is reused, or that carries tone, lives here.
 * Two reasons:
 *
 *   1. Voice consistency. A coordinator on one screen and a resident on another
 *      should sound like the same organisation.
 *   2. Wording is a design decision. Keeping it out of markup lets us revise
 *      tone without touching layout, and makes the app translatable later
 *      (the abstract's users are Indonesian villagers; Indonesian copy is the
 *      obvious next step — swap these values, change nothing else).
 *
 * Tone rules: short sentences. Plain words. Second person. Say what to do next,
 * never just what went wrong. Never blame the user.
 */

/**
 * Look up a copy string. Supports {placeholders} for interpolation.
 *
 * @param string $key    dot-free key, e.g. 'empty.reports'
 * @param array  $tokens ['count' => 3] replaces {count}
 */
function fg_text(string $key, array $tokens = []): string
{
    static $strings = null;

    if ($strings === null) {
        $strings = [
            /* ── App identity ────────────────────────────────────────── */
            'app.name'           => 'Pantau Api',
            'app.tagline'        => 'Lapor titik panas',
            'app.ops_tagline'    => 'Konsol koordinator',
            'app.description'    => 'Pantau Api membantu warga melaporkan dan memantau kebakaran hutan dan lahan bersama-sama.',

            /* ── Navigation ──────────────────────────────────────────── */
            'nav.map'            => 'Live map',
            'nav.report'         => 'Report a fire',
            'nav.recent'         => 'Recent reports',
            'nav.login'          => 'Coordinator sign in',
            'nav.dashboard'      => 'Dashboard',
            'nav.public_map'     => 'Public map',
            'nav.signout'        => 'Sign out',
            'nav.skip'           => 'Skip to content',

            /* ── Status labels (human, not enum) ─────────────────────── */
            'status.pending'     => 'Waiting for review',
            'status.verified'    => 'Confirmed',
            'status.handled'     => 'Being handled',
            'status.resolved'    => 'Resolved',
            'status.false'       => 'Not a fire',

            /* ── Status help text (shows in the coordinator picker) ──── */
            'status.pending.help'  => 'A coordinator has not looked at this yet.',
            'status.verified.help' => 'Someone confirmed there is a real fire.',
            'status.handled.help'  => 'The post is responding right now.',
            'status.resolved.help' => 'The fire is out.',
            'status.false.help'    => 'Checked and there was no fire.',

            /* ── Severity ────────────────────────────────────────────── */
            'severity.low'       => 'Low',
            'severity.medium'    => 'Medium',
            'severity.high'      => 'High',
            'severity.critical'  => 'Critical',
            'severity.low.help'   => 'Smoke only',
            'severity.medium.help' => 'You can see fire',
            'severity.high.help'   => 'Spreading',
            'severity.critical.help' => 'People or homes at risk',

            /* ── Stat labels ─────────────────────────────────────────── */
            'stat.total'         => 'Total reports',
            'stat.pending'       => 'Waiting for review',
            'stat.active'        => 'Being handled',
            'stat.resolved'      => 'Resolved',

            /* ── Empty states (never a bare blank area) ──────────────── */
            'empty.reports.title'   => 'No reports yet',
            'empty.reports.body'    => 'When someone reports a fire, it will show up here. If you can see smoke, you can be the first.',
            'empty.reports.cta'     => 'Report a fire',
            'empty.reports.loading' => 'Getting the latest reports…',
            'empty.filter.title'    => 'Nothing here right now',
            'empty.filter.body'     => 'No reports have this status. Try another filter, or look at everything.',
            'empty.filter.cta'      => 'Show all reports',
            'empty.dispatch.title'  => 'Nothing sent yet',
            'empty.dispatch.body'   => 'Equipment you record as sent for this report will be listed here.',
            'empty.equipment.title' => 'No equipment recorded',
            'empty.equipment.body'  => 'This post has no equipment listed yet.',
            'empty.post.title'      => 'No community posts yet',
            'empty.post.body'       => 'Posts hold the equipment. Add one to start dispatching.',
            'empty.photo.title'     => 'No photo',
            'empty.photo.body'      => 'This report came in without a photo.',

            /* ── Errors (say the next step) ──────────────────────────── */
            'error.network.title'   => 'We could not reach the server',
            'error.network.body'    => 'Check your connection and try again. Your report was not sent.',
            'error.load.title'      => 'Reports did not load',
            'error.load.body'       => 'The connection may be slow. This will try again on its own.',
            'error.load.cta'        => 'Try again now',
            'error.generic.title'   => 'Something went wrong',
            'error.generic.body'    => 'Please try again. If it keeps happening, tell your coordinator.',

            /* ── Success ─────────────────────────────────────────────── */
            'success.report.title'  => 'Thank you — your report is in',
            'success.report.no_post' => 'A coordinator will pick it up from the shared map.',

            /* ── Map ─────────────────────────────────────────────────── */
            'map.hint'              => 'Tap the map where the fire is, and we will fill in the coordinates for you.',
            'map.legend.title'      => 'Map key',
            'map.post'              => 'Community post',
            'map.no_location'       => 'No location yet',

            /* ── Units & time ────────────────────────────────────────── */
            'time.just_now'         => 'just now',
            'time.minutes'          => '{count} min ago',
            'time.hours'            => '{count} hr ago',
            'time.days'             => '{count} days ago',
            'time.weeks'            => '{count} wk ago',
            'distance.unknown'      => 'distance unknown',

            /* ── Misc ────────────────────────────────────────────────── */
            'label.reported_by'     => 'Reported by',
            'label.nearest_post'    => 'Nearest post',
            'label.distance'        => 'Distance',
            'label.coordinates'     => 'Coordinates',
            'label.contact'         => 'Contact',
            'label.not_provided'    => 'Not provided',
            'label.not_assigned'    => 'Not assigned',
            'label.current'         => 'Current',
            'label.low_stock'       => 'low',
            'label.shown'           => '{count} shown',
        ];
    }

    $text = $strings[$key] ?? $key;

    foreach ($tokens as $name => $value) {
        $text = str_replace('{' . $name . '}', (string)$value, $text);
    }
    return $text;
}

/** Escaped shorthand for templates. */
function fg_t(string $key, array $tokens = []): string
{
    return e(fg_text($key, $tokens));
}

/**
 * Turn `count | singular | plural` into the right word.
 * Keeps "1 report / 2 reports" honest without a full i18n library.
 */
function fg_plural(int $count, string $singular, string $plural): string
{
    return $count === 1 ? $singular : $plural;
}
