<?php
declare(strict_types=1);

$cartSummary = $cartSummary ?? get_cart_summary();
$extraClientData = $extraClientData ?? [];
$storeForBoot = load_store();
$inventoryMap = get_inventory_map($storeForBoot);
$currentCustomer = $currentCustomer ?? get_current_customer($storeForBoot);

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
    'inventory' => $inventoryMap,
    'customer' => $currentCustomer,
], $extraClientData);
?>
    <script id="ricemill-page-data" type="application/json"><?= json_encode($clientBootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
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
      <p class="cart-payment-hint">Cash on Pickup or Cash on Delivery (COD) &middot; No online payment required</p>
      <button type="button" class="btn-primary btn-pill btn-full" id="place-order-btn" onclick="openCheckoutModal()" <?= $cartSummary['count'] === 0 ? 'disabled' : '' ?>>Proceed to Checkout</button>
    </div>
  </aside>

  <!-- MODAL: CHECKOUT & TRANSACTION (Flowchart Fig. 1: Auth Gate -> Stock Check -> COD / Pickup Order) -->
  <dialog class="modal-dialog checkout-dialog" id="checkout-modal" closedby="any" aria-labelledby="checkout-modal-title">
    <div class="modal-card checkout-modal-card">
      <div class="modal-header">
        <div>
          <h2 id="checkout-modal-title" class="section-heading-md">Checkout &amp; Order Details</h2>
          <p class="text-muted text-xs" id="checkout-step-subtitle">Pay in cash upon mill pickup or Bulacan delivery.</p>
        </div>
        <button type="button" id="checkout-modal-close-btn" onclick="playClick(); closeCheckoutModal()" aria-label="Close checkout dialog">Close</button>
      </div>

      <!-- STEP 1: SIGN IN OR REGISTER GATE (When not logged in) -->
      <div id="checkout-auth-step" hidden>
        <div class="checkout-auth-intro">
          <p class="text-sm">Sign in or create a free customer account to save your delivery details and track every sack order.</p>
        </div>

        <div class="segmented-toggle auth-mode-toggle" id="checkout-auth-tabs" role="tablist" aria-label="Customer sign in or registration">
          <button type="button" role="tab" id="checkout-tab-login" class="segmented-btn btn-active" aria-selected="true" onclick="playClick(); setCheckoutAuthMode('login')">Sign In</button>
          <button type="button" role="tab" id="checkout-tab-register" class="segmented-btn" aria-selected="false" onclick="playClick(); setCheckoutAuthMode('register')">Register</button>
        </div>

        <div id="checkout-auth-alert" class="form-alert form-alert-error" role="alert" hidden></div>

        <form id="checkout-login-form" class="mill-form" novalidate onsubmit="submitCustomerLogin(event, 'checkout')">
          <div class="form-field">
            <label for="co-login-email">Email address <span class="req-mark" aria-hidden="true">*</span></label>
            <input type="email" id="co-login-email" name="email" autocomplete="username" spellcheck="false" enterkeyhint="next" required data-error="co-login-email-err">
            <div id="co-login-email-err" class="field-error-msg">Enter a valid email address (e.g., juan@example.com).</div>
          </div>
          <div class="form-field">
            <label for="co-login-password">Password <span class="req-mark" aria-hidden="true">*</span></label>
            <div class="password-input-wrap">
              <input type="password" id="co-login-password" name="password" autocomplete="current-password" minlength="6" enterkeyhint="done" required data-error="co-login-pass-err">
              <button type="button" class="password-toggle-btn" aria-pressed="false" aria-label="Show password" onclick="togglePasswordMask('co-login-password', this)">Show</button>
            </div>
            <div id="co-login-pass-err" class="field-error-msg">Enter your password (at least 6 characters).</div>
          </div>
          <div class="auth-form-actions">
            <button type="submit" class="btn-primary btn-pill btn-full" id="co-login-submit">Sign In &amp; Continue</button>
            <button type="button" class="auth-demo-btn" onclick="playClick(); fillDemoCredentials('co-login')">Fill Demo Account (juan@example.com)</button>
          </div>
        </form>

        <form id="checkout-register-form" class="mill-form" novalidate hidden onsubmit="submitCustomerRegister(event, 'checkout')">
          <div class="form-field">
            <label for="co-reg-name">Full name <span class="req-mark" aria-hidden="true">*</span></label>
            <input type="text" id="co-reg-name" name="name" autocomplete="name" enterkeyhint="next" minlength="2" maxlength="100" required data-error="co-reg-name-err">
            <div id="co-reg-name-err" class="field-error-msg">Enter your full name (at least 2 characters).</div>
          </div>
          <div class="form-row-2">
            <div class="form-field">
              <label for="co-reg-email">Email address <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="email" id="co-reg-email" name="email" autocomplete="username" spellcheck="false" enterkeyhint="next" required data-error="co-reg-email-err">
              <div id="co-reg-email-err" class="field-error-msg">Enter a valid email address.</div>
            </div>
            <div class="form-field">
              <label for="co-reg-phone">Mobile number <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="tel" id="co-reg-phone" name="phone" autocomplete="tel" inputmode="tel" enterkeyhint="next" minlength="7" maxlength="32" placeholder="0917 000 0000" required data-error="co-reg-phone-err">
              <div id="co-reg-phone-err" class="field-error-msg">Enter a valid Philippine mobile or phone number.</div>
            </div>
          </div>
          <div class="form-field">
            <label for="co-reg-password">Create password <span class="req-mark" aria-hidden="true">*</span></label>
            <span class="field-hint" id="co-reg-pass-hint">At least 6 characters.</span>
            <div class="password-input-wrap">
              <input type="password" id="co-reg-password" name="password" autocomplete="new-password" minlength="6" enterkeyhint="done" required aria-describedby="co-reg-pass-hint" data-error="co-reg-pass-err">
              <button type="button" class="password-toggle-btn" aria-pressed="false" aria-label="Show password" onclick="togglePasswordMask('co-reg-password', this)">Show</button>
            </div>
            <div id="co-reg-pass-err" class="field-error-msg">Password must be at least 6 characters.</div>
          </div>
          <button type="submit" class="btn-primary btn-pill btn-full" id="co-reg-submit">Create Account &amp; Continue</button>
        </form>

        <div class="checkout-guest-divider">
          <button type="button" class="text-action-btn" onclick="playClick(); continueCheckoutAsGuest()">Continue as guest without signing in &rarr;</button>
        </div>
      </div>

      <!-- STEP 2: ORDER & TRANSACTION DETAILS -->
      <div id="checkout-order-step" hidden>
        <div id="checkout-signed-banner" class="checkout-signed-banner" hidden>
          <span id="checkout-signed-label">Signed in as Customer</span>
          <button type="button" class="text-action-btn" onclick="playClick(); logoutCustomer('checkout')">Switch account</button>
        </div>

        <div id="checkout-stock-alert" class="form-alert form-alert-error" role="alert" hidden></div>

        <div class="checkout-summary-box" id="checkout-summary-box"></div>

        <form id="checkout-transaction-form" class="mill-form" novalidate onsubmit="submitCheckoutOrder(event)">
          <div class="form-row-2">
            <div class="form-field">
              <label for="co-customer-name">Full name <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="text" id="co-customer-name" name="customerName" autocomplete="name" enterkeyhint="next" minlength="2" maxlength="100" required data-error="co-name-err">
              <div id="co-name-err" class="field-error-msg">Enter the recipient's full name.</div>
            </div>
            <div class="form-field">
              <label for="co-customer-phone">Contact number <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="tel" id="co-customer-phone" name="customerPhone" autocomplete="tel" inputmode="tel" enterkeyhint="next" minlength="7" maxlength="32" placeholder="0917 000 0000" required data-error="co-phone-err">
              <div id="co-phone-err" class="field-error-msg">Enter a valid contact number for mill confirmation.</div>
            </div>
          </div>

          <fieldset class="fulfillment-fieldset">
            <legend class="control-label">Fulfillment &amp; Payment Method</legend>
            <div class="fulfillment-radio-grid">
              <label class="fulfillment-option-card" for="co-fulfill-pickup">
                <input type="radio" id="co-fulfill-pickup" name="fulfillmentMethod" value="Cash on Pickup" checked onchange="syncCheckoutFulfillmentUI()">
                <span class="fulfillment-option-body">
                  <strong>Cash on Pickup</strong>
                  <span>Pick up &amp; pay at Jhosz Rice Mill, San Juan, Balagtas, Bulacan</span>
                </span>
              </label>
              <label class="fulfillment-option-card" for="co-fulfill-cod">
                <input type="radio" id="co-fulfill-cod" name="fulfillmentMethod" value="Cash on Delivery" onchange="syncCheckoutFulfillmentUI()">
                <span class="fulfillment-option-body">
                  <strong>Cash on Delivery (COD)</strong>
                  <span>Pay in cash when sacks arrive at your doorstep</span>
                </span>
              </label>
            </div>
          </fieldset>

          <div class="form-field" id="co-address-field" hidden>
            <label for="co-delivery-address">Delivery address <span class="req-mark" aria-hidden="true">*</span></label>
            <span class="field-hint" id="co-address-hint">House/Lot, Street, Barangay, Municipality/City (Bulacan area)</span>
            <textarea id="co-delivery-address" name="deliveryAddress" rows="2" autocomplete="street-address" maxlength="300" aria-describedby="co-address-hint" data-error="co-addr-err"></textarea>
            <div id="co-addr-err" class="field-error-msg">Enter a complete delivery address for Cash on Delivery.</div>
          </div>

          <div class="form-field">
            <label for="co-order-notes">Order notes (optional)</label>
            <input type="text" id="co-order-notes" name="notes" maxlength="240" enterkeyhint="done" placeholder="Preferred pickup time, landmark, or loading note">
          </div>

          <p class="checkout-delimitation-note">
            <strong>Payment Policy:</strong> Online payment is not required. Settle your total in cash on pickup or upon delivery.
          </p>

          <div class="checkout-submit-row">
            <button type="button" class="btn-pill" onclick="playClick(); closeCheckoutModal(); toggleCartDrawer(true)">Edit Cart</button>
            <button type="submit" class="btn-primary btn-pill" id="co-confirm-order-btn">Confirm Order</button>
          </div>
        </form>
      </div>
    </div>
  </dialog>

  <!-- MODAL: CUSTOMER ACCOUNT & ORDER TRACKER -->
  <dialog class="modal-dialog account-dialog" id="account-modal" closedby="any" aria-labelledby="account-modal-title">
    <div class="modal-card checkout-modal-card">
      <div class="modal-header">
        <div>
          <h2 id="account-modal-title" class="section-heading-md">Customer Account &amp; Order Tracker</h2>
          <p class="text-muted text-xs">Sign in to view past transactions or look up any order reference.</p>
        </div>
        <button type="button" id="account-modal-close-btn" onclick="playClick(); closeAccountModal()" aria-label="Close account dialog">Close</button>
      </div>

      <!-- Quick Order Reference Lookup (Always available) -->
      <search class="order-lookup-bar">
        <form id="account-order-lookup-form" class="order-lookup-form" onsubmit="lookupOrderReference(event, 'account-lookup-input', 'account-lookup-feedback')">
          <label for="account-lookup-input" class="control-label">Track an Order by Reference ID</label>
          <div class="order-lookup-row">
            <input type="search" id="account-lookup-input" name="orderId" placeholder="e.g. ORD-39104" autocorrect="off" autocapitalize="characters" spellcheck="false" enterkeyhint="search" required>
            <button type="submit" class="btn-primary btn-pill">Track Order</button>
          </div>
          <p id="account-lookup-feedback" class="field-error-msg" role="status" aria-live="polite"></p>
        </form>
      </search>

      <!-- Signed-In Customer View -->
      <div id="account-signed-in-view" hidden>
        <div class="account-profile-strip">
          <div>
            <strong id="account-profile-name">Customer Name</strong>
            <p class="text-muted text-xs" id="account-profile-meta">email@example.com</p>
          </div>
          <button type="button" class="btn-pill" onclick="playClick(); logoutCustomer('account')">Sign Out</button>
        </div>

        <h3 class="section-heading-sm">My Recent Transactions</h3>
        <div id="account-orders-list" class="account-orders-list"></div>
      </div>

      <!-- Signed-Out Auth View -->
      <div id="account-signed-out-view" hidden>
        <div class="segmented-toggle auth-mode-toggle" id="account-auth-tabs" role="tablist" aria-label="Account sign in or registration">
          <button type="button" role="tab" id="account-tab-login" class="segmented-btn btn-active" aria-selected="true" onclick="playClick(); setAccountAuthMode('login')">Sign In</button>
          <button type="button" role="tab" id="account-tab-register" class="segmented-btn" aria-selected="false" onclick="playClick(); setAccountAuthMode('register')">Register</button>
        </div>

        <div id="account-auth-alert" class="form-alert form-alert-error" role="alert" hidden></div>

        <form id="account-login-form" class="mill-form" novalidate onsubmit="submitCustomerLogin(event, 'account')">
          <div class="form-field">
            <label for="acc-login-email">Email address <span class="req-mark" aria-hidden="true">*</span></label>
            <input type="email" id="acc-login-email" name="email" autocomplete="username" spellcheck="false" enterkeyhint="next" required data-error="acc-login-email-err">
            <div id="acc-login-email-err" class="field-error-msg">Enter a valid email address.</div>
          </div>
          <div class="form-field">
            <label for="acc-login-password">Password <span class="req-mark" aria-hidden="true">*</span></label>
            <div class="password-input-wrap">
              <input type="password" id="acc-login-password" name="password" autocomplete="current-password" minlength="6" enterkeyhint="done" required data-error="acc-login-pass-err">
              <button type="button" class="password-toggle-btn" aria-pressed="false" aria-label="Show password" onclick="togglePasswordMask('acc-login-password', this)">Show</button>
            </div>
            <div id="acc-login-pass-err" class="field-error-msg">Enter your password.</div>
          </div>
          <div class="auth-form-actions">
            <button type="submit" class="btn-primary btn-pill btn-full">Sign In</button>
            <button type="button" class="auth-demo-btn" onclick="playClick(); fillDemoCredentials('acc-login')">Fill Demo Account (juan@example.com)</button>
          </div>
        </form>

        <form id="account-register-form" class="mill-form" novalidate hidden onsubmit="submitCustomerRegister(event, 'account')">
          <div class="form-field">
            <label for="acc-reg-name">Full name <span class="req-mark" aria-hidden="true">*</span></label>
            <input type="text" id="acc-reg-name" name="name" autocomplete="name" enterkeyhint="next" minlength="2" maxlength="100" required data-error="acc-reg-name-err">
            <div id="acc-reg-name-err" class="field-error-msg">Enter your full name.</div>
          </div>
          <div class="form-row-2">
            <div class="form-field">
              <label for="acc-reg-email">Email address <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="email" id="acc-reg-email" name="email" autocomplete="username" spellcheck="false" enterkeyhint="next" required data-error="acc-reg-email-err">
              <div id="acc-reg-email-err" class="field-error-msg">Enter a valid email address.</div>
            </div>
            <div class="form-field">
              <label for="acc-reg-phone">Mobile number <span class="req-mark" aria-hidden="true">*</span></label>
              <input type="tel" id="acc-reg-phone" name="phone" autocomplete="tel" inputmode="tel" enterkeyhint="next" minlength="7" maxlength="32" placeholder="0917 000 0000" required data-error="acc-reg-phone-err">
              <div id="acc-reg-phone-err" class="field-error-msg">Enter a valid mobile number.</div>
            </div>
          </div>
          <div class="form-field">
            <label for="acc-reg-password">Create password <span class="req-mark" aria-hidden="true">*</span></label>
            <span class="field-hint" id="acc-reg-pass-hint">At least 6 characters.</span>
            <div class="password-input-wrap">
              <input type="password" id="acc-reg-password" name="password" autocomplete="new-password" minlength="6" enterkeyhint="done" required aria-describedby="acc-reg-pass-hint" data-error="acc-reg-pass-err">
              <button type="button" class="password-toggle-btn" aria-pressed="false" aria-label="Show password" onclick="togglePasswordMask('acc-reg-password', this)">Show</button>
            </div>
            <div id="acc-reg-pass-err" class="field-error-msg">Password must be at least 6 characters.</div>
          </div>
          <button type="submit" class="btn-primary btn-pill btn-full">Create Account</button>
        </form>
      </div>
    </div>
  </dialog>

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
          <button
            type="button"
            id="mill-chat-voice-toggle"
            class="chat-icon-btn chat-voice-toggle"
            aria-pressed="false"
            aria-label="Auto-read Butil replies aloud"
            onclick="toggleChatAutoVoice()">
            <svg class="chat-voice-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
              <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
              <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
            </svg>
            <span class="chat-voice-label">Voice</span>
          </button>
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
            <p>Hi! I'm Butil. Ask me which rice fits any dish, cooking tips, videos, or sack prices.</p>
            <div class="chat-msg-tools">
              <button type="button" class="chat-tts-btn" aria-pressed="false" aria-label="Listen to Butil's greeting" onclick="speakStaticGreeting(this)">
                <svg class="chat-tts-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                  <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                </svg>
                <span class="chat-tts-label">Listen</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div id="mill-chat-chips" class="chat-quick-chips" aria-label="Suggested questions">
        <button type="button" class="chat-chip-btn" onclick="askQuickPrompt('Which rice fits for Yang Chow fried rice?')">Yang Chow rice</button>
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
        <a href="confirmation.php" data-nav-page="confirmation" class="footer-nav-link<?= ($activePage ?? '') === 'confirmation' ? ' active' : '' ?>">Track Order</a>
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
