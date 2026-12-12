<?php

namespace App\Controllers;

use App\Libraries\XlsxWriter;
use App\Models\AcceptanceModel;
use App\Models\DeliveryReceiptDetailModel;
use App\Models\DeliveryReceiptModel;
use App\Models\OrderModel;

// A delivery receipt (DR) is the paper the store hands over when it delivers what we ordered
// on a purchase order. Here we only write it down. It does NOT change the stock: the stock goes
// up later: the delivery is accepted on the Acceptance page, then reviewed for damage. Admin only.
class DeliveryReceipts extends BaseController
{
    // Every delivery receipt, newest first. Used by the list page and by the Excel report.
    private function listQuery()
    {
        return db_connect()->table('DeliveryReceiptTB dr')
            // AllDamaged: the delivery received against this receipt had nothing good in it (a subquery, so a receipt never repeats)
            ->select('dr.*, o.PONumber, o.SupplierName, u.Fullname, EXISTS (SELECT 1 FROM AcceptanceTB a WHERE a.DRID = dr.DRID AND '
                . AcceptanceModel::allDamagedCondition('a') . ') AS AllDamaged', false)
            ->join('OrderTB o', 'o.OrderID = dr.OrderID')
            ->join('UserTB u', 'u.UserID = dr.UserID')
            ->orderBy('dr.DRDate', 'DESC')      // newest first
            ->orderBy('dr.DRID', 'DESC');
    }

    // Every item line on every receipt (for the Excel report).
    private function lineQuery()
    {
        return db_connect()->table('DeliveryReceiptDetailsTB d')
            ->select('d.QtyDelivered, s.ItemCode, s.ItemName, s.Unit, dr.DRID, dr.DRNo, dr.DRDate, o.PONumber, o.SupplierName, EXISTS (SELECT 1 FROM AcceptanceTB a WHERE a.DRID = dr.DRID AND '
                . AcceptanceModel::allDamagedCondition('a') . ') AS AllDamaged', false)
            ->join('DeliveryReceiptTB dr', 'dr.DRID = d.DRID')
            ->join('OrderTB o', 'o.OrderID = dr.OrderID')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->orderBy('dr.DRDate', 'DESC')
            ->orderBy('dr.DRID', 'DESC')
            ->orderBy('d.DRDetailsID', 'ASC');
    }

    // Show the list of delivery receipts.
    public function index()
    {
        [$receipts, $pager] = $this->listPage($this->listQuery(), 'dr.DRDate', ['dr.DRNo', 'o.PONumber', 'o.SupplierName', 'dr.Remarks']);

        return view('deliveryreceipts/index', ['receipts' => $receipts, 'pager' => $pager]);
    }

    // Excel report: one row per receipt (Summary) and one row per item line (Items).
    public function export()
    {
        $builder  = $this->listQuery();
        $period   = $this->applyPeriod($builder, 'dr.DRDate');
        $receipts = $builder->get()->getResultArray();

        $lineBuilder = $this->lineQuery();
        $this->applyPeriod($lineBuilder, 'dr.DRDate');
        $lines = $lineBuilder->get()->getResultArray();

        $counts = [];
        foreach ($lines as $l) {
            $counts[$l['DRID']]['lines'] = ($counts[$l['DRID']]['lines'] ?? 0) + 1;
            $counts[$l['DRID']]['qty']   = ($counts[$l['DRID']]['qty'] ?? 0) + (int) $l['QtyDelivered'];
        }

        $summary = [];
        foreach ($receipts as $r) {
            $summary[] = [$r['DRNo'], $r['DRDate'], $r['PONumber'], $r['SupplierName'], $r['DeliveredBy'], (string) ($r['Remarks'] ?? ''),
                (int) ($counts[$r['DRID']]['lines'] ?? 0), (int) ($counts[$r['DRID']]['qty'] ?? 0), $r['Fullname'], $r['AllDamaged'] ? 'All damaged' : ''];
        }

        $items = [];
        foreach ($lines as $l) {
            $items[] = [$l['DRNo'], $l['DRDate'], $l['PONumber'], $l['SupplierName'], $l['ItemCode'], $l['ItemName'], (int) $l['QtyDelivered'], $l['Unit'], $l['AllDamaged'] ? 'All damaged' : ''];
        }

        $xlsx = (new XlsxWriter())
            ->addSheet('Summary', ['DR no.', 'DR date', 'PO number', 'Supplier', 'Delivered by', 'Remarks', 'Lines', 'Qty delivered', 'Recorded by', 'Delivery status'], $summary)
            ->addSheet('Items', ['DR no.', 'DR date', 'PO number', 'Supplier', 'Item code', 'Item', 'Qty delivered', 'Unit', 'Delivery status'], $items);

        return $this->response->download('delivery-receipts-' . $period . '.xlsx', $xlsx->build(), true);
    }

    // Show the form for a new delivery receipt on one purchase order.
    public function create($orderID)
    {
        $order = db_connect()->table('OrderTB')->where('OrderID', $orderID)->get()->getRowArray();

        if (! $order) {
            return redirect()->to('/orders')->with('error', 'That purchase order was not found.');
        }

        $lines = array_filter((new OrderModel())->outstanding($order), static fn ($l) => $l['Left'] > 0);

        if ($order['OrderStatus'] === 'Received' || ! $lines) {
            return redirect()->to('/orders')->with('error', 'Everything on this purchase order was already received.');
        }

        return view('deliveryreceipts/create', ['order' => $order, 'details' => $lines]);
    }

    // Save the delivery receipt. Stock is NOT touched here.
    public function save()
    {
        $orderID = (int) $this->request->getPost('OrderID');
        $itemIDs = (array) $this->request->getPost('ItemID');
        $qtys    = (array) $this->request->getPost('QtyDelivered');

        $rules = [
            'DRNo'        => 'required|max_length[50]',
            'DRDate'      => 'required|valid_date',
            'DeliveredBy' => 'permit_empty|max_length[100]',
            'Remarks'     => 'permit_empty|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $orderModel = new OrderModel();
        $order      = $orderModel->find($orderID);

        if (! $order || $order['OrderStatus'] === 'Received') {
            return redirect()->to('/orders')->with('error', 'Everything on this purchase order was already received.');
        }

        // Check every number against what is still to come, on the server (the form can be changed).
        $left = $orderModel->outstanding($order);
        $rows = [];
        foreach ($itemIDs as $i => $itemID) {
            $qty = $qtys[$i] ?? '';
            if (! isset($left[$itemID]) || ! ctype_digit((string) $qty)) {
                return redirect()->back()->withInput()->with('error', 'Every quantity must be a whole number, 0 or more.');
            }
            if ((int) $qty > $left[$itemID]['Left']) {
                return redirect()->back()->withInput()
                    ->with('error', "Only {$left[$itemID]['Left']} {$left[$itemID]['ItemName']} are still to come on this purchase order.");
            }
            if ((int) $qty > 0) {
                $rows[] = ['ItemID' => (int) $itemID, 'Qty' => (int) $qty];
            }
        }

        if (! $rows) {
            return redirect()->back()->withInput()->with('error', 'Enter at least one item quantity from the delivery receipt.');
        }

        $drNo = trim((string) $this->request->getPost('DRNo'));
        $db   = db_connect();

        // The same DR number must not be written down twice for one purchase order.
        if ($db->table('DeliveryReceiptTB')->where('OrderID', $orderID)->where('DRNo', $drNo)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', "Delivery receipt {$drNo} is already recorded for this purchase order.");
        }

        $headModel   = new DeliveryReceiptModel();
        $detailModel = new DeliveryReceiptDetailModel();

        // transStart / transComplete = save everything, or save nothing at all.
        $db->transStart();

        $drID = $headModel->insert([
            'OrderID'     => $orderID,
            'DRNo'        => $drNo,
            'DRDate'      => $this->request->getPost('DRDate'),
            'DeliveredBy' => trim((string) $this->request->getPost('DeliveredBy')),
            'Remarks'     => trim((string) $this->request->getPost('Remarks')),
            'UserID'      => session()->get('UserID'),
        ]);

        foreach ($rows as $r) {
            $detailModel->insert(['DRID' => $drID, 'ItemID' => $r['ItemID'], 'QtyDelivered' => $r['Qty']]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'The delivery receipt could not be saved. Please try again.');
        }

        return redirect()->to('/delivery-receipts/view/' . $drID)->with('success', "Delivery receipt {$drNo} saved.");
    }

    // Show one delivery receipt on screen.
    public function view($id)
    {
        $data = $this->findReceipt($id);

        return is_array($data) ? view('deliveryreceipts/view', $data) : $data;
    }

    // The same delivery receipt on paper.
    public function print($id)
    {
        $data = $this->findReceipt($id);

        return is_array($data) ? view('deliveryreceipts/print', $data) : $data;
    }

    // One receipt with its lines (and the acceptance made from it, if any), or a redirect when it does not exist.
    private function findReceipt($id)
    {
        $db = db_connect();

        $receipt = $db->table('DeliveryReceiptTB dr')
            ->select('dr.*, o.PONumber, o.SupplierName, o.SupplierAddress, o.OrderStatus, u.Fullname')
            ->join('OrderTB o', 'o.OrderID = dr.OrderID')
            ->join('UserTB u', 'u.UserID = dr.UserID')
            ->where('dr.DRID', $id)
            ->get()->getRowArray();

        if (! $receipt) {
            return redirect()->to('/delivery-receipts')->with('error', 'That delivery receipt was not found.');
        }

        $details = $db->table('DeliveryReceiptDetailsTB d')
            ->select('d.QtyDelivered, s.ItemCode, s.ItemName, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.DRID', $id)
            ->orderBy('d.DRDetailsID', 'ASC')
            ->get()->getResultArray();

        $acceptance = $db->table('AcceptanceTB')->select('AcceptanceTB.*, ' . AcceptanceModel::allDamagedSql('AcceptanceTB'), false)->where('DRID', $id)->get()->getRowArray();

        return ['receipt' => $receipt, 'details' => $details, 'acceptance' => $acceptance];
    }
}
