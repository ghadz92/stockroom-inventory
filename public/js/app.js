// Stockroom page behaviour. Plain JS, no libraries. Loaded at the end of layout.php.
// The saved sidebar size is applied earlier by partials/theme_head.php, so the menu does not jump.

// ===== Sidebar: minimize to icons / maximize to labels =====
// The handle on the menu's edge (shown when the pointer is over the menu), or the [ key.
document.querySelectorAll('.collapse-btn').forEach(btn => {
    const root = document.documentElement;
    const sync = () => {
        const open = root.dataset.rail === 'expanded';
        const label = open ? 'Collapse menu' : 'Expand menu';
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', label);
        btn.dataset.tip = label + ' · Shortcut: [';
    };
    const toggle = () => {
        const open = root.dataset.rail !== 'expanded';
        if (open) { root.dataset.rail = 'expanded'; } else { delete root.dataset.rail; }
        try { localStorage.setItem('rail', open ? 'expanded' : 'collapsed'); } catch (e) {}
        sync();
    };
    btn.addEventListener('click', toggle);
    document.addEventListener('keydown', e => {
        const t = e.target;
        const typing = t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName);
        if (e.key === '[' && !typing && !e.ctrlKey && !e.altKey && !e.metaKey && !matchMedia('(max-width: 760px)').matches) {
            e.preventDefault();
            toggle();
        }
    });
    sync();

    // The first time on this browser, leave the handle showing for a few seconds so people notice it.
    try {
        if (!localStorage.getItem('railHint')) {
            btn.classList.add('hint');
            setTimeout(() => btn.classList.remove('hint'), 6000);
            localStorage.setItem('railHint', '1');
        }
    } catch (e) {}
});

// ===== Small menu: the label beside an icon on hover or keyboard focus =====
// One fixed label for the whole menu, so the menu's own scroll edge cannot cut it off.
// Text comes from the link's name, e.g. aria-label "Requests, 2 waiting" -> "Requests" + "2 waiting".
(() => {
    const tip = document.querySelector('.rail-tip');
    const rail = document.querySelector('.rail');
    if (!tip || !rail) { return; }
    const small = () => document.documentElement.dataset.rail !== 'expanded' && !matchMedia('(max-width: 760px)').matches;
    let timer = null;
    let warmUntil = 0;   // just moved from one icon to the next: show the next label straight away

    const hide = () => {
        clearTimeout(timer);
        if (!tip.hidden) { warmUntil = Date.now() + 300; }
        tip.hidden = true;
        tip.classList.remove('on');
    };
    const show = el => {
        clearTimeout(timer);
        if (!small() && !el.classList.contains('rail-toggle')) { return hide(); }   // the handle's label shows in both sizes
        const name = el.dataset.tip || el.getAttribute('aria-label') || '';
        const [title, ...rest] = name.split(el.dataset.tip ? ' · ' : ', ');
        tip.querySelector('b').textContent = title;
        tip.querySelector('small').textContent = rest.join(', ');
        timer = setTimeout(() => {
            const r = el.getBoundingClientRect();
            tip.hidden = false;
            tip.style.left = (Math.max(rail.getBoundingClientRect().right, r.right) + 8) + 'px';
            tip.style.top = (r.top + r.height / 2) + 'px';
            requestAnimationFrame(() => tip.classList.add('on'));
        }, Date.now() < warmUntil ? 0 : 80);   // a short wait, so it does not flash while the mouse passes by
    };

    [...rail.querySelectorAll('a, button, .av'), ...document.querySelectorAll('.rail-toggle')].forEach(el => {
        el.addEventListener('mouseenter', () => show(el));
        el.addEventListener('mouseleave', hide);
        el.addEventListener('focus', () => show(el));
        el.addEventListener('blur', hide);
        el.addEventListener('click', hide);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { hide(); } });
    rail.addEventListener('scroll', hide);
    addEventListener('resize', hide);
})();

// ===== Toast (success flash): close button, and it leaves by itself after 6 seconds =====
document.querySelectorAll('.toast-note').forEach(toast => {
    const close = () => toast.remove();
    toast.querySelector('[data-dismiss]')?.addEventListener('click', close);
    let timer = setTimeout(close, 6000);
    toast.addEventListener('mouseenter', () => clearTimeout(timer));          // reading it? keep it
    toast.addEventListener('mouseleave', () => { timer = setTimeout(close, 3000); });
});

// ===== Phones: "More" in the tab bar opens the sheet with the other pages, the user and Log out =====
// A native <dialog>: showModal() keeps focus inside, Escape closes it, and focus goes back to "More" on close.
(() => {
    const sheet = document.getElementById('more-sheet');
    const more  = document.querySelector('.rail-more');
    if (! sheet || ! more || ! sheet.showModal) { return; }
    more.addEventListener('click', () => { sheet.showModal(); more.setAttribute('aria-expanded', 'true'); });
    sheet.addEventListener('close', () => { more.setAttribute('aria-expanded', 'false'); more.focus(); });
    sheet.addEventListener('click', e => {   // a tap on the dimmed backdrop (outside the sheet's box) or on Close
        const r = sheet.getBoundingClientRect();
        const outside = e.clientY < r.top || e.clientX < r.left || e.clientX > r.right;
        if (outside || e.target.closest('[data-close]')) { sheet.close(); }
    });
    more.setAttribute('aria-expanded', 'false');
})();

// ===== Number fields: the matching on-screen keyboard (digits only, or digits with a decimal point) =====
document.querySelectorAll('input[type="number"]:not([inputmode])').forEach(box => {
    box.inputMode = /\./.test(box.getAttribute('step') || '') ? 'decimal' : 'numeric';
});

// ===== List toolbars: picking a Year / Month / Category or the "low only" switch searches right away =====
document.querySelectorAll('form[data-autosubmit] select, form[data-autosubmit] input[type="checkbox"]')
    .forEach(box => box.addEventListener('change', () => box.form.submit()));

// ===== Tabs (role="tablist"): click or arrow keys; panels follow aria-controls =====
document.querySelectorAll('[role="tablist"]').forEach(list => {
    const tabs = [...list.querySelectorAll('[role="tab"]')];
    const select = tab => tabs.forEach(t => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) { panel.hidden = ! on; }
    });
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => select(t));
        t.addEventListener('keydown', e => {
            const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
            if (d) { const next = tabs[(i + d + tabs.length) % tabs.length]; select(next); next.focus(); }
        });
    });
    // A link to #tab-… (e.g. the dashboard cards) opens that tab and shows its panel from the top.
    const fromHash = () => {
        const t = tabs.find(t => '#' + t.id === location.hash);
        if (t) { select(t); (list.closest('section') || list).scrollIntoView({ block: 'start' }); }
    };
    fromHash();
    addEventListener('hashchange', fromHash);
});

// ===== FORMS WITH ITEM ROWS (New Request, Release Items) =====
// Copy the last row of the table and empty it, so the user can type a new line.
function addRow() {
    const rows = document.getElementById('rows');
    const copy = rows.rows[rows.rows.length - 1].cloneNode(true);
    copy.querySelectorAll('input').forEach(box => box.value = '');
    copy.querySelectorAll('.price-box').forEach(box => box.dataset.auto = '1');
    copy.querySelectorAll('select').forEach(box => { box.value = ''; delete box.dataset.newName; });
    copy.querySelectorAll('.picker').forEach(p => p.remove());   // the copied search box has no events: build a fresh one
    rows.appendChild(copy);
    copy.querySelectorAll('select[data-picker]').forEach(itemPicker);
    refreshRows();
}

// The buttons carry data-add-row / data-remove-row instead of inline onclick, which the page's CSP blocks.
document.addEventListener('click', e => {
    const add = e.target.closest('[data-add-row]');
    const del = e.target.closest('[data-remove-row]');
    if (add) { addRow(); }
    if (del) { removeRow(del); }
});

// A form with data-confirm asks first; Cancel stops the submit.
document.addEventListener('submit', e => {
    const msg = e.target.dataset && e.target.dataset.confirm;
    if (msg && !confirm(msg)) { e.preventDefault(); }
});

// Delete a row, but never the last remaining one.
function removeRow(button) {
    const rows = document.getElementById('rows');
    if (rows.rows.length > 1) {
        button.closest('tr').remove();
        refreshRows();
    }
}

// Runs every time a row changes.
//   1. An item picked on one row is greyed out on the other rows, so it cannot be picked twice.
//   2. On the release form each item carries data-qty (how many are left),
//      so the quantity box refuses a bigger number.
//   3. On the request and PO forms: row numbers, the item's unit, and the line and grand totals.
//      A row without a quantity box (the PO form) keeps its quantity in data-qty on the <tr>.
function refreshRows() {
    const rows = document.getElementById('rows');
    if (! rows) { return; }   // this page has no item rows

    // Item pickers only: the new-item Unit and Category dropdowns are selects too
    const selects = [...rows.querySelectorAll('select:not([data-choice]):not([data-cat-filter])')];
    const picked = selects.map(select => select.value).filter(value => value);

    selects.forEach(select => {
        [...select.options].forEach(option => {
            option.disabled = option.value !== '' && option.value !== select.value && picked.includes(option.value);
        });

        const row    = select.closest('tr');
        // Request form: Qty[]. Release form: QtyReleased[]. (Looking only for Qty[] left the release
        // form without its limit and stopped this function with an error.)
        const qtyBox = row.querySelector('input[name="Qty[]"], input[name="QtyReleased[]"]');
        const left   = select.selectedOptions[0] ? select.selectedOptions[0].dataset.qty : undefined;

        if (qtyBox) {
            if (left === undefined) {
                qtyBox.removeAttribute('max');
            } else {
                qtyBox.max = left;
            }
        }

        // Release form: the Stock column (on hand now) and the unit after the quantity box
        const stock = row.querySelector('.stock-cell');
        const unit  = select.selectedOptions[0]?.dataset.unit || '';
        if (stock) { stock.textContent = left === undefined ? '' : left + ' ' + unit; }
        const after = row.querySelector('.unit-after');
        if (after) { after.textContent = left === undefined ? '' : unit; }

        // New request: an item asked for as new gets a "New" tag, a Unit box (Unit column) and a Category line, and sends its name
        const newBox = row.querySelector('input[name="NewName[]"]');
        if (newBox) {
            const newName = select.value ? '' : (select.dataset.newName || '');
            newBox.value = newName;
            row.querySelector('.new-item').hidden = ! newName;
            row.querySelector('.picker')?.classList.toggle('is-new', !! newName);
            row.querySelector('.unit-text').hidden = !! newName;
            row.querySelector('.new-unit').hidden = ! newName;
            row.querySelectorAll('[name="NewUnit[]"], [name="NewCategory[]"]').forEach(x => {
                x.required = !! newName;
                if (! newName) { x.value = ''; }
            });
        }
    });

    // Request and PO forms only: they have a price box on each row
    const grand = document.getElementById('grand-total');
    if (! grand) { return; }

    let sum = 0;
    [...rows.rows].forEach((row, i) => {
        const select   = row.querySelector('select[data-picker]');
        const option   = select?.selectedOptions[0];
        const priceBox = row.querySelector('.price-box');

        // The last price paid fills in by itself, until the user types their own price
        if (select && priceBox.dataset.auto === '1') { priceBox.value = option?.dataset.price || ''; }

        const qty   = row.querySelector('input[name="Qty[]"]')?.value ?? row.dataset.qty;
        const total = (parseInt(qty) || 0) * (parseFloat(priceBox.value) || 0);
        sum += total;

        row.querySelector('.row-no').textContent = i + 1;
        if (select) {   // (the request form's cell also holds the new item's Unit box, so only its text part is written)
            const cell = row.querySelector('.unit-cell');
            (cell.querySelector('.unit-text') || cell).textContent = option?.dataset.unit || '';
        }
        row.querySelector('.line-total').textContent = peso(total);
    });
    grand.textContent = peso(sum);
}

// 4655 -> "Php 4,655.00", the way the paper form writes money
function peso(n) {
    return 'Php ' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ===== Picker: a dropdown you can type in to search (item boxes on New request / Release, and Withdrawn by) =====
// The <select> stays in the page, hidden, and is still what the form sends. Picking a suggestion sets it
// and fires its "change", so refreshRows() fills the unit, price and totals as before.
// Items used on another row are already disabled by refreshRows(); the list shows them greyed out.
let pickerCount = 0;
function itemPicker(select) {
    const id   = 'picker-' + (++pickerCount);
    const wrap = document.createElement('div');
    wrap.className = 'picker';
    wrap.innerHTML = `<input type="text" class="input picker-box" role="combobox" aria-autocomplete="list" aria-expanded="false"
        aria-controls="${id}" autocomplete="off" spellcheck="false">
        <ul class="picker-list" id="${id}" role="listbox" hidden></ul>`;
    const box  = wrap.querySelector('input');
    const list = wrap.querySelector('ul');
    // data-picker="..." = the box's hint, data-picker-list="..." = the list's name (default: items)
    box.placeholder = select.dataset.picker || 'Type to search items';
    list.setAttribute('aria-label', select.dataset.pickerList || 'Items');
    // A <label for="..."> moves to the new box; otherwise the select's own aria-label is used
    const label = select.id ? document.querySelector(`label[for="${select.id}"]`) : null;
    if (label) { box.id = select.id + '-box'; label.htmlFor = box.id; } else { box.setAttribute('aria-label', select.getAttribute('aria-label') || 'Item'); }
    // A hidden box cannot show the "please fill in" message, so the text box does instead.
    // data-required remembers it for rows copied by addRow() from an already-changed row.
    if (select.required) { select.dataset.required = '1'; }
    box.required    = select.dataset.required === '1';
    select.required = false;
    select.hidden   = true;
    select.after(wrap);

    const LIMIT = 50;          // drawing thousands of rows is slow; typing narrows it down
    const items = [...select.options].filter(o => o.value);
    const name  = o => o.dataset.name || o.textContent.trim();   // release form: the name without "(6 left)"
    const esc   = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
    const mark  = (text, words) => {   // the typed words in bold-amber
        if (! words.length) { return esc(text); }
        const re = new RegExp('(' + words.map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')', 'gi');
        return text.split(re).map((part, i) => i % 2 ? '<mark>' + esc(part) + '</mark>' : esc(part)).join('');
    };
    const usedOnRow = value => [...document.querySelectorAll('#rows select[data-picker]')].findIndex(s => s !== select && s.value === value) + 1;
    let shown  = [];
    let active = -1;

    // data-new-name = a name asked for as a new item (New request form, data-picker-new); the select stays empty
    const showChosen = () => {
        const newName = select.dataset.newName || '';
        box.value = select.value ? name(select.selectedOptions[0]) : newName;
        box.setCustomValidity(select.value || newName || ! box.required ? '' : 'Pick one from the list.');
    };
    const place = () => {   // fixed on the page, so the table's sideways scroll cannot cut it off
        const r = box.getBoundingClientRect();
        // Phones: the screen's width, and only the part above the on-screen keyboard (visualViewport)
        const phone = matchMedia('(max-width: 760px)').matches;
        const vh    = phone && window.visualViewport ? visualViewport.height : innerHeight;
        const below = vh - r.bottom;
        const up    = below < 300 && r.top > below;
        list.style.left  = (phone ? 12 : r.left) + 'px';
        list.style.width = (phone ? innerWidth - 24 : Math.max(r.width, 300)) + 'px';
        list.style.maxHeight = phone ? Math.max(160, Math.min(vh * 0.5, (up ? r.top : below) - 12)) + 'px' : '';
        if (up) {
            list.style.top = ''; list.style.bottom = (innerHeight - r.top + 4) + 'px';
        } else {
            list.style.bottom = ''; list.style.top = (r.bottom + 4) + 'px';
        }
    };
    const close = () => { list.hidden = true; box.setAttribute('aria-expanded', 'false'); box.removeAttribute('aria-activedescendant'); };
    const light = () => {
        list.querySelectorAll('[role=option]').forEach((li, i) => li.classList.toggle('on', i === active));
        const li = document.getElementById(id + '-' + active);
        if (li) { box.setAttribute('aria-activedescendant', li.id); li.scrollIntoView({ block: 'nearest' }); } else { box.removeAttribute('aria-activedescendant'); }
    };
    const draw = () => {
        // The box still showing the chosen item's name = show the whole list, not just that item
        const words = select.value && box.value === name(select.selectedOptions[0]) ? [] : box.value.toLowerCase().split(/\s+/).filter(Boolean);
        const cat   = (select.closest('tr')?.querySelector('[data-cat-filter]')?.value || '').toLowerCase();   // release form: this line's category
        const hits  = items.filter(o => {
            if (cat && (o.dataset.cat || '').toLowerCase() !== cat) { return false; }
            const hay = (name(o) + ' ' + o.dataset.code + ' ' + o.dataset.cat).toLowerCase();
            return words.every(w => hay.includes(w));
        });
        shown = hits.slice(0, LIMIT);
        // Not an exact item name? Offer it as a new item, below the matches, so an existing item is picked first.
        const typed  = box.value.trim().replace(/\s+/g, ' ');
        const canAdd = select.dataset.pickerNew !== undefined && words.length && typed.length <= 100
            && ! items.some(o => [name(o), o.dataset.code].some(v => v && v.toLowerCase() === typed.toLowerCase()));   // an exact name or code is that item
        if (canAdd) { shown.push({ isNew: true, name: typed }); }
        list.innerHTML = shown.filter(o => ! o.isNew).map((o, i) => {
            const left = o.dataset.qty !== undefined ? o.dataset.qty + ' ' + (o.dataset.unit || '') + ' left' : o.dataset.unit;   // release form: stock on hand
            const meta = [o.dataset.note, o.dataset.code, o.dataset.cat, left].filter(Boolean).join(' · ');
            return `<li role="option" id="${id}-${i}" aria-selected="${o.value === select.value}"${o.disabled ? ' aria-disabled="true"' : ''}>`
                + `<b>${mark(name(o), words)}</b><small>${o.disabled ? 'on row ' + usedOnRow(o.value) + (meta ? ' · ' : '') : ''}${mark(meta, words)}</small></li>`;
        }).join('')
            + (hits.length > LIMIT ? `<li class="picker-note">Keep typing to narrow down: ${hits.length - LIMIT} more</li>` : '')
            + (hits.length ? '' : `<li class="picker-note">No item matches “${esc(box.value)}”</li>`)
            + (canAdd ? `<li role="option" id="${id}-${shown.length - 1}" class="picker-add" aria-selected="${typed === select.dataset.newName}">`
                + `<b>+ Request “${esc(typed)}” as a new item</b><small>Not on the Items list yet: it joins the stockroom when its delivery is reviewed</small></li>` : '');
        active = shown.findIndex(o => o.value === select.value && ! o.disabled);
        if (active < 0 && words.length) { active = shown.findIndex(o => ! o.disabled); }
        list.hidden = false;
        box.setAttribute('aria-expanded', 'true');
        place();
        light();
    };
    const move = step => {
        if (list.hidden) { return draw(); }
        for (let i = active + step; i >= 0 && i < shown.length; i += step) {
            if (! shown[i].disabled) { active = i; break; }
        }
        light();
    };
    const choose = i => {
        const o = shown[i];
        if (! o || o.disabled) { return; }
        if (o.isNew) { select.value = ''; select.dataset.newName = o.name; } else { select.value = o.value; delete select.dataset.newName; }
        select.dispatchEvent(new Event('change', { bubbles: true }));
        showChosen();
        close();
    };

    box.addEventListener('focus', () => { box.select(); draw(); });
    box.addEventListener('click', () => { if (list.hidden) { draw(); } });
    box.addEventListener('input', draw);
    box.addEventListener('keydown', e => {
        if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
        else if (e.key === 'Enter' && ! list.hidden) { e.preventDefault(); choose(active); }   // never sends the form with a half-typed item
        else if (e.key === 'Escape') { if (list.hidden) { showChosen(); } else { close(); } }
    });
    box.addEventListener('blur', () => {
        close();
        if (box.value.trim() === '' && (select.value || select.dataset.newName)) {   // cleared on purpose: no item on this row
            select.value = '';
            delete select.dataset.newName;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        showChosen();   // a half-typed word goes back to the chosen item's name
    });
    list.addEventListener('mousedown', e => e.preventDefault());   // keep the focus in the box while clicking
    list.addEventListener('click', e => {
        const li = e.target.closest('[role=option]');
        if (li) { choose(Number(li.id.slice(id.length + 1))); }
    });
    addEventListener('scroll', () => { if (! list.hidden) { place(); } }, true);
    addEventListener('resize', () => { if (! list.hidden) { place(); } });
    window.visualViewport?.addEventListener('resize', () => { if (! list.hidden) { place(); } });   // the phone keyboard opening or closing
    showChosen();
}
document.querySelectorAll('select[data-picker]').forEach(itemPicker);

if (document.getElementById('rows')) {
    const rows = document.getElementById('rows');
    // A price box that is still empty follows the item picked; once typed in, it is left alone
    rows.querySelectorAll('.price-box').forEach(box => {
        const last = box.closest('tr').querySelector('select[data-picker]')?.selectedOptions[0]?.dataset.price || '';
        box.dataset.auto = box.value === '' || box.value === last ? '1' : '';
    });
    rows.addEventListener('change', refreshRows);
    rows.addEventListener('input', e => {
        if (e.target.classList.contains('price-box')) { e.target.dataset.auto = ''; }
        if (e.target.matches('input[type=number]')) { refreshRows(); }
    });
    refreshRows();
}

// ===== Items page: tick items for Restock =====
// The ticked IDs live in the address (items?sel=12,40,7) and the server draws them on top, so a search, filter,
// page change, reload or Back never loses them. A tab copy (sessionStorage) brings them back after Edit / Delete.
const pickTable = document.querySelector('#itemTable[data-select]');
if (pickTable) {
    const KEY = 'restockSel';
    const picked = pickTable.querySelector('#picked');
    const list = pickTable.querySelector('#list');
    const status = document.getElementById('pick-status');
    const go = document.getElementById('restock-go');
    const params = new URLSearchParams(location.search);
    const ids = new Set((params.get('sel') || '').split(',').filter(id => /^\d+$/.test(id)));
    const store = value => { try { value === null ? sessionStorage.removeItem(KEY) : sessionStorage.setItem(KEY, value); } catch (e) { /* storage off: the address still keeps it */ } };
    let saved = null;
    try { saved = sessionStorage.getItem(KEY); } catch (e) { /* storage off */ }

    if (! params.has('sel') && saved) {               // came back without the selection (after Edit, a menu link...)
        params.set('sel', saved);
        location.replace(location.pathname + '?' + params);
    } else if (params.has('sel')) {
        store([...ids].join(','));
    }

    const withSel = (href, name) => {
        const url = new URL(href, location.href);
        ids.size ? url.searchParams.set(name, [...ids].join(',')) : url.searchParams.delete(name);
        return url.pathname + url.search;
    };
    const sync = () => {
        const value = [...ids].join(',');
        document.querySelectorAll('input[name="sel"]').forEach(box => { box.value = value; });
        const here = new URLSearchParams(location.search);
        here.set('sel', value);                       // sel= (empty) means "none on purpose", so the tab copy is not restored
        history.replaceState(null, '', location.pathname + '?' + here);
        document.querySelectorAll('nav.foot a, a[data-clear]').forEach(a => { a.href = withSel(a.href, 'sel'); });
        go.href = withSel(go.href, 'items');
        go.querySelector('.restock-count').textContent = ids.size ? ' · ' + ids.size : '';
        picked.querySelector('.picked-n').textContent = ids.size;
        picked.hidden = ids.size === 0;
        store(value);
    };

    pickTable.addEventListener('change', e => {
        const box = e.target.closest('.pick');
        if (! box) { return; }
        const row = box.closest('tr');
        const id = row.dataset.id;
        const inList = list.querySelector(`tr[data-id="${id}"]`);
        if (box.checked) {                            // from the list: hide it there, show a copy on top (by name)
            ids.add(id);
            const copy = row.cloneNode(true);
            copy.hidden = false;
            copy.querySelector('.pick').checked = true;
            const after = [...picked.querySelectorAll('tr[data-id]')].find(r => r.dataset.name.localeCompare(row.dataset.name) > 0);
            picked.insertBefore(copy, after || null);
            row.hidden = true;
            copy.querySelector('.pick').focus();
            status.textContent = `${row.dataset.name} added to Restock (${ids.size} selected)`;
        } else {                                      // from the top: back into the list if it is on this page
            ids.delete(id);
            row.remove();
            if (inList) { inList.hidden = false; inList.querySelector('.pick').checked = false; inList.querySelector('.pick').focus(); }
            status.textContent = `${row.dataset.name} taken off Restock (${ids.size} selected)`;
        }
        sync();
    });

    go.addEventListener('click', () => store(null));  // the PR takes them; Back still shows them (the address has them)
}

// ===== Read-only tables on phones: label each cell from its column header, so the CSS can stack rows as cards =====
// (Tables with .tbl-cards are labelled in their views; a cell with colspan, such as a group heading, is left alone.)
document.querySelectorAll('table.tbl:not(.tbl-cards)').forEach(table => {
    const heads = [...(table.tHead?.rows[table.tHead.rows.length - 1]?.cells ?? [])]
        .map(th => th.classList.contains('vh') || /^actions?$/i.test(th.textContent.trim()) ? '' : th.textContent.trim());   // no "Actions" caption: the buttons speak for themselves
    if (! heads.length) { return; }
    table.classList.add('tbl-stack');
    table.querySelectorAll('tbody tr').forEach(tr => {
        let col = 0, titled = false;
        [...tr.cells].forEach(td => {
            if (td.colSpan > 1) { col += td.colSpan; return; }
            if (heads[col]) { td.dataset.label = heads[col]; }
            if (! titled && ! td.classList.contains('pick-cell')) { td.classList.add('stack-title'); titled = true; }
            col++;
        });
    });
});

// ===== New request: the "+" beside Category / Unit opens the list of that kind =====
// Click a name to use it. Add a new one at the top. Admin: pencil renames (items with it change too), bin deletes (only if no item has it).
// Every answer brings the whole list plus a new CSRF token (it changes after each request), so the page redraws from that.
(function () {
    const dlg = document.getElementById('add-choice');
    if (! dlg) { return; }
    const form  = dlg.querySelector('.add-form');
    const input = form.elements.name;
    const list  = dlg.querySelector('.opt-list');
    const error = dlg.querySelector('.add-error');
    const admin = dlg.dataset.admin === '1';
    let kind = '', target = null, current = [];

    const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) { e.className = cls; } if (text !== undefined) { e.textContent = text; } return e; };
    const icon = (name, label, cls, onClick) => {
        const b = el('button', 'opt-btn ' + (cls || ''));
        b.type = 'button';
        b.title = label;
        b.setAttribute('aria-label', label);
        b.innerHTML = '<i class="bi bi-' + name + '" aria-hidden="true"></i>';
        b.addEventListener('click', onClick);
        return b;
    };
    const MAX    = { category: 50, unit: 20, mode: 50, delivery: 150, payment: 150, fund: 50, purpose: 100, reqpurpose: 255, orderpurpose: 255, supplier: 100, place: 100, quote: 50, notedby: 100, notedpos: 100, poapprover: 100, poapproverpos: 100, reqposition: 100, reqapprover: 100, reqapproverpos: 100 };
    const TITLE  = { category: 'Categories', unit: 'Units', mode: 'Modes of procurement', delivery: 'Delivery terms', payment: 'Payment terms', fund: 'Sources of fund', purpose: 'Withdrawal purposes', reqpurpose: 'Request purposes', orderpurpose: 'Order purposes', supplier: 'Suppliers', place: 'Places of delivery', quote: 'Quote numbers', notedby: 'Noted by', notedpos: 'Noted by: positions', poapprover: 'Signed by (PO)', poapproverpos: 'Signed by: positions (PO)', reqposition: 'Requester designations', reqapprover: 'Approved by (request)', reqapproverpos: 'Approver designations (request)' };
    const max    = () => MAX[kind];
    let noun = 'item';
    const dropdown = () => target;   // the select beside the "+" that was clicked

    async function call(path, body) {
        const opt = { headers: { 'X-Requested-With': 'XMLHttpRequest' } };
        if (body) {
            const fd = new FormData();
            const t  = document.querySelector('input[name="csrf_test_name"]');
            fd.append(t.name, t.value);
            Object.keys(body).forEach(k => fd.append(k, body[k]));
            opt.method = 'POST';
            opt.body   = fd;
        }
        let data;
        try {
            data = await (await fetch(dlg.dataset.url + kind + path, opt)).json();
        } catch (err) {
            return { error: 'Could not reach the server. Try again.' };
        }
        if (data.csrf) { document.querySelectorAll('input[name="csrf_test_name"]').forEach(i => { i.value = data.csrf; }); }
        return data;
    }

    // Redraw the list, and every dropdown of this kind on the page (a renamed value keeps its place in the rows that had it)
    function apply(data) {
        if (! data.items) { return; }
        current = data.items;
        noun = data.noun || noun;
        // A renamed category: the item boxes on this page carry the old name (the withdrawal form filters on it)
        if (kind === 'category' && data.old !== undefined) {
            document.querySelectorAll('select[data-picker] option').forEach(o => { if ((o.dataset.cat || '').toLowerCase() === data.old.toLowerCase()) { o.dataset.cat = data.name; } });
        }
        document.querySelectorAll('select[data-choice="' + kind + '"]').forEach(s => {
            const want = data.old !== undefined && s.value === data.old ? data.name : s.value;
            s.replaceChildren(s.options[0], ...current.map(i => new Option(i.name, i.name)));
            s.value = current.some(i => i.name === want) ? want : '';
        });
        render();
    }

    function render() {
        error.textContent = '';
        const chosen = dropdown().value;
        if (! current.length) { list.replaceChildren(el('li', 'opt-empty', 'Nothing here yet. Add the first one above.')); return; }
        list.replaceChildren(...current.map(i => {
            const li   = el('li', 'opt' + (i.name === chosen ? ' is-current' : ''));
            const pick = el('button', 'opt-name', i.name);
            pick.type  = 'button';
            pick.addEventListener('click', () => { dropdown().value = i.name; dropdown().dispatchEvent(new Event('change', { bubbles: true })); dlg.close(); });
            li.append(pick);
            if (i.used) { li.append(el('span', 'opt-used', i.used + (i.used === 1 ? ' ' + noun : ' ' + noun + 's'))); }
            if (admin) {
                li.append(icon('pencil-square', 'Rename ' + i.name, '', () => edit(li, i)), icon('trash', 'Delete ' + i.name, 'danger', () => ask(li, i)));
            }
            return li;
        }));
    }

    function edit(li, i) {
        const box = el('input', 'input opt-edit');
        box.value = i.name;
        box.maxLength = max();
        box.setAttribute('aria-label', 'New name for ' + i.name);
        const save = async () => {
            const d = await call('/rename', { old: i.name, name: box.value });
            if (d.error) { error.textContent = d.error; box.focus(); return; }
            apply(d);
        };
        box.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); save(); } });
        li.replaceChildren(box, icon('check-lg', 'Save the new name', '', save), icon('x-lg', 'Cancel', '', render));
        box.focus();
        box.select();
    }

    function ask(li, i) {
        li.replaceChildren(
            el('span', 'opt-ask', 'Delete “' + i.name + '”?'),
            icon('check-lg', 'Yes, delete ' + i.name, 'danger', async () => {
                const d = await call('/delete', { name: i.name });
                if (d.error) { render(); error.textContent = d.error; return; }
                apply(d);
            }),
            icon('x-lg', 'Keep it', '', render)
        );
    }

    document.addEventListener('click', async e => {
        const plus = e.target.closest('[data-add]');
        if (! plus) { return; }
        kind = plus.dataset.add;
        target = plus.parentElement.querySelector('select[data-choice]');
        dlg.querySelector('.add-title').textContent = TITLE[kind];
        input.maxLength = max();
        input.value = '';
        current = [];
        list.replaceChildren(el('li', 'opt-empty', 'Loading…'));
        dlg.showModal();
        input.focus();
        const d = await call('');
        if (d.items) { apply(d); } else { list.replaceChildren(); error.textContent = d.error || 'Could not load the list.'; }
    });
    dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());

    // Add: the new one is used straight away
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (input.value.trim() === '') { error.textContent = 'Type a name first.'; input.focus(); return; }
        const d = await call('/add', { name: input.value });
        if (! d.name) { error.textContent = d.error || 'Could not save.'; return; }
        apply(d);
        dropdown().value = d.name;
        dropdown().dispatchEvent(new Event('change', { bubbles: true }));
        dlg.close();
    });
})();

// ===== Release form: a Category dropdown on each line narrows that line's item search =====
// An item already chosen from another category is cleared; the search box then opens on the narrowed list.
document.addEventListener('change', e => {
    const filter = e.target.closest('[data-cat-filter]');
    if (! filter) { return; }
    const row  = filter.closest('tr');
    const item = row.querySelector('select[data-picker]');
    const box  = row.querySelector('.picker-box');
    if (item.value && filter.value && (item.selectedOptions[0].dataset.cat || '').toLowerCase() !== filter.value.toLowerCase()) {
        item.value = '';
        box.value  = '';
        item.dispatchEvent(new Event('change', { bubbles: true }));
    }
    box.focus();
    box.dispatchEvent(new Event('input'));   // redraw the open list with the new category
});
