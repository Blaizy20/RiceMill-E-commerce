<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$requestedId = isset($_GET['id']) ? (string) $_GET['id'] : 'super_sinandomeng';
$product = get_product_by_id($requestedId);
$dish = get_dish_by_id($product['dishId']);

$activePage = 'product';
$pageTitle = $product['name'];
$pageScript = 'product.js';
$extraClientData = [
    'activeProduct' => $product,
];

$sizes = ALLOWED_SACK_SIZES;
$defaultSize = DEFAULT_SACK_SIZE;
$defaultPrice = compute_sack_price((int) $product['basePricePerKg'], $defaultSize);
$defaultPerKg = format_per_kg_rate((int) $product['basePricePerKg'], $defaultSize);

$sackPhotoUrl = (string) ($product['sackPhoto'] ?? '');
$previewVideoUrl = (string) ($product['previewVideo'] ?? '');
$rawGrainPhotoUrl = (string) ($product['raw_grain_photo'] ?? '');
$cookedGrainPhotoUrl = (string) ($product['cooked_grain_photo'] ?? '');
$recipeVideo = $dish['recipeVideo'] ?? ['type' => 'video', 'youtubeId' => '', 'src' => '', 'poster' => ''];

$promptAltDishes = 'Suggest 3 other Filipino dishes besides ' . $dish['name'] . ' that I can cook with ' . $product['name'] . '.';
$promptBreakfast = 'Give me quick Filipino breakfast ideas using ' . $product['name'] . '.';
$promptUlam = 'What are the best ulam pairings for ' . $product['name'] . '?';
$promptCustomPrefill = 'Give me a Filipino recipe idea using ' . $product['name'] . ' with ';
$promptPrimaryIdeas = 'Suggest 3 other Filipino dishes besides ' . $dish['name'] . ' for ' . $product['name'] . ', plus brief cooking tips.';

require_once __DIR__ . '/includes/header.php';
?>

<div class="container product-page-container">
  <nav class="prod-breadcrumb" aria-label="Breadcrumb">
    <a href="shop.php" class="prod-back-link">
      <span aria-hidden="true">&larr;</span>
      <span>Back to Shop</span>
    </a>
  </nav>

  <!-- 1. ELEVATED PRODUCT HERO -->
  <section class="prod-hero-section">
    <div class="prod-hero-grid">
      <div class="prod-media-card" id="prod-hero-media-box" data-media-mode="video" data-sack-size="<?= (int) $defaultSize ?>">
        <div class="prod-media-switcher" role="group" aria-label="Switch product media view">
          <button
            type="button"
            id="prod-mode-video-btn"
            class="prod-media-tab is-active"
            aria-pressed="true"
            onclick="playClick(); setProdMediaMode('video')">
            Product Video
          </button>
          <button
            type="button"
            id="prod-mode-photo-btn"
            class="prod-media-tab"
            aria-pressed="false"
            onclick="playClick(); setProdMediaMode('photo')">
            Sack Photo
          </button>
        </div>

        <div class="prod-media-stage" id="prod-header-visual-slot">
          <img
            id="prod-hero-photo"
            src="<?= h($sackPhotoUrl) ?>"
            alt="<?= h($product['name']) ?> <?= (int) $defaultSize ?> kg rice sack"
            class="prod-hero-photo"
            loading="eager"
            fetchpriority="high"
            decoding="async">

          <video
            id="prod-hero-video"
            class="prod-hero-video"
            src="<?= h($previewVideoUrl) ?>"
            poster="<?= h($sackPhotoUrl) ?>"
            muted
            loop
            playsinline
            preload="metadata"></video>

          <span class="shop-weight-badge prod-hero-weight-badge" id="prod-hero-weight-badge"><?= (int) $defaultSize ?> kg</span>

          <div class="prod-video-overlay-bar" id="prod-video-controls">
            <button type="button" class="prod-vid-icon-btn" id="prod-vid-play-btn" aria-label="Pause product video" onclick="playClick(); toggleProdHeroVideo()">
              <svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">
                <rect x="2" y="1" width="2.2" height="8" rx="0.6" fill="currentColor"/>
                <rect x="5.8" y="1" width="2.2" height="8" rx="0.6" fill="currentColor"/>
              </svg>
            </button>
            <div
              class="prod-vid-scrubber"
              id="prod-vid-scrubber"
              role="slider"
              tabindex="0"
              aria-label="Product video progress"
              aria-valuemin="0"
              aria-valuemax="10"
              aria-valuenow="0">
              <div class="prod-vid-rail"><div class="prod-vid-fill" id="prod-vid-fill"></div></div>
            </div>
            <span class="prod-vid-time" id="prod-vid-time">0:00 / 0:10</span>
            <button type="button" class="prod-vid-icon-btn" id="prod-vid-mute-btn" aria-label="Unmute product video" onclick="playClick(); toggleProdHeroMute()">
              <svg width="13" height="13" viewBox="0 0 16 16" aria-hidden="true">
                <path d="M2 6 H5 L9 2 V14 L5 10 H2 Z M11.5 5.5 L15 10.5 M15 5.5 L11.5 10.5" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div class="prod-buy-panel">
        <div class="prod-title-group">
          <h1 class="prod-hero-title" id="prod-title"><?= h($product['name']) ?></h1>
          <span class="tag prod-bestfor-pill" id="prod-bestfor-tag">Best for: <?= h($product['bestFor']) ?></span>
        </div>

        <p id="prod-desc" class="prod-hero-desc"><?= h($product['description']) ?></p>

        <div class="prod-weight-group">
          <span class="control-label">Select Sack Weight (25 kg or 50 kg)</span>
          <div class="segmented-toggle prod-size-toggle" id="prod-size-btns" role="group" aria-label="Select sack weight">
            <?php foreach ($sizes as $kg): ?>
              <button
                type="button"
                data-size-kg="<?= (int) $kg ?>"
                class="segmented-btn<?= $kg === $defaultSize ? ' btn-active' : '' ?>"
                aria-pressed="<?= $kg === $defaultSize ? 'true' : 'false' ?>"
                onclick="playClick(); setProdPageSize(<?= (int) $kg ?>)">
                <?= (int) $kg ?> kg<?= $kg === 50 ? ' · Save 10%' : '' ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="prod-price-panel">
          <div class="prod-price-line">
            <strong id="prod-price-display" class="product-price-val"><?= h(format_peso($defaultPrice)) ?></strong>
            <span id="prod-perkg-display" class="prod-perkg-rate"><?= h($defaultPerKg) ?></span>
          </div>
          <span id="prod-discount-note" class="discount-note" aria-live="polite"></span>
        </div>

        <div class="prod-hero-actions">
          <button type="button" class="btn-primary btn-pill prod-add-cart-btn" id="prod-add-cart-btn" onclick="addCurrentProductToCart(this)">
            Add to Cart
          </button>
          <a href="#cooking-media-guide" class="prod-jump-link" onclick="scrollToCookingGuide(event)">
            Jump to Cooking &amp; Media Guide <span aria-hidden="true">&darr;</span>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. UNIFIED MULTIMEDIA RECIPE THEATER -->
  <section id="cooking-media-guide" class="card recipe-theater-card">
    <header class="recipe-theater-header">
      <div class="recipe-theater-title-block">
        <h2 class="section-heading-md">Cook with this rice: <span id="prod-dish-title"><?= h($dish['name']) ?></span></h2>
        <p id="prod-dish-why" class="text-muted recipe-theater-sub"><?= h($dish['why']) ?></p>
      </div>

      <div class="recipe-tablist" focusgroup="tablist nomemory" role="tablist" aria-label="Recipe presentation modes">
        <button
          type="button"
          id="tab-recipe-video"
          class="recipe-tab-btn"
          role="tab"
          aria-selected="true"
          focusgroupstart
          onclick="playClick(); selectRecipeTab('video')">
          Watch Recipe Video
        </button>
        <button
          type="button"
          id="tab-guided-steps"
          class="recipe-tab-btn"
          role="tab"
          aria-selected="false"
          onclick="playClick(); selectRecipeTab('steps')">
          <span class="recipe-tab-desktop-only">Interactive </span>Guided Steps (Voice)
        </button>
      </div>
    </header>

    <div class="recipe-tab-panels">
      <div id="panel-recipe-video" role="tabpanel" aria-labelledby="tab-recipe-video">
        <div class="recipe-tab-inner">
          <div
            class="recipe-video-stage"
            id="prod-recipe-video-stage"
            data-youtube-id="<?= h((string) ($recipeVideo['youtubeId'] ?? '')) ?>"
            data-video-title="<?= h((string) ($recipeVideo['title'] ?? $dish['name'])) ?>"
            data-video-src="<?= h((string) ($recipeVideo['src'] ?? '')) ?>"
            data-video-poster="<?= h((string) ($recipeVideo['poster'] ?? '')) ?>">
            <?php if (($recipeVideo['type'] ?? '') === 'youtube' && !empty($recipeVideo['youtubeId'])): ?>
              <button
                type="button"
                class="recipe-yt-facade"
                id="prod-recipe-yt-facade"
                aria-label="Play <?= h((string) ($recipeVideo['title'] ?? $dish['name'])) ?> YouTube tutorial"
                onclick="playClick(); loadRecipeYouTubePlayer()">
                <img
                  src="<?= h((string) ($recipeVideo['poster'] ?? '')) ?>"
                  alt="<?= h($dish['name']) ?> recipe video preview"
                  class="recipe-yt-poster"
                  loading="eager"
                  decoding="async">
                <span class="recipe-yt-scrim" aria-hidden="true"></span>
                <span class="recipe-yt-play-center">
                  <span class="recipe-yt-play-circle" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                      <polygon points="8,5 20,12 8,19" fill="currentColor"/>
                    </svg>
                  </span>
                  <span class="recipe-yt-play-label">Play Recipe Tutorial</span>
                  <span class="recipe-yt-play-meta"><?= h((string) ($recipeVideo['title'] ?? $dish['name'])) ?> &middot; <?= h((string) ($recipeVideo['channel'] ?? 'YouTube')) ?></span>
                </span>
              </button>
            <?php else: ?>
              <video
                id="prod-recipe-video-el"
                class="recipe-video-el"
                src="<?= h((string) ($recipeVideo['src'] ?? '')) ?>"
                poster="<?= h((string) ($recipeVideo['poster'] ?? '')) ?>"
                controls
                playsinline
                preload="metadata">
                Your browser does not support HTML5 video playback.
              </video>
            <?php endif; ?>
          </div>

          <div class="recipe-video-footer">
            <span class="text-muted text-sm">
              Paired with <strong><?= h($product['name']) ?></strong>
              <?php if (!empty($recipeVideo['watchUrl'])): ?>
                &middot;
                <a
                  href="<?= h((string) $recipeVideo['watchUrl']) ?>"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="recipe-yt-ext-link">Open on YouTube <span aria-hidden="true">&#8599;</span></a>
              <?php endif; ?>
            </span>
            <button type="button" class="recipe-switch-link" onclick="playClick(); selectRecipeTab('steps')">
              Prefer voice-guided steps? Switch to Guided Steps <span aria-hidden="true">&rarr;</span>
            </button>
          </div>
        </div>
      </div>

      <div id="panel-guided-steps" role="tabpanel" aria-labelledby="tab-guided-steps" hidden="until-found">
        <div class="recipe-tab-inner">
          <div id="prod-cook-clip-container"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. AI DISH DISCOVERY BRIDGE (ASK BUTIL) -->
  <section id="prod-butil-bridge" class="butil-discovery-card" aria-labelledby="butil-bridge-title">
    <div class="butil-discovery-main">
      <div class="butil-discovery-heading-row">
        <span class="butil-discovery-avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48" width="44" height="44">
            <use href="#butil-mascot-mark"/>
          </svg>
        </span>
        <div>
          <h2 id="butil-bridge-title" class="section-heading-md butil-discovery-title">
            Tired of <?= h($dish['name']) ?>? Explore more dishes for <?= h($product['name']) ?>
          </h2>
          <p class="butil-discovery-sub">
            Ask Butil for alternative Filipino recipes, breakfast ideas, or budget ulam pairings that match this grain's texture.
          </p>
        </div>
      </div>

      <div class="butil-discovery-chips" role="group" aria-label="Quick recipe questions for Butil">
        <button
          type="button"
          class="discovery-chip-btn"
          data-butil-prompt="<?= h($promptAltDishes) ?>"
          data-butil-autosubmit="true"
          onclick="playClick(); askButilFromProduct(this)">
          Suggest 3 other dishes besides <?= h($dish['name']) ?>
        </button>
        <button
          type="button"
          class="discovery-chip-btn"
          data-butil-prompt="<?= h($promptBreakfast) ?>"
          data-butil-autosubmit="true"
          onclick="playClick(); askButilFromProduct(this)">
          Quick breakfast ideas with <?= h($product['name']) ?>
        </button>
        <button
          type="button"
          class="discovery-chip-btn"
          data-butil-prompt="<?= h($promptUlam) ?>"
          data-butil-autosubmit="true"
          onclick="playClick(); askButilFromProduct(this)">
          Best ulam pairings for this rice
        </button>
        <button
          type="button"
          class="discovery-chip-btn discovery-chip-custom"
          data-butil-prompt="<?= h($promptCustomPrefill) ?>"
          data-butil-autosubmit="false"
          onclick="playClick(); askButilFromProduct(this)">
          Custom recipe idea...
        </button>
      </div>
    </div>

    <div class="butil-discovery-cta">
      <button
        type="button"
        class="btn-primary btn-pill butil-ideas-btn"
        data-butil-prompt="<?= h($promptPrimaryIdeas) ?>"
        data-butil-autosubmit="true"
        onclick="playClick(); askButilFromProduct(this)">
        Ask Butil for Ideas
      </button>
    </div>
  </section>

  <!-- 4. CARD-WRAPPED MINI WATER TOOL -->
  <section class="card prod-water-card">
    <div class="prod-water-grid">
      <div class="prod-water-controls">
        <h2 class="section-heading-md">Cook It Right &ndash; Mini Water Tool</h2>
        <p class="text-muted text-sm prod-water-lead">Dial in your exact cup measure and preferred finish for <?= h($product['name']) ?>.</p>

        <div class="control-group">
          <span class="control-label">Cups of <span id="prod-mini-variety-name"><?= h($product['name']) ?></span></span>
          <div class="inline-controls">
            <button type="button" id="prod-mini-cups-dec" class="btn-stepper" onclick="playClick(); changeProdMiniCups(-1)" aria-label="Decrease cups">-</button>
            <strong id="prod-mini-cups-label" class="kitchen-cups-readout">2 cups</strong>
            <button type="button" id="prod-mini-cups-inc" class="btn-stepper" onclick="playClick(); changeProdMiniCups(1)" aria-label="Increase cups">+</button>
          </div>
        </div>

        <div class="control-group">
          <span class="control-label">Texture Preference</span>
          <div class="inline-controls" id="prod-mini-texture-btns" role="group" aria-label="Texture preference">
            <button type="button" class="btn-active" aria-pressed="true" onclick="playClick(); setProdMiniTexture('Fluffy')">Fluffy</button>
            <button type="button" aria-pressed="false" onclick="playClick(); setProdMiniTexture('Soft')">Soft</button>
            <button type="button" aria-pressed="false" onclick="playClick(); setProdMiniTexture('Sticky')">Sticky</button>
          </div>
        </div>

        <div class="prod-water-readout-band">
          <p id="prod-mini-summary" class="product-mini-summary" aria-live="polite"></p>
        </div>
      </div>

      <div class="prod-water-pot-stage">
        <div id="prod-mini-pot-holder" class="pot-holder-center"></div>
      </div>
    </div>
  </section>

  <!-- 5. UPGRADED RAW VS COOKED GRAIN COMPARISON -->
  <section class="card prod-compare-card">
    <header class="prod-compare-header">
      <h2 class="section-heading-md">Raw vs Cooked Grain Comparison</h2>
      <p class="text-muted text-sm">Drag the center handle left or right to compare raw milled kernels with freshly steamed texture.</p>
    </header>

    <div class="compare-wrap" id="compare-box" style="--compare-pct: 50%;">
      <div class="compare-layer compare-cooked" id="compare-cooked-layer">
        <img
          id="compare-cooked-img"
          src="<?= h($cookedGrainPhotoUrl) ?>"
          alt="Freshly steamed <?= h($product['name']) ?> cooked rice close-up"
          class="compare-photo"
          loading="lazy"
          decoding="async">
      </div>
      <div class="compare-layer compare-raw" id="compare-raw-layer">
        <img
          id="compare-raw-img"
          src="<?= h($rawGrainPhotoUrl) ?>"
          alt="Raw milled <?= h($product['name']) ?> rice kernels close-up"
          class="compare-photo"
          loading="lazy"
          decoding="async">
      </div>

      <span class="compare-badge compare-badge-left" id="compare-raw-badge">Raw Grain<span class="compare-badge-variety">: <?= h($product['name']) ?></span></span>
      <span class="compare-badge compare-badge-right" id="compare-cooked-badge">Cooked Rice<span class="compare-badge-variety">: <?= h($product['name']) ?></span></span>

      <div class="compare-divider-line" id="compare-divider-line" aria-hidden="true"></div>
      <div
        class="compare-handle"
        id="compare-handle"
        role="slider"
        tabindex="0"
        aria-label="Compare raw milled grain and cooked rice"
        aria-valuemin="5"
        aria-valuemax="95"
        aria-valuenow="50"
        aria-valuetext="50 percent raw grain, 50 percent cooked rice">
        <div class="compare-handle-knob" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <path d="M5.5 4.5 L2.5 8 L5.5 11.5 M10.5 4.5 L13.5 8 L10.5 11.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
      </div>
    </div>

    <input
      type="range"
      id="compare-range"
      class="visually-hidden"
      min="5"
      max="95"
      value="50"
      tabindex="-1"
      oninput="setComparisonPercent(this.value)"
      aria-hidden="true">
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
