<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$activePage = $activePage ?? 'home';
$pageTitle = isset($pageTitle) ? ($pageTitle . ' - ' . SITE_NAME) : (SITE_NAME . ' - Interactive Multimedia Website');
$cartSummary = get_cart_summary();
$currentCustomer = get_current_customer();
$customerFirstName = '';
if ($currentCustomer !== null && !empty($currentCustomer['name'])) {
    $parts = preg_split('/\s+/', trim((string) $currentCustomer['name']));
    $customerFirstName = (string) ($parts[0] ?? 'Account');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title><?= h($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/pages.css')) ?>">
</head>
<body data-page="<?= h($activePage) ?>">
  <div id="nav-progress-bar" class="nav-progress-bar" aria-hidden="true"></div>
  <a href="#main-content" class="skip-link">Skip to main content</a>

  <header class="site-header" data-media="PHP Shared Header - sticky multi-page navigation with instant prefetch and live session cart">
    <div class="site-header-inner">
      <div class="site-header-brand-row">
        <a href="index.php" class="brand-title" aria-label="Go to Home page"><?= h(SITE_NAME) ?></a>
        <button
          type="button"
          class="nav-account-pill nav-account-mobile"
          id="account-nav-btn-mobile"
          onclick="playClick(); openAccountModal()"
          aria-label="<?= $currentCustomer ? ('Open account for ' . h($currentCustomer['name'])) : 'Sign in or track order' ?>">
          <span class="nav-account-dot<?= $currentCustomer ? ' is-signed-in' : '' ?>" aria-hidden="true"></span>
          <span class="nav-account-label"><?= $currentCustomer ? h($customerFirstName) : 'Account' ?></span>
        </button>
      </div>
      <nav class="nav-links" aria-label="Primary">
        <a href="index.php" data-nav-page="home" class="btn-link nav-btn<?= $activePage === 'home' ? ' active' : '' ?>"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="shop.php" data-nav-page="shop" class="btn-link nav-btn<?= ($activePage === 'shop' || $activePage === 'product') ? ' active' : '' ?>"<?= ($activePage === 'shop' || $activePage === 'product') ? ' aria-current="page"' : '' ?>>Shop</a>
        <a href="kitchen.php" data-nav-page="kitchen" class="btn-link nav-btn<?= $activePage === 'kitchen' ? ' active' : '' ?>"<?= $activePage === 'kitchen' ? ' aria-current="page"' : '' ?>>Rice Kitchen</a>
        <button
          type="button"
          class="nav-account-pill nav-account-desktop"
          id="account-nav-btn"
          onclick="playClick(); openAccountModal()"
          aria-label="<?= $currentCustomer ? ('Open account for ' . h($currentCustomer['name'])) : 'Sign in or track order' ?>">
          <span class="nav-account-dot<?= $currentCustomer ? ' is-signed-in' : '' ?>" aria-hidden="true"></span>
          <span class="nav-account-label"><?= $currentCustomer ? h($customerFirstName) : 'Sign In' ?></span>
        </button>
        <button type="button" class="btn-primary nav-cart-pill" id="cart-nav-btn" onclick="playClick(); toggleCartDrawer(true)" aria-label="Open shopping cart" aria-controls="cart-drawer" aria-expanded="false">
          <span>Cart (<span id="nav-cart-count" class="tabular-nums"><?= (int) $cartSummary['count'] ?></span>)</span>
        </button>
      </nav>
    </div>
  </header>

  <div id="site-toast" class="toast-banner" role="status" aria-live="polite"></div>

  <main id="main-content" class="page-main" tabindex="-1">
