<?php
/**
 * Summary cards: icon, big number, label, one line of context.
 * $figures = list of ['count', 'label', 'icon', 'note', 'state' => '' | 'hot' | 'bad' | 'clear', 'url' => optional].
 * A card with a url is a link; 'clear' swaps the icon for a check. Used by the dashboard and the item lists.
 */
?>
<nav class="figures<?= count($figures) === 3 ? ' figures-3' : '' ?>" aria-label="Summary">
    <?php foreach ($figures as $f): ?>
        <?php
        $state = $f['state'] ?? '';
        $tag   = isset($f['url']) ? 'a' : 'div';
        $href  = isset($f['url']) ? ' href="' . (strpos($f['url'], '#') === 0 ? esc($f['url'], 'attr') : base_url($f['url'])) . '"' : '';
        ?>
        <<?= $tag . $href ?> class="fig<?= $state ? ' is-' . $state : '' ?>">
            <span class="fig-i" aria-hidden="true"><i class="bi bi-<?= $state === 'clear' ? 'check2' : $f['icon'] ?>"></i></span>
            <b class="num"><?= number_format((int) $f['count']) ?></b>
            <span class="fig-l"><?= esc($f['label']) ?></span>
            <small><?= esc($f['note']) ?></small>
        </<?= $tag ?>>
    <?php endforeach; ?>
</nav>
