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

  <div class="kitchen-layout">
    <!-- Controls & Output -->
    <div class="card" data-media="Interactive Calculator - computes water volume and cook time by grain">
      <h2 style="font-size:1.25rem; margin-bottom:1rem;">1. Rice Cooking Guide</h2>

      <div class="control-group">
        <label class="control-label" for="kitchen-variety-select">Select Rice Variety</label>
        <select id="kitchen-variety-select" style="width:100%; padding:0.5rem; border:1px solid var(--border-gray); border-radius:4px;" onchange="playClick(); updateKitchenCalc()">
          <?php foreach ($PRODUCTS as $prod): ?>
            <option value="<?= h($prod['id']) ?>"><?= h($prod['name']) ?> (Best for <?= h($prod['bestFor']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="control-group">
        <span class="control-label">Dry Rice Measure (1 to 10 cups)</span>
        <div class="inline-controls">
          <button type="button" onclick="playClick(); changeKitchenCups(-1)" aria-label="Decrease rice cups">-</button>
          <strong id="kitchen-cups-display" style="min-width:70px; text-align:center;">2 cups</strong>
          <button type="button" onclick="playClick(); changeKitchenCups(1)" aria-label="Increase rice cups">+</button>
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

      <div class="card" style="background:var(--bg-light); margin:1rem 0;">
        <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:0.5rem; text-align:center;">
          <div>
            <div style="font-size:0.78rem; color:var(--text-muted);">RATIO</div>
            <strong id="kitchen-res-ratio" style="font-size:1.1rem;">1 : 1.25</strong>
          </div>
          <div>
            <div style="font-size:0.78rem; color:var(--text-muted);">WATER NEEDED</div>
            <strong id="kitchen-res-water" style="font-size:1.1rem;">2.5 cups (600 ml)</strong>
          </div>
          <div>
            <div style="font-size:0.78rem; color:var(--text-muted);">EST. TIME</div>
            <strong id="kitchen-res-time" style="font-size:1.1rem;">18 mins</strong>
          </div>
        </div>
      </div>

      <div class="card" style="background:var(--accent-soft); border-color:var(--accent); margin-bottom:1rem;">
        <strong>Millers Tip: </strong>
        <span id="kitchen-variety-tip"><?= h($PRODUCTS[0]['tip']) ?></span>
      </div>

      <div class="inline-controls">
        <button type="button" class="btn-primary" id="kitchen-start-cook-btn" onclick="startKitchenCooking()">Start Cooking (6s Sim)</button>
        <button type="button" onclick="playClick(); resetKitchenCooking()">Reset</button>
        <span id="kitchen-timer-readout" style="font-weight:700; color:var(--accent-dark);"></span>
      </div>
    </div>

    <!-- Animated SVG Pot & Result Card -->
    <div class="card" data-media="SVG Animation + Web Audio - interactive water level pot and boiling simulation">
      <h3 style="margin-bottom:0.75rem;">Animated Cooking Pot</h3>
      <div id="kitchen-pot-holder" style="display:flex; justify-content:center;"></div>

      <div id="kitchen-cook-result" style="display:none; margin-top:1rem; border-top:1px solid var(--border-gray); padding-top:1rem;">
        <h4 style="margin-bottom:0.35rem;">Cooking Complete</h4>
        <p id="kitchen-result-desc" style="font-size:0.92rem; margin-bottom:0.75rem;"></p>
        <div id="kitchen-result-visual-slot" data-media="Sample visual - will be replaced with macro photography of cooked Fluffy, Soft, or Sticky rice"></div>
      </div>
    </div>
  </div>

  <!-- 2. Dish and grain pairing -->
  <div style="margin-top:2.5rem;" data-media="Interactive Filter Grid - pairs grain varieties with overhead dish visuals">
    <h2 class="section-title">2. Dish and Grain Pairing</h2>
    <p class="section-sub">Filter by rice variety to highlight its matched culinary dish, or open the interactive Cook Clip Simulator.</p>
    <div id="kitchen-filter-bar" class="inline-controls" style="margin-bottom:1.25rem;" role="group" aria-label="Filter dishes by rice variety">
      <button type="button" class="btn-active" data-filter="all" onclick="playClick(); filterKitchenDishes('all')">All Varieties</button>
      <?php foreach ($PRODUCTS as $prod): ?>
        <button type="button" data-filter="<?= h($prod['id']) ?>" onclick="playClick(); filterKitchenDishes('<?= h($prod['id']) ?>')"><?= h($prod['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <div id="kitchen-dishes-grid" class="grid-3">
      <?php foreach ($DISHES as $dish): ?>
        <div class="card dish-card" data-product-id="<?= h($dish['productId']) ?>">
          <div style="margin-bottom:0.75rem;" data-kitchen-dish-id="<?= h($dish['id']) ?>" data-kitchen-dish-name="<?= h($dish['name']) ?>"></div>
          <div>
            <span class="tag">Paired with <?= h($dish['varietyName']) ?></span>
            <h3 style="margin:0.5rem 0;"><?= h($dish['name']) ?></h3>
            <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:1rem;"><?= h($dish['why']) ?></p>
            <button type="button" class="btn-primary" onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">Open Cook Clip</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
