<?php require_once 'includes/header.php'; ?>

<?php
$isAdmin = isset($_SESSION['userId']) && $_SESSION['userId'] == 1;
$menuItems = array(
    array('label' => 'POS', 'description' => 'Point of sale checkout terminal', 'href' => 'pos.php', 'icon' => 'fa-cash-register', 'admin' => false),
    array('label' => 'Dashboard', 'description' => 'Store overview and quick access', 'href' => 'dashboard.php', 'icon' => 'fa-dashboard', 'admin' => false),
    array('label' => 'Brand', 'description' => 'Manage product brands', 'href' => 'brand.php', 'icon' => 'fa-tags', 'admin' => true),
    array('label' => 'Category', 'description' => 'Organize your products', 'href' => 'categories.php', 'icon' => 'fa-th-large', 'admin' => true),
    array('label' => 'Supplier', 'description' => 'Manage supplier details', 'href' => 'supplier.php', 'icon' => 'fa-truck', 'admin' => true),
    array('label' => 'Product', 'description' => 'View and manage inventory', 'href' => 'product.php', 'icon' => 'fa-cube', 'admin' => true),
    array('label' => 'Add Purchase', 'description' => 'Record an inventory purchase', 'href' => 'purchase.php?o=add', 'icon' => 'fa-cart-plus', 'admin' => true),
    array('label' => 'Manage Purchase', 'description' => 'Review purchase records', 'href' => 'purchase.php?o=manord', 'icon' => 'fa-list-alt', 'admin' => true),
    array('label' => 'Add Order', 'description' => 'Create a customer order', 'href' => 'orders.php?o=add', 'icon' => 'fa-plus-square', 'admin' => false),
    array('label' => 'Manage Orders', 'description' => 'View and manage orders', 'href' => 'orders.php?o=manord', 'icon' => 'fa-shopping-cart', 'admin' => false),
    array('label' => 'Report', 'description' => 'Review sales and activity', 'href' => 'report.php', 'icon' => 'fa-bar-chart', 'admin' => true),
    array('label' => 'Import Brand', 'description' => 'Import brand information', 'href' => 'importbrand.php', 'icon' => 'fa-upload', 'admin' => true),
    array('label' => 'Setting', 'description' => 'Configure your store', 'href' => 'setting.php', 'icon' => 'fa-cog', 'admin' => true),
    array('label' => 'Add User', 'description' => 'Manage system users', 'href' => 'user.php', 'icon' => 'fa-users', 'admin' => true),
    array('label' => 'Logout', 'description' => 'Sign out of your account', 'href' => 'logout.php', 'icon' => 'fa-sign-out', 'admin' => false)
);
?>

<style>
    body { background: #f4f7fc; font-family: 'Segoe UI', sans-serif; }
    .home-page { padding: 30px 15px 45px; }
    .home-heading { margin: 0 0 8px; color: #24324a; font-size: 30px; font-weight: 700; }
    .home-subheading { margin: 0 0 28px; color: #718096; font-size: 15px; }
    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(175px, 1fr)); gap: 20px; }
    .menu-tile {
        position: relative;
        display: flex;
        min-height: 190px;
        aspect-ratio: 1 / 1;
        flex-direction: column;
        align-items: flex-start;
        justify-content: space-between;
        padding: 22px;
        overflow: hidden;
        color: #25334a;
        text-decoration: none !important;
        background: #fff;
        border: 1px solid #e8edf5;
        border-radius: 16px;
        box-shadow: 0 5px 18px rgba(31, 45, 61, .06);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .menu-tile:hover, .menu-tile:focus {
        color: #25334a;
        border-color: #c9d8f4;
        box-shadow: 0 12px 26px rgba(31, 45, 61, .12);
        transform: translateY(-4px);
        outline: none;
    }
    .menu-tile:focus-visible { outline: 3px solid #7ba7f7; outline-offset: 3px; }
    .menu-icon {
        display: flex;
        width: 58px;
        height: 58px;
        align-items: center;
        justify-content: center;
        color: #fff;
        background: linear-gradient(135deg, #5678e8, #7357c8);
        border-radius: 15px;
        font-size: 25px;
    }
    .menu-tile:nth-child(4n + 2) .menu-icon { background: linear-gradient(135deg, #13a89e, #34c7a5); }
    .menu-tile:nth-child(4n + 3) .menu-icon { background: linear-gradient(135deg, #f29b38, #f16f57); }
    .menu-tile:nth-child(4n + 4) .menu-icon { background: linear-gradient(135deg, #4776c5, #44a6d9); }
    .menu-tile-copy { display: block; }
    .menu-tile-title { display: block; margin-bottom: 5px; font-size: 17px; font-weight: 700; }
    .menu-tile-description { display: block; color: #7b8798; font-size: 12px; line-height: 1.45; }
    .menu-arrow { position: absolute; right: 20px; bottom: 23px; color: #a7b2c2; font-size: 14px; }
    @media (max-width: 480px) {
        .home-page { padding: 22px 10px 35px; }
        .home-heading { font-size: 25px; }
        .menu-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .menu-tile { min-height: 155px; padding: 16px; border-radius: 13px; }
        .menu-icon { width: 48px; height: 48px; border-radius: 13px; font-size: 21px; }
        .menu-tile-title { font-size: 15px; }
        .menu-tile-description { font-size: 11px; }
        .menu-arrow { right: 14px; bottom: 17px; }
    }
</style>

<main class="container home-page">
    <h1 class="home-heading">Welcome to your store</h1>
    <p class="home-subheading">Choose a section to get started.</p>

    <nav class="menu-grid" aria-label="Main menu">
        <?php foreach ($menuItems as $item) {
            if ($item['admin'] && !$isAdmin) {
                continue;
            }
        ?>
        <a class="menu-tile" href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>">
            <span class="menu-icon" aria-hidden="true"><i class="fa <?php echo htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
            <span class="menu-tile-copy">
                <span class="menu-tile-title"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="menu-tile-description"><?php echo htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></span>
            </span>
            <i class="fa fa-angle-right menu-arrow" aria-hidden="true"></i>
        </a>
        <?php } ?>
    </nav>
</main>

<?php require_once 'includes/footer.php'; ?>
