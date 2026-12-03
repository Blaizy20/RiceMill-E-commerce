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

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="stack-md">
    <a href="shop.php" class="btn-link">Back to Shop</a>
  </div>

  <!-- 1. Product Header -->
  <section class="section-block" data-media="Sample visual - will be replaced with product video of sack and grain pour">
    <div class="kitchen-layout">
      <div id="prod-header-visual-slot"></div>
      <div>
        <h1 class="section-title" id="prod-title"><?= h($product['name']) ?></h1>
        <p class="stack-sm"><span class="tag" id="prod-bestfor-tag">Best for: <?= h($product['bestFor']) ?></span></p>
        <p id="prod-desc" class="text-muted stack-md"><?= h($product['description']) ?></p>

        <div class="control-group">
          <span class="control-label">Select Sack Weight (25 kg or 50 kg only)</span>
          <div class="inline-controls" id="prod-size-btns" role="group" aria-label="Select sack weight">
            <?php foreach ($sizes as $kg): ?>
              <button
                type="button"
                data-size-kg="<?= (int) $kg ?>"
                class="<?= $kg === $defaultSize ? 'btn-active' : '' ?>"
                aria-pressed="<?= $kg === $defaultSize ? 'true' : 'false' ?>"
                onclick="playClick(); setProdPageSize(<?= (int) $kg ?>)">
                <?= (int) $kg ?> kg
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="product-price-row">
          <span class="text-muted text-sm">Price: </span>
          <strong id="prod-price-display" class="product-price-val">PHP <?= (int) $defaultPrice ?></strong>
          <span id="prod-discount-note" class="discount-note"></span>
        </div>

        <button type="button" class="btn-primary" id="prod-add-cart-btn" onclick="addCurrentProductToCart(this)">Add to Cart</button>
      </div>
    </div>
  </section>

  <!-- 2. Cook with this rice panel -->
  <section class="section-block" data-media="Cook Clip Simulator - overhead dish photography and interactive 5-step recipe player">
    <h2 class="section-title">Cook with this rice: <span id="prod-dish-title"><?= h($dish['name']) ?></span></h2>
    <p id="prod-dish-why" class="section-sub"><?= h($dish['why']) ?></p>
    <div id="prod-cook-clip-container"></div>
  </section>

  <!-- 3. Cook it right mini water tool -->
  <section class="section-block" data-media="Mini Water Tool - parameterized SVG water level calculator">
    <h2 class="section-heading-md">Cook It Right - Mini Water Tool</h2>
    <div class="kitchen-layout">
      <div>
        <div class="control-group">
          <span class="control-label">Cups of <span id="prod-mini-variety-name"><?= h($product['name']) ?></span></span>
          <div class="inline-controls">
            <button type="button" class="btn-stepper" onclick="playClick(); changeProdMiniCups(-1)" aria-label="Decrease cups">-</button>
            <strong id="prod-mini-cups-label" class="kitchen-cups-readout">2 cups</strong>
            <button type="button" class="btn-stepper" onclick="playClick(); changeProdMiniCups(1)" aria-label="Increase cups">+</button>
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
        <p id="prod-mini-summary" class="product-mini-summary" aria-live="polite"></p>
      </div>
      <div id="prod-mini-pot-holder" class="pot-holder-center"></div>
    </div>
  </section>

  <!-- 4. Raw vs cooked comparison slider -->
  <section class="section-block" data-media="Sample visuals - will be replaced with aligned macro photos of raw kernels and cooked rice">
    <h2 class="section-heading-md">Raw vs Cooked Grain Comparison</h2>
    <p class="section-sub">Drag the divider handle or use the slider below to compare raw milled grain with steamed texture.</p>

    <div class="compare-wrap" id="compare-box">
      <div class="compare-layer" id="compare-cooked-layer"></div>
      <div class="compare-layer compare-raw" id="compare-raw-layer"></div>
      <span class="compare-badge compare-badge-left" id="compare-raw-badge">Raw Grain: <?= h($product['name']) ?></span>
      <span class="compare-badge compare-badge-right" id="compare-cooked-badge">Cooked Rice: <?= h($product['name']) ?></span>
      <div class="compare-handle" id="compare-handle" aria-hidden="true">
        <div class="compare-handle-knob">&lt;&gt;</div>
      </div>
    </div>
    <div class="compare-controls">
      <label for="compare-range" class="text-sm"><strong>Comparison Slider:</strong></label>
      <input type="range" id="compare-range" class="compare-range-input" min="5" max="95" value="50" oninput="setComparisonPercent(this.value)" aria-label="Raw versus cooked comparison percentage">
    </div>
  </section>

  <!-- 5. Origin animated timeline -->
  <section class="section-block" data-media="Staggered CSS Timeline - farm, harvest, mill interior, and packed sack visuals">
    <div class="origin-header">
      <div>
        <h2 class="section-heading-md">Batch Origin Timeline</h2>
        <p class="text-muted text-sm">Sequential batch log triggered on view.</p>
      </div>
      <span class="tag">QR on the sack links to this page</span>
    </div>
    <div class="timeline-grid" id="prod-origin-timeline"></div>
  </section>

  <!-- 6. Meet the miller -->
  <section class="section-block" data-media="Sample visual - will be replaced with portrait video interview of the head miller">
    <div class="kitchen-layout kitchen-layout-center">
      <div id="prod-miller-preview-slot"></div>
      <div>
        <h2 class="section-heading-md">Meet the Miller</h2>
        <p class="text-muted stack-md">Hear how our head miller calibrates rubber-roller clearance and whitening pressure for each harvest batch.</p>
        <button type="button" class="btn-primary" onclick="playClick(); openMillerModal()">Meet the Miller</button>
      </div>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
