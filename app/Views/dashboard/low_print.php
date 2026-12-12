<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Low stock checklist</title>
    <link href="<?= base_url('vendor/fonts/jost.css') ?>" rel="stylesheet">
    <style>
        /* Same paper look as the release slip. Own page, so the app's menu never prints. */
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f2f0ec; color: #111; font: 13px/1.4 Jost, Arial, sans-serif; }
        .sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 16mm 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
        .bar { max-width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; padding: 0 16px; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 16px; border-radius: 10px; border: 1px solid #c9c2b6; background: #fff; color: #111; cursor: pointer; text-decoration: none; }
        .bar button { background: #c8741e; border-color: #c8741e; color: #fff; }
        header { text-align: center; margin-bottom: 18px; }
        .school { font-size: 17px; font-weight: 600; }
        .office { margin-top: 14px; font-size: 16px; font-weight: 600; letter-spacing: .02em; }
        .title { font-weight: 600; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 24px; margin-bottom: 10px; }
        .meta b { font-weight: 500; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }   /* the column titles repeat on every printed page */
        tr { break-inside: avoid; }
        th, td { border: 1px solid #111; padding: 4px 6px; vertical-align: top; }
        th { text-align: left; font-weight: 500; }
        .cat td { background: #eee; font-weight: 600; }
        .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .c { text-align: center; }
        .write { width: 70px; }
        .note { color: #555; margin-top: 8px; font-size: 12px; }
        .empty { text-align: center; padding: 24px; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 48px; }
        .line { border-top: 1px solid #111; padding-top: 4px; text-align: center; margin-top: 36px; }
        .line small { display: block; color: #555; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
            .cat td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="bar">
    <a href="<?= base_url('dashboard') ?>">Back</a>
    <button type="button" data-print>Print</button>
</div>

<main class="sheet">
    <header>
        <div class="school">Your Organization</div>
        <div>Street, City, Province</div>
        <div class="office">PRODUCTION OFFICE</div>
        <div class="title">Low Stock Checklist</div>
    </header>

    <div class="meta">
        <span><b>Printed:</b> <?= esc(date('F j, Y g:i A')) ?></span>
        <span><b>Items low:</b> <?= count($items) ?></span>
    </div>

    <?php if (empty($items)): ?>
        <p class="empty">Nothing is running low. Every item is above its reorder level.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th class="c" style="width:32px;">No.</th>
                    <th style="width:80px;">Item code</th>
                    <th>Item</th>
                    <th class="c" style="width:50px;">Unit</th>
                    <th class="c" style="width:60px;">On hand</th>
                    <th class="c" style="width:60px;">Reorder at</th>
                    <th class="c write">Counted</th>
                    <th style="width:120px;">Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php $cat = null; foreach ($items as $i => $it): ?>
                    <?php if ($it['Category'] !== $cat): $cat = $it['Category']; ?>
                        <tr class="cat"><td colspan="8"><?= esc($cat !== '' ? $cat : 'No category') ?></td></tr>
                    <?php endif; ?>
                    <tr>
                        <td class="n"><?= $i + 1 ?></td>
                        <td><?= esc($it['ItemCode']) ?></td>
                        <td><?= esc($it['ItemName']) ?></td>
                        <td class="c"><?= esc($it['Unit']) ?></td>
                        <td class="c"><?= (int) $it['Qty'] === 0 ? '<b>0 (out)</b>' : (int) $it['Qty'] ?></td>
                        <td class="c"><?= (int) $it['ReorderLevel'] ?></td>
                        <td></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="note">"On hand" is what the system shows at the time of printing. Write the real shelf count under "Counted".</p>
    <?php endif; ?>

    <div class="signs">
        <div class="line"><?= $printedBy !== '' ? esc($printedBy) : '&nbsp;' ?><small>Printed by</small></div>
        <div class="line">&nbsp;<small>Checked by</small></div>
    </div>
</main>

<script src="<?= base_url('js/print.js') ?>"></script>
</body>
</html>
