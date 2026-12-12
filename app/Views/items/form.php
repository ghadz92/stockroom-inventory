<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<!-- Edit only: new items come in through a purchase request -->
<div class="crumb"><a href="<?= base_url('items') ?>">Items</a> / <?= esc($item['ItemName']) ?></div>
<div class="head">
    <div>
        <h1>Edit item</h1>
        <p>Change the details of this item.</p>
    </div>
    <div class="head-actions">
        <a href="<?= base_url('items/history/' . $item['ItemID']) ?>" class="btn btn-line"><i class="bi bi-clock-history" aria-hidden="true"></i> Stock history</a>
    </div>
</div>

<form method="post" action="<?= base_url('items/save') ?>" class="panel max-form">
    <?= csrf_field() ?>

    <!-- remembers WHICH item we are changing -->
    <input type="hidden" name="ItemID" value="<?= $item['ItemID'] ?>">

    <div class="panel-body form-grid">
        <div class="field">
            <label class="lbl" for="item-name">Item name</label>
            <input type="text" id="item-name" name="ItemName" class="input" required
                   value="<?= esc(old('ItemName', $item['ItemName'] ?? '')) ?>">
        </div>

        <div class="field">
            <label class="lbl" for="item-code">Item code <small class="text-muted">(optional)</small></label>
            <input type="text" id="item-code" name="ItemCode" class="input" maxlength="30" aria-describedby="code-help"
                   value="<?= esc(old('ItemCode', $item['ItemCode'] ?? '')) ?>">
            <div class="help" id="code-help">A short code such as 664 or 003, shown on the Supply Delivery Slip.</div>
        </div>

        <?php
        // The item's own value stays choosable even if it is missing from the list
        $cat  = old('Category', $item['Category'] ?? '');
        $unit = old('Unit', $item['Unit'] ?? 'pcs');
        if ($cat !== '' && ! in_array(mb_strtolower($cat), array_map('mb_strtolower', $categories), true)) { $categories[] = $cat; }
        if ($unit !== '' && ! in_array(mb_strtolower($unit), array_map('mb_strtolower', $units), true)) { $units[] = $unit; }
        ?>
        <div class="field">
            <label class="lbl" for="category">Category</label>
            <div class="with-add">
                <select id="category" name="Category" class="select" required data-choice="category">
                    <?php foreach ($categories as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= strcasecmp($c, $cat) === 0 ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
                </select>
                <button type="button" class="icon-plus" data-add="category" aria-label="Add or edit categories" title="Add or edit categories"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
            </div>
        </div>

        <div class="field">
            <label class="lbl" for="unit">Unit</label>
            <div class="with-add">
                <select id="unit" name="Unit" class="select" required data-choice="unit" aria-describedby="unit-help">
                    <?php foreach ($units as $u): ?><option value="<?= esc($u, 'attr') ?>" <?= strcasecmp($u, $unit) === 0 ? 'selected' : '' ?>><?= esc($u) ?></option><?php endforeach; ?>
                </select>
                <button type="button" class="icon-plus" data-add="unit" aria-label="Add or edit units" title="Add or edit units"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
            </div>
            <div class="help" id="unit-help">How it is counted on a purchase request.</div>
        </div>

        <div class="field">
            <label class="lbl" for="qty">Quantity on hand</label>
            <input type="number" id="qty" name="Qty" class="input num" min="0" required
                   value="<?= esc(old('Qty', $item['Qty'] ?? 0)) ?>">
        </div>

        <div class="field">
            <label class="lbl" for="reorder">Reorder level</label>
            <input type="number" id="reorder" name="ReorderLevel" class="input num" min="0" required aria-describedby="reorder-help"
                   value="<?= esc(old('ReorderLevel', $item['ReorderLevel'] ?? 0)) ?>">
            <div class="help" id="reorder-help">Warn me when the quantity drops to this number.</div>
        </div>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('items/restock/' . $item['ItemID']) ?>" style="margin-right:auto; align-self:center; font-size:14px;">Stock correction (opening stock / recount)</a>
        <a href="<?= base_url('items') ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save item</button>
    </div>
</form>

<?= $this->include('partials/choice_dialog') ?>

<?= $this->endSection() ?>
