<?php

namespace App\Controllers;

use App\Libraries\XlsxWriter;
use App\Models\AcceptanceDetailModel;
use App\Models\AcceptanceModel;
use App\Models\OrderModel;
use App\Models\StockItemModel;

// The delivery arrived. Step 1: we count it and write it down (stock does NOT change yet).
// Step 2: the delivery is reviewed for damaged goods; saving the review puts the good items into
// stock (a restock for items already on the list, a new item for ones that are not), so they can be withdrawn.
// A purchase order can arrive in parts: it stays 'Partial' until every item is in.
// Admin only.
class Acceptance extends BaseController
{
    // Every delivery received, newest first. Used by the list page and by the Excel report.
    private function listQuery()
    {
        return db_connect()->table('AcceptanceTB a')
            // AllDamaged: nothing in this delivery went into stock, so the list must not say "In stock"
            ->select('a.*, o.PONumber, o.SupplierName, ' . AcceptanceModel::allDamagedSql('a'), false)
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->orderBy('a.AcceptanceDate', 'DESC')  // newest first
            ->orderBy('a.AcceptanceID', 'DESC');
    }

    // Every item line that was delivered, the way the Supply Delivery Slip lists them.
    private function itemQuery()
    {
        return db_connect()->table('AcceptanceDetailsTB d')
            ->select('d.QtyAccepted, d.ItemCondition, s.ItemCode, s.ItemName, s.Unit, a.AcceptanceID, a.AcceptanceDate,
                      a.DeliveryNo, o.PONumber, o.SupplierName, r.RequestID, r.PRNumber, r.DateRequested, ' . AcceptanceModel::allDamagedSql('a'), false)
            ->join('AcceptanceTB a', 'a.AcceptanceID = d.AcceptanceID')
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->join('RequestTB r', 'r.RequestID = o.RequestID')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->orderBy('a.AcceptanceDate', 'DESC')
            ->orderBy('a.AcceptanceID', 'DESC')
            ->orderBy('d.AcceptanceDetailsID', 'ASC');
    }

    // Show the list of deliveries we have received.
    public function index()
    {
        [$acceptances, $pager] = $this->listPage($this->listQuery(), 'a.AcceptanceDate', ['o.PONumber', 'a.DeliveryNo', 'o.SupplierName', 'a.Remarks']);

        return view('acceptance/index', ['acceptances' => $acceptances, 'pager' => $pager]);
    }

    // The Supply Delivery Slip: every item delivered, one row each.
    public function items()
    {
        [$lines, $pager] = $this->listPage($this->itemQuery(), 'a.AcceptanceDate', ['s.ItemName', 's.ItemCode', 'a.DeliveryNo', 'r.PRNumber'], 50,
            "COALESCE(SUM(t.QtyAccepted), 0) AS units, COUNT(DISTINCT t.AcceptanceID) AS deliveries,
             COALESCE(SUM(CASE WHEN t.ItemCondition = 'Damaged' THEN t.QtyAccepted END), 0) AS damaged,
             COALESCE(SUM(CASE WHEN t.ItemCondition = 'Pending' THEN t.QtyAccepted END), 0) AS pending");

        return view('acceptance/items', ['lines' => $lines, 'pager' => $pager]);
    }

    // The same list on paper, for the Year / Month picked on the page.
    public function itemsPrint()
    {
        $builder = $this->itemQuery();
        $period  = $this->applyPeriod($builder, 'a.AcceptanceDate');

        return view('acceptance/items_print', ['lines' => $builder->get()->getResultArray(), 'period' => $this->periodLabel($period)]);
    }

    // Excel report: one row per delivery (Summary) and one row per item delivered (Items, the slip's columns).
    public function export()
    {
        $builder     = $this->listQuery();
        $period      = $this->applyPeriod($builder, 'a.AcceptanceDate');
        $acceptances = $builder->get()->getResultArray();

        $itemBuilder = $this->itemQuery();
        $this->applyPeriod($itemBuilder, 'a.AcceptanceDate');
        $lines = $itemBuilder->get()->getResultArray();

        // Lines, and how many arrived good vs damaged, per delivery
        $totals = [];
        foreach ($lines as $l) {
            $key                                 = match ($l['ItemCondition']) { 'Damaged' => 'damaged', 'Pending' => 'pending', default => 'good' };
            $totals[$l['AcceptanceID']]['lines'] = ($totals[$l['AcceptanceID']]['lines'] ?? 0) + 1;
            $totals[$l['AcceptanceID']][$key]    = ($totals[$l['AcceptanceID']][$key] ?? 0) + (int) $l['QtyAccepted'];
        }

        $summary = [];
        foreach ($acceptances as $a) {
            $t         = $totals[$a['AcceptanceID']] ?? [];
            $summary[] = [$a['PONumber'], $a['SupplierName'], $a['DeliveryNo'], $a['AcceptanceDate'], (string) ($a['Remarks'] ?? ''),
                (int) ($t['lines'] ?? 0), (int) ($t['good'] ?? 0), (int) ($t['damaged'] ?? 0), (int) ($t['pending'] ?? 0), $a['AllDamaged'] ? 'All damaged' : $a['ReviewStatus']];
        }

        $items = [];
        foreach ($lines as $l) {
            $items[] = [$l['ItemCode'], $l['ItemName'], (int) $l['QtyAccepted'], $l['Unit'], $l['ItemCondition'],
                $l['PRNumber'], $l['DateRequested'], $l['DeliveryNo'], $l['AcceptanceDate'], $l['PONumber'], $l['AllDamaged'] ? 'All damaged' : ''];
        }

        $xlsx = (new XlsxWriter())
            ->addSheet('Summary', ['PO number', 'Supplier', 'Delivery #', 'Date received', 'Remarks', 'Lines', 'Qty good', 'Qty damaged', 'Qty awaiting review', 'Review'], $summary)
            ->addSheet('Items', ['Item code', 'Item', 'Qty', 'Unit', 'Condition', 'PR No.', 'Date requested',
                'Delivery #', 'Date delivered', 'PO number', 'Delivery status'], $items);

        return $this->response->download('acceptance-' . $period . '.xlsx', $xlsx->build(), true);
    }

    // Show the receiving form for one purchase order: only what is still to come.
    public function create($orderID)
    {
        $order = db_connect()->table('OrderTB')->where('OrderID', $orderID)->get()->getRowArray();

        if (! $order) {
            return redirect()->to('/orders')->with('error', 'That purchase order was not found.');
        }

        $lines = array_filter((new OrderModel())->outstanding($order), static fn ($l) => $l['Left'] > 0);

        if ($order['OrderStatus'] === 'Received' || ! $lines) {
            return redirect()->to('/orders')->with('error', 'This delivery was already received.');
        }

        // Coming from a delivery receipt (acceptance/create/5?dr=2): start from what the store delivered.
        $receipt = null;
        $drID    = (int) $this->request->getGet('dr');
        if ($drID) {
            $receipt = db_connect()->table('DeliveryReceiptTB')->where('DRID', $drID)->where('OrderID', $orderID)->get()->getRowArray();

            if ($receipt) {
                $delivered = array_column(db_connect()->table('DeliveryReceiptDetailsTB')->where('DRID', $drID)
                    ->get()->getResultArray(), 'QtyDelivered', 'ItemID');
                foreach ($lines as $itemID => $l) {
                    $lines[$itemID]['Suggested'] = min((int) $l['Left'], (int) ($delivered[$itemID] ?? 0));
                }
            }
        }

        return view('acceptance/create', ['order' => $order, 'details' => $lines, 'receipt' => $receipt]);
    }

    // Save one delivery. The stock does not change until the delivery is reviewed.
    public function save()
    {
        $orderID = (int) $this->request->getPost('OrderID');
        $itemIDs = (array) $this->request->getPost('ItemID');
        $qtys    = (array) $this->request->getPost('QtyAccepted');

        $rules = [
            'AcceptanceDate' => 'required|valid_date',
            'DeliveryNo'     => 'permit_empty|max_length[50]',
            'Remarks'        => 'permit_empty|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $orderModel = new OrderModel();
        $order      = $orderModel->find($orderID);

        if (! $order || $order['OrderStatus'] === 'Received') {            return redirect()->to('/orders')->with('error', 'This delivery was already received.');
        }

        // Check every number against what is still to come, on the server (the form can be changed).
        $left  = $orderModel->outstanding($order);
        $rows  = [];
        foreach ($itemIDs as $i => $itemID) {
            $qty = $qtys[$i] ?? '';
            if (! isset($left[$itemID]) || ! ctype_digit((string) $qty)) {
                return redirect()->back()->withInput()->with('error', 'Every quantity must be a whole number, 0 or more.');
            }
            if ((int) $qty > $left[$itemID]['Left']) {
                return redirect()->back()->withInput()
                    ->with('error', "Only {$left[$itemID]['Left']} {$left[$itemID]['ItemName']} are still to come.");
            }
            if ((int) $qty > 0) {
                $rows[] = ['ItemID' => (int) $itemID, 'Qty' => (int) $qty];
            }
        }

        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'Enter at least one quantity that arrived.');
        }

        $db          = db_connect();
        $headModel   = new AcceptanceModel();
        $detailModel = new AcceptanceDetailModel();

        // transStart / transComplete = save everything, or save nothing at all.
        $db->transStart();

        // Link to the delivery receipt only if it really belongs to this PO.
        $drID = (int) $this->request->getPost('DRID');
        if ($drID && ! $db->table('DeliveryReceiptTB')->where('DRID', $drID)->where('OrderID', $orderID)->countAllResults()) {
            $drID = 0;
        }

        $head = [
            'OrderID'        => $orderID,
            'AcceptanceDate' => $this->request->getPost('AcceptanceDate'),
            'DeliveryNo'     => trim((string) $this->request->getPost('DeliveryNo')),
            'Remarks'        => trim((string) $this->request->getPost('Remarks')),
            'ReviewStatus'   => 'Pending',
        ];
        if ($drID) {
            $head['DRID'] = $drID;   // only sent when there is one, so receiving still works before database-update.sql is run
        }
        $acceptanceID = $headModel->insert($head);

        foreach ($rows as $r) {
            $detailModel->insert([
                'AcceptanceID'  => $acceptanceID,
                'ItemID'        => $r['ItemID'],
                'QtyAccepted'   => $r['Qty'],
                'ItemCondition' => 'Pending',   // Good or Damaged is decided at the review
            ]);
        }

        // Finished only when nothing is left to come; otherwise it waits for the next delivery.
        $stillToCome = $orderModel->refreshStatus($orderID);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The delivery could not be saved. Please try again.');
        }

        return redirect()->to('/acceptance/review/' . $acceptanceID)
            ->with('success', 'Delivery accepted. Check it for damaged goods; the stock is added when you save the review.');
    }

    // The review form: mark each line Good or Damaged. Saving it puts the good items into the stockroom.
    public function review($id)
    {
        $data = $this->reviewData((int) $id);

        if (is_string($data)) {
            return redirect()->to('/acceptance')->with('error', $data);
        }

        // The lists a new extra item picks its Category and Unit from (the "+" window edits them). This page is Admin only.
        [$data['units'], $data['categories']] = (new StockItemModel())->choices();
        $data['isAdmin'] = true;

        return view('acceptance/review', $data);
    }

    // Save the review: this is where the stock goes UP. Damaged lines are not added and stay owed by the supplier.
    public function saveReview()
    {
        $id   = (int) $this->request->getPost('AcceptanceID');
        $data = $this->reviewData($id);

        if (is_string($data)) {
            return redirect()->to('/acceptance')->with('error', $data);
        }

        $lineIDs = (array) $this->request->getPost('LineID');
        $dmgIn   = (array) $this->request->getPost('Damaged');
        $noteIn  = (array) $this->request->getPost('DamageNote');
        $db      = db_connect();
        $acc     = $data['acceptance'];
        $note    = 'Delivery ' . ($acc['DeliveryNo'] !== '' ? $acc['DeliveryNo'] : '#' . $id) . ' / PO ' . $acc['PONumber'];

        // How many of each line are damaged (0 = all good, all = the whole line), checked before anything is saved.
        $damagedOf = [];
        $noteOf    = [];
        foreach ($data['details'] as $d) {
            $pos = array_search((string) $d['AcceptanceDetailsID'], array_map('strval', $lineIDs), true);
            $n   = $pos === false ? '0' : trim((string) ($dmgIn[$pos] ?? '0'));
            $n   = $n === '' ? '0' : $n;
            if (! ctype_digit($n) || (int) $n > (int) $d['QtyAccepted']) {
                return redirect()->back()->withInput()
                    ->with('error', "{$d['ItemName']}: damaged must be a whole number from 0 to {$d['QtyAccepted']}.");
            }
            $damagedOf[$d['AcceptanceDetailsID']] = (int) $n;
            $why = $pos === false ? '' : trim((string) ($noteIn[$pos] ?? ''));
            if ((int) $n > 0 && $why === '') {
                return redirect()->back()->withInput()->with('error', "Describe what is wrong with the damaged {$d['ItemName']}.");
            }
            if ((int) $n > 0 && mb_strlen($why) > 255) {
                return redirect()->back()->withInput()->with('error', "{$d['ItemName']}: the description can be at most 255 characters.");
            }
            $noteOf[$d['AcceptanceDetailsID']] = $why;
        }

        // Every extra line (something delivered that is not on the PO) is checked before anything is saved.
        $extras = [];
        $extra  = (array) $this->request->getPost('Extra');
        [$okUnits, $okCats] = (new StockItemModel())->choices();
        foreach (array_values($extra) as $n => $x) {
            $qty  = trim((string) ($x['Qty'] ?? ''));
            $item = (int) ($x['ItemID'] ?? 0);
            $name = trim((string) ($x['Name'] ?? ''));
            if ($qty === '' && ! $item && $name === '') {
                continue;   // an empty row
            }
            $row = $n + 1;
            if (! ctype_digit($qty) || (int) $qty < 1 || (int) $qty > 100000) {
                return redirect()->back()->withInput()->with('error', "Extra item {$row}: enter how many arrived (1 or more).");
            }
            if ($item) {
                $found = $db->table('StockItemTB')->where('ItemID', $item)->get()->getRowArray();
                if (! $found) {
                    return redirect()->back()->withInput()->with('error', "Extra item {$row}: that item was not found.");
                }
                $extras[] = ['ItemID' => $item, 'Qty' => (int) $qty];
                continue;
            }
            $unit = trim((string) ($x['Unit'] ?? ''));
            $cat  = trim((string) ($x['Category'] ?? ''));
            $code = trim((string) ($x['Code'] ?? ''));
            $reo  = trim((string) ($x['Reorder'] ?? '0'));
            if ($name === '' || $cat === '' || $unit === '' || mb_strlen($name) > 100 || mb_strlen($cat) > 50 || mb_strlen($unit) > 20 || mb_strlen($code) > 30 || ! ctype_digit($reo)) {
                return redirect()->back()->withInput()
                    ->with('error', "Extra item {$row}: a new item needs a name, category and unit (reorder level a whole number).");
            }
            if (! in_array($cat, $okCats, true) || ! in_array($unit, $okUnits, true)) {
                return redirect()->back()->withInput()->with('error', "Extra item {$row}: choose the category and unit from the lists.");
            }
            if ($db->table('StockItemTB')->where('ItemName', $name)->countAllResults()) {
                return redirect()->back()->withInput()->with('error', "Extra item {$row}: \"{$name}\" is already on the Items list. Pick it from the list instead.");
            }
            $extras[] = ['New' => ['ItemCode' => $code, 'ItemName' => $name, 'Category' => $cat, 'Unit' => $unit, 'Qty' => 0, 'ReorderLevel' => (int) $reo], 'Qty' => (int) $qty];
        }

        $db->transStart();

        // Claim the review first: of two saves at the same moment only one can turn this delivery into Reviewed,
        // so the stock can never be added twice (the check in reviewData() runs before this and can be out of date).
        $db->table('AcceptanceTB')->where('AcceptanceID', $id)->where('ReviewStatus <>', 'Reviewed')->update([
            'ReviewStatus' => 'Reviewed', 'ReviewedBy' => session()->get('UserID'), 'ReviewedAt' => date('Y-m-d H:i:s'),
        ]);
        if ($db->affectedRows() !== 1) {
            $db->transRollback();

            return redirect()->to('/acceptance')->with('error', 'That delivery was already reviewed.');
        }

        $restock = static function (int $itemID, int $qty) use ($db, $note) {
            // Written down first, so the stock never changes without a trace (same as Items::saveRestock).
            $db->table('RestockTB')->insert([
                'ItemID' => $itemID, 'UserID' => session()->get('UserID'), 'QtyAdded' => $qty,
                'Note' => $note, 'RestockDate' => date('Y-m-d H:i:s'),
            ]);
            // InStockroom = 1: an item first asked for on a PR joins the stockroom with its first good delivery
            $db->table('StockItemTB')->set('Qty', 'Qty + ' . $qty, false)->set('InStockroom', 1)->where('ItemID', $itemID)->update();
        };

        $added = 0;
        $damaged = 0;
        foreach ($data['details'] as $d) {
            $bad  = $damagedOf[$d['AcceptanceDetailsID']];
            $good = (int) $d['QtyAccepted'] - $bad;
            $line = $db->table('AcceptanceDetailsTB')->where('AcceptanceDetailsID', $d['AcceptanceDetailsID']);

            if ($good === 0) {
                $line->update(['ItemCondition' => 'Damaged', 'DamageNote' => $noteOf[$d['AcceptanceDetailsID']]]);
            } else {
                // partly damaged: this line keeps the good ones, a second line records the damaged ones
                $line->update(['ItemCondition' => 'Good', 'QtyAccepted' => $good]);
                if ($bad) {
                    $db->table('AcceptanceDetailsTB')->insert([
                        'AcceptanceID' => $id, 'ItemID' => $d['ItemID'], 'QtyAccepted' => $bad, 'ItemCondition' => 'Damaged', 'DamageNote' => $noteOf[$d['AcceptanceDetailsID']],
                    ]);
                }
                $restock((int) $d['ItemID'], $good);
            }
            $added   += $good;
            $damaged += $bad;
        }

        foreach ($extras as $x) {
            $itemID = $x['ItemID'] ?? null;
            if ($itemID === null) {
                $db->table('StockItemTB')->insert($x['New']);   // a brand-new item, created with 0 then restocked
                $itemID = (int) $db->insertID();
            }
            $db->table('AcceptanceDetailsTB')->insert([
                'AcceptanceID' => $id, 'ItemID' => $itemID, 'QtyAccepted' => $x['Qty'], 'ItemCondition' => 'Good',
            ]);
            $restock($itemID, $x['Qty']);
            $added += $x['Qty'];
        }

        // Damaged lines no longer count as received, so the PO may go back to 'Partial'.
        (new OrderModel())->refreshStatus((int) $acc['OrderID']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The review could not be saved. Please try again.');
        }

        $msg = "Review saved. {$added} added to the stockroom";

        return redirect()->to('/acceptance/view/' . $id)
            ->with('success', $msg . ($damaged ? ", {$damaged} damaged (still owed by the supplier)." : '.'));
    }

    // The delivery and its lines for the review, or a message if it cannot be reviewed.
    private function reviewData(int $id): array|string
    {
        $db         = db_connect();
        $acceptance = $db->table('AcceptanceTB a')
            ->select('a.*, o.PONumber, o.SupplierName')
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->where('a.AcceptanceID', $id)
            ->get()->getRowArray();

        if (! $acceptance) {
            return 'That delivery was not found.';
        }
        if ($acceptance['ReviewStatus'] === 'Reviewed') {
            return 'That delivery was already reviewed.';
        }

        $details = $db->table('AcceptanceDetailsTB d')
            ->select('d.AcceptanceDetailsID, d.ItemID, d.QtyAccepted, s.ItemName, s.ItemCode, s.Unit, s.Qty AS OnHand')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.AcceptanceID', $id)
            ->orderBy('d.AcceptanceDetailsID', 'ASC')
            ->get()->getResultArray();

        $items = $db->table('StockItemTB')->select('ItemID, ItemName, Unit')->orderBy('ItemName', 'ASC')->get()->getResultArray();

        return ['acceptance' => $acceptance, 'details' => $details, 'items' => $items];
    }

    // Paper report of what arrived damaged, to give the supplier.
    public function damageReport($id)
    {
        $db = db_connect();

        $acceptance = $db->table('AcceptanceTB a')
            ->select('a.*, o.PONumber, o.SupplierName, u.Fullname AS ReviewedByName')
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->join('UserTB u', 'u.UserID = a.ReviewedBy', 'left')
            ->where('a.AcceptanceID', $id)
            ->get()->getRowArray();

        if (! $acceptance) {
            return redirect()->to('/acceptance')->with('error', 'That delivery was not found.');
        }

        $lines = $db->table('AcceptanceDetailsTB d')
            ->select('d.QtyAccepted, d.DamageNote, s.ItemName, s.ItemCode, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.AcceptanceID', $id)->where('d.ItemCondition', 'Damaged')
            ->orderBy('d.AcceptanceDetailsID', 'ASC')
            ->get()->getResultArray();

        if (! $lines) {
            return redirect()->to('/acceptance/view/' . (int) $id)->with('error', 'Nothing in this delivery was damaged.');
        }

        return view('acceptance/damage_print', ['acceptance' => $acceptance, 'lines' => $lines]);
    }

    // Show one delivery with all of its item lines.
    public function view($id)
    {
        $db = db_connect();

        $acceptance = $db->table('AcceptanceTB a')
            ->select('a.*, o.PONumber, o.SupplierName')
            ->join('OrderTB o', 'o.OrderID = a.OrderID')
            ->where('a.AcceptanceID', $id)
            ->get()->getRowArray();

        if (! $acceptance) {
            return redirect()->to('/acceptance')->with('error', 'That delivery was not found.');
        }

        $details = $db->table('AcceptanceDetailsTB d')
            ->select('d.QtyAccepted, d.ItemCondition, d.DamageNote, s.ItemName, s.ItemCode, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.AcceptanceID', $id)
            ->get()->getResultArray();

        return view('acceptance/view', ['acceptance' => $acceptance, 'details' => $details]);
    }
}
