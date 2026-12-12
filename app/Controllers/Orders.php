<?php

namespace App\Controllers;

use App\Libraries\XlsxWriter;
use App\Models\AcceptanceModel;
use App\Models\OrderModel;

// A Purchase Order (PO) is the paper the Admin sends to a supplier
// saying "please deliver the items on this request". Admin only.
class Orders extends BaseController
{
    // The text boxes of the official PO form, and how many characters each may hold.
    private const TEXT_FIELDS = [
        'SupplierAddress' => 150, 'SupplierTIN' => 30, 'SupplierTel' => 30, 'SupplierSEC' => 50, 'SupplierDTI' => 50,
        'ModeOfProcurement' => 50, 'Purpose' => 255, 'QuoteNo' => 50, 'Terms' => 150,
        'PlaceOfDelivery' => 100, 'DeliveryTerm' => 150,
        'NotedBy' => 100, 'NotedByPosition' => 100, 'ApprovedBy' => 100, 'ApprovedByPosition' => 100,
    ];

    // PO field => [its list table, the "+" window's kind]. The list is edited in that window; a PO may only use a value from it.
    private const LISTS = [
        'ModeOfProcurement' => ['ProcurementModeTB', 'mode', 'mode of procurement'],
        'SupplierName'      => ['SupplierTB', 'supplier', 'supplier name'],
        'PlaceOfDelivery'   => ['PlaceOfDeliveryTB', 'place', 'place of delivery'],
        'QuoteNo'           => ['QuoteNoTB', 'quote', 'quote no.'],
        'NotedBy'           => ['NotedByTB', 'notedby', '"noted by" name'],
        'NotedByPosition'   => ['NotedByPositionTB', 'notedpos', '"noted by" position'],
        'ApprovedBy'        => ['OrderApprovedByTB', 'poapprover', '"signed by" name'],
        'ApprovedByPosition' => ['OrderApprovedByPositionTB', 'poapproverpos', '"signed by" position'],
        'DeliveryTerm'      => ['DeliveryTermTB', 'delivery', 'delivery term'],
        'Purpose'           => ['OrderPurposeTB', 'orderpurpose', 'purpose'],
        'Terms'             => ['PaymentTermTB', 'payment', 'payment term'],
    ];

    // Filled in from the newest PO, so terms and signatories are typed only once.
    private const CARRY_OVER = ['ModeOfProcurement', 'PlaceOfDelivery', 'DeliveryTerm', 'Terms',
        'NotedBy', 'NotedByPosition', 'ApprovedBy', 'ApprovedByPosition'];

    // Filled in when a supplier picked by name has been used before.
    private const SUPPLIER_FIELDS = ['SupplierAddress', 'SupplierTIN', 'SupplierTel', 'SupplierSEC', 'SupplierDTI'];

    // Saved in OrderDeliveryTB (one row per PO), not in OrderTB.
    private const DELIVERY_FIELDS = ['PlaceOfDelivery', 'TargetDelivery', 'DeliveryTerm'];

    // OrderTB o joined to its delivery details, so each PO row has PlaceOfDelivery, TargetDelivery and DeliveryTerm.
    private function orderQuery()
    {
        return db_connect()->table('OrderTB o')
            ->select('o.*, d.PlaceOfDelivery, d.TargetDelivery, d.DeliveryTerm, ' . AcceptanceModel::orderAllDamagedSql('o'), false)
            ->join('OrderDeliveryTB d', 'd.OrderID = o.OrderID', 'left');
    }

    // Every purchase order, newest first. Used by the list page and by the Excel report.
    private function listQuery()
    {
        return $this->orderQuery()
            ->select('u.Fullname, r.PRNumber')
            ->join('RequestTB r', 'r.RequestID = o.RequestID')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->orderBy('o.PODate', 'DESC')      // newest first
            ->orderBy('o.OrderID', 'DESC');
    }

    // The item lines a PO orders (the lines of its request), with the price it pays.
    // Price = the supplier's quoted price, or the request's estimate when no quote was entered.
    private function orderLines(array $requestIDs): array
    {
        if (! $requestIDs) {
            return [];
        }

        return db_connect()->table('RequestDetailsTB d')
            ->select('d.RequestDetailsID, d.RequestID, d.QtyRequested, d.UnitPrice, d.QuotedPrice,
                      COALESCE(d.QuotedPrice, d.UnitPrice) AS Price, s.ItemName, s.ItemCode, s.Category, s.Unit', false)   // false: leave COALESCE as written
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->whereIn('d.RequestID', $requestIDs)
            ->orderBy('d.RequestDetailsID', 'ASC')   // the order they were typed in
            ->get()->getResultArray();
    }

    // Show the list of purchase orders.
    public function index()
    {
        [$orders, $pager] = $this->listPage($this->listQuery(), 'o.PODate', ['o.PONumber', 'o.SupplierName', 'u.Fullname', 'o.OrderStatus']);

        return view('orders/index', ['orders' => $orders, 'pager' => $pager]);
    }

    // Excel report: one row per purchase order (Summary) and one row per item ordered (Items).
    public function export()
    {
        $builder = $this->listQuery();
        $period  = $this->applyPeriod($builder, 'o.PODate');
        $orders  = $builder->get()->getResultArray();

        // A PO orders exactly the lines of the request it was made from.
        $lines = $this->orderLines(array_column($orders, 'RequestID'));

        $linesByRequest = [];
        foreach ($lines as $l) {
            $linesByRequest[$l['RequestID']][] = $l;
        }

        $summary = $items = [];
        foreach ($orders as $o) {
            $total = 0;
            foreach ($linesByRequest[$o['RequestID']] ?? [] as $l) {
                $amount  = round($l['QtyRequested'] * (float) $l['Price'], 2);
                $total  += $amount;
                $items[] = [$o['PONumber'], $o['PODate'], $o['SupplierName'], $l['ItemName'], $l['Category'],
                    (int) $l['QtyRequested'], $l['Unit'], (float) $l['Price'], $amount];
            }

            $summary[] = [$o['PONumber'], $o['PODate'], $o['SupplierName'], $o['ModeOfProcurement'], $o['Purpose'], $o['QuoteNo'],
                (string) ($o['TargetDelivery'] ?? ''), $o['DeliveryTerm'], $o['Terms'], $o['PRNumber'], $o['Fullname'],
                (['Received' => 'Received', 'Partial' => 'Partly received'][$o['OrderStatus']] ?? 'Pending'), round($total, 2), $o['AllDamaged'] ? 'All damaged' : ''];
        }

        $xlsx = (new XlsxWriter())
            ->addSheet('Summary', ['PO number', 'PO date', 'Supplier', 'Mode of procurement', 'Purpose', 'Quote no.', 'Date of delivery', 'Delivery term',
                'Payment term', 'PR No.', 'Requested by', 'Status', 'Total amount (Php)', 'Delivery status'], $summary)
            ->addSheet('Items', ['PO number', 'PO date', 'Supplier', 'Item', 'Category', 'Qty ordered', 'Unit', 'Unit price (Php)', 'Extended price (Php)'], $items);

        return $this->response->download('orders-' . $period . '.xlsx', $xlsx->build(), true);
    }

    // Show the PO form for one request.
    public function create($requestID)
    {
        $db = db_connect();

        $request = $db->table('RequestTB')->where('RequestID', $requestID)->get()->getRowArray();

        if (! $request) {
            return redirect()->to('/requests')->with('error', 'That request was not found.');
        }

        // One request gets one PO only.
        $existing = $db->table('OrderTB')->where('RequestID', $requestID)->get()->getRowArray();

        if ($existing) {
            return redirect()->to('/orders')->with('error', 'This request already has a purchase order.');
        }

        // Each supplier's details from their latest PO: the name box suggests them, and picking
        // one fills its address, TIN, phone and registration numbers.
        $suppliers = [];
        foreach ($db->table('OrderTB')->orderBy('OrderID', 'ASC')->get()->getResultArray() as $o) {
            $suppliers[$o['SupplierName']] = array_intersect_key($o, array_flip(self::SUPPLIER_FIELDS));
        }
        ksort($suppliers);

        // Terms and signatories from the newest PO, or the paper's usual wording for the very first one.
        $last     = $this->orderQuery()->orderBy('o.OrderID', 'DESC')->get(1)->getRowArray() ?? [];
        $defaults = array_merge([
            'ModeOfProcurement' => 'RFQ',
            'PlaceOfDelivery'   => 'Main Campus',
            'DeliveryTerm'      => 'Twenty days (20) upon serving the PO',
            'Terms'             => 'Full payment 30 days after the acceptance of goods',
            'NotedByPosition'   => 'Chief Administrative Officer',
            'ApprovedByPosition' => 'College President',
        ], array_filter(array_intersect_key($last, array_flip(self::CARRY_OVER)), static fn ($v) => $v !== ''));
        $defaults['Purpose'] = 'For Production Office Use.';

        return view('orders/create', [
            'request'   => $request,
            'details'   => $this->orderLines([$requestID]),
            'suppliers' => $suppliers,
            'defaults'  => $defaults,
            'lists'     => $this->lists(),
            'isAdmin'   => true,   // the PO form is Admin only
        ]);
    }

    // Every list's values, keyed by PO field.
    private function lists(): array
    {
        $db = db_connect();
        $out = [];
        foreach (self::LISTS as $field => [$table]) {
            $out[$field] = array_column($db->table($table)->orderBy($field)->get()->getResultArray(), $field);
        }

        return $out;
    }

    // Save the PO form.
    public function save()
    {
        $rules = [
            'RequestID'    => 'required|is_natural_no_zero',
            'PODate'       => 'required|valid_date',
            'SupplierName'   => 'required|max_length[100]',
            'QuoteDate'      => 'permit_empty|valid_date',
            'TargetDelivery' => 'permit_empty|valid_date',
        ];
        foreach (self::TEXT_FIELDS as $field => $max) {
            $rules[$field] = "permit_empty|max_length[{$max}]";
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        // Mode of procurement and the two terms must come from their lists (the "+" window adds to them)
        foreach ($this->lists() as $field => $values) {
            $v = trim((string) $this->request->getPost($field));
            if ($v !== '' && ! in_array(strtolower($v), array_map('strtolower', $values), true)) {
                return redirect()->back()->withInput()->with('error', 'Choose the ' . self::LISTS[$field][2] . ' from the list.');
            }
        }

        $requestID = $this->request->getPost('RequestID');

        // The supplier's price for each line, keyed by RequestDetailsID
        $lineIDs = (array) $this->request->getPost('RequestDetailsID');
        $prices  = (array) $this->request->getPost('QuotedPrice');
        foreach ($prices as $price) {
            if ($price !== '' && (! is_numeric($price) || $price < 0)) {
                return redirect()->back()->withInput()->with('error', 'A quoted price must be a number, 0 or more.');
            }
        }

        $orderModel = new OrderModel();

        // Check again here, in case two people pressed Save at the same time.
        if ($orderModel->where('RequestID', $requestID)->first()) {
            return redirect()->to('/orders')->with('error', 'This request already has a purchase order.');
        }

        $poDate = $this->request->getPost('PODate');
        $db     = db_connect();

        $db->transStart();

        $data = [
            'RequestID'      => $requestID,
            'PONumber'       => 'TMP-' . bin2hex(random_bytes(6)),   // replaced below, once we know the new OrderID
            'PODate'         => $poDate,
            'SupplierName'   => trim((string) $this->request->getPost('SupplierName')),
            'QuoteDate'      => $this->request->getPost('QuoteDate') ?: null,
            'TargetDelivery' => $this->request->getPost('TargetDelivery') ?: null,
            'OrderStatus'    => 'Pending',      // 'Partial' after the first delivery, 'Received' once everything is in
        ];
        foreach (array_keys(self::TEXT_FIELDS) as $field) {
            $data[$field] = trim((string) $this->request->getPost($field));
        }
        $delivery = array_intersect_key($data, array_flip(self::DELIVERY_FIELDS));
        $orderModel->insert(array_diff_key($data, $delivery));

        // The PO number, like the paper: the year + this PO's place in that year, e.g. 2026-064.
        // ponytail: counting works for one office making POs; the UNIQUE key on PONumber stops a
        // duplicate if two are saved at the same moment (that save fails and asks to try again).
        // Use a per-year counter table if many people make POs at once.
        $orderID  = $orderModel->getInsertID();
        $db->table('OrderDeliveryTB')->insert(['OrderID' => $orderID] + $delivery);
        $year    = date('Y', strtotime($poDate));
        $seq      = $db->table('OrderTB')->where('PODate >=', $year . '-01-01')->where('PODate <=', $year . '-12-31')
            ->where('OrderID <=', $orderID)->countAllResults();
        $poNumber = sprintf('%s-%03d', $year, $seq);
        $orderModel->update($orderID, ['PONumber' => $poNumber]);

        // Write the quoted prices onto the request's lines. The RequestID check means a
        // line from some other request can never be changed from this form.
        foreach ($lineIDs as $i => $lineID) {
            $price = $prices[$i] ?? '';
            $db->table('RequestDetailsTB')
                ->where('RequestDetailsID', (int) $lineID)
                ->where('RequestID', (int) $requestID)
                ->update(['QuotedPrice' => $price === '' ? null : round((float) $price, 2)]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The purchase order could not be saved. Please try again.');
        }

        return redirect()->to('/orders')->with('success', "Purchase order {$poNumber} saved.");
    }

    // Show one purchase order on screen.
    public function view($id)
    {
        $data = $this->findOrder($id);

        return is_array($data) ? view('orders/view', $data) : $data;
    }

    // The same purchase order on paper, laid out like the supplier's quote.
    public function print($id)
    {
        $data = $this->findOrder($id);

        helper('money');   // amount_in_words() for "Total Amount in Words"

        return is_array($data) ? view('orders/print', $data) : $data;
    }

    // One PO with its lines and grand total, or a redirect when it does not exist.
    private function findOrder($id)
    {
        $order = $this->orderQuery()
            ->select('u.Fullname, r.PRNumber, r.DateRequested')
            ->join('RequestTB r', 'r.RequestID = o.RequestID')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->where('o.OrderID', $id)
            ->get()->getRowArray();

        if (! $order) {
            return redirect()->to('/orders')->with('error', 'That purchase order was not found.');
        }

        // The item lines come from the request this PO was made from.
        $details = $this->orderLines([$order['RequestID']]);

        $total = 0;
        foreach ($details as $d) {
            $total += $d['QtyRequested'] * (float) $d['Price'];
        }

        return ['order' => $order, 'details' => $details, 'total' => $total];
    }
}
