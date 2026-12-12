<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the OrderTB table (the Purchase Order sent to a supplier).
class OrderModel extends Model
{
    // A PO not fully received this many days after its PO date gets a "Late?" hint (dashboard and Orders list).
    public const LATE_AFTER_DAYS = 14;

    public static function isLate(array $order): bool
    {
        return $order['OrderStatus'] !== 'Received'
            && strtotime($order['PODate']) < strtotime('today -' . self::LATE_AFTER_DAYS . ' days');
    }

    protected $table         = 'OrderTB';
    protected $primaryKey    = 'OrderID';
    protected $returnType    = 'array';
    protected $allowedFields = ['RequestID', 'PONumber', 'PODate', 'SupplierName',
        'SupplierAddress', 'SupplierTIN', 'SupplierTel', 'SupplierSEC', 'SupplierDTI', 'ModeOfProcurement', 'Purpose',
        'QuoteNo', 'QuoteDate', 'Terms',   // the delivery details live in OrderDeliveryTB
        'NotedBy', 'NotedByPosition', 'ApprovedBy', 'ApprovedByPosition', 'OrderStatus'];

    // For each item on this PO: how many were ordered, how many arrived (Good, or not yet reviewed),
    // and how many are still to come. Damaged items do not count, so the supplier still owes them.
    // Shared by the receiving form (Acceptance) and the delivery receipt, so they never disagree.
    public function outstanding(array $order): array
    {
        $lines = $this->db->table('RequestDetailsTB d')
            ->select('d.ItemID, d.QtyRequested, s.ItemName, s.ItemCode, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.RequestID', $order['RequestID'])
            ->orderBy('d.RequestDetailsID', 'ASC')
            ->get()->getResultArray();

        $good = array_column($this->db->table('AcceptanceDetailsTB d')
            ->select('d.ItemID, SUM(d.QtyAccepted) AS Qty', false)
            ->join('AcceptanceTB a', 'a.AcceptanceID = d.AcceptanceID')
            ->where('a.OrderID', $order['OrderID'])
            ->whereIn('d.ItemCondition', ['Good', 'Pending'])
            ->groupBy('d.ItemID')
            ->get()->getResultArray(), 'Qty', 'ItemID');

        $result = [];
        foreach ($lines as $l) {
            $l['Received']        = (int) ($good[$l['ItemID']] ?? 0);
            $l['Left']            = max(0, (int) $l['QtyRequested'] - $l['Received']);
            $result[$l['ItemID']] = $l;
        }

        return $result;
    }

    // Set the PO to 'Partial' or 'Received' from what has arrived. Returns how many units are still to come.
    public function refreshStatus(int $orderID): int
    {
        $order       = $this->find($orderID);
        $stillToCome = array_sum(array_column($this->outstanding($order), 'Left'));
        $this->update($orderID, ['OrderStatus' => $stillToCome ? 'Partial' : 'Received']);

        return $stillToCome;
    }
}
