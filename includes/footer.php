<?php
declare(strict_types=1);

$cartSummary = $cartSummary ?? get_cart_summary();
$extraClientData = $extraClientData ?? [];

$clientBootstrap = array_merge([
    'siteName' => SITE_NAME,
    'page' => $activePage ?? 'home',
    'cupMl' => CUP_ML,
    'mediaFiles' => $MEDIA_FILES,
    'products' => $PRODUCTS,
    'ratios' => $RATIOS,
    'textureAdjust' => $TEXTURE_ADJUST,
    'dishes' => $DISHES,
    'stages' => $STAGES,
    'cart' => $cartSummary,
], $extraClientData);
?>
  </main>

  <!-- SLIDE-OUT CART DRAWER -->
  <div class="backdrop" id="cart-backdrop" onclick="toggleCartDrawer(false)"></div>
  <aside class="cart-drawer" id="cart-drawer" aria-label="Shopping Cart Drawer">
    <div>
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-gray); padding-bottom:0.75rem;">
        <h2 style="font-size:1.2rem;">Your Sack Cart</h2>
        <button type="button" onclick="playClick(); toggleCartDrawer(false)" aria-label="Close cart drawer">Close</button>
      </div>
    </div>
    <div class="cart-items-list" id="cart-items-container"></div>
    <div style="border-top:1px solid var(--border-gray); padding-top:0.85rem;">
      <div style="display:flex; justify-content:space-between; margin-bottom:0.75rem; font-weight:700;">
        <span>Subtotal</span>
        <span id="cart-subtotal-display">PHP <?= (int) $cartSummary['subtotal'] ?></span>
      </div>
      <button type="button" class="btn-primary" id="place-order-btn" style="width:100%;" onclick="placeOrder()" <?= $cartSummary['count'] === 0 ? 'disabled' : '' ?>>Place Order</button>
    </div>
  </aside>

  <!-- MODAL: KITCHEN COOK CLIP -->
  <div class="modal-overlay" id="kitchen-clip-modal" role="dialog" aria-modal="true" aria-labelledby="kitchen-modal-title">
    <div class="modal-card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
        <h2 id="kitchen-modal-title" style="font-size:1.25rem;">Cook Clip Simulator</h2>
        <button type="button" onclick="playClick(); closeKitchenClipModal()" aria-label="Close Cook Clip modal">Close (Esc)</button>
      </div>
      <div id="kitchen-modal-clip-body"></div>
    </div>
  </div>

  <!-- MODAL: MEET THE MILLER -->
  <div class="modal-overlay" id="miller-modal" role="dialog" aria-modal="true" aria-labelledby="miller-modal-title">
    <div class="modal-card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
        <h2 id="miller-modal-title" style="font-size:1.25rem;">Meet the Head Miller</h2>
        <button type="button" onclick="playClick(); closeMillerModal()" aria-label="Close Meet the Miller modal">Close (Esc)</button>
      </div>
      <div style="display:grid; grid-template-columns: 1.35fr 1fr; gap:0.85rem; margin-bottom:1rem;">
        <div id="miller-modal-video-slot" data-media="Sample visual - will be replaced with interview footage of the head miller"></div>
        <div id="miller-modal-mill-slot" data-media="Sample visual - will be replaced with B-roll of the mill interior and rollers"></div>
      </div>
      <p id="miller-quote-text" style="margin-bottom:1rem; font-style:italic; background:var(--bg-light); padding:0.85rem; border-left:4px solid var(--accent);">
        "At <?= h(SITE_NAME) ?>, we test moisture on every harvest sack before hulling. Gentle roller pressure keeps the whole grain unbroken so your pot cooks evenly every single time."
      </p>
      <div class="inline-controls">
        <button type="button" class="btn-primary" id="miller-voice-btn" onclick="toggleMillerVoice()">Auto Voice: Off</button>
      </div>
    </div>
  </div>

  <!-- FIXED AUDIO CONTROL (BOTTOM LEFT) -->
  <div class="floating-audio" data-media="Web Audio Synthesizer - global mute and volume controller">
    <button type="button" id="sound-toggle-btn" onclick="toggleGlobalSound()">Sound: Off</button>
    <label for="sound-vol-slider" style="font-size:0.78rem;">Vol</label>
    <input type="range" id="sound-vol-slider" min="0" max="100" value="65" style="width:75px;" oninput="updateSoundVolume(this.value)" aria-label="Master sound volume">
  </div>

  <!-- FIXED MEDIA NOTES BUTTON (BOTTOM RIGHT) -->
  <button type="button" class="floating-media-notes" id="media-notes-btn" onclick="playClick(); toggleMediaNotes()">Media Notes</button>

  <footer class="site-footer">
    <?= h(SITE_NAME) ?> - Interactive PHP multimedia website. Toggle Media Notes to inspect media slots.
  </footer>

  <script>
    window.RICEMILL_DATA = <?= json_encode($clientBootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="assets/js/audio.js"></script>
  <script src="assets/js/visuals.js"></script>
  <script src="assets/js/components.js"></script>
  <?php if (!empty($pageScript)): ?>
  <script src="assets/js/<?= h($pageScript) ?>"></script>
  <?php endif; ?>
</body>
</html>
