<?php
/**
 * The Year and Month drop-downs, for a GET form with data-autosubmit (picking one reloads the page).
 * Used by the bar above a list (list_toolbar) and by the dashboard.
 *
 * Pass in:
 *   $id     a word for the box ids, e.g. 'orderTable'
 *   $years  the years to offer
 *   $year   the year picked now ('' = all years)
 *   $month  the month picked now, '01' to '12' ('' = all months)
 */
?>
<label class="vh" for="<?= $id ?>-year">Year</label>
<select id="<?= $id ?>-year" name="year" class="select">
    <option value="">All years</option>
    <?php foreach ($years as $y): ?>
        <option value="<?= esc($y, 'attr') ?>" <?= (string) $y === $year ? 'selected' : '' ?>><?= esc($y) ?></option>
    <?php endforeach; ?>
</select>

<label class="vh" for="<?= $id ?>-month">Month</label>
<select id="<?= $id ?>-month" name="month" class="select">
    <option value="">All months</option>
    <?php for ($m = 1; $m <= 12; $m++): ?>
        <?php $mm = sprintf('%02d', $m); ?>
        <option value="<?= $mm ?>" <?= $mm === $month ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
    <?php endfor; ?>
</select>
