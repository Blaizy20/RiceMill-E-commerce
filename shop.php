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
    <h1 class="section-title" id="shop-page-title" tabindex="-1"><?= h(SITE_NAME) ?> Shop</h1>
    <p class="section-sub">Freshly milled Bulacan rice available in 25 kg and 50 kg sacks. Tap any rice sack to explore cooking guides and details.</p>
  </header>

  <div id="shop-products-grid" class="grid-3 shop-grid">
    <?php foreach ($PRODUCTS as $idx => $prod):
      $price = compute_sack_price((int) $prod['basePricePerKg'], $defaultSize);
      $perKg = format_per_kg_rate((int) $prod['basePricePerKg'], $defaultSize);
      $sackImg = (string) ($prod['sackPhoto'] ?? '');
      $detailHref = 'product.php?id=' . rawurlencode($prod['id']);
    ?>
      <article class="card shop-card" id="shop-card-<?= h($prod['id']) ?>">
        <a
          href="<?= h($detailHref) ?>"
          class="shop-card-media shop-card-media-link"
          id="shop-media-<?= h($prod['id']) ?>"
          data-sack-size="<?= (int) $defaultSize ?>"
          data-transition-product="<?= h($prod['id']) ?>"
          aria-label="View details for <?= h($prod['name']) ?>">
          <img
            src="<?= h($sackImg) ?>"
            alt="<?= h($prod['name']) ?> rice sack"
            class="shop-card-photo"
            loading="eager"
            <?= $idx === 0 ? 'fetchpriority="high"' : '' ?>
            decoding="async">
          <span class="shop-media-cta-cue" aria-hidden="true">View details &rarr;</span>
          <span class="shop-weight-badge" id="shop-weight-badge-<?= h($prod['id']) ?>"><?= (int) $defaultSize ?> kg</span>
        </a>

        <div class="shop-card-body">
          <div class="shop-card-head">
            <h2 class="section-heading-sm shop-card-title">
              <a
                href="<?= h($detailHref) ?>"
                class="shop-card-title-link"
                data-transition-product="<?= h($prod['id']) ?>">
                <?= h($prod['name']) ?>
              </a>
            </h2>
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
            <a
              href="<?= h($detailHref) ?>"
              class="btn-link shop-btn-details"
              data-transition-product="<?= h($prod['id']) ?>">View Details</a>
            <button type="button" class="btn-primary shop-btn-cart" onclick="addToCartFromShop(this, '<?= h($prod['id']) ?>')">Add to Cart</button>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
