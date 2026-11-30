<?php
/**
 * Pantau Api — Page Shell
 *
 * Everything that frames a page: document head, navigation, footer, main,
 * and the page-header pattern. Pages never write their own <html> or <nav>.
 */

/**
 * Opens the document.
 *
 * @param string $title Page title, no app suffix needed
 * @param array  $opts  'description' => string, 'cssExtra' => string, 'bodyClass' => string
 */
function fgHead(string $title, array $opts = []): void
{
    $cssVersion = @filemtime(__DIR__ . '/../../public/css/layers') ?: 1;
    $latestLayer = 0;
    foreach (glob(__DIR__ . '/../../public/css/layers/*.css') ?: [] as $layerFile) {
        $latestLayer = max($latestLayer, (int)@filemtime($layerFile));
    }
    $cssVersion = $latestLayer ?: $cssVersion;
    $description = $opts['description'] ?? fg_text('app.description');
    $bodyClass = $opts['bodyClass'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#1a1511">
<meta name="description" content="<?= e($description) ?>">
<title><?= e($title) ?> · <?= e(fg_text('app.name')) ?></title>
<link rel="icon" href="/img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="/img/favicon-48.png" sizes="48x48" type="image/png">
<link rel="icon" href="/img/favicon-16.png" sizes="16x16" type="image/png">
<link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="stylesheet" href="/css/flameguard.php?v=<?= $cssVersion ?>">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<?php if (!empty($opts['cssExtra'])): ?>
<style><?= $opts['cssExtra'] ?></style>
<?php endif; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
<?php
}

/** The brand lockup: mark + wordmark. */
function fgBrandMark(array $opts = []): string
{
    return fgLogoLockup($opts);
}

/**
 * Site navigation.
 *
 * @param string $variant 'public' | 'ops'
 * @param string $active  active link key, for aria-current
 * @param array  $opts    'userName' => coordinator display name
 */
function fgNav(string $variant = 'public', string $active = '', array $opts = []): void
{
    $isOps = $variant === 'ops';
    $userName = $opts['userName'] ?? '';
    ?>
<a class="skip-link" href="#main"><?= fg_t('nav.skip') ?></a>
<header class="nav <?= $isOps ? 'nav-ops' : '' ?>" role="banner">
  <div class="container nav-inner">
    <a class="brand" href="<?= $isOps ? '/coordinator/dashboard.php' : '/' ?>">
      <?= fgLogoLockup(['size' => 38, 'tagline' => true]) ?>
    </a>

    <?php if ($isOps): ?>
      <span class="ops-badge" title="Internal operations view">Ops</span>
    <?php endif; ?>

    <nav class="nav-links" aria-label="Primary">
      <?php if ($isOps): ?>
        <a class="nav-link" href="/coordinator/dashboard.php"<?= $active === 'dashboard' ? ' aria-current="page"' : '' ?>>
          <?= fg_t('nav.dashboard') ?>
        </a>
        <a class="nav-link" href="/" target="_blank" rel="noopener">
          <?= fg_t('nav.public_map') ?> <?= fg_icon('external') ?>
        </a>
        <?php if ($userName !== ''): ?>
          <span class="nav-link nav-user" title="Signed in">
            <?= fg_icon('user') ?><span><?= e($userName) ?></span>
          </span>
        <?php endif; ?>
        <a class="nav-link nav-signout" href="/coordinator/logout.php"><?= fg_t('nav.signout') ?></a>
      <?php else: ?>
        <a class="nav-link" href="#map-section"<?= $active === 'map' ? ' aria-current="page"' : '' ?>>
          <?= fg_t('nav.map') ?>
        </a>
        <a class="nav-link" href="#report-section"<?= $active === 'report' ? ' aria-current="page"' : '' ?>>
          <?= fg_t('nav.report') ?>
        </a>
        <a class="nav-link" href="#reports-section"><?= fg_t('nav.recent') ?></a>
        <a class="btn btn-primary btn-sm nav-link-cta" href="/coordinator/login.php">
          <?= fg_t('nav.login') ?>
        </a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php
}

function fgMainStart(string $id = 'main', string $class = ''): void
{
    echo '<main id="' . e($id) . '"' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>';
}

function fgMainEnd(): void
{
    echo '</main>';
}

function fgFooter(): void
{
    ?>
<footer class="footer" role="contentinfo">
  <div class="container footer-inner">
    <div class="row">
      <?= fgLogoLockup(['size' => 36, 'tagline' => false]) ?>
    </div>
    <p class="footer-meta">
      Team Ctrl Alt Delete · STACK 2026 · Case 2<br>
      Demonstration area: Bengkalis, Riau, Indonesia
    </p>
  </div>
</footer>
<?php
}

/**
 * Standard page header: eyebrow, title, optional lede, optional actions.
 *
 * @param array $o 'title','lede','eyebrow','actions'(html),'back'(url+label)
 */
function fgPageHeader(array $o): void
{
    $title   = $o['title'] ?? '';
    $lede    = $o['lede'] ?? '';
    $eyebrow = $o['eyebrow'] ?? '';
    $actions = $o['actions'] ?? '';
    $back    = $o['back'] ?? null;
    ?>
<div class="page-header">
  <?php if ($back): ?>
    <a class="back-link" href="<?= e($back['href']) ?>">
      <?= fg_icon('arrow-left') ?><span><?= e($back['label']) ?></span>
    </a>
  <?php endif; ?>

  <div class="page-header-row">
    <div class="page-header-text">
      <?php if ($eyebrow !== ''): ?>
        <p class="page-eyebrow"><?= e($eyebrow) ?></p>
      <?php endif; ?>
      <h1 class="t-h2"><?= $title ?></h1>
      <?php if ($lede !== ''): ?>
        <p class="page-lede"><?= $lede ?></p>
      <?php endif; ?>
    </div>
    <?php if ($actions !== ''): ?>
      <div class="page-header-actions"><?= $actions ?></div>
    <?php endif; ?>
  </div>
</div>
<?php
}
