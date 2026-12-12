<?php
/**
 * THE ONE PLACE THE THEME IS LOADED.
 * Include this inside <head> on every page (app pages and the login pages).
 *
 * The app has one theme: the light ivory / amber palette. Its colors are the tokens
 * at the top of public/css/app.css, so that is the only file to edit to change a color.
 *
 * It also puts back the menu size this browser chose last time (expanded or collapsed),
 * before anything is drawn, so the menu does not jump. The logo button that changes it
 * lives in public/js/app.js.
 */
?>
<script {csp-script-nonce}>
    try {
        if (localStorage.getItem('rail') === 'expanded') document.documentElement.dataset.rail = 'expanded';
    } catch (e) {}
</script>

<?php // Phones: the browser bar takes the page's paper color; "Stockroom" is the name on a home-screen shortcut ?>
<meta name="theme-color" content="#faf7f1">
<meta name="apple-mobile-web-app-title" content="Stockroom">

<?php // Everything is served from this app (public/vendor), so the pages look the same offline or on a slow network. ?>
<link rel="preload" href="<?= base_url('vendor/fonts/jost-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link href="<?= base_url('vendor/fonts/jost.css') ?>" rel="stylesheet">
<link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
<link href="<?= base_url('vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
<link href="<?= base_url('css/app.css') ?>" rel="stylesheet">
