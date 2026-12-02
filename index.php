<?php
declare(strict_types=1);

$activePage = 'home';
$pageTitle = 'Home';
$pageScript = 'home.js';

require_once __DIR__ . '/includes/header.php';
?>

<!-- PART 1: OFFERINGS -->
<section class="container">
  <div class="hero-wrap" data-media="Sample visual - will be replaced with a looping golden-hour aerial video of the rice mill and paddies">
    <div id="home-hero-visual-slot"></div>
    <div class="hero-overlay-card">
      <h1 class="hero-headline">From the field to your table.</h1>
      <p class="hero-sub">Explore how <?= h(SITE_NAME) ?> harvests, mills, and pairs six local rice varieties through interactive sound, motion, and cooking guides.</p>
      <button type="button" class="btn-primary" onclick="playClick(); scrollToJourney()">Begin the journey</button>
    </div>
  </div>

  <div class="stack-md">
    <h2 class="section-title">Six Signature Varieties</h2>
    <p class="section-sub">Select a grain to explore its milling story, cooking ratio, and dish pairing.</p>
  </div>
  <div id="home-varieties-grid" class="grid-6" data-media="Sample visuals - each sack graphic will be replaced with studio sack photography">
    <?php foreach ($PRODUCTS as $prod): ?>
      <a href="product.php?id=<?= rawurlencode($prod['id']) ?>" class="card variety-mini-card" aria-label="Inspect <?= h($prod['name']) ?> rice">
        <div data-home-sack-variety="<?= h($prod['id']) ?>" data-home-sack-name="<?= h($prod['name']) ?>"></div>
        <strong class="variety-mini-name"><?= h($prod['name']) ?></strong>
        <span class="tag">Best for: <?= h($prod['bestFor']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- PART 2: JOURNEY OF A GRAIN -->
<section id="journey-wrapper" class="journey-wrapper">
  <div class="journey-sticky" id="journey-sticky">
    <div class="journey-top-bar">
      <div class="inline-controls">
        <strong>Journey of a Grain</strong>
        <span class="tag tabular-nums" id="journey-stage-counter">Stage 1 of 8</span>
      </div>
      <div class="inline-controls" data-media="Speech Synthesis + Web Audio - stage narration and ambient mill sound">
        <button type="button" id="journey-voice-btn" onclick="toggleJourneyVoice()">Voice: Off</button>
        <span id="journey-voice-unsupported" class="text-xs text-muted" hidden>Voice narration is not supported in this browser</span>
        <button type="button" onclick="playClick(); stepStage(-1)" aria-label="Previous journey stage">Previous</button>
        <button type="button" onclick="playClick(); stepStage(1)" aria-label="Next journey stage">Next</button>
      </div>
    </div>

    <div class="journey-main">
      <div id="journey-visual-holder" data-media="Sample visual - will be replaced with real documentary video footage for each of the 8 milling stages"></div>

      <div class="journey-info-panel">
        <h2 class="section-title" id="journey-stage-title"><?= h($STAGES[0]['title']) ?></h2>
        <p id="journey-stage-caption" class="journey-caption"><?= h($STAGES[0]['caption']) ?></p>
        <p class="journey-hint">Scroll down or select a numbered stage below to move through all eight steps.</p>
      </div>
    </div>

    <div class="journey-bottom-bar" data-media="Interactive Timeline - scroll-linked grain progress bar">
      <div class="progress-track-wrap">
        <div class="progress-line">
          <div class="progress-line-fill" id="journey-progress-fill"></div>
        </div>
        <div class="progress-grain-marker" id="journey-grain-marker" aria-hidden="true">
          <svg width="26" height="16" viewBox="0 0 26 16">
            <ellipse cx="13" cy="8" rx="11" ry="5.5" fill="#4f7a5a" stroke="#121212" stroke-width="1.5"/>
          </svg>
        </div>
      </div>
      <div class="stage-dots" id="journey-dots-row" role="group" aria-label="Jump to stage"></div>
    </div>
  </div>
</section>

<!-- PART 3: REDIRECT TO SHOP -->
<section class="container">
  <div class="redirect-grid">
    <div class="card" data-media="Sample visual - will be replaced with close-up photography of a steaming bowl of freshly cooked rice">
      <div id="home-redirect-bowl-slot" class="stack-sm"></div>
      <h3 class="section-heading-sm">Ready for the Table</h3>
      <p class="text-muted text-sm">Every batch is milled to order so natural aroma and moisture stay intact until you cook.</p>
    </div>

    <div data-media="Sample visual + Web Audio - will be replaced with studio sack image and real grain pouring sound">
      <a href="shop.php" class="sack-cta-btn" onclick="goToShopWithSound(event, 'shop.php')" aria-label="Shop Now - go to rice shop">
        <div id="home-redirect-sack-slot" class="sack-cta-visual"></div>
        <span class="sack-cta-label">Shop Now</span>
      </a>
    </div>

    <div class="card redirect-card-spread" data-media="Interactive Cross-link - directs visitors to the Rice Kitchen cooking studio">
      <div>
        <h3 class="section-heading-sm">Not sure which rice fits your dish? Open the Rice Kitchen.</h3>
        <p class="text-muted text-sm">Test exact water-to-rice ratios, compare textures, and watch step-by-step animated recipe clips.</p>
      </div>
      <div>
        <a href="kitchen.php" class="btn-link btn-primary">Open Rice Kitchen</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
