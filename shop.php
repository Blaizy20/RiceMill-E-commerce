<?php
declare(strict_types=1);

$activePage = 'shop';
$pageTitle = 'Shop';
$pageScript = 'shop.js';

require_once __DIR__ . '/includes/header.php';

$sizes = ALLOWED_SACK_SIZES;
$defaultSize = DEFAULT_SACK_SIZE;
?>

<section class="container shop-section">
  <header class="shop-page-header">
    <h1 class="section-title"><?= h(SITE_NAME) ?> Shop</h1>
    <p class="section-sub">Freshly milled Bulacan rice available in 25 kg and 50 kg sacks.</p>
  </header>

  <div id="shop-products-grid" class="grid-3 shop-grid">
    <?php foreach ($PRODUCTS as $idx => $prod):
      $price = compute_sack_price((int) $prod['basePricePerKg'], $defaultSize);
      $perKg = format_per_kg_rate((int) $prod['basePricePerKg'], $defaultSize);
      $sackImg = (string) ($prod['sackPhoto'] ?? '');
      $previewVid = (string) ($prod['previewVideo'] ?? '');
    ?>
      <article class="card shop-card" id="shop-card-<?= h($prod['id']) ?>">
        <div
          class="shop-card-media"
          id="shop-media-<?= h($prod['id']) ?>"
          data-sack-size="<?= (int) $defaultSize ?>"
          data-preview-active="false">
          <img
            src="<?= h($sackImg) ?>"
            alt="<?= h($prod['name']) ?> rice sack"
            class="shop-card-photo"
            loading="eager"
            <?= $idx === 0 ? 'fetchpriority="high"' : '' ?>
            decoding="async">
          <video
            class="shop-card-preview-video"
            id="shop-preview-video-<?= h($prod['id']) ?>"
            data-src="<?= h($previewVid) ?>"
            poster="<?= h($sackImg) ?>"
            muted
            loop
            playsinline
            preload="none"
            hidden></video>
          <button
            type="button"
            class="shop-preview-pill"
            id="shop-preview-btn-<?= h($prod['id']) ?>"
            aria-pressed="false"
            aria-label="Preview milling video for <?= h($prod['name']) ?>"
            onclick="playClick(); toggleShopVideoPreview('<?= h($prod['id']) ?>')">
            <svg class="shop-preview-icon" width="10" height="10" viewBox="0 0 10 10" aria-hidden="true">
              <polygon points="2,1 9,5 2,9" fill="currentColor"/>
            </svg>
            <span class="shop-preview-label">Preview</span>
          </button>
          <span class="shop-weight-badge" id="shop-weight-badge-<?= h($prod['id']) ?>"><?= (int) $defaultSize ?> kg</span>
        </div>

        <div class="shop-card-body">
          <div class="shop-card-head">
            <h2 class="section-heading-sm shop-card-title"><?= h($prod['name']) ?></h2>
            <span class="tag">Best for: <?= h($prod['bestFor']) ?></span>
          </div>

          <div class="shop-purchase-row">
            <div class="segmented-toggle" id="shop-sizes-<?= h($prod['id']) ?>" role="group" aria-label="Sack weight for <?= h($prod['name']) ?>">
              <?php foreach ($sizes as $kg): ?>
                <button
                  type="button"
                  data-size-kg="<?= (int) $kg ?>"
                  class="segmented-btn<?= $kg === $defaultSize ? ' btn-active' : '' ?>"
                  aria-pressed="<?= $kg === $defaultSize ? 'true' : 'false' ?>"
                  onclick="playClick(); selectShopSize('<?= h($prod['id']) ?>', <?= (int) $kg ?>)">
                  <?= (int) $kg ?> kg
                </button>
              <?php endforeach; ?>
            </div>

            <div class="shop-price-block">
              <div class="shop-price-line">
                <strong id="shop-price-<?= h($prod['id']) ?>" class="shop-price-val"><?= h(format_peso($price)) ?></strong>
                <span id="shop-perkg-<?= h($prod['id']) ?>" class="shop-perkg-rate"><?= h($perKg) ?></span>
              </div>
              <span id="shop-disc-<?= h($prod['id']) ?>" class="shop-disc-note" aria-live="polite"></span>
            </div>
          </div>

          <div class="shop-card-actions">
            <a href="product.php?id=<?= rawurlencode($prod['id']) ?>" class="btn-link shop-btn-details">View Details</a>
            <button type="button" class="btn-primary shop-btn-cart" onclick="addToCartFromShop(this, '<?= h($prod['id']) ?>')">Add to Cart</button>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
