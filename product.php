<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$requestedId = isset($_GET['id']) ? (string) $_GET['id'] : 'jasmine';
$product = get_product_by_id($requestedId);
$dish = get_dish_by_id($product['dishId']);

$activePage = 'product';
$pageTitle = $product['name'] . ' Rice';
$pageScript = 'product.js';
$extraClientData = [
    'activeProduct' => $product,
];

$sizes = [1, 5, 10, 25];
$defaultSize = 5;
$defaultPrice = compute_sack_price((int) $product['basePricePerKg'], $defaultSize);

require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
  <a href="shop.php" class="btn-link" style="margin-bottom:1rem;">Back to Shop</a>

  <!-- 1. Product Header -->
  <div class="card" style="margin-bottom:1.5rem;" data-media="Sample visual - will be replaced with product video of sack and grain pour">
    <div class="kitchen-layout">
      <div id="prod-header-visual-slot"></div>
      <div>
        <span class="tag" id="prod-bestfor-tag">Best for: <?= h($product['bestFor']) ?></span>
        <h1 class="section-title" id="prod-title" style="margin-top:0.4rem;"><?= h($product['name']) ?> Rice</h1>
        <p id="prod-desc" style="color:var(--text-muted); margin-bottom:1rem;"><?= h($product['description']) ?></p>

        <div class="control-group">
          <span class="control-label">Select Sack Weight</span>
          <div class="inline-controls" id="prod-size-btns" role="group" aria-label="Select sack weight">
            <?php foreach ($sizes as $kg): ?>
              <button
                type="button"
                class="<?= $kg === $defaultSize ? 'btn-active' : '' ?>"
                onclick="playClick(); setProdPageSize(<?= (int) $kg ?>)">
                <?= (int) $kg ?> kg
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <div style="margin:1rem 0;">
          <span style="font-size:0.85rem; color:var(--text-muted);">Price: </span>
          <strong id="prod-price-display" style="font-size:1.5rem; color:var(--text-black);">PHP <?= (int) $defaultPrice ?></strong>
          <span id="prod-discount-note" style="font-size:0.82rem; color:var(--accent-dark); margin-left:0.5rem;"></span>
        </div>

        <button type="button" class="btn-primary" id="prod-add-cart-btn" onclick="addCurrentProductToCart(this)">Add to Cart</button>
      </div>
    </div>
  </div>

  <!-- 2. Cook with this rice panel -->
  <div class="card" style="margin-bottom:1.5rem;" data-media="Cook Clip Simulator - overhead dish photography and interactive 5-step recipe player">
    <h2 class="section-title">Cook with this rice: <span id="prod-dish-title"><?= h($dish['name']) ?></span></h2>
    <p id="prod-dish-why" class="section-sub"><?= h($dish['why']) ?></p>
    <div id="prod-cook-clip-container"></div>
  </div>

  <!-- 3. Cook it right mini water tool -->
  <div class="card" style="margin-bottom:1.5rem;" data-media="Mini Water Tool - parameterized SVG water level calculator">
    <h2 style="font-size:1.3rem; margin-bottom:0.5rem;">Cook It Right - Mini Water Tool</h2>
    <div class="kitchen-layout">
      <div>
        <div class="control-group">
          <span class="control-label">Cups of <span id="prod-mini-variety-name"><?= h($product['name']) ?></span></span>
          <div class="inline-controls">
            <button type="button" onclick="playClick(); changeProdMiniCups(-1)" aria-label="Decrease cups">-</button>
            <strong id="prod-mini-cups-label">2 cups</strong>
            <button type="button" onclick="playClick(); changeProdMiniCups(1)" aria-label="Increase cups">+</button>
          </div>
        </div>
        <div class="control-group">
          <span class="control-label">Texture Preference</span>
          <div class="inline-controls" id="prod-mini-texture-btns">
            <button type="button" class="btn-active" onclick="playClick(); setProdMiniTexture('Fluffy')">Fluffy</button>
            <button type="button" onclick="playClick(); setProdMiniTexture('Soft')">Soft</button>
            <button type="button" onclick="playClick(); setProdMiniTexture('Sticky')">Sticky</button>
          </div>
        </div>
        <p id="prod-mini-summary" style="font-weight:600; margin-top:0.75rem;"></p>
      </div>
      <div id="prod-mini-pot-holder" style="display:flex; justify-content:center;"></div>
    </div>
  </div>

  <!-- 4. Raw vs cooked comparison slider -->
  <div class="card" style="margin-bottom:1.5rem;" data-media="Sample visuals - will be replaced with aligned macro photos of raw kernels and cooked rice">
    <h2 style="font-size:1.3rem; margin-bottom:0.4rem;">Raw vs Cooked Grain Comparison</h2>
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
    <div style="margin-top:0.65rem; display:flex; align-items:center; gap:0.75rem;">
      <label for="compare-range" style="font-size:0.85rem; font-weight:600;">Comparison Slider:</label>
      <input type="range" id="compare-range" min="5" max="95" value="50" style="flex:1;" oninput="setComparisonPercent(this.value)" aria-label="Raw versus cooked comparison percentage">
    </div>
  </div>

  <!-- 5. Origin animated timeline -->
  <div class="card" style="margin-bottom:1.5rem;" data-media="Staggered CSS Timeline - farm, harvest, mill interior, and packed sack visuals">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
      <div>
        <h2 style="font-size:1.3rem;">Batch Origin Timeline</h2>
        <p style="color:var(--text-muted); font-size:0.9rem;">Sequential batch log triggered on view.</p>
      </div>
      <div class="tag" style="padding:0.45rem 0.85rem; font-size:0.82rem;">
        QR on the sack links to this page
      </div>
    </div>
    <div class="timeline-grid" id="prod-origin-timeline"></div>
  </div>

  <!-- 6. Meet the miller -->
  <div class="card" data-media="Sample visual - will be replaced with portrait video interview of the head miller">
    <div class="kitchen-layout" style="align-items:center;">
      <div id="prod-miller-preview-slot"></div>
      <div>
        <span class="tag">Mill Craftsmanship</span>
        <h2 style="font-size:1.35rem; margin:0.4rem 0;">Meet the Miller</h2>
        <p style="color:var(--text-muted); font-size:0.95rem; margin-bottom:1rem;">Hear how our head miller calibrates rubber-roller clearance and whitening pressure for each harvest batch.</p>
        <button type="button" class="btn-primary" onclick="playClick(); openMillerModal()">Meet the Miller</button>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
