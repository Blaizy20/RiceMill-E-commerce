<?php
declare(strict_types=1);

$activePage = 'kitchen';
$pageTitle = 'Rice Kitchen';
$pageScript = 'kitchen.js';

require_once __DIR__ . '/includes/header.php';

function trim_variety_prefix(string $why, string $varietyName): string
{
    $prefix = $varietyName . ' ';
    if (stripos($why, $prefix) === 0) {
        $trimmed = substr($why, strlen($prefix));
        if ($trimmed !== '') {
            return ucfirst($trimmed);
        }
    }
    return $why;
}
?>

<div class="container kitchen-page-container">
  <header class="kitchen-page-header">
    <h1 class="page-title">Rice Kitchen</h1>
    <p class="section-sub">Dial in exact water-to-rice ratios, preview cooking texture, and pair freshly milled Bulacan varieties with classic Filipino dishes.</p>
  </header>

  <section class="section-block kitchen-studio-section" aria-label="Rice Water Calculator and Live Pot Preview">
    <div class="kitchen-studio-grid">
      <!-- Left Column: Controls & Output -->
      <div class="card kitchen-guide-card">
        <h2 class="section-heading-md">Rice Water Calculator</h2>

        <div class="control-group kitchen-variety-group">
          <label class="control-label" for="kitchen-variety-select">Rice Variety</label>
          <select id="kitchen-variety-select" name="variety" class="kitchen-select" onchange="playClick(); updateKitchenCalc()">
            <?php foreach ($PRODUCTS as $prod): ?>
              <option value="<?= h($prod['id']) ?>"><?= h($prod['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <p class="kitchen-variety-meta">
            <span id="kitchen-variety-bestfor">Best for <?= h($PRODUCTS[0]['bestFor']) ?></span>
            <span class="kitchen-meta-sep" aria-hidden="true">&middot;</span>
            <button type="button" class="kitchen-sync-dish-link" onclick="playClick(); syncDishFilterToSelected()">
              View dish <span aria-hidden="true">&darr;</span>
            </button>
          </p>
        </div>

        <div class="kitchen-measure-row">
          <div class="control-group">
            <span class="control-label" id="kitchen-cups-label">Dry Rice (1&ndash;10 cups)</span>
            <div class="inline-controls kitchen-stepper-group" role="group" aria-labelledby="kitchen-cups-label">
              <button type="button" id="kitchen-cups-dec" class="btn-stepper" onclick="playClick(); changeKitchenCups(-1)" aria-label="Decrease rice cups">&minus;</button>
              <strong id="kitchen-cups-display" class="kitchen-cups-readout" aria-live="polite">2 cups</strong>
              <button type="button" id="kitchen-cups-inc" class="btn-stepper" onclick="playClick(); changeKitchenCups(1)" aria-label="Increase rice cups">+</button>
            </div>
          </div>

          <div class="control-group">
            <span class="control-label" id="kitchen-unit-label">Cup Measure</span>
            <div class="segmented-toggle kitchen-unit-toggle" id="kitchen-cup-unit-toggle" role="group" aria-labelledby="kitchen-unit-label">
              <button type="button" class="segmented-btn" data-cup-ml="180" aria-pressed="false" onclick="playClick(); setKitchenCupMl(180)">180 ml Takal</button>
              <button type="button" class="segmented-btn btn-active" data-cup-ml="240" aria-pressed="true" onclick="playClick(); setKitchenCupMl(240)">240 ml Cup</button>
            </div>
          </div>
        </div>

        <div class="control-group">
          <span class="control-label" id="kitchen-texture-label">Target Texture</span>
          <div class="inline-controls kitchen-texture-pills" id="kitchen-texture-btns" role="group" aria-labelledby="kitchen-texture-label">
            <button type="button" data-texture="Firm" aria-pressed="false" onclick="playClick(); setKitchenTexture('Firm')">Firm</button>
            <button type="button" data-texture="Fluffy" class="btn-active" aria-pressed="true" onclick="playClick(); setKitchenTexture('Fluffy')">Fluffy</button>
            <button type="button" data-texture="Soft" aria-pressed="false" onclick="playClick(); setKitchenTexture('Soft')">Soft</button>
          </div>
        </div>

        <div class="kitchen-result-block">
          <div class="calc-summary-band" aria-live="polite" aria-atomic="true">
            <div class="calc-metric-water">
              <div class="calc-metric-label">WATER NEEDED</div>
              <strong id="kitchen-res-water" class="calc-metric-val calc-metric-val-primary">2.5 cups (600 ml)</strong>
            </div>
            <div class="calc-metric-ratio">
              <div class="calc-metric-label">STEAMED RATIO</div>
              <strong id="kitchen-res-ratio" class="calc-metric-val">1 : 1.25</strong>
            </div>
            <div class="calc-metric-time">
              <div class="calc-metric-label">EST. TIME</div>
              <strong id="kitchen-res-time" class="calc-metric-val">18 mins</strong>
            </div>
          </div>
          <p id="kitchen-porridge-note" class="kitchen-ratio-note" hidden>
            Steamed ratio &mdash; add extra broth or water while simmering for porridge.
          </p>
        </div>

        <p class="miller-tip-line">
          <span class="miller-tip-prefix">Miller's Tip:</span>
          <span id="kitchen-variety-tip"><?= h($PRODUCTS[0]['tip']) ?></span>
        </p>

        <div class="kitchen-guide-actions">
          <div class="kitchen-action-primary">
            <button type="button" class="btn-primary btn-pill" id="kitchen-start-cook-btn" onclick="startKitchenCooking()">Preview Cooking</button>
            <button type="button" class="btn-pill kitchen-skip-btn" id="kitchen-skip-cook-btn" hidden onclick="playClick(); skipKitchenCooking()">Skip to Result</button>
            <span id="kitchen-timer-readout" class="kitchen-timer-readout" aria-live="polite"></span>
          </div>
          <button type="button" id="kitchen-ask-butil-link" class="kitchen-butil-escape" onclick="playClick(); askButilFromKitchen()">
            Stovetop or custom batch? <span>Ask Butil &rarr;</span>
          </button>
        </div>
      </div>

      <!-- Right Column: Structured Live Pot Preview Stage -->
      <div class="card kitchen-pot-card" id="kitchen-pot-card">
        <div class="pot-stage-header">
          <h2 class="section-heading-md">Live Pot Preview</h2>
          <div class="pot-header-meta">
            <button type="button" id="sound-toggle-btn" class="pot-sound-btn" aria-pressed="false" onclick="toggleGlobalSound()">Sound: Off</button>
            <span id="kitchen-pot-status" class="pot-status-pill" data-state="ready" aria-live="polite">Ready</span>
          </div>
        </div>

        <div class="pot-stage-frame">
          <div id="kitchen-pot-holder" class="pot-holder-center"></div>
        </div>

        <div class="pot-progress-wrap" id="kitchen-pot-progress-wrap" hidden>
          <div
            id="kitchen-pot-progressbar"
            class="pot-progress-bar"
            role="progressbar"
            aria-label="Cooking preview progress"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="0">
            <div id="kitchen-pot-progress-fill" class="pot-progress-fill"></div>
          </div>
        </div>

        <div id="kitchen-cook-result" class="kitchen-result-panel" hidden>
          <h3 class="section-heading-sm">Cooking Complete</h3>
          <p id="kitchen-result-desc" class="text-sm stack-sm"></p>
          <div id="kitchen-result-visual-slot"></div>
        </div>

        <div class="pot-shop-bar">
          <a id="kitchen-pot-shop-link" href="shop.php?variety=<?= rawurlencode($PRODUCTS[0]['id']) ?>" class="pot-shop-link">Shop This Grain <span aria-hidden="true">&rarr;</span></a>
        </div>
      </div>
    </div>
  </section>

  <!-- Dish and grain pairing -->
  <section id="kitchen-dishes-section" class="section-block">
    <h2 class="section-title">Dish &amp; Grain Pairing</h2>
    <p class="section-sub">Filter by rice variety to isolate its matched Filipino dish, or watch its YouTube cooking tutorial.</p>

    <div id="kitchen-filter-bar" class="kitchen-filter-bar" role="group" aria-label="Filter dishes by rice variety">
      <button type="button" class="btn-active" aria-pressed="true" data-filter="all" onclick="playClick(); filterKitchenDishes('all')">All Varieties</button>
      <?php foreach ($PRODUCTS as $prod): ?>
        <button type="button" aria-pressed="false" data-filter="<?= h($prod['id']) ?>" onclick="playClick(); filterKitchenDishes('<?= h($prod['id']) ?>')"><?= h($prod['name']) ?></button>
      <?php endforeach; ?>
    </div>

    <div id="kitchen-filter-status" class="kitchen-filter-status" aria-live="polite" hidden>
      <span id="kitchen-filter-status-text"></span>
      <button type="button" class="kitchen-filter-reset-btn" onclick="playClick(); filterKitchenDishes('all')">Show all <?= count($DISHES) ?> dishes</button>
    </div>

    <div id="kitchen-dishes-grid" class="grid-3">
      <?php foreach ($DISHES as $dish):
        $cleanWhy = trim_variety_prefix((string) $dish['why'], (string) $dish['varietyName']);
      ?>
        <article class="card dish-card" data-product-id="<?= h($dish['productId']) ?>">
            <button
              type="button"
              class="dish-card-media-trigger"
              aria-label="Watch recipe tutorial for <?= h($dish['name']) ?>"
              onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">
            <div class="dish-card-media" data-kitchen-dish-id="<?= h($dish['id']) ?>" data-kitchen-dish-name="<?= h($dish['name']) ?>"></div>
          </button>
          <div class="dish-card-body">
            <h3 class="section-heading-sm">
              <button
                type="button"
                class="dish-card-title-btn"
                onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">
                <?= h($dish['name']) ?>
              </button>
            </h3>
            <div><span class="tag">Paired with <?= h($dish['varietyName']) ?></span></div>
            <p class="text-muted text-sm dish-card-why"><?= h($cleanWhy) ?></p>
            <div class="dish-card-footer">
              <button type="button" class="btn-pill dish-clip-btn" onclick="playClick(); openKitchenClipModal('<?= h($dish['id']) ?>')">Watch Recipe</button>
              <a href="shop.php?variety=<?= rawurlencode($dish['productId']) ?>" class="dish-shop-link">Shop Grain <span aria-hidden="true">&rarr;</span></a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <aside class="kitchen-butil-callout" aria-labelledby="kitchen-butil-callout-title">
      <div class="kitchen-butil-callout-copy">
        <span class="butil-discovery-avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48" width="42" height="42">
            <use href="#butil-mascot-mark"/>
          </svg>
        </span>
        <div>
          <h3 id="kitchen-butil-callout-title" class="section-heading-sm kitchen-butil-callout-title">Can't find what you're looking for?</h3>
          <p class="text-muted text-sm kitchen-butil-callout-sub">Ask Butil for other Filipino dishes, grain pairings, cooking tips, or YouTube tutorials.</p>
        </div>
      </div>
      <button type="button" id="kitchen-dishes-ask-butil" class="btn-primary btn-pill kitchen-butil-callout-btn" onclick="playClick(); openButilFromKitchenDishes()">
        Ask Butil <span aria-hidden="true">&rarr;</span>
      </button>
    </aside>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
