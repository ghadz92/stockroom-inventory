<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="crumb"><a href="<?= base_url('acceptance') ?>">Acceptance</a> / <a href="<?= base_url('acceptance/view/' . $acceptance['AcceptanceID']) ?>"><?= esc($acceptance['PONumber']) ?></a> / Review</div>
<div class="head">
    <div>
        <h1>Review delivery for <?= esc($acceptance['PONumber']) ?></h1>
        <p>From <?= esc($acceptance['SupplierName']) ?>, received <?= esc(date('M j, Y', strtotime($acceptance['AcceptanceDate']))) ?>.</p>
    </div>
</div>

<div class="notice notice-info">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>Check each item and enter how many are <b>damaged</b> (leave 0 when all are good). The good ones are added to the
        stockroom when you save, so they can be withdrawn. Damaged ones are not added and are still owed by the supplier.
        This cannot be changed after saving.</span>
</div>

<form method="post" action="<?= base_url('acceptance/review') ?>" class="panel">
    <?= csrf_field() ?>
    <input type="hidden" name="AcceptanceID" value="<?= (int) $acceptance['AcceptanceID'] ?>">

    <div class="tbl-wrap">
        <table class="tbl tbl-cards cards-rev">
            <thead>
                <tr>
                    <th scope="col">Item code</th>
                    <th scope="col">Item</th>
                    <th scope="col" class="r">Delivered</th>
                    <th scope="col" class="r">On hand now</th>
                    <th scope="col" class="col-150">How many damaged</th>
                    <th scope="col">What is wrong (if damaged)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td class="num text-muted" data-label="Item code"><?= esc($d['ItemCode']) ?></td>
                        <td><?= esc($d['ItemName']) ?> <small class="text-muted"><?= esc($d['Unit']) ?></small>
                            <input type="hidden" name="LineID[]" value="<?= (int) $d['AcceptanceDetailsID'] ?>"></td>
                        <td class="num r" data-label="Delivered"><?= (int) $d['QtyAccepted'] ?></td>
                        <td class="num r" data-label="On hand now"><?= (int) $d['OnHand'] ?></td>
                        <td class="ctl" data-label="How many damaged">
                            <?php $pos = array_search((string) $d['AcceptanceDetailsID'], array_map('strval', (array) old('LineID')), true); ?>
                            <input type="number" name="Damaged[]" class="input" min="0" max="<?= (int) $d['QtyAccepted'] ?>" step="1"
                                   value="<?= esc($pos === false ? '0' : (old('Damaged')[$pos] ?? '0'), 'attr') ?>"
                                   aria-label="How many <?= esc($d['ItemName'], 'attr') ?> are damaged">
                        </td>
                        <td class="ctl" data-label="What is wrong">
                            <input type="text" name="DamageNote[]" class="input" maxlength="255" placeholder="Only if some are damaged"
                                   value="<?= esc($pos === false ? '' : (old('DamageNote')[$pos] ?? ''), 'attr') ?>"
                                   aria-label="What is wrong with the damaged <?= esc($d['ItemName'], 'attr') ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <details class="panel-body" <?= old('Extra') ? 'open' : '' ?>>
        <summary><strong>Something else came in this delivery? (optional)</strong></summary>
        <p class="help">For items that were delivered but are not on the purchase order. Pick an item already on the list to add to its stock,
            or leave it on "New item" and fill in the details to add it to the Items list. Empty rows are ignored.</p>
        <div class="tbl-wrap">
            <table class="tbl tbl-cards cards-extra">
                <thead><tr><th scope="col">Item</th><th scope="col">New item name</th><th scope="col">Category</th><th scope="col">Unit</th>
                    <th scope="col">Code</th><th scope="col">Reorder</th><th scope="col" class="col-110">Qty</th></tr></thead>
                <tbody>
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <tr>
                            <td class="ctl" data-label="Item"><select name="Extra[<?= $i ?>][ItemID]" class="select" aria-label="Item for extra row <?= $i + 1 ?>">
                                <option value="">New item</option>
                                <?php foreach ($items as $it): ?>
                                    <option value="<?= (int) $it['ItemID'] ?>" <?= (string) old("Extra.$i.ItemID") === (string) $it['ItemID'] ? 'selected' : '' ?>><?= esc($it['ItemName']) ?> (<?= esc($it['Unit']) ?>)</option>
                                <?php endforeach; ?>
                            </select></td>
                            <td class="ctl" data-label="New item name"><input type="text" name="Extra[<?= $i ?>][Name]" class="input" maxlength="100" aria-label="New item name" value="<?= esc(old("Extra.$i.Name")) ?>"></td>
                            <td class="ctl" data-label="Category"><div class="with-add">
                                <select name="Extra[<?= $i ?>][Category]" class="select" data-choice="category" aria-label="Category">
                                    <option value="">Category</option>
                                    <?php foreach ($categories as $c): ?><option value="<?= esc($c, 'attr') ?>" <?= $c === old("Extra.$i.Category") ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?>
                                </select>
                                <button type="button" class="icon-plus" data-add="category" aria-label="Add or edit categories" title="Add or edit categories"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                            </div></td>
                            <td class="ctl" data-label="Unit"><div class="with-add">
                                <select name="Extra[<?= $i ?>][Unit]" class="select" data-choice="unit" aria-label="Unit">
                                    <option value="">Unit</option>
                                    <?php foreach ($units as $u): ?><option value="<?= esc($u, 'attr') ?>" <?= $u === old("Extra.$i.Unit") ? 'selected' : '' ?>><?= esc($u) ?></option><?php endforeach; ?>
                                </select>
                                <button type="button" class="icon-plus" data-add="unit" aria-label="Add or edit units" title="Add or edit units"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                            </div></td>
                            <td class="ctl" data-label="Code"><input type="text" name="Extra[<?= $i ?>][Code]" class="input" maxlength="30" aria-label="Item code" value="<?= esc(old("Extra.$i.Code")) ?>"></td>
                            <td class="ctl" data-label="Reorder"><input type="number" name="Extra[<?= $i ?>][Reorder]" class="input num" min="0" aria-label="Reorder level" value="<?= esc(old("Extra.$i.Reorder", '0')) ?>"></td>
                            <td class="ctl" data-label="Quantity"><input type="number" name="Extra[<?= $i ?>][Qty]" class="input num" min="1" max="100000" aria-label="Quantity" value="<?= esc(old("Extra.$i.Qty")) ?>"></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </details>

    <div class="form-foot">
        <a href="<?= base_url('acceptance') ?>" class="btn btn-line">Review later</a>
        <button type="submit" class="btn btn-amber">Save review and add to stock</button>
    </div>
</form>

<?= $this->include('partials/choice_dialog') ?>

<?= $this->endSection() ?>
