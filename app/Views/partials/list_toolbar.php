<?php
/**
 * The bar above a list: a search box, and Year + Month drop-downs when the rows have a date.
 * It is a GET form: the server does the searching and paging (BaseController::listPage), so it
 * looks through every record, not just the 50 on screen.
 *
 * Pass in:
 *   $table        the table's id with a #, e.g. '#orderTable' (used for the box ids)
 *   $placeholder  hint text for the search box
 *   $pager        the pager from listPage(); its 'years' fill the Year drop-down (none = no Year / Month)
 *   $export       optional: the Excel report URL. Adds an "Export to Excel" button for the picked Year / Month.
 *   $print        optional: a print page URL. Adds a "Print" button for the picked Year / Month.
 */
$export = $export ?? null;
$print  = $print ?? null;
$id     = ltrim($table, '#');
$req    = service('request');
$q      = (string) $req->getGet('q');
$year   = (string) $req->getGet('year');
$month  = (string) $req->getGet('month');

// the export / print links carry the picked Year / Month (the search box is not applied to them)
$period = http_build_query(array_filter(['year' => $year, 'month' => $month]));
$withPeriod = static fn ($url) => $url . ($period ? '?' . $period : '');
?>
<form class="toolbar" role="search" method="get" data-autosubmit>
    <label class="vh" for="<?= $id ?>-q">Search</label>
    <input type="search" id="<?= $id ?>-q" name="q" class="input toolbar-q" value="<?= esc($q, 'attr') ?>"
           placeholder="<?= esc($placeholder, 'attr') ?>">

    <?php if ($pager['years']): ?>
        <?= view('partials/period_selects', ['id' => $id, 'years' => $pager['years'], 'year' => $year, 'month' => $month]) ?>
    <?php endif; ?>

    <button type="submit" class="btn btn-line btn-sm toolbar-go"><i class="bi bi-search" aria-hidden="true"></i> Search</button>

    <?php if ($print): ?>
        <a href="<?= esc($withPeriod($print), 'attr') ?>" class="btn btn-line btn-sm toolbar-end"
           target="_blank" rel="noopener" title="Open a printable page for the Year and Month picked here">
            <i class="bi bi-printer" aria-hidden="true"></i> Print
        </a>
    <?php endif; ?>

    <?php if ($export): ?>
        <a href="<?= esc($withPeriod($export), 'attr') ?>" class="btn btn-line btn-sm<?= $print ? '' : ' toolbar-end' ?>"
           title="Download an Excel file for the Year and Month picked here (the search box is not applied)">
            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Export to Excel
        </a>
    <?php endif; ?>
</form>
