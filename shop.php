<?php
declare(strict_types=1);

$activePage = 'shop';
$pageTitle = 'Shop';
$pageScript = 'shop.js';

require_once __DIR__ . '/includes/header.php';

$sizes = ALLOWED_SACK_SIZES;
$defaultSize = DEFAULT_SACK_SIZE;
?>

<section class="container">
  <h1 class="section-title"><?= h(SITE_NAME) ?> Shop</h1>
  <p class="section-sub">Choose strictly between 25 kg and 50 kg sacks to preview scale and bulk cavan pricing, inspect the grain multimedia page, or pour into your cart.</p>

  <div id="shop-products-grid" class="grid-3" data-media="Product Grid - macro grain video previews, scaled sack visuals, and pour sound">
    <?php foreach ($PRODUCTS as $prod):
      $price = compute_sack_price((int) $prod['basePricePerKg'], $defaultSize);
    ?>
      <article class="card" id="shop-card-<?= h($prod['id']) ?>">
        <div id="shop-video-<?= h($prod['id']) ?>" class="shop-video-slot"></div>

        <h2 class="section-heading-md"><?= h($prod['name']) ?></h2>
        <p class="stack-sm"><span class="tag">Best for: <?= h($prod['bestFor']) ?></span></p>

        <div id="shop-sack-holder-<?= h($prod['id']) ?>" class="shop-sack-preview"></div>

        <div class="inline-controls stack-sm" id="shop-sizes-<?= h($prod['id']) ?>" role="group" aria-label="Sack weight for <?= h($prod['name']) ?>">
          <?php foreach ($sizes as $kg): ?>
            <button
              type="button"
              data-size-kg="<?= (int) $kg ?>"
              class="<?= $kg === $defaultSize ? 'btn-active' : '' ?>"
              aria-pressed="<?= $kg === $defaultSize ? 'true' : 'false' ?>"
              onclick="playClick(); selectShopSize('<?= h($prod['id']) ?>', <?= (int) $kg ?>)">
              <?= (int) $kg ?> kg
            </button>
          <?php endforeach; ?>
        </div>

        <div class="shop-price-row">
          <strong id="shop-price-<?= h($prod['id']) ?>" class="shop-price-val">PHP <?= (int) $price ?></strong>
          <span id="shop-disc-<?= h($prod['id']) ?>" class="discount-note"></span>
        </div>

        <div class="inline-controls">
          <a href="product.php?id=<?= rawurlencode($prod['id']) ?>" class="btn-link">View Product</a>
          <button type="button" class="btn-primary" onclick="addToCartFromShop(this, '<?= h($prod['id']) ?>')">Add to Cart</button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
