<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php
// One text box of the official PO form. Keeps what was typed when the form comes back with an error.
$box = static function (string $name, string $label, int $max, string $value = '', string $extra = '') {
    $id = strtolower($name);

    return '<div class="field"><label class="lbl" for="' . $id . '">' . esc($label) . '</label>'
        . '<input type="text" id="' . $id . '" name="' . $name . '" class="input" maxlength="' . $max . '" '
        . 'value="' . esc(old($name, $value), 'attr') . '" ' . $extra . '></div>';
};
?>

<?php
// A PO field that is picked from a list, with a "+" to add to / edit the list. A value the PO already has stays selectable.
$pick = static function (string $name, string $label, string $value, array $values, string $kind, bool $required = false) {
    $value = (string) old($name, $value);
    if ($value !== '' && ! in_array($value, $values, true)) {
        $values[] = $value;
    }
    $opts = '<option value="">Choose one</option>';
    foreach ($values as $v) {
        $opts .= '<option value="' . esc($v, 'attr') . '"' . ($v === $value ? ' selected' : '') . '>' . esc($v) . '</option>';
    }

    return '<div class="field"><label class="lbl" for="' . strtolower($name) . '">' . esc($label) . '</label><div class="with-add">'
        . '<select id="' . strtolower($name) . '" name="' . $name . '" class="select" data-choice="' . $kind . '"' . ($required ? ' required' : '') . '>' . $opts . '</select>'
        . '<button type="button" class="icon-plus" data-add="' . $kind . '" aria-label="Add or edit: ' . esc($label, 'attr') . '" title="Add or edit: ' . esc($label, 'attr') . '"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>'
        . '</div></div>';
};
?>

<div class="crumb"><a href="<?= base_url('requests') ?>">Requests</a> / <a href="<?= base_url('requests/view/' . $request['RequestID']) ?>">PR <?= esc($request['PRNumber']) ?></a> / New purchase order</div>
<div class="head">
    <div>
        <h1>New purchase order</h1>
        <p>Made from PR <?= esc($request['PRNumber']) ?>, on the college's official PO form. The P.O. No. (e.g. 2026-064) is assigned automatically when you save.</p>
    </div>
</div>

<form method="post" action="<?= base_url('orders/save') ?>" class="stack">
    <?= csrf_field() ?>

    <!-- Remembers which request this PO belongs to -->
    <input type="hidden" name="RequestID" value="<?= $request['RequestID'] ?>">

    <section class="panel" aria-labelledby="sup-t">
        <div class="panel-h"><h2 id="sup-t">Supplier</h2></div>
        <!-- data-suppliers: each supplier's details from their last PO; picking a known name fills the empty boxes -->
        <div class="panel-body form-grid" id="supplier-box" data-suppliers="<?= esc(json_encode($suppliers), 'attr') ?>">
            <?= $pick('SupplierName', 'Supplier name', '', $lists['SupplierName'], 'supplier', true) ?>
            <?= $box('SupplierAddress', 'Address', 150) ?>
            <?= $box('SupplierTIN', 'TIN', 30) ?>
            <?= $box('SupplierTel', 'Tel. No.', 30) ?>
            <?= $box('SupplierSEC', 'SEC Reg. No.', 50) ?>
            <?= $box('SupplierDTI', 'DTI Reg. No.', 50) ?>
        </div>
    </section>

    <section class="panel" aria-labelledby="proc-t">
        <div class="panel-h"><h2 id="proc-t">Procurement</h2></div>
        <div class="panel-body form-grid">
            <div class="field">
                <label class="lbl" for="po-date">PO date</label>
                <input type="date" id="po-date" name="PODate" class="input" required value="<?= esc(old('PODate', date('Y-m-d'))) ?>">
            </div>
            <?= $pick('ModeOfProcurement', 'Mode of procurement', $defaults['ModeOfProcurement'], $lists['ModeOfProcurement'], 'mode') ?>
            <?= $pick('Purpose', 'Purpose', $defaults['Purpose'], $lists['Purpose'], 'orderpurpose') ?>
            <?= $pick('QuoteNo', "Supplier's quote no. (optional)", '', $lists['QuoteNo'], 'quote') ?>
            <div class="field">
                <label class="lbl" for="quote-date">Quote date (optional)</label>
                <input type="date" id="quote-date" name="QuoteDate" class="input" value="<?= esc(old('QuoteDate')) ?>">
            </div>
        </div>
    </section>

    <section class="panel" aria-labelledby="del-t">
        <div class="panel-h"><h2 id="del-t">Delivery and payment</h2></div>
        <div class="panel-body form-grid">
            <?= $pick('PlaceOfDelivery', 'Place of delivery', $defaults['PlaceOfDelivery'], $lists['PlaceOfDelivery'], 'place') ?>
            <div class="field">
                <label class="lbl" for="target">Date of delivery (optional)</label>
                <input type="date" id="target" name="TargetDelivery" class="input" value="<?= esc(old('TargetDelivery')) ?>">
            </div>
            <?= $pick('DeliveryTerm', 'Delivery term', $defaults['DeliveryTerm'], $lists['DeliveryTerm'], 'delivery') ?>
            <?= $pick('Terms', 'Payment term', $defaults['Terms'], $lists['Terms'], 'payment') ?>
        </div>
    </section>

    <section class="panel" aria-labelledby="sig-t">
        <div class="panel-h"><h2 id="sig-t">Signatories</h2></div>
        <div class="panel-body form-grid">
            <?= $pick('NotedBy', 'Noted by', $defaults['NotedBy'] ?? '', $lists['NotedBy'], 'notedby') ?>
            <?= $pick('NotedByPosition', 'Position', $defaults['NotedByPosition'], $lists['NotedByPosition'], 'notedpos') ?>
            <?= $pick('ApprovedBy', 'Very truly yours (signed by)', $defaults['ApprovedBy'] ?? '', $lists['ApprovedBy'], 'poapprover') ?>
            <?= $pick('ApprovedByPosition', 'Position', $defaults['ApprovedByPosition'], $lists['ApprovedByPosition'], 'poapproverpos') ?>
        </div>
    </section>

    <section class="panel" aria-labelledby="items-t">
        <div class="panel-h"><h2 id="items-t">Items and unit costs</h2></div>
        <div class="tbl-wrap">
            <table class="tbl tbl-cards cards-po req-lines">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="r">Qty</th>
                        <th scope="col">Unit</th>
                        <th scope="col" class="r">Estimate</th>
                        <th scope="col" class="col-160">Unit cost (Php)</th>
                        <th scope="col" class="r">Amount</th>
                    </tr>
                </thead>
                <!-- id="rows" + .price-box: app.js works out the totals, the same as on the request form -->
                <tbody id="rows">
                    <?php foreach ($details as $d): ?>
                        <tr data-qty="<?= $d['QtyRequested'] ?>">
                            <td class="num row-no text-muted"></td>
                            <td><?= esc($d['ItemName']) ?></td>
                            <td class="num r" data-label="Quantity"><?= $d['QtyRequested'] ?></td>
                            <td data-label="Unit"><?= esc($d['Unit']) ?></td>
                            <td class="num r text-muted" data-label="Estimate"><?= number_format($d['UnitPrice'], 2) ?></td>
                            <td class="ctl" data-label="Unit cost (Php)">
                                <input type="hidden" name="RequestDetailsID[]" value="<?= $d['RequestDetailsID'] ?>">
                                <input type="number" name="QuotedPrice[]" class="input num price-box" min="0" step="0.01"
                                       aria-label="Unit cost for <?= esc($d['ItemName'], 'attr') ?>"
                                       value="<?= number_format((float) ($d['QuotedPrice'] ?? $d['UnitPrice']), 2, '.', '') ?>">
                            </td>
                            <td class="num r line-total" data-label="Amount"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr><th scope="row" colspan="6" class="r">Total amount</th><td class="num r"><strong id="grand-total">Php 0.00</strong></td></tr>
                </tfoot>
            </table>
        </div>
    </section>

    <!-- Outside the sections, so on phones it stays at the bottom of the screen through the whole form.
         On wider screens it joins the panel above, so it looks like that panel's footer. -->
    <div class="form-foot">
        <a href="<?= base_url('requests') ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save purchase order</button>
    </div>
</form>

<script {csp-script-nonce}>
    // Picking a supplier used before fills its address, TIN, phone and registration numbers,
    // but never overwrites a box that already has something typed in it.
    (() => {
        const box   = document.getElementById('supplier-box');
        const known = JSON.parse(box.dataset.suppliers || '{}');
        document.getElementById('suppliername').addEventListener('change', e => {
            const found = known[e.target.value.trim()];
            if (! found) { return; }
            Object.entries(found).forEach(([field, value]) => {
                const input = box.querySelector('[name="' + field + '"]');
                if (input && input.value === '') { input.value = value; }
            });
        });
    })();
</script>

<?= $this->include('partials/choice_dialog') ?>

<?= $this->endSection() ?>
