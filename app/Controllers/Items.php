<?php

namespace App\Controllers;

use App\Models\RestockModel;
use App\Models\StockItemModel;

// Add, edit, restock and delete the items kept in the stockroom. Admin only.
class Items extends BaseController
{
    // Show the list of all items.
    public function index()
    {
        $category = (string) $this->request->getGet('category');
        $lowOnly  = $this->request->getGet('filter') === 'low';   // the dashboard links here as items?filter=low

        // InStockroom = 0: asked for on a PR but not delivered yet, so not in the stockroom (see Acceptance::saveReview)
        $builder = db_connect()->table('StockItemTB')->where('InStockroom', 1)->orderBy('ItemName', 'ASC');
        if ($category !== '') {
            $builder->where('Category', $category);
        }
        if ($lowOnly) {
            $builder->where('Qty <= ReorderLevel');
        }
        [$items, $pager] = $this->listPage($builder, null, ['ItemName', 'Category', 'ItemCode']);
        $pager['filtered'] = $pager['filtered'] || $category !== '' || $lowOnly;

        $categories = array_column(db_connect()->table('StockItemTB')->where('InStockroom', 1)->distinct()->select('Category')->orderBy('Category')->get()->getResultArray(), 'Category');

        // The items ticked for Restock (items?sel=12,40,7). Shown on top whatever the search says, so a search never loses them.
        $sel      = $this->selection((string) $this->request->getGet('sel'));
        $selected = $sel ? db_connect()->table('StockItemTB')->where('InStockroom', 1)->whereIn('ItemID', $sel)
            ->orderBy('ItemName', 'ASC')->get()->getResultArray() : [];

        return view('items/index', ['items' => $items, 'pager' => $pager, 'categories' => $categories,
            'category' => $category, 'lowOnly' => $lowOnly, 'selected' => $selected,
            'sel' => array_map('intval', array_column($selected, 'ItemID'))]);
    }

    /** "12,40,x,12" -> [12, 40]: whole numbers only, no repeats, at most 200. */
    private function selection(string $list): array
    {
        $ids = array_filter(array_map('intval', explode(',', $list)), static fn ($id) => $id > 0);

        return array_slice(array_values(array_unique($ids)), 0, 200);
    }

    // Show the same form, but already filled in with an existing item.
    public function edit($id)
    {
        $itemModel = new StockItemModel();
        $item      = $itemModel->find($id);

        if (! $item) {
            return redirect()->to('/items')->with('error', 'That item was not found.');
        }

        [$units, $categories] = $itemModel->choices();

        return view('items/form', ['item' => $item, 'units' => $units, 'categories' => $categories, 'isAdmin' => true]);   // this page is Admin only
    }

    /**
     * One item's stock history, newest first: deliveries (after review), withdrawals and stock corrections,
     * each with the stock right after it. The count is worked BACKWARD from today's stock, so it is always
     * right at the top; whatever the records cannot explain (opening stock, typed-in edits) shows at the bottom.
     */
    public function history($id)
    {
        $item = (new StockItemModel())->find($id);
        if (! $item) {
            return redirect()->to('/items')->with('error', 'That item was not found.');
        }

        $db    = db_connect();
        $limit = 200;   // newest movements of each kind; the running count only needs the newer ones

        // Stock only goes UP through RestockTB (a reviewed delivery writes one too, note "Delivery ... / PO ...").
        // Delivery lines are read here only for what did NOT go into stock: damaged, or not reviewed yet.
        $deliveries = $db->table('AcceptanceDetailsTB d')
            ->select('d.QtyAccepted AS qty, d.ItemCondition, a.AcceptanceID, a.AcceptanceDate, a.ReviewedAt, a.DeliveryNo, o.PONumber, u.Fullname')
            ->join('AcceptanceTB a', 'a.AcceptanceID = d.AcceptanceID')
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->join('UserTB u', 'u.UserID = a.ReviewedBy', 'left')
            ->where('d.ItemID', $id)->where('d.ItemCondition !=', 'Good')
            ->orderBy('d.AcceptanceDetailsID', 'DESC')->limit($limit)->get()->getResultArray();

        $withdrawals = $db->table('WithdrawalDetailsTB d')
            ->select('d.QtyReleased AS qty, w.WithdrawalID, w.ReleaseDate, w.Purpose, u.Fullname')
            ->join('WithdrawalTB w', 'w.WithdrawalID = d.WithdrawalID')
            ->join('UserTB u', 'u.UserID = w.UserID')
            ->where('d.ItemID', $id)->orderBy('w.ReleaseDate', 'DESC')->orderBy('d.WithdrawalDetailsID', 'DESC')->limit($limit)->get()->getResultArray();

        $corrections = $db->table('RestockTB r')
            ->select('r.RestockID, r.QtyAdded AS qty, r.Note, r.RestockDate, u.Fullname')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->where('r.ItemID', $id)->orderBy('r.RestockID', 'DESC')->limit($limit)->get()->getResultArray();

        // One list, sorted by 'when' then 'seq' (newest first).
        $moves = [];
        foreach ($deliveries as $d) {   // damaged or awaiting review: shown, but no change to stock
            $moves[] = ['kind' => 'delivery', 'change' => 0, 'qty' => (int) $d['qty'], 'condition' => $d['ItemCondition'],
                'when' => $d['ReviewedAt'] ?? $d['AcceptanceDate'] . ' 23:59:59', 'seq' => 0, 'date' => $d['AcceptanceDate'],
                'ref' => 'PO ' . $d['PONumber'] . ($d['DeliveryNo'] !== '' ? ', DR ' . $d['DeliveryNo'] : ''),
                'url' => 'acceptance/view/' . $d['AcceptanceID'], 'who' => $d['Fullname'] ?? '', 'note' => ''];
        }
        foreach ($withdrawals as $w) {
            // shortcut: a slip has a date but no time, so it is placed at the END of its day; the running
            // count between same-day movements can read differently from reality (the newest count is always right).
            $moves[] = ['kind' => 'withdrawal', 'change' => -(int) $w['qty'], 'qty' => (int) $w['qty'], 'condition' => '',
                'when' => $w['ReleaseDate'] . ' 23:59:59', 'seq' => (int) $w['WithdrawalID'], 'date' => $w['ReleaseDate'],
                'ref' => wd_no($w['WithdrawalID']), 'url' => 'withdrawals/view/' . $w['WithdrawalID'], 'who' => $w['Fullname'], 'note' => $w['Purpose']];
        }
        foreach ($corrections as $r) {
            $isDelivery = str_starts_with((string) $r['Note'], 'Delivery ');   // written by Acceptance::saveReview
            $moves[] = ['kind' => $isDelivery ? 'delivery' : 'correction', 'change' => (int) $r['qty'], 'qty' => (int) $r['qty'], 'condition' => '',
                'when' => $r['RestockDate'], 'seq' => (int) $r['RestockID'], 'date' => substr($r['RestockDate'], 0, 10),
                'ref' => $isDelivery ? substr($r['Note'], 9) : ((string) $r['Note'] !== '' ? (string) $r['Note'] : 'No note'),
                'url' => $isDelivery && str_contains($r['Note'], ' / PO ') ? 'acceptance?q=' . rawurlencode(substr($r['Note'], strrpos($r['Note'], ' / PO ') + 6)) : null,
                'who' => $r['Fullname'], 'note' => ''];
        }
        usort($moves, static fn ($a, $b) => [$b['when'], $b['seq']] <=> [$a['when'], $a['seq']]);
        $moves = array_slice($moves, 0, $limit);

        // Stock right after each movement: start from today's stock and undo the newer ones.
        $after = (int) $item['Qty'];
        foreach ($moves as &$m) {
            $m['after'] = $after;
            $after -= $m['change'];
        }
        unset($m);

        // Totals over ALL records (not only the rows shown)
        $sum = static fn ($row, $col) => (int) ($row[$col] ?? 0);
        $in  = $db->query("SELECT SUM(QtyAdded) AS q FROM RestockTB WHERE ItemID = ? AND Note LIKE 'Delivery %'", [$id])->getRowArray();
        $out = $db->query('SELECT SUM(QtyReleased) AS q FROM WithdrawalDetailsTB WHERE ItemID = ?', [$id])->getRowArray();
        $fix = $db->query("SELECT SUM(QtyAdded) AS q FROM RestockTB WHERE ItemID = ? AND (Note IS NULL OR Note NOT LIKE 'Delivery %')", [$id])->getRowArray();
        $totals = ['in' => $sum($in, 'q'), 'out' => $sum($out, 'q'), 'fix' => $sum($fix, 'q')];
        // What the records do not explain: the stock typed in on Add item, or typed-in edits since.
        $totals['unexplained'] = (int) $item['Qty'] - $totals['in'] - $totals['fix'] + $totals['out'];

        $complete = count($deliveries) < $limit && count($withdrawals) < $limit && count($corrections) < $limit;

        return view('items/history', ['item' => $item, 'moves' => $moves, 'totals' => $totals, 'complete' => $complete, 'limit' => $limit]);
    }

    // Save the form. Works for both "new" and "edit".
    public function save()
    {
        // Make sure what was typed in makes sense before touching the database.
        $rules = [
            'ItemCode'     => 'permit_empty|max_length[30]',
            'ItemName'     => 'required|max_length[100]',
            // chosen from the lists (the "+" beside them adds one), so no typo makes a second spelling
            'Category'     => 'required|max_length[50]|is_not_unique[CategoryTB.Category]',
            'Unit'         => 'required|max_length[20]|is_not_unique[UnitTB.Unit]',
            'Qty'          => 'required|is_natural',       // 0 or a positive whole number
            'ReorderLevel' => 'required|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $itemModel = new StockItemModel();

        $data = [
            'ItemCode'     => trim((string) $this->request->getPost('ItemCode')),
            'ItemName'     => $this->request->getPost('ItemName'),
            'Category'     => $this->request->getPost('Category'),
            'Unit'         => trim($this->request->getPost('Unit')),
            'Qty'          => $this->request->getPost('Qty'),
            'ReorderLevel' => $this->request->getPost('ReorderLevel'),
        ];

        // Only edits: a new item comes in through a purchase request and joins the stockroom when its delivery is reviewed
        $id = (int) $this->request->getPost('ItemID');
        if (! $id || ! $itemModel->find($id)) {
            return redirect()->to('/items')->with('error', 'Items are added through a purchase request.');
        }
        $itemModel->update($id, $data);

        return redirect()->to('/items')->with('success', 'Item updated.');
    }

    // Stock correction: add stock outside purchasing (opening stock, a recount), with the item's recent stock history underneath.
    // Normal restocking goes through a purchase request (the Items page's Restock button).
    public function restock($id)
    {
        $itemModel = new StockItemModel();
        $item      = $itemModel->find($id);

        if (! $item) {
            return redirect()->to('/items')->with('error', 'That item was not found.');
        }

        // Suggest just enough to get back above the reorder level (same idea as "Request these items").
        $suggested = max(1, $item['ReorderLevel'] - $item['Qty'] + 1);

        $history = db_connect()->table('RestockTB r')
            ->select('r.QtyAdded, r.Note, r.RestockDate, u.Fullname')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->where('r.ItemID', $id)
            ->orderBy('r.RestockID', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        return view('items/restock', ['item' => $item, 'suggested' => $suggested, 'history' => $history]);
    }

    // Save the "add stock" form: write it down, then raise the quantity on hand.
    public function saveRestock()
    {
        $rules = [
            'ItemID'   => 'required|is_natural_no_zero',
            'QtyAdded' => 'required|is_natural_no_zero|less_than_equal_to[100000]',
            'Note'     => 'required|max_length[255]',
        ];

        $messages = [
            'QtyAdded' => [
                'required'           => 'Enter how many to add.',
                'is_natural_no_zero' => 'Enter how many to add: 1 or more.',
                'less_than_equal_to' => 'That number is too big. Check the quantity.',
            ],
            'Note' => ['required' => 'Write why the stock is corrected, for example "Opening stock" or "Recount".'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $id        = (int) $this->request->getPost('ItemID');
        $qty       = (int) $this->request->getPost('QtyAdded');
        $itemModel = new StockItemModel();
        $item      = $itemModel->find($id);

        if (! $item) {
            return redirect()->to('/items')->with('error', 'That item was not found.');
        }

        $db = db_connect();
        $db->transStart();

        // 1. Write it down, so the stock never changes without a trace.
        (new RestockModel())->insert([
            'ItemID'      => $id,
            'UserID'      => session()->get('UserID'),
            'QtyAdded'    => $qty,
            'Note'        => trim((string) $this->request->getPost('Note')),
            'RestockDate' => date('Y-m-d H:i:s'),
        ]);

        // 2. Raise the stock. "Qty = Qty + n" inside the database, so two saves at once both count.
        $db->table('StockItemTB')->set('Qty', 'Qty + ' . $qty, false)->where('ItemID', $id)->update();

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The stock could not be updated. Please try again.');
        }

        $nowOnHand = $item['Qty'] + $qty;

        return redirect()->to('/items')
            ->with('success', "Stock corrected: added {$qty} to {$item['ItemName']}. Now {$nowOnHand} on hand.");
    }

    // Remove an item from the list.
    public function delete($id)
    {
        $db = db_connect();

        // An item that already appears on a request, delivery or release slip
        // cannot be deleted, otherwise those old papers would point to nothing.
        $used = $db->table('RequestDetailsTB')->where('ItemID', $id)->countAllResults()
              + $db->table('AcceptanceDetailsTB')->where('ItemID', $id)->countAllResults()
              + $db->table('WithdrawalDetailsTB')->where('ItemID', $id)->countAllResults()
              + $db->table('RestockTB')->where('ItemID', $id)->countAllResults();

        // back to the list with the Restock selection still ticked (minus this item)
        $sel  = array_diff($this->selection((string) $this->request->getPost('sel')), [(int) $id]);
        $back = '/items' . ($sel ? '?sel=' . implode(',', $sel) : '');

        if ($used > 0) {
            return redirect()->to($back)
                ->with('error', 'This item is already used in a request, delivery, release or restock, so it cannot be deleted.');
        }

        $itemModel = new StockItemModel();
        $itemModel->delete($id);

        return redirect()->to($back)->with('success', 'Item deleted.');
    }
}
