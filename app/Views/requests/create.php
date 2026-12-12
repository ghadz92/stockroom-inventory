<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php
// One text box of the PR form. Keeps what was typed when the form comes back with an error.
$box = static function (string $name, string $label, int $max) use ($defaults) {
    $id = strtolower($name);

    return '<div class="field"><label class="lbl" for="' . $id . '">' . esc($label) . '</label>'
        . '<input type="text" id="' . $id . '" name="' . $name . '" class="input" maxlength="' . $max . '" '
        . 'value="' . esc(old($name, $defaults[$name]), 'attr') . '"></div>';
};
?>

<div class="crumb"><a href="<?= base_url('requests') ?>">Requests</a> / New request</div>
<div class="head">
    <div>
        <h1>New request <span class="text-muted">PR <?= esc($nextPR) ?></span></h1>
        <p>List what you need, like the paper Purchase Request. The Admin turns it into a purchase order.
            This request will most likely be <strong>PR <?= esc($nextPR) ?></strong>; the number is confirmed when you save it.</p>
    </div>
</div>

<form method="post" action="<?= base_url('requests/save') ?>" class="panel">
    <?= csrf_field() ?>

    <div class="panel-body">
        <div class="field" style="max-width:240px;">
            <label class="lbl" for="date-requested">Date requested</label>
            <input type="date" id="date-requested" name="DateRequested" class="input" required value="<?= date('Y-m-d') ?>">
        </div>

        <span class="lbl">Items needed</span>
        <div class="tbl-wrap panel" style="border-radius: var(--r-ctl);">
            <table class="tbl tbl-cards cards-req req-lines">
                <thead>
                    <tr>
                        <th scope="col" class="col-40">#</th>
                        <th scope="col" class="col-170">Source</th>
                        <th scope="col">Item</th>
                        <th scope="col" class="col-110">Qty</th>
                        <th scope="col" class="col-96">Unit</th>
                        <th scope="col" class="col-140">Price (Php)</th>
                        <th scope="col" class="r col-140">Total</th>
                        <th scope="col" class="col-56"><span class="vh">Remove</span></th>
                    </tr>
                </thead>

                <!-- Every row here becomes one line on the request slip -->
                <!-- $rows is one empty row, or the low-stock items when we came from the dashboard -->
                <tbody id="rows">
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="num row-no text-muted"></td>
                            <td class="ctl" data-label="Source of fund"><div class="with-add">
                                <select name="Source[]" class="select" data-choice="fund" aria-label="Source of fund">
                                    <option value="">Source</option>
                                    <?php foreach ($funds as $fund): ?><option value="<?= esc($fund, 'attr') ?>"><?= esc($fund) ?></option><?php endforeach; ?>
                                </select>
                                <button type="button" class="icon-plus" data-add="fund" aria-label="Add or edit sources of fund" title="Add or edit sources of fund"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                            </div></td>
                            <td class="ctl" data-label="Item">
                                <!-- data-picker: app.js turns this into a box you can type in to search (by name, code or category) -->
                                <!-- data-picker-new: a name that is not found can be asked for as a new item -->
                                <select name="ItemID[]" class="select" aria-label="Item" required data-picker data-picker-new>
                                    <option value="">Choose an item</option>
                                    <?php foreach ($items as $item): ?>
                                        <!-- data-unit and data-price fill the Unit and Price boxes when picked; code and category are searched too -->
                                        <option value="<?= $item['ItemID'] ?>" data-unit="<?= esc($item['Unit'], 'attr') ?>"
                                            data-price="<?= esc($prices[$item['ItemID']] ?? '', 'attr') ?>"
                                            data-code="<?= esc($item['ItemCode'] ?? '', 'attr') ?>" data-cat="<?= esc($item['Category'] ?? '', 'attr') ?>"
                                            <?= empty($item['InStockroom']) ? 'data-note="Not in the stockroom yet"' : '' ?>
                                            <?= $item['ItemID'] == $row['ItemID'] ? 'selected' : '' ?>>
                                            <?= esc($item['ItemName']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <!-- An item not on the Items list yet: its name, plus a unit (Unit column) and category (line below).
                                     app.js shows them; it joins the stockroom only when its delivery is reviewed. -->
                                <input type="hidden" name="NewName[]" value="">
                                <div class="new-item" hidden>
                                    <span class="new-item-label">New item</span> ·
                                    <select name="NewCategory[]" class="select" data-choice="category" aria-label="Category of the new item">
                                        <option value="">Choose a category</option>
                                        <?php foreach ($categories as $c): ?><option value="<?= esc($c, 'attr') ?>"><?= esc($c) ?></option><?php endforeach; ?>
                                    </select>
                                    <button type="button" class="icon-plus" data-add="category" aria-label="Add a new category" title="Add a new category"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                                </div>
                            </td>
                            <td class="ctl" data-label="Quantity"><input type="number" name="Qty[]" class="input num" aria-label="Quantity" min="1" value="<?= $row['Qty'] ?>" required></td>
                            <td class="unit-cell text-muted" data-label="Unit">
                                <span class="unit-text"></span>
                                <span class="new-unit with-add" hidden>
                                    <select name="NewUnit[]" class="select" data-choice="unit" aria-label="Unit of the new item">
                                        <option value="">Unit</option>
                                        <?php foreach ($units as $u): ?><option value="<?= esc($u, 'attr') ?>"><?= esc($u) ?></option><?php endforeach; ?>
                                    </select>
                                    <button type="button" class="icon-plus" data-add="unit" aria-label="Add a new unit" title="Add a new unit"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                                </span>
                            </td>
                            <td class="ctl" data-label="Price (Php)"><input type="number" name="UnitPrice[]" class="input num price-box" aria-label="Price per unit in pesos" min="0" step="0.01" placeholder="0.00" value="<?= esc($row['Price'], 'attr') ?>"></td>
                            <td class="num r line-total" data-label="Total"></td>
                            <td class="ctl r"><button type="button" class="icon-x" data-remove-row aria-label="Remove this line"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="6" class="r">Grand total</th>
                        <td class="num r"><strong id="grand-total">Php 0.00</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <button type="button" class="btn btn-line btn-sm" style="margin-top:12px;" data-add-row><i class="bi bi-plus-lg" aria-hidden="true"></i> Add another item</button>

        <!-- Printed at the bottom of the Purchase Request. Left empty = a blank line to write on. -->
        <div style="margin-top:24px;">
            <div class="field">
                <label class="lbl" for="purpose">Purpose</label>
                <div class="with-add">
                    <select id="purpose" name="Purpose" class="select" data-choice="reqpurpose">
                        <option value="">Leave blank</option>
                        <?php foreach ($purposes as $p): ?><option value="<?= esc($p, 'attr') ?>" <?= $p === old('Purpose', $defaults['Purpose']) ? 'selected' : '' ?>><?= esc($p) ?></option><?php endforeach; ?>
                    </select>
                    <button type="button" class="icon-plus" data-add="reqpurpose" aria-label="Add or edit purposes" title="Add or edit purposes"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="form-grid">
                <?php foreach ([['RequestedByPosition', 'Your designation', 'reqposition'], ['ApprovedBy', 'Approved by (printed name)', 'reqapprover'], ['ApprovedByPosition', "Approver's designation", 'reqapproverpos']] as [$name, $label, $kind]): ?>
                    <div class="field">
                        <label class="lbl" for="<?= strtolower($name) ?>"><?= esc($label) ?></label>
                        <div class="with-add">
                            <select id="<?= strtolower($name) ?>" name="<?= $name ?>" class="select" data-choice="<?= $kind ?>">
                                <option value="">Leave blank</option>
                                <?php foreach ($signers[$name] as $v): ?><option value="<?= esc($v, 'attr') ?>" <?= $v === old($name, $defaults[$name] ?? '') ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?>
                            </select>
                            <button type="button" class="icon-plus" data-add="<?= $kind ?>" aria-label="Add or edit: <?= esc($label, 'attr') ?>" title="Add or edit: <?= esc($label, 'attr') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('requests') ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save request</button>
    </div>
</form>

<?= $this->include('partials/choice_dialog') ?>

<!-- addRow(), removeRow() and the live totals live in public/js/app.js, shared with the release form -->

<?= $this->endSection() ?>
