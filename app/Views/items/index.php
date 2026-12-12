<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php
// The Restock selection travels in the address (items?sel=12,40,7), so searching, filtering and paging keep it.
$selList = implode(',', $sel);
$isSel   = array_flip($sel);

// One item row; the same markup in the "Selected" group and in the list (public/js/app.js moves rows between them).
$row = static function (array $item, bool $checked, bool $hidden) use ($selList): string {
    $low = $item['Qty'] <= $item['ReorderLevel'];
    ob_start(); ?>
    <tr data-id="<?= $item['ItemID'] ?>" data-name="<?= esc($item['ItemName'], 'attr') ?>"<?= $hidden ? ' hidden' : '' ?>>
        <td class="pick-cell"><label class="pick-hit"><input type="checkbox" class="pick" value="<?= $item['ItemID'] ?>" aria-label="Select <?= esc($item['ItemName'], 'attr') ?> for Restock"<?= $checked ? ' checked' : '' ?>></label></td>
        <td><a href="<?= base_url('items/history/' . $item['ItemID']) ?>" title="Stock history: deliveries, withdrawals and corrections"><?= esc($item['ItemName']) ?></a><?php if ($item['ItemCode'] !== ''): ?> <small class="text-muted">(<?= esc($item['ItemCode']) ?>)</small><?php endif; ?></td>
        <td><?= esc($item['Category']) ?></td>
        <td class="num r"><?= $item['Qty'] ?> <small class="text-muted"><?= esc($item['Unit']) ?></small></td>
        <td class="num r"><?= $item['ReorderLevel'] ?></td>
        <td>
            <!-- The pill carries the warning; the row is not painted -->
            <?php if ($item['Qty'] == 0): ?>
                <span class="pill pill-low">Out of stock</span>
            <?php elseif ($low): ?>
                <span class="pill pill-warn">Low</span>
            <?php else: ?>
                <span class="pill pill-ok">In stock</span>
            <?php endif; ?>
        </td>
        <td class="r">
            <!-- Phones show only the icon (the word stays for screen readers); desktop shows only the word -->
            <a href="<?= base_url('items/edit/' . $item['ItemID']) ?>" class="btn btn-line btn-sm" aria-label="Edit <?= esc($item['ItemName'], 'attr') ?>"><i class="bi bi-pencil-square btn-ic" aria-hidden="true"></i><span class="btn-text">Edit</span></a>
            <form method="post" action="<?= base_url('items/delete/' . $item['ItemID']) ?>" style="display:inline;"
                  data-confirm="Delete <?= esc($item['ItemName'], 'attr') ?>? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="sel" value="<?= esc($selList, 'attr') ?>">
                <button type="submit" class="btn btn-danger btn-sm" aria-label="Delete <?= esc($item['ItemName'], 'attr') ?>"><i class="bi bi-trash btn-ic" aria-hidden="true"></i><span class="btn-text">Delete</span></button>
            </form>
        </td>
    </tr>
    <?php return ob_get_clean();
};
?>

<div class="head">
    <div>
        <h1>Stock items</h1>
        <p>Everything the stockroom keeps, with how many are on hand. Tick items, then press Restock to request them.</p>
    </div>
    <div class="head-actions">
        <!-- Restocking goes through purchasing: opens a new purchase request with the ticked items (it can take new items too) -->
        <a href="<?= base_url('requests/create') . ($selList !== '' ? '?items=' . $selList : '') ?>" id="restock-go" class="btn btn-amber">
            Restock<span class="restock-count"><?= $sel ? ' · ' . count($sel) : '' ?></span> <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</div>

<section class="panel" aria-labelledby="list-title">
    <h2 class="vh" id="list-title">Item list</h2>

    <?php if (empty($items) && empty($selected) && ! $pager['filtered']): ?>
        <div class="empty"><strong>No items yet.</strong>Items join the stockroom when the delivery of a requested item is reviewed. Press Restock to request one.</div>
    <?php else: ?>
        <!-- ===== Find an item (searched on the server, so it looks through every item, not just this page) ===== -->
        <form class="toolbar" role="search" method="get" data-autosubmit>
            <input type="hidden" name="sel" value="<?= esc($selList, 'attr') ?>">
            <label class="vh" for="item-q">Search items</label>
            <input type="search" id="item-q" name="q" value="<?= esc((string) service('request')->getGet('q'), 'attr') ?>"
                   placeholder="Item name, code or category" class="input toolbar-q">

            <label class="vh" for="item-cat">Category</label>
            <select id="item-cat" name="category" class="select">
                <option value="">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= esc($c, 'attr') ?>" <?= $c === $category ? 'selected' : '' ?>><?= esc($c) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-line btn-sm toolbar-go"><i class="bi bi-search" aria-hidden="true"></i> Search</button>

            <!-- The dashboard opens this page as items?filter=low, with the switch already on -->
            <label class="switch toolbar-end">
                <input type="checkbox" name="filter" value="low" <?= $lowOnly ? 'checked' : '' ?>>
                <span class="track" aria-hidden="true"></span>
                <span style="font-size:14px;">Running low only</span>
            </label>
        </form>

        <div class="tbl-wrap">
            <table class="tbl" id="itemTable" data-select>
                <thead>
                    <tr>
                        <th scope="col" class="pick-cell"><span class="vh">Select for Restock</span></th>
                        <th scope="col">Item</th>
                        <th scope="col">Category</th>
                        <th scope="col" class="r">On hand</th>
                        <th scope="col" class="r">Reorder at</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="vh">Actions</span></th>
                    </tr>
                </thead>
                <!-- The ticked items, kept on top through every search, filter and page -->
                <tbody id="picked" class="picked"<?= $selected ? '' : ' hidden' ?>>
                    <tr class="picked-head"><th colspan="7" scope="colgroup">Selected for Restock (<span class="picked-n"><?= count($selected) ?></span>)</th></tr>
                    <?php foreach ($selected as $item): ?>
                        <?= $row($item, true, false) ?>
                    <?php endforeach; ?>
                </tbody>
                <tbody id="list">
                    <?php foreach ($items as $item): ?>
                        <?= $row($item, false, isset($isSel[(int) $item['ItemID']])) ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="vh" id="pick-status" aria-live="polite"></p>
        <?= view('partials/list_empty', ['pager' => $pager]) ?>
    <?php endif; ?>
</section>

<?= $this->endSection() ?>
