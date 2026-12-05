<?php
declare(strict_types=1);

$activePage = 'home';
$pageTitle = 'Home';
$pageScript = 'home.js';

require_once __DIR__ . '/includes/header.php';
?>

<!-- PART 1: FULL-BLEED IMMERSIVE HERO -->
<section class="hero-band">
  <div class="hero-wrap">
    <div id="home-hero-visual-slot" class="hero-media-bg"></div>
    <div class="hero-scrim" aria-hidden="true"></div>
    <div class="hero-content-container">
      <div class="hero-copy">
        <h1 class="hero-headline">From the field to your table.</h1>
        <p class="hero-sub">Explore how <?= h(SITE_NAME) ?> harvests, mills, and pairs six local rice varieties through interactive storytelling, exact cooking ratios, and freshly packed sacks.</p>
        <div class="hero-cta-row">
          <a href="shop.php" class="btn-link btn-hero-primary" onclick="goToShopWithSound(event, 'shop.php')">Shop Rice</a>
          <button type="button" class="btn-hero-secondary" onclick="scrollToJourney()">Begin the Journey</button>
        </div>
      </div>
    </div>
  </div>

  <div class="trust-strip" aria-label="Mill highlights">
    <div class="trust-strip-inner">
      <span class="trust-item">Milled to Order</span>
      <span class="trust-sep" aria-hidden="true"></span>
      <span class="trust-item">San Juan, Balagtas, Bulacan</span>
      <span class="trust-sep" aria-hidden="true"></span>
      <span class="trust-item">6 Local Varieties</span>
      <span class="trust-sep" aria-hidden="true"></span>
      <span class="trust-item">25 kg &amp; 50 kg Sacks</span>
    </div>
  </div>
</section>

<!-- PART 2: SIX SIGNATURE VARIETIES (STRICT 3x2 BALANCED GRID) -->
<section class="container varieties-section">
  <div class="section-header-row">
    <div>
      <h2 class="section-title">Six Signature Varieties</h2>
      <p class="section-sub">Select a grain to explore its milling story, cooking ratio, and matched Filipino dish.</p>
    </div>
    <a href="shop.php" class="section-header-link">View in Shop <span aria-hidden="true">&rarr;</span></a>
  </div>

  <div id="home-varieties-grid" class="varieties-grid" data-media="Sample visuals - each sack graphic will be replaced with studio sack photography">
    <?php foreach ($PRODUCTS as $prod): ?>
      <a href="product.php?id=<?= rawurlencode($prod['id']) ?>" class="variety-card" data-transition-product="<?= h($prod['id']) ?>" aria-label="Inspect <?= h($prod['name']) ?>">
        <div class="variety-card-media" data-home-sack-variety="<?= h($prod['id']) ?>" data-home-sack-name="<?= h($prod['name']) ?>"></div>
        <div class="variety-card-body">
          <h3 class="variety-mini-name"><?= h($prod['name']) ?></h3>
          <div>
            <span class="tag">Best for: <?= h($prod['bestFor']) ?></span>
          </div>
          <div class="variety-card-foot">
            <span class="variety-card-sizes">25 kg &middot; 50 kg</span>
            <span class="variety-card-cue">Explore Grain <span aria-hidden="true">&rarr;</span></span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- PART 3: JOURNEY OF A GRAIN (INTERACTIVE DARK FOREST THEATER) -->
<section id="journey-wrapper" class="journey-wrapper">
  <div class="journey-sticky" id="journey-sticky">
    <div class="journey-theater-inner">
      <div class="journey-top-bar">
        <div class="inline-controls journey-header-id">
          <h2 class="journey-theater-title">Journey of a Grain</h2>
          <span class="journey-stage-badge tabular-nums" id="journey-stage-counter">Stage 1 of 8</span>
        </div>
        <div class="inline-controls">
          <button type="button" class="journey-nav-btn" onclick="stepStage(-1)" aria-label="Previous journey stage">Previous</button>
          <button type="button" class="journey-nav-btn" onclick="stepStage(1)" aria-label="Next journey stage">Next</button>
        </div>
      </div>

      <div class="journey-main">
        <div id="journey-visual-holder" class="journey-stage-media"></div>

        <div class="journey-info-panel">
          <div>
            <h3 class="journey-stage-heading" id="journey-stage-title"><?= h($STAGES[0]['title']) ?></h3>
            <p id="journey-stage-caption" class="journey-caption"><?= h($STAGES[0]['caption']) ?></p>
          </div>
          <p class="journey-hint">Scroll smoothly, drag the palay grain along the timeline, or select any stage below.</p>
        </div>
      </div>

      <div class="journey-bottom-bar" data-media="Interactive Timeline - scroll-linked and draggable palay grain scrubber">
        <div class="progress-track-wrap">
          <label for="journey-scrubber" class="visually-hidden">Scrub through the 8 Journey of a Grain stages</label>
          <input
            type="range"
            id="journey-scrubber"
            class="journey-scrubber"
            min="0"
            max="100"
            step="0.1"
            value="0"
            aria-valuetext="Stage 1 of 8: <?= h($STAGES[0]['title']) ?>">
        </div>
        <div class="stage-dots" id="journey-dots-row" role="group" aria-label="Jump to stage"></div>
      </div>
    </div>
  </div>
</section>

<!-- PART 4A: RICE KITCHEN FEATURE BAND (FULL-WIDTH WARM SURFACE, ZERO NESTED CARDS) -->
<section class="kitchen-feature-band" data-media="Interactive Cross-link - directs visitors to the Rice Kitchen cooking studio">
  <div class="kitchen-feature-inner">
    <div class="kitchen-banner-copy">
      <h2 class="section-title">Not sure which rice fits your dish?</h2>
      <p class="kitchen-banner-sub">Use our Rice Kitchen water-to-rice ratio calculator to dial in cup counts, fluffy-to-sticky texture adjustments, and dish pairings across all six local grains.</p>
      <div>
        <a href="kitchen.php" class="btn-link btn-primary btn-pill">Open Rice Kitchen</a>
      </div>
    </div>

    <div class="kitchen-preview-card" aria-label="Sample Rice Kitchen water ratio preview">
      <div class="kitchen-preview-head">
        <div>
          <strong class="kitchen-preview-variety"><?= h($PRODUCTS[0]['name']) ?></strong>
          <span class="kitchen-preview-meta">2 dry cups &middot; Fluffy texture</span>
        </div>
        <span class="tag">Best for: <?= h($PRODUCTS[0]['bestFor']) ?></span>
      </div>

      <div class="kitchen-preview-metrics">
        <div class="kitchen-preview-metric">
          <span class="calc-metric-label">RATIO</span>
          <strong class="calc-metric-val">1 : <?= h((string) $RATIOS[$PRODUCTS[0]['id']]['ratio']) ?></strong>
        </div>
        <div class="kitchen-preview-metric">
          <span class="calc-metric-label">WATER</span>
          <strong class="calc-metric-val">2.5 cups</strong>
          <span class="calc-metric-sub tabular-nums"><?= (int) round(2 * $RATIOS[$PRODUCTS[0]['id']]['ratio'] * CUP_ML) ?> ml</span>
        </div>
        <div class="kitchen-preview-metric">
          <span class="calc-metric-label">COOK TIME</span>
          <strong class="calc-metric-val"><?= (int) $RATIOS[$PRODUCTS[0]['id']]['cookMinutes'] ?> mins</strong>
        </div>
      </div>

      <div class="kitchen-preview-pairings">
        <?php foreach (array_slice($PRODUCTS, 0, 4) as $sampleProd): ?>
          <a href="kitchen.php" class="kitchen-preview-pill"><?= h($sampleProd['bestFor']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- PART 4B: READY FOR THE TABLE CTA STRIP -->
<section class="container bottom-cta-section">
  <div class="table-cta-strip" data-media="High-contrast direct shop call to action">
    <div class="table-cta-copy">
      <h2 class="table-cta-title">Ready for the Table</h2>
      <p class="table-cta-sub">Milled to order so natural aroma and moisture stay intact—available strictly in fresh 25 kg standard sacks and 50 kg full cavans.</p>
    </div>
    <div class="table-cta-action">
      <a href="shop.php" class="btn-link btn-cta-white" onclick="goToShopWithSound(event, 'shop.php')">Shop All Varieties</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
