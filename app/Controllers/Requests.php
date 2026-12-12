<?php

namespace App\Controllers;

use App\Libraries\XlsxWriter;
use App\Models\RequestDetailModel;
use App\Models\RequestModel;
use App\Models\StockItemModel;

// A request is a slip that says "I need these items, please buy them."
class Requests extends BaseController
{
    // Typed on the form and printed on the PR; all may be left empty. Name => most characters.
    // Signatory field => its list table. Each is edited in a "+" window; a value must come from the list (or be empty).
    private const SIGNERS = ['RequestedByPosition' => 'RequestRequestedByPositionTB', 'ApprovedBy' => 'RequestApprovedByTB', 'ApprovedByPosition' => 'RequestApprovedByPositionTB'];

    private const TEXT_FIELDS = ['Purpose' => 255, 'RequestedByPosition' => 100, 'ApprovedBy' => 100, 'ApprovedByPosition' => 100];

    // The request slips this person may see. Used by the list page and by the Excel report.
    private function listQuery()
    {
        $builder = db_connect()->table('RequestTB r')
            ->select('r.RequestID, r.PRNumber, r.DateRequested, u.Fullname, o.OrderID, o.PONumber, o.OrderStatus')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->join('OrderTB o', 'o.RequestID = r.RequestID', 'left')   // may or may not have a PO yet
            ->orderBy('r.DateRequested', 'DESC')   // newest first
            ->orderBy('r.RequestID', 'DESC');

        // Staff only see their own slips. The Admin sees everybody's.
        if (session()->get('UserType') !== 'Admin') {
            $builder->where('r.UserID', session()->get('UserID'));
        }

        return $builder;
    }

    // Show the list of request slips.
    public function index()
    {
        [$requests, $pager] = $this->listPage($this->listQuery(), 'r.DateRequested', ['r.PRNumber', 'u.Fullname', 'o.PONumber', 'o.OrderStatus']);

        return view('requests/index', ['requests' => $requests, 'pager' => $pager]);
    }

    // Excel report: one row per request (Summary) and one row per item line (Items).
    public function export()
    {
        $builder  = $this->listQuery();
        $period   = $this->applyPeriod($builder, 'r.DateRequested');
        $requests = $builder->get()->getResultArray();

        $lines = [];
        if ($requests) {
            $lines = db_connect()->table('RequestDetailsTB d')
                ->select('d.RequestID, d.Source, d.QtyRequested, d.UnitPrice, s.ItemName, s.Category, s.Unit')
                ->join('StockItemTB s', 's.ItemID = d.ItemID')
                ->whereIn('d.RequestID', array_column($requests, 'RequestID'))
                ->orderBy('d.RequestID', 'DESC')
                ->orderBy('s.ItemName', 'ASC')
                ->get()->getResultArray();
        }

        // Line counts and totals per request, for the Summary sheet
        $totals = [];
        foreach ($lines as $l) {
            $totals[$l['RequestID']]['lines'] = ($totals[$l['RequestID']]['lines'] ?? 0) + 1;
            $totals[$l['RequestID']]['qty']   = ($totals[$l['RequestID']]['qty'] ?? 0) + (int) $l['QtyRequested'];
            $totals[$l['RequestID']]['amt']   = ($totals[$l['RequestID']]['amt'] ?? 0) + $l['QtyRequested'] * (float) $l['UnitPrice'];
        }

        $byID    = array_column($requests, null, 'RequestID');
        $summary = [];
        foreach ($requests as $r) {
            $status    = ! $r['OrderID'] ? 'No PO yet' : (['Received' => 'Received', 'Partial' => 'Partly received'][$r['OrderStatus']] ?? 'Ordered');
            $summary[] = [$r['PRNumber'], $r['DateRequested'], $r['Fullname'], $status, $r['PONumber'] ?? '',
                (int) ($totals[$r['RequestID']]['lines'] ?? 0), (int) ($totals[$r['RequestID']]['qty'] ?? 0), round($totals[$r['RequestID']]['amt'] ?? 0, 2)];
        }

        $items = [];
        foreach ($lines as $l) {
            $r       = $byID[$l['RequestID']];
            $items[] = [$r['PRNumber'], $r['DateRequested'], $r['Fullname'], $l['Source'], $l['ItemName'], $l['Category'],
                (int) $l['QtyRequested'], $l['Unit'], (float) $l['UnitPrice'], round($l['QtyRequested'] * (float) $l['UnitPrice'], 2)];
        }

        $xlsx = (new XlsxWriter())
            ->addSheet('Summary', ['PR No.', 'Date', 'Requested by', 'Status', 'PO number', 'Lines', 'Total qty', 'Total amount (Php)'], $summary)
            ->addSheet('Items', ['PR No.', 'Date', 'Requested by', 'Source', 'Item', 'Category', 'Qty', 'Unit', 'Price (Php)', 'Total (Php)'], $items);

        return $this->response->download('requests-' . $period . '.xlsx', $xlsx->build(), true);
    }

    // Every item line of every request this person may see, newest request first.
    // Used by the "Requested items" page and its print page.
    private function lineQuery()
    {
        $builder = db_connect()->table('RequestDetailsTB d')
            ->select('d.RequestID, d.Source, d.QtyRequested, d.UnitPrice, s.ItemName, s.Category, s.Unit, r.PRNumber, r.DateRequested, u.Fullname')
            ->join('RequestTB r', 'r.RequestID = d.RequestID')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->orderBy('r.DateRequested', 'DESC')
            ->orderBy('r.RequestID', 'DESC')
            ->orderBy('d.RequestDetailsID', 'ASC');   // lines in the order they were typed

        if (session()->get('UserType') !== 'Admin') {
            $builder->where('r.UserID', session()->get('UserID'));   // Staff: only their own
        }

        return $builder;
    }

    // One list of all requested items, like the paper Purchase Request.
    public function items()
    {
        [$lines, $pager] = $this->listPage($this->lineQuery(), 'r.DateRequested', ['r.PRNumber', 's.ItemName', 's.Category', 'd.Source', 'u.Fullname']);

        return view('requests/items', ['lines' => $lines, 'pager' => $pager]);
    }

    // The same list on the paper layout, for the Year / Month picked on the page.
    public function itemsPrint()
    {
        $builder = $this->lineQuery();
        $period  = $this->applyPeriod($builder, 'r.DateRequested');
        $details = $builder->get()->getResultArray();

        $label = match (true) {
            $period === 'all'                         => 'All dates',
            (bool) preg_match('/^\d{4}-\d{2}$/', $period) => date('F Y', strtotime($period . '-01')),
            (bool) preg_match('/^\d{4}$/', $period)        => 'Year ' . $period,
            default                                   => ucfirst($period) . ', all years',
        };

        $total = 0;
        foreach ($details as $d) {
            $total += $d['QtyRequested'] * (float) $d['UnitPrice'];
        }

        return view('requests/items_print', ['details' => $details, 'total' => $total, 'period' => $label]);
    }

    // Show the blank request form.
    public function create()
    {
        $db        = db_connect();
        $itemModel = new StockItemModel();

        // The last price paid for each item, so a new line starts with it. Typed over if it changed.
        $prices = array_column($db->query(
            'SELECT d.ItemID, d.UnitPrice FROM RequestDetailsTB d
             JOIN (SELECT ItemID, MAX(RequestDetailsID) AS id FROM RequestDetailsTB WHERE UnitPrice > 0 GROUP BY ItemID) x
               ON x.id = d.RequestDetailsID'
        )->getResultArray(), 'UnitPrice', 'ItemID');
        $prices = array_map(static fn ($p) => number_format((float) $p, 2, '.', ''), $prices);   // 9.5 -> 9.50

        // Funds used before, offered as suggestions in the Source box. A new one can still be typed.
        $funds = array_column($db->table('SourceFundTB')->orderBy('Source')->get()->getResultArray(), 'Source');

        // The form normally opens with one empty row.
        $rows = [['ItemID' => '', 'Qty' => 1, 'Price' => '']];

        // Coming from "Request these items" on the dashboard (requests/create?low=1):
        // open with one row for every item that is running low, asking for
        // just enough to bring it back above its reorder level.
        // Coming from "Restock" on the Items page (requests/create?item=ID): one row for that item.
        $one = (int) $this->request->getGet('item');
        if ($one && ($item = $itemModel->find($one))) {
            $rows = [['ItemID' => $item['ItemID'], 'Qty' => max(1, $item['ReorderLevel'] - $item['Qty'] + 1), 'Price' => $prices[$item['ItemID']] ?? '']];
        }

        // Coming from "Restock" on the Items page with items ticked (requests/create?items=12,40,7): one row each.
        $ids = array_filter(array_map('intval', explode(',', (string) $this->request->getGet('items'))), static fn ($id) => $id > 0);
        if ($ids) {
            $picked = $itemModel->where('InStockroom', 1)->whereIn('ItemID', array_slice(array_unique($ids), 0, 200))
                ->orderBy('ItemName', 'ASC')->findAll();
            if ($picked) {
                $rows = array_map(static fn ($item) => ['ItemID' => $item['ItemID'], 'Qty' => max(1, $item['ReorderLevel'] - $item['Qty'] + 1),
                    'Price' => $prices[$item['ItemID']] ?? ''], $picked);
            }
        }

        if ($this->request->getGet('low')) {
            $low = $itemModel->where('InStockroom', 1)->where('Qty <= ReorderLevel')->orderBy('ItemName', 'ASC')->findAll();

            if ($low) {
                $rows = [];
                foreach ($low as $item) {
                    $rows[] = [
                        'ItemID' => $item['ItemID'],
                        'Qty'    => $item['ReorderLevel'] - $item['Qty'] + 1,
                        'Price'  => $prices[$item['ItemID']] ?? '',
                    ];
                }
            }
        }

        // The number this request will most likely get when it is saved. The real number is
        // handed out at save time (and is shown in the "saved" message), so this is a preview.
        $year   = date('Y');
        $nextPR = sprintf('%s-%03d', $year, $db->table('RequestTB')->where('DateRequested >=', $year . '-01-01')
            ->where('DateRequested <=', $year . '-12-31')->countAllResults() + 1);

        // Suggestions for a new item's Unit and Category boxes: the ones already in use
        [$units, $categories] = (new StockItemModel())->choices();

        // The signatories are typed only once: the approver comes from the newest PR that has one,
        // the designation from this person's own newest PR.
        $approver = $db->table('RequestTB')->select('ApprovedBy, ApprovedByPosition')->where('ApprovedBy !=', '')
            ->orderBy('RequestID', 'DESC')->get(1)->getRowArray();
        $mine = $db->table('RequestTB')->select('RequestedByPosition')->where('UserID', session()->get('UserID'))
            ->where('RequestedByPosition !=', '')->orderBy('RequestID', 'DESC')->get(1)->getRowArray();
        $defaults = [
            'Purpose'             => 'For Production Office Use.',
            'RequestedByPosition' => $mine['RequestedByPosition'] ?? '',
            'ApprovedBy'          => $approver['ApprovedBy'] ?? '',
            'ApprovedByPosition'  => ($approver['ApprovedByPosition'] ?? '') ?: 'College President',
        ];

        return view('requests/create', [
            'defaults' => $defaults,
            'nextPR' => $nextPR,
            'isAdmin'    => session()->get('UserType') === 'Admin',
            'units'      => $units,
            'categories' => $categories,
            'items'  => $itemModel->orderBy('ItemName', 'ASC')->findAll(),   // incl. items asked for before but not delivered yet
            'rows'   => $rows,
            'prices' => $prices,
            'funds'  => $funds,
            'signers' => array_combine(array_keys(self::SIGNERS), array_map(static fn ($t, $f) => array_column(db_connect()->table($t)->orderBy($f)->get()->getResultArray(), $f), self::SIGNERS, array_keys(self::SIGNERS))),
            'purposes' => array_column($db->table('RequestPurposeTB')->orderBy('Purpose')->get()->getResultArray(), 'Purpose'),
        ]);
    }

    // ===== The "+" beside Category / Unit on the request form: one small window to list, add, rename and delete =====
    // kind (from the route) => [list table, column, longest name]. The column is also the item's own column in StockItemTB.
    private const CHOICES = [
        'category' => ['CategoryTB', 'Category', 50, 'StockItemTB', 'item'],
        'unit'     => ['UnitTB', 'Unit', 20, 'StockItemTB', 'item'],
        'mode'     => ['ProcurementModeTB', 'ModeOfProcurement', 50, 'OrderTB', 'order'],
        'delivery' => ['DeliveryTermTB', 'DeliveryTerm', 150, 'OrderDeliveryTB', 'order'],
        'payment'  => ['PaymentTermTB', 'Terms', 150, 'OrderTB', 'order'],
        'fund'     => ['SourceFundTB', 'Source', 50, 'RequestDetailsTB', 'request line'],
        'notedby' => ['NotedByTB', 'NotedBy', 100, 'OrderTB', 'order'],
        'notedpos' => ['NotedByPositionTB', 'NotedByPosition', 100, 'OrderTB', 'order'],
        'poapprover' => ['OrderApprovedByTB', 'ApprovedBy', 100, 'OrderTB', 'order'],
        'poapproverpos' => ['OrderApprovedByPositionTB', 'ApprovedByPosition', 100, 'OrderTB', 'order'],
        'reqposition' => ['RequestRequestedByPositionTB', 'RequestedByPosition', 100, 'RequestTB', 'request'],
        'reqapprover' => ['RequestApprovedByTB', 'ApprovedBy', 100, 'RequestTB', 'request'],
        'reqapproverpos' => ['RequestApprovedByPositionTB', 'ApprovedByPosition', 100, 'RequestTB', 'request'],
        'quote'    => ['QuoteNoTB', 'QuoteNo', 50, 'OrderTB', 'order'],
        'place'    => ['PlaceOfDeliveryTB', 'PlaceOfDelivery', 100, 'OrderDeliveryTB', 'order'],
        'supplier' => ['SupplierTB', 'SupplierName', 100, 'OrderTB', 'order'],
        'reqpurpose'   => ['RequestPurposeTB', 'Purpose', 255, 'RequestTB', 'request'],
        'orderpurpose' => ['OrderPurposeTB', 'Purpose', 255, 'OrderTB', 'order'],
        'purpose'  => ['PurposeTB', 'Purpose', 100, 'WithdrawalTB', 'withdrawal'],
    ];

    // Every value of one kind, with how many items use it.
    public function choices(string $kind)
    {
        return $this->choiceReply($kind);
    }

    // Adds a value. A name that is already there (any capitals) is not added twice: the saved spelling comes back.
    public function addChoice(string $kind)
    {
        [$table, $col, $max] = self::CHOICES[$kind];
        $name = $this->choiceName('name', $max);
        if (is_string($name) === false) {
            return $name;
        }

        $db = db_connect();
        $db->query("INSERT OR IGNORE INTO {$table} ({$col}) VALUES (?)", [$name]);
        $saved = $db->table($table)->select($col)->where($col, $name)->get()->getRowArray()[$col];

        return $this->choiceReply($kind, ['name' => $saved]);
    }

    // Renames a value, and the same value on every item that has it (Admin only, see Routes).
    public function renameChoice(string $kind)
    {
        [$table, $col, $max, $usedIn] = self::CHOICES[$kind];
        $name = $this->choiceName('name', $max);
        if (is_string($name) === false) {
            return $name;
        }
        $old = (string) $this->request->getPost('old');

        $db = db_connect();
        if (! $db->table($table)->where($col, $old)->countAllResults()) {
            return $this->choiceError($kind, 'That one no longer exists. Close this window and open it again.', 404);
        }
        // Only a capitals-only change may match itself (the column ignores capitals)
        if ($db->table($table)->where($col, $name)->where("{$col} <>", $old)->countAllResults()) {
            return $this->choiceError($kind, "\"{$name}\" is already in the list.");
        }

        $db->transStart();
        $db->table($table)->where($col, $old)->update([$col => $name]);
        $db->table($usedIn)->where($col, $old)->update([$col => $name]);
        $db->transComplete();

        return $this->choiceReply($kind, ['name' => $name, 'old' => $old]);
    }

    // Deletes a value nobody uses (Admin only). One that items still have is kept: those items would lose it.
    public function deleteChoice(string $kind)
    {
        [$table, $col, , $usedIn, $noun] = self::CHOICES[$kind];
        $name = (string) $this->request->getPost('name');

        $db   = db_connect();
        $used = $db->table($usedIn)->where($col, $name)->countAllResults();
        if ($used) {
            return $this->choiceError($kind, "\"{$name}\" is used by {$used} " . ($used === 1 ? $noun : $noun . 's') . ". Change those {$noun}s first.");
        }
        $db->table($table)->where($col, $name)->delete();

        return $this->choiceReply($kind);
    }

    // A typed name cleaned up (spaces trimmed and joined), or the error answer when it is empty or too long.
    private function choiceName(string $field, int $max)
    {
        $name = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost($field)));
        if ($name === '' || mb_strlen($name) > $max) {
            return $this->response->setStatusCode(422)->setJSON(['error' => "Type a name of 1 to {$max} characters.", 'csrf' => csrf_hash()]);
        }

        return $name;
    }

    private function choiceError(string $kind, string $message, int $status = 422)
    {
        return $this->response->setStatusCode($status)->setJSON(['error' => $message, 'csrf' => csrf_hash()]);
    }

    // The answer every choice call gives: the whole list (so the page can redraw it) plus the new CSRF token.
    // The token changes on every request, and the page must carry the current one.
    // $table and $col come from CHOICES above, never from the user.
    private function choiceReply(string $kind, array $extra = [])
    {
        [$table, $col, , $usedIn, $noun] = self::CHOICES[$kind];
        $items = db_connect()->query(
            "SELECT t.{$col} AS name, (SELECT COUNT(*) FROM {$usedIn} s WHERE s.{$col} = t.{$col}) AS used FROM {$table} t ORDER BY t.{$col}"
        )->getResultArray();

        return $this->response->setJSON($extra + ['items' => $items, 'noun' => $noun, 'csrf' => csrf_hash()]);
    }

    // Save the request form.
    public function save()
    {
        $itemIDs = $this->request->getPost('ItemID');   // a list, one per row
        $qtys    = $this->request->getPost('Qty');      // a list, one per row
        $sources = $this->request->getPost('Source') ?? [];
        $prices  = $this->request->getPost('UnitPrice') ?? [];

        if (empty($itemIDs)) {
            return redirect()->back()->with('error', 'Please add at least one item.');
        }
        foreach (self::SIGNERS as $field => $table) {
            $v = trim((string) $this->request->getPost($field));
            if ($v !== '' && ! db_connect()->table($table)->where($field, $v)->countAllResults()) {
                return redirect()->back()->withInput()->with('error', 'Choose the ' . ($field === 'RequestedByPosition' ? 'designation' : 'name or designation') . ' from the list.');
            }
        }
        $purpose = trim((string) $this->request->getPost('Purpose'));
        if ($purpose !== '' && ! db_connect()->table('RequestPurposeTB')->where('Purpose', $purpose)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose the purpose from the list.');
        }
        $funds = array_map('strtolower', array_column(db_connect()->table('SourceFundTB')->get()->getResultArray(), 'Source'));
        foreach ($sources as $s) {
            if (trim($s) !== '' && ! in_array(strtolower(trim($s)), $funds, true)) {
                return redirect()->back()->withInput()->with('error', 'Choose the source of fund from the list.');
            }
        }

        $db = db_connect();

        // A row can ask for an item that is not on the Items list yet: no ItemID, but a NewName (+ unit, category).
        // An item with that exact name already there is used instead (names compare without capitals).
        // Otherwise it is written down below with InStockroom = 0: hidden from the stockroom until its delivery is reviewed.
        $newNames = $this->request->getPost('NewName') ?? [];
        $newUnits = $this->request->getPost('NewUnit') ?? [];
        $newCats  = $this->request->getPost('NewCategory') ?? [];
        $newItems = [];   // row => the item to create
        [$okUnits, $okCats] = (new StockItemModel())->choices();
        foreach ($itemIDs as $i => $itemID) {
            $name = preg_replace('/\s+/', ' ', trim((string) ($newNames[$i] ?? '')));
            if (! empty($itemID) || $name === '') {
                continue;
            }
            $unit = trim((string) ($newUnits[$i] ?? ''));
            $cat  = trim((string) ($newCats[$i] ?? ''));
            if ($unit === '' || $cat === '' || mb_strlen($name) > 100 || mb_strlen($unit) > 20 || mb_strlen($cat) > 50) {
                return redirect()->back()->with('error', 'Row ' . ($i + 1) . ': a new item needs a unit and a category (name at most 100 characters, unit 20, category 50).');
            }
            if (! in_array($unit, $okUnits, true) || ! in_array($cat, $okCats, true)) {
                return redirect()->back()->with('error', 'Row ' . ($i + 1) . ': choose the unit and category from the lists.');
            }
            $found = $db->table('StockItemTB')->select('ItemID')->where('ItemName', $name)->get()->getRowArray();
            if ($found) {
                $itemIDs[$i] = $found['ItemID'];
            } else {
                $itemIDs[$i]  = 'new:' . mb_strtolower($name);   // so the same new item on two rows is caught below
                $newItems[$i] = ['ItemCode' => '', 'ItemName' => $name, 'Category' => $cat, 'Unit' => $unit,
                    'Qty' => 0, 'ReorderLevel' => 0, 'InStockroom' => 0];
            }
        }

        // The same item must not be on two rows.
        if (count($itemIDs) !== count(array_unique($itemIDs))) {
            return redirect()->back()->with('error', 'The same item is listed twice. Put it on one row with the total quantity.');
        }

        // Every row must have an item and a quantity of 1 or more.
        foreach ($itemIDs as $i => $itemID) {
            if (empty($itemID) || (int) $qtys[$i] < 1) {
                return redirect()->back()->with('error', 'Every row needs an item and a quantity of at least 1.');
            }
            $price = $prices[$i] ?? '';
            if ($price !== '' && (! is_numeric($price) || $price < 0)) {
                return redirect()->back()->with('error', 'A price must be a number, 0 or more.');
            }
            if (mb_strlen(trim($sources[$i] ?? '')) > 50) {
                return redirect()->back()->with('error', 'A source can be at most 50 characters.');
            }
        }

        $form = [];
        foreach (self::TEXT_FIELDS as $field => $max) {
            $form[$field] = trim((string) $this->request->getPost($field));
            if (mb_strlen($form[$field]) > $max) {
                return redirect()->back()->withInput()->with('error', 'The purpose can be at most 255 characters, and a name or designation at most 100.');
            }
        }

        $requestModel  = new RequestModel();
        $detailModel   = new RequestDetailModel();

        // transStart / transComplete = save everything, or save nothing at all.
        $db->transStart();

        $date      = (string) $this->request->getPost('DateRequested');
        $requestID = $requestModel->insert([
            'PRNumber'      => 'TMP-' . bin2hex(random_bytes(6)),   // replaced below, once we know the new RequestID
            'UserID'        => session()->get('UserID'),
            'DateRequested' => $date,
        ] + $form);

        // The PR number, like the PO number: the year + this request's place in that year, e.g. 2026-012.
        // shortcut: counting works for one office; the UNIQUE key on PRNumber stops a duplicate if two are
        // saved at the same moment (that save fails and asks to try again). Use a per-year counter table if that happens.
        $year     = date('Y', strtotime($date));
        $prNumber = sprintf('%s-%03d', $year, $db->table('RequestTB')->where('DateRequested >=', $year . '-01-01')
            ->where('DateRequested <=', $year . '-12-31')->where('RequestID <=', $requestID)->countAllResults());
        $requestModel->update($requestID, ['PRNumber' => $prNumber]);

        foreach ($newItems as $i => $new) {   // inside the same save: if the request fails, no stray item is left
            $db->table('StockItemTB')->insert($new);
            $itemIDs[$i] = $db->insertID();
        }

        foreach ($itemIDs as $i => $itemID) {
            $detailModel->insert([
                'RequestID'    => $requestID,
                'ItemID'       => $itemID,
                'Source'       => trim($sources[$i] ?? ''),
                'QtyRequested' => (int) $qtys[$i],
                'UnitPrice'    => round((float) ($prices[$i] ?? 0), 2),
            ]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'The request could not be saved. Please try again.');
        }

        return redirect()->to('/requests')->with('success', "PR {$prNumber} saved.");
    }

    // One request with its item lines, or a redirect when it is missing or belongs to somebody else.
    // Used by the request page and by the print page.
    private function findRequest($id)
    {
        $db = db_connect();

        $request = $db->table('RequestTB r')
            ->select('r.*, u.Fullname, o.OrderID, o.PONumber, o.OrderStatus')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->join('OrderTB o', 'o.RequestID = r.RequestID', 'left')   // may or may not have a PO yet
            ->where('r.RequestID', $id)
            ->get()->getRowArray();

        if (! $request) {
            return redirect()->to('/requests')->with('error', 'That request was not found.');
        }

        // Staff must not peek at somebody else's slip.
        if (session()->get('UserType') !== 'Admin' && $request['UserID'] != session()->get('UserID')) {
            return redirect()->to('/requests')->with('error', 'That request belongs to somebody else.');
        }

        $details = $db->table('RequestDetailsTB d')
            ->select('d.Source, d.QtyRequested, d.UnitPrice, s.ItemName, s.ItemCode, s.Category, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.RequestID', $id)
            ->orderBy('d.RequestDetailsID')   // the order they were typed in, like the paper form
            ->get()->getResultArray();

        $total = 0;
        foreach ($details as $d) {
            $total += $d['QtyRequested'] * (float) $d['UnitPrice'];
        }

        return ['request' => $request, 'details' => $details, 'total' => $total];
    }

    // Show one request slip with all of its item lines.
    public function view($id)
    {
        $data = $this->findRequest($id);

        return is_array($data) ? view('requests/view', $data) : $data;
    }

    // The same request laid out like the paper Purchase Request form, ready to print.
    public function print($id)
    {
        $data = $this->findRequest($id);

        return is_array($data) ? view('requests/print', $data) : $data;
    }
}
