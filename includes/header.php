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
  <title><?= h($pageTitle) ?></title>
  <link rel="stylesheet" href="assets/css/base.css">
  <link rel="stylesheet" href="assets/css/components.css">
  <link rel="stylesheet" href="assets/css/pages.css">
</head>
<body>
  <header class="site-header" data-media="PHP Shared Header - sticky multi-page navigation with live session cart">
    <a href="index.php" class="brand-title" aria-label="Go to Home page"><?= h(SITE_NAME) ?></a>
    <nav class="nav-links" aria-label="Main navigation">
      <a href="index.php" class="btn-link nav-btn<?= $activePage === 'home' ? ' active' : '' ?>">Home</a>
      <a href="kitchen.php" class="btn-link nav-btn<?= $activePage === 'kitchen' ? ' active' : '' ?>">Rice Kitchen</a>
      <a href="shop.php" class="btn-link nav-btn<?= ($activePage === 'shop' || $activePage === 'product') ? ' active' : '' ?>">Shop</a>
      <a href="admin.php" class="btn-link nav-btn<?= $activePage === 'admin' ? ' active' : '' ?>">Admin</a>
      <button type="button" class="btn-primary" id="cart-nav-btn" onclick="playClick(); toggleCartDrawer(true)" aria-label="Open shopping cart">
        Cart (<span id="nav-cart-count"><?= (int) $cartSummary['count'] ?></span>)
      </button>
    </nav>
  </header>

  <div id="site-toast" class="toast-banner" role="status" aria-live="polite"></div>

  <main class="page-main">
