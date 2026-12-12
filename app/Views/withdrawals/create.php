<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('withdrawals') ?>">Withdrawals</a> / Release items</div>
<div class="head">
    <div>
        <h1>Release items</h1>
        <p>Take items out of the stockroom for office use or any other use. The stock goes down when you save.</p>
    </div>
</div>

<div class="notice notice-info max-form">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>Saving this form will <b>subtract</b> the quantities below from the stockroom.</span>
</div>

<!-- Laid out like the saved slip: who and when, the items, then the purpose -->
<form method="post" action="<?= base_url('withdrawals/save') ?>" class="panel slip max-form"
      data-confirm="Release these items? The stock will go down.">
    <?= csrf_field() ?>

    <div class="panel-h" style="padding: 16px 24px;"><h2>Material withdrawal</h2></div>

    <div class="slip-grid">
        <div>
            <span class="lbl">Withdrawal No.</span>
            <strong style="font-size:18px;"><?= esc($nextNo) ?></strong>
            <div class="help">Confirmed when you save.</div>
        </div>
        <div class="field">
            <label class="lbl" for="release-date">Date</label>
            <input type="date" id="release-date" name="ReleaseDate" class="input" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="field">
            <label class="lbl" for="released-to">Withdrawn by</label>
            <!-- data-picker: a box you can type in to search by name, username or Admin / Staff -->
            <select id="released-to" name="UserID" class="select" style="width:100%;" required
                    data-picker="Type a name to search" data-picker-list="People">
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['UserID'] ?>" data-code="<?= esc($u['Username'], 'attr') ?>" data-cat="<?= esc($u['UserType'], 'attr') ?>"
                        <?= $u['UserID'] == session()->get('UserID') ? 'selected' : '' ?>>
                        <?= esc($u['Fullname']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <!-- whoever saves the slip hands the items out (recorded as ReleasedBy) -->
            <span class="lbl">Released by</span>
            <div style="padding-top:8px;"><?= esc(session()->get('Fullname')) ?></div>
        </div>
    </div>

    <div class="slip-items">
        <table class="tbl tbl-cards">
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col" class="r col-120">Stock</th>
                    <th scope="col" class="col-200">Withdraw qty</th>
                    <th scope="col" class="col-56"><span class="vh">Remove</span></th>
                </tr>
            </thead>

            <tbody id="rows">
                <tr>
                    <td class="ctl" data-label="Item">
                        <!-- data-cat-filter: narrows this line's item search to one category (no name, so it is not sent) -->
                        <div class="with-add cat-line">
                            <select class="select cat-filter" data-cat-filter data-choice="category" aria-label="Category (narrows the item list)">
                                <option value="">All categories</option>
                                <?php foreach ($categoryList as $c): ?><option value="<?= esc($c, 'attr') ?>"><?= esc($c) ?></option><?php endforeach; ?>
                            </select>
                            <button type="button" class="icon-plus" data-add="category" aria-label="Add or edit categories" title="Add or edit categories"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                        </div>
                        <!-- data-picker: app.js turns this into a box you can type in to search (by name, code or category) -->
                        <select name="ItemID[]" class="select" aria-label="Item" required data-picker>
                            <option value="">Choose an item</option>
                            <?php foreach ($items as $item): ?>
                                <!-- data-qty: on hand (the Stock column, and the most that can go out); the rest is for the search box -->
                                <option value="<?= $item['ItemID'] ?>" data-qty="<?= $item['Qty'] ?>" data-name="<?= esc($item['ItemName'], 'attr') ?>"
                                    data-code="<?= esc($item['ItemCode'] ?? '', 'attr') ?>" data-cat="<?= esc($item['Category'] ?? '', 'attr') ?>"
                                    data-unit="<?= esc($item['Unit'], 'attr') ?>">
                                    <?= esc($item['ItemName']) ?> (<?= $item['Qty'] ?> left)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="num r stock-cell text-muted" data-label="In stock"></td>
                    <td class="ctl" data-label="Withdraw quantity">
                        <div class="qty-unit">
                            <input type="number" name="QtyReleased[]" class="input num" aria-label="Withdraw quantity" min="1" value="1" required>
                            <span class="unit-after"></span>
                        </div>
                    </td>
                    <td class="ctl r"><button type="button" class="icon-x" data-remove-row aria-label="Remove this line"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="slip-pad">
        <button type="button" class="btn btn-line btn-sm" data-add-row><i class="bi bi-plus-lg" aria-hidden="true"></i> Add another item</button>

        <div class="field" style="margin-top:20px; max-width:520px;">
            <label class="lbl" for="purpose">Purpose</label>
            <div class="with-add">
                <select id="purpose" name="Purpose" class="select" data-choice="purpose" aria-describedby="purpose-help">
                    <option value="">Choose one</option>
                    <?php foreach ($purposes as $p): ?><option value="<?= esc($p, 'attr') ?>" <?= $p === old('Purpose', 'Office use') ? 'selected' : '' ?>><?= esc($p) ?></option><?php endforeach; ?>
                </select>
                <button type="button" class="icon-plus" data-add="purpose" aria-label="Add or edit purposes" title="Add or edit purposes"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
            </div>
            <div class="help" id="purpose-help">What the items are for. Not in the list? Press + to add it, e.g. "Seminar on Nov 20".</div>
        </div>
    </div>

    <div class="form-foot">
        <a href="<?= base_url('withdrawals') ?>" class="btn btn-line">Cancel</a>
        <button type="submit" class="btn btn-amber">Save and update stock</button>
    </div>
</form>

<!-- addRow() and removeRow() live in public/js/app.js, shared with the request form -->

<?= $this->include('partials/choice_dialog') ?>

<?= $this->endSection() ?>
