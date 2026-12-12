<?php

namespace App\Controllers;

use App\Models\StockItemModel;

// The first page you see after logging in.
// The Admin sees the work that is waiting. Staff see only their own slips.
// ?year=2026&month=03 shows only that Year / Month (BaseController::applyPeriod, as on the list pages).
// "Running low" is never narrowed: it is what is on the shelf right now.
class Dashboard extends BaseController
{
    public function index()
    {
        $db        = db_connect();
        $itemModel = new StockItemModel();
        $isAdmin   = session()->get('UserType') === 'Admin';
        $userID    = session()->get('UserID');

        // Every request with its purchase order, if it has one. Newest date first.
        $requestQuery = $db->table('RequestTB r')
            ->select('r.RequestID, r.PRNumber, r.DateRequested, u.Fullname, o.OrderID, o.PONumber, o.OrderStatus')
            ->join('UserTB u', 'u.UserID = r.UserID')
            ->join('OrderTB o', 'o.RequestID = r.RequestID', 'left')
            ->orderBy('r.DateRequested', 'DESC')
            ->orderBy('r.RequestID', 'DESC');

        // Staff only see their own slips. The Admin sees everybody's.
        if (! $isAdmin) {
            $requestQuery->where('r.UserID', $userID);
        }

        // Requests that still need a purchase order, whatever the Year / Month: the cards say "of 3 overall".
        $waitingAll = (clone $requestQuery)->where('o.OrderID', null)->countAllResults();

        $period   = $this->applyPeriod($requestQuery, 'r.DateRequested');
        $requests = $requestQuery->get()->getResultArray();
        $noPO     = array_filter($requests, static fn ($r) => ! $r['OrderID']);

        $fullname = trim((string) session()->get('Fullname'));
        $data = [
            'isAdmin'    => $isAdmin,
            'firstName'  => $fullname !== '' ? strtok($fullname, ' ') : (string) session()->get('Username'),
            // Only items in the stockroom: one asked for on a PR counts once its delivery is reviewed
            'totalItems' => $itemModel->where('InStockroom', 1)->countAllResults(),

            // Items that are running out: on-hand quantity is at or below the reorder level.
            'lowCount'   => $itemModel->where('InStockroom', 1)->where('Qty <= ReorderLevel')->countAllResults(),
            'outOfStock' => $itemModel->where('InStockroom', 1)->where('Qty <= ReorderLevel')->where('Qty', 0)->countAllResults(),
            // The six most urgent: empty first, then the smallest share of the reorder level.
            'lowStock' => $itemModel->where('InStockroom', 1)->where('Qty <= ReorderLevel')
                ->orderBy('Qty = 0', 'DESC', false)->orderBy('Qty * 1.0 / NULLIF(ReorderLevel, 0)', 'ASC', false)->orderBy('ItemName', 'ASC')
                ->findAll(6),

            'years'       => $this->years($isAdmin ? null : (int) $userID),
            'filtered'    => $period !== 'all',
            'periodLabel' => $this->periodLabel($period),
            'periodQuery' => $this->periodQuery($period),   // ['year' => '2026', 'month' => '03'], only what is picked
            'waitingAll'  => $waitingAll,
        ];

        if ($isAdmin) {
            // Deliveries accepted but not reviewed yet: their good items go into stock only after the review.
            $reviewQuery = $db->table('AcceptanceTB a')
                ->select('a.AcceptanceID, a.AcceptanceDate, o.PONumber, o.SupplierName, COUNT(d.AcceptanceDetailsID) AS LineCount')
                ->join('OrderTB o', 'o.OrderID = a.OrderID')
                ->join('AcceptanceDetailsTB d', 'd.AcceptanceID = a.AcceptanceID', 'left')
                ->where('a.ReviewStatus', 'Pending')
                ->groupBy('a.AcceptanceID, a.AcceptanceDate, o.PONumber, o.SupplierName')
                ->orderBy('a.AcceptanceDate', 'DESC')
                ->orderBy('a.AcceptanceID', 'DESC');
            $data['toReviewAll'] = $reviewQuery->countAllResults(false);   // false: keep the query for the rows below
            $this->applyPeriod($reviewQuery, 'a.AcceptanceDate');
            $data['toReview'] = $reviewQuery->get()->getResultArray();

            // Requests that still need a purchase order.
            $data['waitingRequests'] = $noPO;

            // Purchase orders whose delivery has not arrived yet.
            $orderQuery = $db->table('OrderTB')
                ->whereIn('OrderStatus', ['Pending', 'Partial'])
                ->orderBy('PODate', 'DESC')
                ->orderBy('OrderID', 'DESC');
            $data['pendingOrdersAll'] = $orderQuery->countAllResults(false);
            $this->applyPeriod($orderQuery, 'PODate');
            $data['pendingOrders'] = $orderQuery->get()->getResultArray();

            // The five newest release slips, with how many lines each one has.
            $releaseQuery = $db->table('WithdrawalTB w')
                ->select('w.WithdrawalID, w.ReleaseDate, u.Fullname, COUNT(d.WithdrawalDetailsID) AS LineCount')
                ->join('UserTB u', 'u.UserID = w.UserID')
                ->join('WithdrawalDetailsTB d', 'd.WithdrawalID = w.WithdrawalID', 'left')
                ->groupBy('w.WithdrawalID, w.ReleaseDate, u.Fullname')
                ->orderBy('w.ReleaseDate', 'DESC')
                ->orderBy('w.WithdrawalID', 'DESC')
                ->limit(5);
            $this->applyPeriod($releaseQuery, 'w.ReleaseDate');
            $data['recentReleases'] = $releaseQuery->get()->getResultArray();
        } else {
            $data['myRequestCount']    = count($requests);
            $data['myRequests']        = array_slice($requests, 0, 5);   // the five newest
            $data['myWaitingCount']    = count($noPO);

            $withdrawalQuery = $db->table('WithdrawalTB')->where('UserID', $userID);
            $this->applyPeriod($withdrawalQuery, 'ReleaseDate');
            $data['myWithdrawalCount'] = $withdrawalQuery->countAllResults();
        }

        return view('dashboard/index', $data);
    }

    // Every year with records, newest first, for the Year drop-down. Staff ($userID): only the years of their own slips.
    private function years(?int $userID): array
    {
        $mine  = $userID !== null ? ' WHERE UserID = ?' : '';
        $parts = [
            'SELECT YEAR(DateRequested) AS y FROM RequestTB' . $mine,
            'SELECT YEAR(ReleaseDate) AS y FROM WithdrawalTB' . $mine,
        ];
        if ($userID === null) {   // Staff do not see orders and deliveries
            $parts[] = 'SELECT YEAR(PODate) AS y FROM OrderTB';
            $parts[] = 'SELECT YEAR(AcceptanceDate) AS y FROM AcceptanceTB';
        }

        $sql = implode(' UNION ', $parts) . ' ORDER BY y DESC';

        return array_column(db_connect()->query($sql, $userID !== null ? [$userID, $userID] : null)->getResultArray(), 'y');
    }

    // The picked Year / Month, for the drop-downs and links. A value applyPeriod() did not accept is left out.
    private function periodQuery(string $period): array
    {
        if ($period === 'all') {
            return [];
        }
        if (preg_match('/^(\d{4})(?:-(\d{2}))?$/', $period, $m)) {
            return array_filter(['year' => $m[1], 'month' => $m[2] ?? '']);
        }

        return ['month' => sprintf('%02d', (int) $this->request->getGet('month'))];   // a month in every year
    }

    // Every item at or below its reorder level, on paper, grouped by category, to check on the shelves.
    public function lowPrint()
    {
        $items = (new StockItemModel())->where('InStockroom', 1)->where('Qty <= ReorderLevel')
            ->orderBy('Category', 'ASC')->orderBy('ItemName', 'ASC')->findAll();

        return view('dashboard/low_print', ['items' => $items, 'printedBy' => (string) session()->get('Fullname')]);
    }
}
