<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$activePage = $activePage ?? 'home';
$pageTitle = isset($pageTitle) ? ($pageTitle . ' - ' . SITE_NAME) : (SITE_NAME . ' - Interactive Multimedia Website');
$cartSummary = get_cart_summary();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light dark">
  <title><?= h($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('assets/css/pages.css')) ?>">
</head>
<body>
  <div id="nav-progress-bar" class="nav-progress-bar" aria-hidden="true"></div>
  <a href="#main-content" class="skip-link">Skip to main content</a>

  <header class="site-header" data-media="PHP Shared Header - sticky multi-page navigation with instant prefetch and live session cart">
    <a href="index.php" class="brand-title" aria-label="Go to Home page"><?= h(SITE_NAME) ?></a>
    <nav class="nav-links" aria-label="Primary">
      <a href="index.php" data-nav-page="home" class="btn-link nav-btn<?= $activePage === 'home' ? ' active' : '' ?>"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
      <a href="kitchen.php" data-nav-page="kitchen" class="btn-link nav-btn<?= $activePage === 'kitchen' ? ' active' : '' ?>"<?= $activePage === 'kitchen' ? ' aria-current="page"' : '' ?>>Rice Kitchen</a>
      <a href="shop.php" data-nav-page="shop" class="btn-link nav-btn<?= ($activePage === 'shop' || $activePage === 'product') ? ' active' : '' ?>"<?= ($activePage === 'shop' || $activePage === 'product') ? ' aria-current="page"' : '' ?>>Shop</a>
      <a href="admin.php" data-nav-page="admin" class="btn-link nav-btn<?= $activePage === 'admin' ? ' active' : '' ?>"<?= $activePage === 'admin' ? ' aria-current="page"' : '' ?>>Admin</a>
      <button type="button" class="btn-primary" id="cart-nav-btn" onclick="playClick(); toggleCartDrawer(true)" aria-label="Open shopping cart" aria-controls="cart-drawer" aria-expanded="false">
        Cart (<span id="nav-cart-count" class="tabular-nums"><?= (int) $cartSummary['count'] ?></span>)
      </button>
    </nav>
  </header>

  <div id="site-toast" class="toast-banner" role="status" aria-live="polite"></div>

  <main id="main-content" class="page-main" tabindex="-1">
