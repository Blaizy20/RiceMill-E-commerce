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
    <script id="ricemill-page-data" type="application/json"><?= json_encode($clientBootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
  </main>

  <!-- SLIDE-OUT CART DRAWER -->
  <div class="backdrop" id="cart-backdrop" onclick="toggleCartDrawer(false)"></div>
  <aside class="cart-drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" inert>
    <div>
      <div class="cart-header">
        <h2 id="cart-drawer-title" class="section-heading-sm">Your Sack Cart</h2>
        <button type="button" id="cart-close-btn" onclick="playClick(); toggleCartDrawer(false)" aria-label="Close cart drawer">Close</button>
      </div>
    </div>
    <div class="cart-items-list" id="cart-items-container"></div>
    <div class="cart-footer">
      <div class="cart-subtotal-row">
        <span>Subtotal</span>
        <span id="cart-subtotal-display">PHP <?= (int) $cartSummary['subtotal'] ?></span>
      </div>
      <button type="button" class="btn-primary btn-full" id="place-order-btn" onclick="placeOrder()" <?= $cartSummary['count'] === 0 ? 'disabled' : '' ?>>Place Order</button>
    </div>
  </aside>

  <!-- MODAL: KITCHEN COOK CLIP -->
  <div class="modal-overlay" id="kitchen-clip-modal" role="dialog" aria-modal="true" aria-labelledby="kitchen-modal-title" inert>
    <div class="modal-card">
      <div class="modal-header">
        <h2 id="kitchen-modal-title" class="section-heading-md">Cook Clip Simulator</h2>
        <button type="button" id="kitchen-modal-close-btn" onclick="playClick(); closeKitchenClipModal()" aria-label="Close Cook Clip modal">Close (Esc)</button>
      </div>
      <div id="kitchen-modal-clip-body"></div>
    </div>
  </div>

  <!-- MODAL: MEET THE MILLER -->
  <div class="modal-overlay" id="miller-modal" role="dialog" aria-modal="true" aria-labelledby="miller-modal-title" inert>
    <div class="modal-card">
      <div class="modal-header">
        <h2 id="miller-modal-title" class="section-heading-md">Meet the Head Miller</h2>
        <button type="button" id="miller-modal-close-btn" onclick="playClick(); closeMillerModal()" aria-label="Close Meet the Miller modal">Close (Esc)</button>
      </div>
      <div class="miller-modal-grid">
        <div id="miller-modal-video-slot" data-media="Sample visual - will be replaced with interview footage of the head miller"></div>
        <div id="miller-modal-mill-slot" data-media="Sample visual - will be replaced with B-roll of the mill interior and rollers"></div>
      </div>
      <blockquote id="miller-quote-text" class="miller-quote">
        "At <?= h(SITE_NAME) ?>, we test moisture on every harvest sack before hulling. Gentle roller pressure keeps the whole grain unbroken so your pot cooks evenly every single time."
      </blockquote>
      <div class="inline-controls">
        <button type="button" class="btn-primary" id="miller-voice-btn" onclick="toggleMillerVoice()">Auto Voice: Off</button>
      </div>
    </div>
  </div>

  <!-- FIXED FLOATING CONTROLS DOCK -->
  <div class="floating-controls-dock">
    <div class="floating-audio" data-media="Web Audio Synthesizer - global mute and volume controller">
      <button type="button" id="sound-toggle-btn" onclick="toggleGlobalSound()">Sound: Off</button>
      <label for="sound-vol-slider" class="floating-vol-label">Vol</label>
      <input type="range" id="sound-vol-slider" class="floating-vol-slider" min="0" max="100" value="65" oninput="updateSoundVolume(this.value)" aria-label="Master sound volume">
    </div>
    <button type="button" class="floating-media-notes" id="media-notes-btn" onclick="playClick(); toggleMediaNotes()">Media Notes</button>
  </div>

  <footer class="site-footer">
    <?= h(SITE_NAME) ?> - Interactive PHP multimedia website. Toggle Media Notes to inspect media slots.
  </footer>

  <script src="assets/js/audio.js"></script>
  <script src="assets/js/visuals.js"></script>
  <script src="assets/js/components.js"></script>
  <script src="assets/js/home.js"></script>
  <script src="assets/js/kitchen.js"></script>
  <script src="assets/js/shop.js"></script>
  <script src="assets/js/product.js"></script>
  <script src="assets/js/confirmation.js"></script>
  <script src="assets/js/admin.js"></script>
  <script src="assets/js/router.js"></script>
</body>
</html>
