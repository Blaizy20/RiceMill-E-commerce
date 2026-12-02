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

  <!-- JHOSZ MILL GUIDE AI CHATBOT -->
  <button
    type="button"
    id="mill-chat-launcher"
    class="chat-launcher-btn"
    aria-expanded="false"
    aria-controls="mill-chat-panel"
    onclick="toggleChatWidget()">
    <svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true">
      <path d="M3 4.5A2.5 2.5 0 0 1 5.5 2h9A2.5 2.5 0 0 1 17 4.5v7A2.5 2.5 0 0 1 14.5 14H8.6L4.5 17.5V14H5.5A2.5 2.5 0 0 1 3 11.5v-7Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
    </svg>
    <span>Ask Mill Guide</span>
  </button>

  <section
    id="mill-chat-panel"
    class="chat-panel"
    role="dialog"
    aria-modal="false"
    aria-labelledby="mill-chat-title"
    inert>
    <header class="chat-header">
      <div>
        <h2 id="mill-chat-title" class="chat-header-title">Jhosz Mill Guide</h2>
        <p class="chat-header-sub">Varieties, water ratios &amp; bulk pricing</p>
      </div>
      <div class="chat-header-actions">
        <button type="button" class="chat-icon-btn" onclick="resetChatConversation()" aria-label="Clear conversation">Clear</button>
        <button type="button" class="chat-icon-btn" onclick="toggleChatWidget(false)" aria-label="Close Mill Guide">Close</button>
      </div>
    </header>

    <div id="mill-chat-messages" class="chat-messages" aria-live="polite">
      <div class="chat-msg-row chat-msg-bot">
        <div class="chat-bubble chat-bubble-bot">
          <p>Welcome to <?= h(SITE_NAME) ?>. Ask me about our six Trishia and Alliah rice varieties, 1 kg to 25 kg bulk prices, stock levels, or exact water ratios for your pot.</p>
        </div>
      </div>
    </div>

    <div id="mill-chat-chips" class="chat-quick-chips" aria-label="Suggested questions">
      <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('Which rice is best for sinangag?')">Best for sinangag</button>
      <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('What are your 25 kg bulk prices?')">25 kg bulk prices</button>
      <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('Water ratio for 3 cups of Jasmine Denorado')">Ratio for 3 cups</button>
    </div>

    <form id="mill-chat-form" class="chat-input-form" onsubmit="handleChatSubmit(event)">
      <label for="mill-chat-input" class="skip-link">Ask a question about Jhosz Rice Mill</label>
      <input
        type="text"
        id="mill-chat-input"
        class="chat-input"
        maxlength="500"
        autocomplete="off"
        placeholder="Ask about varieties, prices, or cooking..."
        required>
      <button type="submit" id="mill-chat-send" class="btn-primary chat-send-btn">Send</button>
    </form>
  </section>

  <footer class="site-footer">
    <?= h(SITE_NAME) ?> &middot; San Juan, Balagtas, Bulacan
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
  <script src="assets/js/chat.js"></script>
</body>
</html>
