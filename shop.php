<?php
declare(strict_types=1);

$activePage = 'shop';
$pageTitle = 'Shop';
$pageScript = 'shop.js';

require_once __DIR__ . '/includes/header.php';

$sizes = [1, 5, 10, 25];
$defaultSize = 5;
?>

<section class="container">
  <h1 class="section-title">Rice Mill Shop</h1>
  <p class="section-sub">Select a sack weight to preview scale and bulk pricing, inspect the grain multimedia page, or pour into your cart.</p>

  <div id="shop-products-grid" class="grid-3" data-media="Product Grid - macro grain video previews, scaled sack visuals, and pour sound">
    <?php foreach ($PRODUCTS as $prod):
      $price = compute_sack_price((int) $prod['basePricePerKg'], $defaultSize);
    ?>
      <div class="card" id="shop-card-<?= h($prod['id']) ?>">
        <div id="shop-video-<?= h($prod['id']) ?>" style="margin-bottom:0.85rem;"></div>

        <span class="tag">Best for: <?= h($prod['bestFor']) ?></span>
        <h2 style="font-size:1.3rem; margin:0.4rem 0;"><?= h($prod['name']) ?></h2>

        <div id="shop-sack-holder-<?= h($prod['id']) ?>" style="max-width:190px; margin:0.5rem auto;"></div>

        <div class="inline-controls" style="margin:0.5rem 0;" id="shop-sizes-<?= h($prod['id']) ?>">
          <?php foreach ($sizes as $kg): ?>
            <button
              type="button"
              class="<?= $kg === $defaultSize ? 'btn-active' : '' ?>"
              onclick="playClick(); selectShopSize('<?= h($prod['id']) ?>', <?= (int) $kg ?>)">
              <?= (int) $kg ?> kg
            </button>
          <?php endforeach; ?>
        </div>

        <div style="margin:0.65rem 0;">
          <strong id="shop-price-<?= h($prod['id']) ?>" style="font-size:1.25rem;">PHP <?= (int) $price ?></strong>
          <span id="shop-disc-<?= h($prod['id']) ?>" style="font-size:0.78rem; color:var(--accent-dark); margin-left:0.4rem;"></span>
        </div>

        <div class="inline-controls" style="margin-top:0.75rem;">
          <a href="product.php?id=<?= rawurlencode($prod['id']) ?>" class="btn-link">View Product</a>
          <button type="button" class="btn-primary" onclick="addToCartFromShop(this, '<?= h($prod['id']) ?>')">Add to Cart</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
