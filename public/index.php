<?php
/**
 * Pantau Api — Public Home
 *
 * Editorial redesign. The page reads like a short magazine feature: a bold
 * statement, the numbers, the map, how it works, then the form. Every block
 * is composed from the component library — no bespoke layout markup here.
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/ui.php';
startSecureSession();

fgHead('Report a fire sighting');
fgNav('public', '');

/* ─── Hero ──────────────────────────────────────────────────────────────── */
?>
<section class="hero">
  <?= fgHeroScene() ?>
  <div class="container">
    <div class="hero-grid">

      <div>
        <span class="hero-eyebrow rise">
          <span class="hero-eyebrow-dot" aria-hidden="true"></span>
          Live community fire watch
        </span>

        <h1 class="hero-title rise rise-1">
          See smoke?
          <span class="accent">Tell your village.</span>
        </h1>

        <p class="hero-lead rise rise-2">
          A sighting reported here becomes a record your community post can act on —
          with a photo, a location, and a status you can follow. No account, no forms
          in triplicate.
        </p>

        <div class="hero-actions rise rise-3">
          <?= fgButton(['label' => 'Report a fire now', 'href' => '#report-section', 'tone' => 'hero']) ?>
          <?= fgButton(['label' => 'View live map', 'href' => '#map-section', 'tone' => 'hero-ghost']) ?>
        </div>
      </div>

      <aside class="hero-aside rise rise-4" aria-label="How the map works">
        <div class="hero-card">
          <p class="hero-card-label">
            <?= fg_icon('map') ?> On the shared map
          </p>
          <p class="hero-card-value" id="hero-report-count">—</p>
          <p class="hero-card-note">
            reports from neighbours, each with a location and a status.
          </p>
        </div>
        <div class="hero-card">
          <p class="hero-card-label">
            <?= fg_icon('box') ?> At the posts
          </p>
          <p class="hero-card-value">3</p>
          <p class="hero-card-note">
            community posts hold the equipment that gets sent out.
          </p>
        </div>
      </aside>

    </div>
  </div>
</section>

<!-- Live totals, overlapping the hero -->
<div class="container">
  <?= fgStatStrip([
      ['key' => 'total',    'label' => fg_text('stat.total')],
      ['key' => 'pending',  'label' => fg_text('stat.pending')],
      ['key' => 'active',   'label' => fg_text('stat.active')],
      ['key' => 'resolved', 'label' => fg_text('stat.resolved')],
  ]) ?>
</div>

<?php fgMainStart(); ?>

<!-- ─── Map ──────────────────────────────────────────────────────────────── -->
<section id="map-section" class="section">
  <div class="container">
    <div class="row-between mb-6 row-wrap">
      <div class="section-head mb-0">
        <span class="section-num">01</span>
        <h2 class="t-h2">What's happening near you</h2>
        <p class="t-lead">
          Every dot is a report from a neighbour. The colour tells you how far it
          has got — from reported, to confirmed, to handled.
        </p>
      </div>
    </div>

    <p class="map-hint">
      <?= fg_icon('pin') ?><span><?= fg_t('map.hint') ?></span>
    </p>

    <div class="map-shell">
      <div id="map" role="application" aria-label="Map of fire reports and community posts"></div>
    </div>

    <?= fgMapLegend() ?>
  </div>
</section>

<!-- ─── Editorial statement band ─────────────────────────────────────────── -->
<section class="band section">
  <div class="container">
    <div class="feature">
      <div>
        <span class="t-eyebrow t-eyebrow-ember mb-4">Why this exists</span>
        <p class="statement">
          Satellite hotspots only see what a satellite
          <span class="t-accent">passes over</span>.
          Your neighbour sees the fire <span class="t-mark">first</span>.
        </p>
        <p class="t-body mt-6" style="max-width:56ch">
          Official monitoring depends on satellite timing, and smoke or cloud can
          hide a small fire entirely. Ground reports have always filled that gap —
          but only if they stop getting lost in a chat group.
        </p>
      </div>
      <div class="feature-art">
        <?= fgSatelliteScene() ?>
      </div>
    </div>
  </div>
</section>

<!-- ─── How it works ─────────────────────────────────────────────────────── -->
<section class="section">
  <div class="container">
    <div class="section-head section-head-center">
      <span class="section-num">02</span>
      <h2 class="t-h2">Three steps, one record</h2>
      <p class="t-lead mx-auto">
        The same sighting, carried from the person who saw it to the people who
        can put it out.
      </p>
    </div>

    <div class="step-list">
      <div class="step">
        <span class="step-n">1</span>
        <div>
          <p class="step-title">You report it</p>
          <p class="step-text">A photo, the location, and how serious it looks. About a minute.</p>
        </div>
      </div>
      <div class="step">
        <span class="step-n">2</span>
        <div>
          <p class="step-title">A coordinator checks it</p>
          <p class="step-text">Your report appears on the shared map and is reviewed at the post.</p>
        </div>
      </div>
      <div class="step">
        <span class="step-n">3</span>
        <div>
          <p class="step-title">Help is sent</p>
          <p class="step-text">Equipment moves from the nearest post. You can follow the status.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ─── Report form ──────────────────────────────────────────────────────── -->
<section id="report-section" class="band section">
  <div class="container">
    <div class="split">
      <div>
        <div class="section-head">
          <span class="section-num">03</span>
          <h2 class="t-h2">Report a fire sighting</h2>
          <p class="t-lead">
            No sign-up, no password. Just what you saw and where. Your name and
            number help the post reach you if they need more detail.
          </p>
        </div>

        <?= fgAlert('success', '', ['id' => 'form-success', 'hidden' => true]) ?>
        <?= fgAlert('danger', '', ['id' => 'form-error', 'hidden' => true]) ?>

        <form id="report-form" enctype="multipart/form-data" class="card card-pad stack-lg" novalidate>

          <div class="grid grid-2">
            <?= fgField([
                'id' => 'reporter_name',
                'label' => 'Your name',
                'required' => true,
                'control' => fgInput([
                    'id' => 'reporter_name', 'placeholder' => 'e.g. Pak Darmawan',
                    'required' => true, 'autocomplete' => 'name',
                ]),
            ]) ?>
            <?= fgField([
                'id' => 'reporter_phone',
                'label' => 'Phone number',
                'hint' => 'Optional — only used to follow up.',
                'control' => fgInput([
                    'id' => 'reporter_phone', 'type' => 'tel', 'autocomplete' => 'tel',
                    'inputmode' => 'tel', 'placeholder' => '08xxxxxxxxxx',
                ]),
            ]) ?>
          </div>

          <fieldset class="field">
            <legend class="field-label">
              Where is the fire? <span class="req" aria-hidden="true">*</span>
            </legend>
            <div class="grid grid-2">
              <?= fgField([
                  'id' => 'input-lat', 'label' => 'Latitude', 'required' => true,
                  'control' => fgInput(['id' => 'input-lat', 'type' => 'number', 'step' => 'any',
                                        'placeholder' => 'Latitude', 'inputmode' => 'decimal',
                                        'required' => true, 'mono' => true]),
              ]) ?>
              <?= fgField([
                  'id' => 'input-lng', 'label' => 'Longitude', 'required' => true,
                  'control' => fgInput(['id' => 'input-lng', 'type' => 'number', 'step' => 'any',
                                        'placeholder' => 'Longitude', 'inputmode' => 'decimal',
                                        'required' => true, 'mono' => true]),
              ]) ?>
            </div>
            <div class="row mt-3 row-wrap">
              <?= fgButton(['label' => 'Use my current location', 'tone' => 'secondary',
                            'size' => 'sm', 'icon' => 'locate', 'attrs' => 'id="btn-gps"']) ?>
              <a class="btn btn-ghost btn-sm" href="#map-section">Pick on the map</a>
            </div>
            <p class="field-hint">The map above fills these in for you when you tap it.</p>
          </fieldset>

          <fieldset class="field">
            <legend class="field-label">
              How serious does it look? <span class="req" aria-hidden="true">*</span>
            </legend>
            <?= fgSeverityChoices() ?>
          </fieldset>

          <?= fgField([
              'id' => 'description',
              'label' => 'What can you see?',
              'control' => fgTextarea([
                  'id' => 'description', 'rows' => 3,
                  'placeholder' => "Fire size, which way it's spreading, nearby landmarks — anything that helps the post find it.",
              ]),
          ]) ?>

          <div class="field">
            <span class="field-label">Add a photo</span>
            <?= fgPhotoDropzone(['inputId' => 'photo-input', 'previewId' => 'photo-preview']) ?>
          </div>

          <?= fgButton([
              'label' => 'Submit fire report', 'type' => 'submit', 'block' => true, 'size' => 'lg',
              'icon' => 'flame', 'attrs' => 'id="btn-submit"',
          ]) ?>
          <p class="t-xs t-faint text-center">
            If someone is in danger right now, also call your village post directly.
          </p>
        </form>
      </div>

      <!-- Sidebar -->
      <aside class="stack" aria-label="What happens after you report">
        <?= fgCard([
            'head' => 'What happens next',
            'pad' => true,
            'body' => '<ol class="t-small" style="color:var(--ink-500)">'
                . '<li>Your report is pinned on the shared map straight away.</li>'
                . '<li>We work out the nearest community post.</li>'
                . '<li>A coordinator reviews it and sets a status you can see.</li>'
                . '<li>Equipment is recorded as sent from that post.</li>'
                . '</ol>',
        ]) ?>
        <?= fgCard([
            'head' => 'What we need from you',
            'pad' => true,
            'body' => '<p class="t-small" style="color:var(--ink-500)">'
                . 'A rough location is enough — tap the map rather than guessing coordinates. '
                . 'A photo helps more than a long description. And if you can, say which way '
                . 'the fire is moving.</p>',
        ]) ?>
      </aside>
    </div>
  </div>
</section>

<!-- ─── Recent reports ───────────────────────────────────────────────────── -->
<section id="reports-section" class="section">
  <div class="container">
    <div class="row-between mb-6 row-wrap">
      <div>
        <span class="section-num">04</span>
        <h2 class="t-h2">Recent reports</h2>
        <p class="t-small t-muted mt-2">Tap a row to find it on the map.</p>
      </div>
      <span class="t-xs t-faint">Refreshes on its own</span>
    </div>

    <div class="card report-table-only">
      <?= fgTable(
          [
              ['label' => 'Report'],
              ['label' => 'Reporter'],
              ['label' => 'Severity'],
              ['label' => 'Status'],
              ['label' => 'Nearest post'],
              ['label' => 'When'],
          ],
          [],
          fgEmptyState([
              'icon' => 'smoke',
              'title' => fg_text('empty.reports.loading'),
              'body' => '',
              'compact' => true,
          ]),
          ['tbodyId' => 'reports-table-body', 'class' => 'report-table']
      ) ?>
    </div>

    <div class="report-cards" id="reports-cards"></div>
  </div>
</section>

<?php
fgMainEnd();
fgFooter();

fgMapScripts();
?>
<script>
window.FLAMEGUARD_CONFIG = <?= json_encode([
    'mapLat'  => MAP_DEFAULT_LAT,
    'mapLng'  => MAP_DEFAULT_LNG,
    'mapZoom' => MAP_DEFAULT_ZOOM,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

window.FG_COPY = <?= json_encode([
    'emptyTitle'    => fg_text('empty.reports.title'),
    'emptyBody'     => fg_text('empty.reports.body'),
    'emptyCta'      => fg_text('empty.reports.cta'),
    'loadError'     => fg_text('error.load.title'),
    'loadErrorBody' => fg_text('error.load.body'),
    'retry'         => fg_text('error.load.cta'),
    'successTitle'  => fg_text('success.report.title'),
    'successNoPost' => fg_text('success.report.no_post'),
    'netError'      => fg_text('error.network.title'),
    'netErrorBody'  => fg_text('error.network.body'),
    'noLocation'    => fg_text('map.no_location'),
    'distUnknown'   => fg_text('distance.unknown'),
    'justNow'       => fg_text('time.just_now'),
    'post'          => fg_text('map.post'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="/js/app.js"></script>
</body>
</html>
