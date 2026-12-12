<?php
/**
 * Bottom of a list: "Nothing matches" when the search finds no row, then the "N–M of T" count and
 * the page links. Pass in $pager from BaseController::listPage(). The links keep the search, Year and Month.
 */
$req  = service('request');
$base = current_url();
$link = static fn (int $p) => $base . '?' . http_build_query(array_merge($req->getGet(), ['page' => $p]));
// Clearing the filters keeps the Items page's Restock selection
$clear = $base . ((string) $req->getGet('sel') !== '' ? '?sel=' . rawurlencode((string) $req->getGet('sel')) : '');
?>
<?php if ($pager['total'] === 0): ?>
    <div class="empty">
        <strong>Nothing matches these filters.</strong>
        Try another word, month or year.
        <div style="margin-top:12px;"><a href="<?= esc($clear, 'attr') ?>" class="btn btn-line btn-sm" data-clear>Clear filters</a></div>
    </div>
<?php endif; ?>
<nav class="foot" aria-label="Pages" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
    <span aria-live="polite">Showing <?= $pager['from'] ?>–<?= $pager['to'] ?> of <?= $pager['total'] ?></span>
    <?php if ($pager['pages'] > 1): ?>
        <span style="margin-left:auto; display:flex; gap:8px; align-items:center;">
            <?php if ($pager['page'] > 1): ?>
                <a href="<?= esc($link($pager['page'] - 1), 'attr') ?>" class="btn btn-line btn-sm" rel="prev">Previous</a>
            <?php endif; ?>
            <span>Page <?= $pager['page'] ?> of <?= $pager['pages'] ?></span>
            <?php if ($pager['page'] < $pager['pages']): ?>
                <a href="<?= esc($link($pager['page'] + 1), 'attr') ?>" class="btn btn-line btn-sm" rel="next">Next</a>
            <?php endif; ?>
        </span>
    <?php endif; ?>
</nav>
