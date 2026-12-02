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

  <div class="kitchen-layout stack-lg">
    <!-- Controls & Output (flat inner bands, no nested cards) -->
    <div class="card" data-media="Interactive Calculator - computes water volume and cook time by grain">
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
          <button type="button" class="btn-active" onclick="playClick(); setKitchenTexture('Fluffy')">Fluffy</button>
          <button type="button" onclick="playClick(); setKitchenTexture('Soft')">Soft</button>
          <button type="button" onclick="playClick(); setKitchenTexture('Sticky')">Sticky</button>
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

      <div class="inline-controls">
        <button type="button" class="btn-primary" id="kitchen-start-cook-btn" onclick="startKitchenCooking()">Start Cooking (6s Sim)</button>
        <button type="button" onclick="playClick(); resetKitchenCooking()">Reset</button>
        <span id="kitchen-timer-readout" class="kitchen-timer-readout" aria-live="polite"></span>
      </div>
    </div>

    <!-- Animated SVG Pot & Result Card -->
    <div class="card" data-media="SVG Animation + Web Audio - interactive water level pot and boiling simulation">
      <h2 class="section-heading-sm">Animated Cooking Pot</h2>
      <div id="kitchen-pot-holder" class="pot-holder-center"></div>

      <div id="kitchen-cook-result" class="kitchen-result-panel">
        <h3 class="section-heading-sm">Cooking Complete</h3>
        <p id="kitchen-result-desc" class="text-sm stack-sm"></p>
        <div id="kitchen-result-visual-slot" data-media="Sample visual - will be replaced with macro photography of cooked Fluffy, Soft, or Sticky rice"></div>
      </div>
    </div>
  </div>

  <!-- 2. Dish and grain pairing -->
  <section class="section-block" data-media="Interactive Filter Grid - pairs grain varieties with overhead dish visuals">
    <h2 class="section-title">2. Dish and Grain Pairing</h2>
    <p class="section-sub">Filter by rice variety to highlight its matched culinary dish, or open the interactive Cook Clip Simulator.</p>
    <div id="kitchen-filter-bar" class="inline-controls stack-md" role="group" aria-label="Filter dishes by rice variety">
      <button type="button" class="btn-active" data-filter="all" onclick="playClick(); filterKitchenDishes('all')">All Varieties</button>
      <?php foreach ($PRODUCTS as $prod): ?>
        <button type="button" data-filter="<?= h($prod['id']) ?>" onclick="playClick(); filterKitchenDishes('<?= h($prod['id']) ?>')"><?= h($prod['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <div id="kitchen-dishes-grid" class="grid-3">
      <?php foreach ($DISHES as $dish): ?>
        <div class="card dish-card" data-product-id="<?= h($dish['productId']) ?>">
          <div class="stack-sm" data-kitchen-dish-id="<?= h($dish['id']) ?>" data-kitchen-dish-name="<?= h($dish['name']) ?>"></div>
          <div>
            <h3 class="section-heading-sm"><?= h($dish['name']) ?></h3>
            <p class="stack-sm"><span class="tag">Paired with <?= h($dish['varietyName']) ?></span></p>
            <p class="text-muted text-sm stack-md"><?= h($dish['why']) ?></p>
            <button type="button" class="btn-primary" onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">Open Cook Clip</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
