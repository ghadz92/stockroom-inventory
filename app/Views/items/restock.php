<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?php $low = $item['Qty'] <= $item['ReorderLevel']; ?>

<div class="crumb"><a href="<?= base_url('items') ?>">Items</a> / <?= esc($item['ItemName']) ?> / Stock correction</div>
<div class="head">
    <div>
        <h1>Stock correction: <?= esc($item['ItemName']) ?></h1>
        <p>Only for opening stock or a recount. It goes up right away and is written down below with your note.
            To buy more, make a purchase request instead:
            <a href="<?= base_url('requests/create?item=' . $item['ItemID']) ?>">New purchase request for this item</a>.</p>
    </div>
</div>

<div class="stack max-form">
    <section class="panel" aria-label="Current stock">
        <dl class="details">
            <div><dt>On hand now</dt><dd class="num"><?= $item['Qty'] ?></dd></div>
            <div><dt>Reorder at</dt><dd class="num"><?= $item['ReorderLevel'] ?></dd></div>
            <div><dt>Category</dt><dd><?= esc($item['Category']) ?></dd></div>
            <div><dt>Status</dt><dd>
                <?php if ($item['Qty'] == 0): ?>
                    <span class="pill pill-low">Out of stock</span>
                <?php elseif ($low): ?>
                    <span class="pill pill-warn">Low</span>
                <?php else: ?>
                    <span class="pill pill-ok">In stock</span>
                <?php endif; ?>
            </dd></div>
        </dl>
    </section>

    <form method="post" action="<?= base_url('items/restock') ?>" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="ItemID" value="<?= $item['ItemID'] ?>">

        <div class="panel-body form-grid">
            <div class="field">
                <label class="lbl" for="qty-added">Quantity to add</label>
                <input type="number" id="qty-added" name="QtyAdded" class="input num" min="1" max="100000" required
                       aria-describedby="new-total" data-on-hand="<?= $item['Qty'] ?>"
                       value="<?= esc(old('QtyAdded', $suggested)) ?>" autofocus>
                <!-- Shows what the stock will be after saving -->
                <div class="help" id="new-total" aria-live="polite"></div>
            </div>

            <div class="field">
                <label class="lbl" for="note">Reason</label>
                <input type="text" id="note" name="Note" class="input" maxlength="255" required
                       placeholder="For example: Opening stock, or Recount on Nov 18"
                       value="<?= esc(old('Note')) ?>">
            </div>
        </div>

        <div class="form-foot">
            <a href="<?= base_url('items') ?>" class="btn btn-line">Cancel</a>
            <button type="submit" class="btn btn-amber">Save correction</button>
        </div>
    </form>

    <section class="panel" aria-labelledby="history-t">
        <div class="panel-h"><h2 id="history-t">Recent stock added</h2></div>
        <?php if (empty($history)): ?>
            <div class="empty"><strong>Nothing added yet.</strong>Reviewed deliveries and corrections are listed here with who added them and when.</div>
        <?php else: ?>
            <div class="tbl-wrap">
                <table class="tbl">
                    <thead><tr><th scope="col">Date</th><th scope="col">Added by</th><th scope="col" class="r">Quantity</th><th scope="col">Note</th></tr></thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="num"><?= esc(date('M j, Y g:i A', strtotime($h['RestockDate']))) ?></td>
                                <td><?= esc($h['Fullname']) ?></td>
                                <td class="num r">+<?= $h['QtyAdded'] ?></td>
                                <td class="text-muted"><?= esc($h['Note'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<script {csp-script-nonce}>
// "New total: 11" under the quantity box, updated as you type.
(function () {
    const box  = document.getElementById('qty-added');
    const hint = document.getElementById('new-total');
    const show = () => {
        const add = parseInt(box.value, 10);
        hint.textContent = add > 0 ? 'New total: ' + (Number(box.dataset.onHand) + add) : 'Enter 1 or more.';
    };
    box.addEventListener('input', show);
    show();
})();
</script>

<?= $this->endSection() ?>
