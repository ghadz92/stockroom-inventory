<!-- The "+" beside Category / Unit opens this: the list of that kind, to pick from, add to, and (Admin) rename or delete.
     app.js fills it from requests/choices/category|unit and keeps the dropdowns in step. -->
<dialog class="sheet sheet-mini" id="add-choice" aria-labelledby="add-title" data-url="<?= base_url('requests/choices') ?>/" data-admin="<?= $isAdmin ? '1' : '0' ?>">
    <h2 id="add-title" class="sheet-title add-title">Categories</h2>
    <form class="add-form with-add" novalidate>
        <?= csrf_field() ?>
        <label class="vh" for="add-name">New name</label>
        <input type="text" id="add-name" name="name" class="input" autocomplete="off" placeholder="Add a new one" required>
        <button type="submit" class="btn btn-amber btn-sm">Add</button>
    </form>
    <p class="add-error" role="alert"></p>
    <ul class="opt-list" aria-label="Choose one"></ul>
    <div class="add-actions"><button type="button" class="btn btn-line btn-sm" data-close>Close</button></div>
</dialog>
