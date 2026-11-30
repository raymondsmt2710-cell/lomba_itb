<?php
/**
 * Pantau Api — UI Bootstrap
 *
 * Single entry point for presentation code. Pages require this file and then
 * use the component functions; they never build layout markup directly.
 *
 * Structure:
 *   ui/copy.php       — every human-facing string (tone lives here)
 *   ui/icons.php      — inline SVG icon set
 *   ui/shell.php      — head, nav, footer, page header
 *   ui/components.php — card, alert, empty state, table, badges, stats
 *   ui/fields.php     — form field builders
 *   ui/map.php        — Leaflet bootstrap + map legend
 *
 * Theme: "Community Warmth + Field Ops"
 *   Public pages: warm, generous, plain-language, big tap targets.
 *   Ops pages:    dense, calm, map-forward, charcoal chrome.
 */

require_once __DIR__ . '/ui/copy.php';
require_once __DIR__ . '/ui/icons.php';
require_once __DIR__ . '/ui/illustrations.php';
require_once __DIR__ . '/ui/logo.php';
require_once __DIR__ . '/ui/components.php';
require_once __DIR__ . '/ui/fields.php';
require_once __DIR__ . '/ui/shell.php';
require_once __DIR__ . '/ui/map.php';
