<?php
declare(strict_types=1);

$cartSummary = $cartSummary ?? get_cart_summary();
$extraClientData = $extraClientData ?? [];

$clientBootstrap = array_merge([
    'siteName' => SITE_NAME,
    'page' => $activePage ?? 'home',
    'cupMl' => CUP_ML,
    'mediaFiles' => $MEDIA_FILES,
    'stageClips' => $STAGE_CLIPS,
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

  <!-- SLIDE-OUT CART DRAWER (Desktop side drawer -> Mobile compact floating bottom sheet) -->
  <div class="backdrop" id="cart-backdrop" onclick="toggleCartDrawer(false)"></div>
  <aside class="cart-drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" inert>
    <div class="cart-sheet-top">
      <div class="cart-sheet-handle-wrap" id="cart-sheet-handle" aria-hidden="true">
        <span class="cart-sheet-handle"></span>
      </div>
      <div class="cart-header">
        <h2 id="cart-drawer-title" class="section-heading-sm">Your Sack Cart</h2>
        <button type="button" id="cart-close-btn" onclick="playClick(); toggleCartDrawer(false)" aria-label="Close cart drawer">Close</button>
      </div>
    </div>
    <div class="cart-items-list" id="cart-items-container"></div>
    <div class="cart-footer" id="cart-footer"<?= $cartSummary['count'] === 0 ? ' hidden' : '' ?>>
      <div class="cart-subtotal-row">
        <span>Subtotal</span>
        <span id="cart-subtotal-display"><?= h(format_peso((int) $cartSummary['subtotal'])) ?></span>
      </div>
      <button type="button" class="btn-primary btn-pill btn-full" id="place-order-btn" onclick="placeOrder()" <?= $cartSummary['count'] === 0 ? 'disabled' : '' ?>>Place Order</button>
    </div>
  </aside>

  <!-- MODAL: KITCHEN COOK CLIP (Native <dialog> with light dismiss) -->
  <dialog class="modal-dialog" id="kitchen-clip-modal" closedby="any" aria-labelledby="kitchen-modal-title">
    <div class="modal-card">
      <div class="modal-header">
        <h2 id="kitchen-modal-title" class="section-heading-md">Recipe Walkthrough</h2>
        <button type="button" id="kitchen-modal-close-btn" autofocus onclick="playClick(); closeKitchenClipModal()" aria-label="Close recipe walkthrough">Close</button>
      </div>
      <div id="kitchen-modal-clip-body"></div>
    </div>
  </dialog>

  <!-- SHARED VECTOR SYMBOL: BUTIL (JHOSZ RICE MILL MASCOT) -->
  <svg class="visually-hidden" aria-hidden="true" focusable="false">
    <defs>
      <symbol id="butil-mascot-mark" viewBox="0 0 48 48">
        <circle cx="24" cy="24" r="22.5" fill="#2e5238" stroke="#e2c375" stroke-width="2"/>
        <circle cx="24" cy="26" r="16.5" fill="#3a6747" opacity="0.55"/>
        <!-- Plump pearl-ivory rice grain body -->
        <path d="M24 14.5 C31.5 14.5 35.4 21.5 35.1 29.2 C34.8 36.2 30.4 40.5 24 40.5 C17.6 40.5 13.2 36.2 12.9 29.2 C12.6 21.5 16.5 14.5 24 14.5 Z" fill="#fdf9ee" stroke="#1b3021" stroke-width="1.4"/>
        <path d="M29.4 17.6 C33.1 21.4 33.8 28.4 32.1 34.4 C30.6 38.4 27.6 39.8 24.4 39.8 C28.8 39 32.6 35.5 33.5 29.4 C34.2 24.1 32.5 19.6 29.4 17.6 Z" fill="#ebe0bf" opacity="0.85"/>
        <ellipse cx="18.2" cy="22.2" rx="2.1" ry="3.6" transform="rotate(18 18.2 22.2)" fill="#ffffff" opacity="0.72"/>
        <!-- Woven golden salakot hat + fresh paddy leaf sprig -->
        <path d="M13.6 19.8 Q24 16.4 34.4 19.8" fill="none" stroke="#d9c696" stroke-width="2" opacity="0.7"/>
        <path d="M32.4 15.6 Q37.4 11.2 40 14.2 Q36.6 17.4 32.4 15.6 Z" fill="#74b57c" stroke="#1b3021" stroke-width="0.9"/>
        <path d="M10.4 19.2 Q24 6.2 37.6 19.2 Q24 15.6 10.4 19.2 Z" fill="#eccb76" stroke="#8d681f" stroke-width="1.2" stroke-linejoin="round"/>
        <path d="M24 10.4 L17.6 17.4 M24 10.4 L24 16.8 M24 10.4 L30.4 17.4" stroke="#c5983a" stroke-width="0.9" opacity="0.75"/>
        <circle cx="24" cy="9.4" r="1.7" fill="#c5983a" stroke="#8d681f" stroke-width="0.8"/>
        <path d="M10.2 19.2 Q24 15.6 37.8 19.2" fill="none" stroke="#b9892a" stroke-width="1.8" stroke-linecap="round"/>
        <!-- Expressive cheerful mascot face -->
        <circle cx="19.6" cy="26.2" r="2.2" fill="#1a2c1f"/>
        <circle cx="20.3" cy="25.4" r="0.8" fill="#ffffff"/>
        <circle cx="28.4" cy="26.2" r="2.2" fill="#1a2c1f"/>
        <circle cx="29.1" cy="25.4" r="0.8" fill="#ffffff"/>
        <ellipse cx="16.2" cy="29.4" rx="2.1" ry="1.25" fill="#e8a482" opacity="0.72"/>
        <ellipse cx="31.8" cy="29.4" rx="2.1" ry="1.25" fill="#e8a482" opacity="0.72"/>
        <path d="M21 29.8 Q24 33 27 29.8" fill="none" stroke="#1a2c1f" stroke-width="1.65" stroke-linecap="round"/>
      </symbol>
      <!-- Jhosz Rice Mill Empty-State Woven Rice Sack & Palay Logo Mark -->
      <symbol id="mill-empty-sack-mark" viewBox="0 0 64 64">
        <path d="M23 13 L20 20 H44 L41 13 C38 15 26 15 23 13 Z" fill="#F4ECDA" stroke="#1F4E3D" stroke-width="2.2" stroke-linejoin="round"/>
        <path d="M20 20 C14 27 12 37 14 47 C15 51.5 18.5 54 24 54 H40 C45.5 54 49 51.5 50 47 C52 37 50 27 44 20 Z" fill="#FAF8F5" stroke="#1F4E3D" stroke-width="2.2" stroke-linejoin="round"/>
        <path d="M19 21 H45" stroke="#C89B3C" stroke-width="3" stroke-linecap="round"/>
        <path d="M32 29 C35.2 31.6 36.2 35.8 35.2 39.8 C34.3 43.2 32 45 32 45 C32 45 29.7 43.2 28.8 39.8 C27.8 35.8 28.8 31.6 32 29 Z" fill="#EBF2EE" stroke="#1F4E3D" stroke-width="2" stroke-linejoin="round"/>
        <path d="M32 32 V42" stroke="#C89B3C" stroke-width="1.8" stroke-linecap="round"/>
        <path d="M46 15 C50 13 53.5 15 53 18.5 C49.5 19.5 46.5 17.8 46 15 Z" fill="#C89B3C" stroke="#1F4E3D" stroke-width="1.6" stroke-linejoin="round"/>
      </symbol>
    </defs>
  </svg>

  <!-- BUTIL — JHOSZ RICE MILL MASCOT CHATBOT -->
  <div id="mill-chat-shell" class="chat-shell" data-open="false">
    <button
      type="button"
      id="mill-chat-launcher"
      class="chat-launcher-btn"
      aria-label="Ask Butil"
      aria-expanded="false"
      aria-controls="mill-chat-panel"
      onclick="toggleChatWidget(true)">
      <span class="chat-emblem chat-emblem-sm" aria-hidden="true">
        <svg viewBox="0 0 48 48" width="28" height="28">
          <use href="#butil-mascot-mark"/>
        </svg>
      </span>
      <span class="chat-launcher-text">Ask Butil</span>
    </button>

    <section
      id="mill-chat-panel"
      class="chat-panel"
      role="dialog"
      aria-modal="false"
      aria-labelledby="mill-chat-title"
      inert>
      <header class="chat-header">
        <div class="chat-persona-id">
          <span class="chat-emblem" aria-hidden="true">
            <svg viewBox="0 0 48 48" width="38" height="38">
              <use href="#butil-mascot-mark"/>
            </svg>
          </span>
          <div>
            <h2 id="mill-chat-title" class="chat-header-title">Butil</h2>
          </div>
        </div>
        <div class="chat-header-actions">
          <button type="button" class="chat-icon-btn" onclick="resetChatConversation()" aria-label="Clear conversation">Clear</button>
          <button type="button" class="chat-icon-btn" onclick="toggleChatWidget(false)" aria-label="Close Butil chat">Close</button>
        </div>
      </header>

      <div id="mill-chat-messages" class="chat-messages" aria-live="polite">
        <div class="chat-msg-row chat-msg-bot">
          <span class="chat-bot-avatar" aria-hidden="true">
            <svg viewBox="0 0 48 48" width="24" height="24">
              <use href="#butil-mascot-mark"/>
            </svg>
          </span>
          <div class="chat-bubble chat-bubble-bot">
            <p>Hi! I'm Butil. Ask me about rice prices, water ratios, or dish ideas.</p>
          </div>
        </div>
      </div>

      <div id="mill-chat-chips" class="chat-quick-chips" aria-label="Suggested questions">
        <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('What dishes can I cook with Sinandomeng besides sinangag?')">Sinandomeng dishes</button>
        <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('What are your 25 kg and 50 kg sack prices?')">25 kg &amp; 50 kg prices</button>
        <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('Water ratio for 3 cups of Jasmine Denorado')">Ratio for 3 cups</button>
      </div>

      <form id="mill-chat-form" class="chat-input-form" onsubmit="handleChatSubmit(event)">
        <label for="mill-chat-input" class="visually-hidden">Ask Butil a question about Jhosz Rice Mill</label>
        <textarea
          id="mill-chat-input"
          class="chat-input"
          rows="1"
          maxlength="500"
          placeholder="Ask Butil about rice, recipes, or 25/50 kg sacks..."
          required></textarea>
        <button type="submit" id="mill-chat-send" class="btn-primary chat-send-btn">Send</button>
      </form>
    </section>
  </div>

  <footer class="site-footer">
    <div class="site-footer-inner">
      <div class="footer-brand-block">
        <span class="footer-brand-name"><?= h(SITE_NAME) ?></span>
        <span class="footer-brand-meta">San Juan, Balagtas, Bulacan &middot; Freshly milled 25 kg &amp; 50 kg sacks</span>
      </div>
      <nav class="footer-nav" aria-label="Footer">
        <a href="index.php" data-nav-page="home" class="footer-nav-link<?= ($activePage ?? '') === 'home' ? ' active' : '' ?>">Home</a>
        <a href="shop.php" data-nav-page="shop" class="footer-nav-link<?= in_array($activePage ?? '', ['shop', 'product'], true) ? ' active' : '' ?>">Shop</a>
        <a href="kitchen.php" data-nav-page="kitchen" class="footer-nav-link<?= ($activePage ?? '') === 'kitchen' ? ' active' : '' ?>">Rice Kitchen</a>
        <span class="footer-nav-divider" aria-hidden="true"></span>
        <a href="admin.php" data-nav-page="admin" class="footer-admin-link<?= ($activePage ?? '') === 'admin' ? ' active' : '' ?>">Admin Portal</a>
      </nav>
    </div>
  </footer>

  <script src="<?= h(asset_url('assets/js/audio.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/visuals.js')) ?>"></script>
  <script type="module" src="<?= h(asset_url('assets/js/pot3d.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/components.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/home.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/kitchen.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/shop.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/product.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/confirmation.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/admin.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/router.js')) ?>"></script>
  <script src="<?= h(asset_url('assets/js/chat.js')) ?>"></script>
</body>
</html>
