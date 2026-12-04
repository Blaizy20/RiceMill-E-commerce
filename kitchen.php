<?php
declare(strict_types=1);

$activePage = 'kitchen';
$pageTitle = 'Rice Kitchen';
$pageScript = 'kitchen.js';

require_once __DIR__ . '/includes/header.php';
?>

<section class="container">
  <h1 class="section-title">Rice Kitchen</h1>
  <p class="section-sub">Interactive water ratio calculator, live pot simulation, and grain-to-dish pairing studio.</p>

  <div class="kitchen-studio-grid stack-lg">
    <!-- Left Column: Controls & Output -->
    <div class="card kitchen-guide-card" data-media="Interactive Calculator - computes water volume and cook time by grain">
      <h2 class="section-heading-md stack-sm">1. Rice Cooking Guide</h2>

      <div class="control-group">
        <label class="control-label" for="kitchen-variety-select">Select Rice Variety</label>
        <select id="kitchen-variety-select" class="kitchen-select" onchange="playClick(); updateKitchenCalc()">
          <?php foreach ($PRODUCTS as $prod): ?>
            <option value="<?= h($prod['id']) ?>"><?= h($prod['name']) ?> (Best for <?= h($prod['bestFor']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="control-group">
        <span class="control-label">Dry Rice Measure (1 to 10 cups)</span>
        <div class="inline-controls">
          <button type="button" class="btn-stepper" onclick="playClick(); changeKitchenCups(-1)" aria-label="Decrease rice cups">-</button>
          <strong id="kitchen-cups-display" class="kitchen-cups-readout">2 cups</strong>
          <button type="button" class="btn-stepper" onclick="playClick(); changeKitchenCups(1)" aria-label="Increase rice cups">+</button>
        </div>
      </div>

      <div class="control-group">
        <span class="control-label">Target Texture</span>
        <div class="inline-controls" id="kitchen-texture-btns" role="group" aria-label="Target texture">
          <button type="button" class="btn-active" aria-pressed="true" onclick="playClick(); setKitchenTexture('Fluffy')">Fluffy</button>
          <button type="button" aria-pressed="false" onclick="playClick(); setKitchenTexture('Soft')">Soft</button>
          <button type="button" aria-pressed="false" onclick="playClick(); setKitchenTexture('Sticky')">Sticky</button>
        </div>
      </div>

      <div class="calc-summary-band">
        <div>
          <div class="calc-metric-label">RATIO</div>
          <strong id="kitchen-res-ratio" class="calc-metric-val">1 : 1.25</strong>
        </div>
        <div>
          <div class="calc-metric-label">WATER NEEDED</div>
          <strong id="kitchen-res-water" class="calc-metric-val">2.5 cups (600 ml)</strong>
        </div>
        <div>
          <div class="calc-metric-label">EST. TIME</div>
          <strong id="kitchen-res-time" class="calc-metric-val">18 mins</strong>
        </div>
      </div>

      <div class="miller-tip-band">
        <strong>Miller's Tip: </strong>
        <span id="kitchen-variety-tip"><?= h($PRODUCTS[0]['tip']) ?></span>
      </div>

      <div class="inline-controls kitchen-guide-actions">
        <button type="button" class="btn-primary btn-pill" id="kitchen-start-cook-btn" onclick="startKitchenCooking()">Simulate Cooking</button>
        <button type="button" class="btn-pill" onclick="playClick(); resetKitchenCooking()">Reset</button>
        <span id="kitchen-timer-readout" class="kitchen-timer-readout" aria-live="polite"></span>
      </div>
    </div>

    <!-- Right Column: Structured Live Cooking Pot Stage -->
    <div class="card kitchen-pot-card" data-media="SVG Animation + Web Audio - interactive water level pot and boiling simulation">
      <div class="pot-stage-header">
        <h2 class="section-heading-md">Animated Cooking Pot</h2>
        <span id="kitchen-pot-status" class="pot-status-pill" data-state="ready" aria-live="polite">Ready</span>
      </div>

      <div class="pot-stage-frame">
        <div id="kitchen-pot-holder" class="pot-holder-center"></div>
      </div>

      <div class="pot-progress-wrap">
        <div
          id="kitchen-pot-progressbar"
          class="pot-progress-bar"
          role="progressbar"
          aria-label="Cooking simulation progress"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-valuenow="0">
          <div id="kitchen-pot-progress-fill" class="pot-progress-fill"></div>
        </div>
      </div>

      <div id="kitchen-cook-result" class="kitchen-result-panel">
        <h3 class="section-heading-sm">Cooking Complete</h3>
        <p id="kitchen-result-desc" class="text-sm stack-sm"></p>
        <div id="kitchen-result-visual-slot" data-media="Sample visual - will be replaced with macro photography of cooked Fluffy, Soft, or Sticky rice"></div>
      </div>

      <div class="pot-shop-bar">
        <span class="pot-shop-label">Cooking with <strong id="kitchen-pot-variety-name"><?= h($PRODUCTS[0]['name']) ?></strong></span>
        <a id="kitchen-pot-shop-link" href="shop.php?variety=<?= rawurlencode($PRODUCTS[0]['id']) ?>" class="pot-shop-link">Shop This Grain <span aria-hidden="true">&rarr;</span></a>
      </div>
    </div>
  </div>

  <!-- 2. Dish and grain pairing -->
  <section class="section-block" data-media="Interactive Filter Grid - pairs grain varieties with overhead dish visuals">
    <h2 class="section-title">2. Dish and Grain Pairing</h2>
    <p class="section-sub">Filter by rice variety to highlight its matched culinary dish, or open the interactive Cook Clip Simulator.</p>
    <div id="kitchen-filter-bar" class="kitchen-filter-bar" role="group" aria-label="Filter dishes by rice variety">
      <button type="button" class="btn-active" aria-pressed="true" data-filter="all" onclick="playClick(); filterKitchenDishes('all')">All Varieties</button>
      <?php foreach ($PRODUCTS as $prod): ?>
        <button type="button" aria-pressed="false" data-filter="<?= h($prod['id']) ?>" onclick="playClick(); filterKitchenDishes('<?= h($prod['id']) ?>')"><?= h($prod['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <div id="kitchen-dishes-grid" class="grid-3">
      <?php foreach ($DISHES as $dish): ?>
        <article class="card dish-card" data-product-id="<?= h($dish['productId']) ?>">
          <div class="dish-card-media" data-kitchen-dish-id="<?= h($dish['id']) ?>" data-kitchen-dish-name="<?= h($dish['name']) ?>"></div>
          <div class="dish-card-body">
            <h3 class="section-heading-sm"><?= h($dish['name']) ?></h3>
            <div><span class="tag">Paired with <?= h($dish['varietyName']) ?></span></div>
            <p class="text-muted text-sm dish-card-why"><?= h($dish['why']) ?></p>
            <div class="dish-card-footer">
              <button type="button" class="btn-primary btn-pill dish-clip-btn" onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">Open Cook Clip</button>
              <a href="shop.php?variety=<?= rawurlencode($dish['productId']) ?>" class="dish-shop-link">Shop Grain <span aria-hidden="true">&rarr;</span></a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
