<?php
// Which page are we on right now? Used to highlight the menu.
$path    = trim(uri_string(), '/');
$isAdmin = session()->get('UserType') === 'Admin';

// ===== THE MENU =====
// This is the only place you need to edit to add, rename or re-order a menu item.
// Items with the same 'group' are shown together; a new group starts a new section of the rail.
// 'tabs' folds related pages into one entry: they are shown as tabs at the top of those pages,
// and the entry stays lit on all of them (and on their detail pages).
$menu = [
    ['url' => 'dashboard',   'icon' => 'grid',              'label' => 'Dashboard',   'group' => '',           'adminOnly' => false],
    ['url' => 'requests',    'icon' => 'file-earmark-text', 'label' => 'Requests',    'group' => 'Daily work', 'adminOnly' => false,
     'tabs' => ['requests' => 'Requests', 'requests/items' => 'Requested items']],
    ['url' => 'withdrawals', 'icon' => 'box-arrow-right',   'label' => 'Withdrawals', 'group' => 'Daily work', 'adminOnly' => false,
     'tabs' => ['withdrawals' => 'Release slips', 'withdrawals/items' => 'Withdrawn items']],
    ['url' => 'orders',      'icon' => 'receipt',           'label' => 'Orders',      'group' => 'Purchasing', 'adminOnly' => true],
    ['url' => 'delivery-receipts', 'icon' => 'file-earmark-check', 'label' => 'Delivery receipts', 'group' => 'Purchasing', 'adminOnly' => true],
    ['url' => 'acceptance',  'icon' => 'box-arrow-in-down', 'label' => 'Acceptance',  'group' => 'Purchasing', 'adminOnly' => true,
     'tabs' => ['acceptance' => 'Acceptance', 'acceptance/items' => 'Delivered items']],
    ['url' => 'items',       'icon' => 'box-seam',          'label' => 'Items',       'group' => 'Setup',      'adminOnly' => true],
    ['url' => 'users',       'icon' => 'people',            'label' => 'Users',       'group' => 'Setup',      'adminOnly' => true],
];

// The menu entry for this page: the one owning the longest url the address starts with,
// so requests/view/3 lights up Requests and delivery-receipts/view/2 lights up Deliveries.
// $areaTabs = the tab bar to show, only on the exact pages that are tabs (not on detail pages).
$current  = '';
$best     = -1;
$areaTabs = null;
foreach ($menu as $m) {
    if ($m['adminOnly'] && ! $isAdmin) {
        continue;
    }
    foreach (array_merge([$m['url']], array_keys($m['tabs'] ?? [])) as $u) {
        if (($path === $u || str_starts_with($path, $u . '/')) && strlen($u) > $best) {
            $current = $m['url'];
            $best    = strlen($u);
        }
    }
    if (isset($m['tabs'][$path])) {
        $areaTabs = ['label' => $m['label'], 'tabs' => $m['tabs']];
    }
}

// ===== THE LITTLE NUMBERS ON THE MENU =====
// How much work is waiting for the Admin. Staff get no numbers,
// because these count everybody's records.
$badges = [];
if ($isAdmin) {
    $db = db_connect();

    $badges = [
        // Requests that still have no purchase order
        'requests' => $db->table('RequestTB r')
            ->join('OrderTB o', 'o.RequestID = r.RequestID', 'left')
            ->where('o.OrderID', null)
            ->countAllResults(),
        // Purchase orders whose delivery has not arrived
        'orders' => $db->table('OrderTB')->whereIn('OrderStatus', ['Pending', 'Partial'])->countAllResults(),
        // Deliveries accepted but not yet reviewed (their items are not in stock yet)
        'acceptance' => $db->table('AcceptanceTB')->where('ReviewStatus', 'Pending')->countAllResults(),
        // Items that are running low
        'items' => $db->table('StockItemTB')->where('InStockroom', 1)->where('Qty <= ReorderLevel')->countAllResults(),
    ];
}
// What each number means, read out with it and shown under the label: "Requests, 2 without a PO"
$badgeText = [
    'requests'   => 'without a PO',
    'orders'     => 'not fully received',
    'acceptance' => 'to review',
    'items'      => 'running low',
];

// Initials for the round badge at the bottom of the menu, e.g. "Juan Dela Cruz" -> "JD"
$fullname = (string) session()->get('Fullname');
$initials = '';
foreach (array_slice(preg_split('/\s+/', trim($fullname)), 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}

$lastGroup = '';

// Phones show a bottom tab bar: the first 4 entries this user can open, then "More" for the rest.
$visible  = array_values(array_filter($menu, static fn ($m) => ! $m['adminOnly'] || $isAdmin));
$tabCount = 4;
$overflow = array_slice($visible, $tabCount);
$moreDot  = array_sum(array_map(static fn ($m) => $badges[$m['url']] ?? 0, $overflow));
$moreLit  = in_array($current, array_column($overflow, 'url'), true);
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Stockroom - Inventory System</title>

    <!-- The theme's stylesheets and the saved menu size: one shared place -->
    <?= view('partials/theme_head') ?>
</head>
<body>

<div class="shell">
    <!-- ===== THE MENU ON THE LEFT ===== -->
    <nav class="rail" id="rail" aria-label="Main menu">
        <div class="rail-top">
            <!-- The logo: back to the Dashboard (the menu size handle is .rail-toggle, right after the menu) -->
            <a class="mark" href="<?= base_url('dashboard') ?>" aria-label="Stockroom, go to the Dashboard">
                <i class="bi bi-boxes" aria-hidden="true"></i>
            </a>
            <span class="brand-name">Stockroom<small class="brand-sub">Production Inventory System</small></span>
        </div>

        <?php foreach ($visible as $i => $item): ?>

            <!-- A new group: a line when the menu is small, its name when the menu is wide -->
            <?php if ($item['group'] !== $lastGroup): ?>
                <?php $lastGroup = $item['group']; ?>
                <span class="sep" aria-hidden="true"></span>
                <span class="rail-group"><?= esc($item['group']) ?></span>
            <?php endif; ?>

            <?php $count = $badges[$item['url']] ?? 0; ?>
            <a href="<?= base_url($item['url']) ?>"<?= $i >= $tabCount ? ' data-more' : '' ?>
               <?= $current === $item['url'] ? 'aria-current="page"' : '' ?>
               aria-label="<?= esc($item['label']) ?><?= $count ? ', ' . $count . ' ' . ($badgeText[$item['url']] ?? 'waiting') : '' ?>">
                <i class="bi bi-<?= $item['icon'] ?>" aria-hidden="true"></i>
                <?php if ($count): ?><span class="dot" aria-hidden="true"><?= $count > 99 ? '99+' : $count ?></span><?php endif; ?>
                <span class="tip"><?= esc($item['label']) ?></span>
            </a>
        <?php endforeach; ?>

        <!-- Phones only: the 5th tab, which opens the sheet with the other pages and Log out -->
        <button type="button" class="rail-more" aria-haspopup="dialog" aria-controls="more-sheet"<?= $moreLit ? ' data-lit' : '' ?>
                aria-label="More<?= $moreDot ? ', ' . $moreDot . ' waiting' : '' ?>">
            <i class="bi bi-list" aria-hidden="true"></i>
            <?php if ($moreDot): ?><span class="dot dot-plain" aria-hidden="true"></span><?php endif; ?>
            <span class="tip">More</span>
        </button>

        <!-- The way out, and who is logged in -->
        <div class="bottom">
            <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?><button type="submit" class="rail-btn" aria-label="Log out"><i class="bi bi-box-arrow-left" aria-hidden="true"></i><span class="tip">Log out</span></button></form>
            <div class="user">
                <span class="av" data-tip="<?= esc($fullname . ' · ' . session()->get('UserType'), 'attr') ?>" aria-hidden="true"><?= esc($initials) ?></span>
                <span class="who"><?= esc($fullname) ?><small><?= esc(session()->get('UserType')) ?></small></span>
            </div>
        </div>
    </nav>

    <!-- Minimize / maximize the menu: a small handle on the menu's edge, shown when the pointer is over the menu
         (or on keyboard focus). Shortcut: [ . Outside the <nav> because the menu scrolls and would cut it off. -->
    <button class="rail-toggle collapse-btn" type="button" aria-controls="rail" aria-expanded="false" aria-label="Expand menu">
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
    </button>

    <!-- Phones only: a slim bar at the top with the logo (the menu itself is the tab bar at the bottom) -->
    <header class="appbar">
        <a class="mark" href="<?= base_url('dashboard') ?>" aria-label="Stockroom, go to the Dashboard"><i class="bi bi-boxes" aria-hidden="true"></i></a>
        <span class="appbar-name">Stockroom</span>
    </header>

    <!-- ===== THE PAGE ITSELF ===== -->
    <main class="page">
        <!-- Something went wrong: stays on the page until fixed -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="notice notice-danger" role="alert">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($areaTabs): ?>
            <!-- The pages of this menu entry, as tabs -->
            <nav class="subnav" aria-label="<?= esc($areaTabs['label']) ?> pages">
                <?php foreach ($areaTabs['tabs'] as $u => $label): ?>
                    <a href="<?= base_url($u) ?>" <?= $path === $u ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>
</div>

<!-- Phones only: "More" opens this sheet from the bottom. A native <dialog>, so focus stays inside and Escape closes it. -->
<dialog class="sheet" id="more-sheet" aria-labelledby="more-title">
    <div class="sheet-grab" aria-hidden="true"></div>
    <h2 id="more-title" class="sheet-title">More</h2>
    <nav class="sheet-links" aria-label="More pages">
        <?php foreach ($overflow as $item): ?>
            <?php $count = $badges[$item['url']] ?? 0; ?>
            <a href="<?= base_url($item['url']) ?>" <?= $current === $item['url'] ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-<?= $item['icon'] ?>" aria-hidden="true"></i>
                <span><?= esc($item['label']) ?></span>
                <?php if ($count): ?><span class="pill pill-warn"><?= $count ?> <?= esc($badgeText[$item['url']] ?? 'waiting') ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sheet-user">
        <span class="av" aria-hidden="true"><?= esc($initials) ?></span>
        <span class="who"><?= esc($fullname) ?><small><?= esc(session()->get('UserType')) ?></small></span>
        <form method="post" action="<?= base_url('logout') ?>"><?= csrf_field() ?><button type="submit" class="btn btn-line btn-sm"><i class="bi bi-box-arrow-left" aria-hidden="true"></i> Log out</button></form>
    </div>
    <button type="button" class="btn btn-line sheet-close" data-close>Close</button>
</dialog>

<!-- Saved something: a short note in the corner that leaves by itself -->
<?php if (session()->getFlashdata('success')): ?>
    <div class="toast-note" role="status">
        <span class="ok" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
        <div><strong>Done</strong><small><?= esc(session()->getFlashdata('success')) ?></small></div>
        <button type="button" data-dismiss aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
<?php endif; ?>

<!-- The label beside an icon of the small menu. Fixed on the page, so the menu's edge cannot cut it off.
     Only visual: every menu link already has its full name (aria-label) for screen readers. -->
<div class="rail-tip" aria-hidden="true" hidden><b></b><small></small></div>

<script src="<?= base_url('js/app.js') ?>"></script>
</body>
</html>
