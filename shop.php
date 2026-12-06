<?php
declare(strict_types=1);

$activePage = 'shop';
$pageTitle = 'Shop';
$pageScript = 'shop.js';

require_once __DIR__ . '/includes/header.php';

$sizes = ALLOWED_SACK_SIZES;
$defaultSize = DEFAULT_SACK_SIZE;
$inventoryMap = get_inventory_map();
?>

<section class="container shop-section">
  <header class="shop-page-header">
    <h1 class="section-title" id="shop-page-title" tabindex="-1"><?= h(SITE_NAME) ?> Shop</h1>
    <p class="section-sub">Freshly milled Bulacan rice available in 25 kg and 50 kg sacks with live mill stock availability. Tap any rice sack to explore cooking guides and details.</p>
  </header>

  <div id="shop-products-grid" class="grid-3 shop-grid">
    <?php foreach ($PRODUCTS as $idx => $prod):
      $price = compute_sack_price((int) $prod['basePricePerKg'], $defaultSize);
      $perKg = format_per_kg_rate((int) $prod['basePricePerKg'], $defaultSize);
      $sackImg = (string) ($prod['sackPhoto'] ?? '');
      $detailHref = 'product.php?id=' . rawurlencode($prod['id']);
      $stockCount = (int) ($inventoryMap[$prod['id']] ?? 0);
      $stockMeta = get_stock_meta($stockCount);
      $isOut = $stockMeta['state'] === 'out';
    ?>
      <article class="card shop-card<?= $isOut ? ' is-out-of-stock' : '' ?>" id="shop-card-<?= h($prod['id']) ?>">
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
            <div class="shop-card-badges">
              <span class="tag">Best for: <?= h($prod['bestFor']) ?></span>
              <span class="stock-pill stock-pill-<?= h($stockMeta['state']) ?> tabular-nums" id="shop-stock-<?= h($prod['id']) ?>">
                <span class="stock-dot" aria-hidden="true"></span>
                <?= h($stockMeta['label']) ?>
              </span>
            </div>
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
            <button
              type="button"
              class="btn-primary shop-btn-cart"
              id="shop-add-btn-<?= h($prod['id']) ?>"
              onclick="addToCartFromShop(this, '<?= h($prod['id']) ?>')"
              <?= $isOut ? 'disabled' : '' ?>><?= $isOut ? 'Out of Stock' : 'Add to Cart' ?></button>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
