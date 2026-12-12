<?php
// Shared frame for the Log in and Create account pages (the "Option C" split screen).
// It uses the same light theme as the rest of the app (see partials/theme_head.php).
// $active tells the switcher which page is open: 'login' or 'signup'.
$active = $active ?? 'login';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $active === 'signup' ? 'Create account' : 'Log in' ?> - Stockroom</title>

    <!-- The theme's stylesheets: one shared place -->
    <?= view('partials/theme_head') ?>

    <!-- Log in <-> Create account slide: tell the page transition which way to go (CSS in app.css, auth section).
         Browsers without View Transitions just load the page normally. -->
    <style>
        /* opt in here only (not in app.css), so only the two account pages slide; the rest of the app loads as before */
        @view-transition { navigation: auto; }
        @media (prefers-reduced-motion: reduce) { @view-transition { navigation: none; } }
    </style>
    <script {csp-script-nonce}>
        addEventListener('pagereveal', function (e) {
            if (!e.viewTransition || !window.navigation || !navigation.activation || !navigation.activation.from) return;
            var from = new URL(navigation.activation.from.url).pathname, to = location.pathname;
            var auth = /\/(login|signup)\/?$/;
            if (!auth.test(from) || !auth.test(to) || from === to) { e.viewTransition.skipTransition(); return; }
            e.viewTransition.types.add(/signup\/?$/.test(to) ? 'to-signup' : 'to-login');
        });
    </script>
</head>
<body>
<main class="auth">
    <!-- Left: what this system is, in one line -->
    <section class="auth-l" aria-label="About the stockroom system">
        <div class="brand"><i class="bi bi-boxes" aria-hidden="true"></i><span>Stockroom<small class="brand-sub">Production Inventory System</small></span></div>
        <div>
            <h2>Every box,<br><span>counted once.</span></h2>
            <p>Requests become orders, orders become deliveries, deliveries become stock. Nothing gets typed in twice.</p>
        </div>
        <!-- The route a request takes, one stop lit at a time (CSS only: app.css, auth section). Hover or Pause stops it. -->
        <div class="route">
            <ol class="route-track" aria-hidden="true">
                <li><span class="route-dot" style="--i:0"><i class="bi bi-file-earmark-text"></i></span><span class="route-lbl">Request</span></li>
                <li><span class="route-dot" style="--i:1"><i class="bi bi-send"></i></span><span class="route-lbl">Order</span></li>
                <li><span class="route-dot" style="--i:2"><i class="bi bi-truck"></i></span><span class="route-lbl">Delivery</span></li>
                <li><span class="route-dot" style="--i:3"><i class="bi bi-clipboard-check"></i></span><span class="route-lbl">Check</span></li>
                <li><span class="route-dot" style="--i:4"><i class="bi bi-box-seam"></i></span><span class="route-lbl">Stock</span></li>
                <li><span class="route-dot" style="--i:5"><i class="bi bi-box-arrow-right"></i></span><span class="route-lbl">Release</span></li>
            </ol>
            <ol class="route-stage" aria-label="How one request moves through the stockroom">
                <li style="--i:0"><h3>Request</h3><p>Staff ask for what the shelf is running out of.</p><span class="route-ref">PR 2026-018 · 100 Ballpen Black</span></li>
                <li style="--i:1"><h3>Order</h3><p>The Admin turns the request into a purchase order for the supplier.</p><span class="route-ref">PO 2026-064 · Northpoint Office Supply</span></li>
                <li style="--i:2"><h3>Delivery</h3><p>The store's receipt is written down. Nothing is counted yet.</p><span class="route-ref">DR-10231 · delivered Sep 12</span></li>
                <li style="--i:3"><h3>Check</h3><p>Every box is opened. Damaged goods stay owed by the supplier.</p><span class="route-ref">98 good · 2 damaged</span></li>
                <li style="--i:4"><h3>Stock in</h3><p>Only checked, good items raise the count on the shelf.</p><span class="route-ref">52 → 150 pcs on hand</span></li>
                <li style="--i:5"><h3>Release</h3><p>Every unit that leaves has a name, a date and a slip.</p><span class="route-ref">12 pcs to Production · 138 left</span></li>
            </ol>
            <label class="route-pause"><input type="checkbox" class="vh"><span class="pause">Pause</span><span class="play">Play</span></label>
        </div>
        <script {csp-script-nonce}>
            // Log in and Create account are separate pages, so the route would restart on every switch.
            // Remember when it started (this tab only) and start each page where the loop has got to.
            (function () {
                var t0;
                try {
                    t0 = Number(sessionStorage.getItem('routeStart'));
                    if (!t0) { t0 = Date.now(); sessionStorage.setItem('routeStart', String(t0)); }
                } catch (e) { return; }   // storage blocked: the route simply starts from Request
                document.querySelector('.route').style.setProperty('--route-t', -((Date.now() - t0) / 1000) + 's');
            })();
        </script>
        <p style="color:var(--text-soft); font-size:14px; margin:0;">Trouble logging in? Ask the stockroom Admin.</p>
    </section>

    <!-- Right: the form -->
    <section class="auth-r">
        <div class="box">
            <!-- Phones only: the left side (with the logo) is hidden there, so the logo sits above the form -->
            <div class="brand auth-brand"><i class="bi bi-boxes" aria-hidden="true"></i><span>Stockroom<small class="brand-sub">Production Inventory System</small></span></div>
            <nav class="auth-nav" aria-label="Account">
                <a href="<?= base_url('login') ?>" <?= $active === 'login' ? 'aria-current="page"' : '' ?>>Log in</a>
                <a href="<?= base_url('signup') ?>" <?= $active === 'signup' ? 'aria-current="page"' : '' ?>>Create account</a>
            </nav>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="notice notice-danger" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span><?= esc(session()->getFlashdata('error')) ?></span></div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="notice notice-ok" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i><span><?= esc(session()->getFlashdata('success')) ?></span></div>
            <?php endif; ?>

            <?= $this->renderSection('form') ?>
        </div>
    </section>
</main>
</body>
</html>
