<?php

namespace App\Controllers;

use App\Libraries\XlsxWriter;
use App\Models\StockItemModel;
use App\Models\UserModel;
use App\Models\WithdrawalDetailModel;
use App\Models\WithdrawalModel;
use CodeIgniter\Database\RawSql;

// Somebody takes items out of the stockroom, so the stock goes DOWN.
class Withdrawals extends BaseController
{
    // The release slips this person may see. Used by the list page and by the Excel report.
    private function listQuery()
    {
        $builder = db_connect()->table('WithdrawalTB w')
            ->select('w.*, u.Fullname, rb.Fullname AS ReleasedByName')
            ->join('UserTB u', 'u.UserID = w.UserID')
            ->join('UserTB rb', 'rb.UserID = w.ReleasedBy', 'left')   // empty on slips saved before this was recorded
            ->orderBy('w.ReleaseDate', 'DESC')     // newest first
            ->orderBy('w.WithdrawalID', 'DESC');

        // Staff only see the slips made out to them. The Admin sees everybody's.
        if (session()->get('UserType') !== 'Admin') {
            $builder->where('w.UserID', session()->get('UserID'));
        }

        return $builder;
    }

    // The search box finds a slip by its number as shown ("WD-0012", "0012" or "12").
    private static function wdSearch(): RawSql
    {
        return new RawSql("CONCAT('WD-', LPAD(w.WithdrawalID, 4, '0'))");
    }

    // Show the list of release slips.
    public function index()
    {
        [$withdrawals, $pager] = $this->listPage($this->listQuery(), 'w.ReleaseDate', [self::wdSearch(), 'u.Fullname', 'w.Purpose']);

        return view('withdrawals/index', ['withdrawals' => $withdrawals, 'pager' => $pager]);
    }

    // Excel report: one row per release slip (Summary) and one row per item line (Items).
    public function export()
    {
        $builder = $this->listQuery();
        $period  = $this->applyPeriod($builder, 'w.ReleaseDate');
        $slips   = $builder->get()->getResultArray();

        $lines = [];
        if ($slips) {
            $lines = db_connect()->table('WithdrawalDetailsTB d')
                ->select('d.WithdrawalID, d.QtyReleased, s.ItemName, s.Category')
                ->join('StockItemTB s', 's.ItemID = d.ItemID')
                ->whereIn('d.WithdrawalID', array_column($slips, 'WithdrawalID'))
                ->orderBy('d.WithdrawalID', 'DESC')
                ->orderBy('s.ItemName', 'ASC')
                ->get()->getResultArray();
        }

        $totals = [];
        foreach ($lines as $l) {
            $totals[$l['WithdrawalID']]['lines'] = ($totals[$l['WithdrawalID']]['lines'] ?? 0) + 1;
            $totals[$l['WithdrawalID']]['qty']   = ($totals[$l['WithdrawalID']]['qty'] ?? 0) + (int) $l['QtyReleased'];
        }

        $byID    = array_column($slips, null, 'WithdrawalID');
        $summary = [];
        foreach ($slips as $w) {
            $summary[] = [wd_no($w['WithdrawalID']), $w['ReleaseDate'], $w['Fullname'], $w['Purpose'], (string) $w['ReleasedByName'],
                (int) ($totals[$w['WithdrawalID']]['lines'] ?? 0), (int) ($totals[$w['WithdrawalID']]['qty'] ?? 0)];
        }

        $items = [];
        foreach ($lines as $l) {
            $w       = $byID[$l['WithdrawalID']];
            $items[] = [wd_no($l['WithdrawalID']), $w['ReleaseDate'], $w['Fullname'], $w['Purpose'], (string) $w['ReleasedByName'], $l['ItemName'], $l['Category'], (int) $l['QtyReleased']];
        }

        $xlsx = (new XlsxWriter())
            ->addSheet('Summary', ['Withdrawal No.', 'Date released', 'Withdrawn by', 'Purpose', 'Released by', 'Lines', 'Total qty'], $summary)
            ->addSheet('Items', ['Withdrawal No.', 'Date released', 'Withdrawn by', 'Purpose', 'Released by', 'Item', 'Category', 'Qty released'], $items);

        return $this->response->download('withdrawals-' . $period . '.xlsx', $xlsx->build(), true);
    }

    // Show the blank release form.
    public function create()
    {
        $itemModel = new StockItemModel();
        $userModel = new UserModel();

        return view('withdrawals/create', [
            // the number this slip will most likely get; the real one is in the "released" message after saving
            'nextNo' => wd_no((int) db_connect()->query('SELECT COALESCE(MAX(WithdrawalID), 0) + 1 AS n FROM WithdrawalTB')->getRow('n')),
            'items' => $itemModel->where('Qty >', 0)->orderBy('ItemName', 'ASC')->findAll(),
            'categoryList' => $itemModel->choices()[1],   // the list the "+" window edits
            'isAdmin' => session()->get('UserType') === 'Admin',   // Staff may add a category; renaming / deleting is Admin only
            'users' => $userModel->where('isActive', 1)->orderBy('Fullname', 'ASC')->findAll(),
            // the Purpose list (the "+" window edits it)
            'purposes' => array_column(db_connect()->table('PurposeTB')->orderBy('Purpose')->get()->getResultArray(), 'Purpose'),
        ]);
    }

    // Save the release form AND take the items out of the stockroom.
    public function save()
    {
        $itemIDs = $this->request->getPost('ItemID');
        $qtys    = $this->request->getPost('QtyReleased');

        if (empty($itemIDs)) {
            return redirect()->back()->with('error', 'Please add at least one item.');
        }

        // The same item must not be on two rows. Each row is checked against the
        // shelf on its own, so two rows of one item could take out more than there is.
        if (count($itemIDs) !== count(array_unique($itemIDs))) {
            return redirect()->back()->with('error', 'The same item is listed twice. Put it on one row with the total quantity.');
        }

        // Only people with an active account (Staff or Admin) can withdraw. The form lists only them; this stops a tampered form.
        $withdrawer = (new UserModel())->where('UserID', (int) $this->request->getPost('UserID'))->where('isActive', 1)
            ->whereIn('UserType', ['Admin', 'Staff'])->first();
        if (! $withdrawer) {
            return redirect()->back()->withInput()->with('error', 'Items can only be withdrawn by someone with an active Staff or Admin account.');
        }

        // What the items are taken out for. Left empty = office use, the usual case.
        $purpose = trim((string) $this->request->getPost('Purpose')) ?: 'Office use';
        if (! db_connect()->table('PurposeTB')->where('Purpose', $purpose)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose the purpose from the list.');
        }

        $itemModel = new StockItemModel();

        // ***** CHECK EVERYTHING FIRST, BEFORE SAVING ANYTHING *****
        // We must never release more than what is really on the shelf.
        foreach ($itemIDs as $i => $itemID) {
            $qty = (int) $qtys[$i];

            if (empty($itemID) || $qty < 1) {
                return redirect()->back()->with('error', 'Every row needs an item and a quantity of at least 1.');
            }

            $item = $itemModel->find($itemID);

            if (! $item) {
                return redirect()->back()->with('error', 'One of the items was not found.');
            }

            if ($qty > $item['Qty']) {
                return redirect()->back()->with(
                    'error',
                    'Not enough stock for ' . $item['ItemName'] . '. Only ' . $item['Qty'] . ' left, but ' . $qty . ' was asked for.'
                );
            }
        }

        $db          = db_connect();
        $headModel   = new WithdrawalModel();
        $detailModel = new WithdrawalDetailModel();

        // Save everything, or nothing at all.
        $db->transBegin();

        $withdrawalID = $headModel->insert([
            'UserID'      => $withdrawer['UserID'],
            'ReleasedBy'  => session()->get('UserID'),
            'ReleaseDate' => $this->request->getPost('ReleaseDate'),
            'Purpose'     => $purpose,
        ]);

        foreach ($itemIDs as $i => $itemID) {
            $qty = (int) $qtys[$i];

            // ***** THIS IS WHERE THE STOCK GOES DOWN *****
            // One statement that only succeeds while enough is on the shelf, so two people releasing
            // the same item at the same moment can never take out more than there is.
            $db->query('UPDATE StockItemTB SET Qty = Qty - ? WHERE ItemID = ? AND Qty >= ?', [$qty, $itemID, $qty]);
            if ($db->affectedRows() !== 1) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'The stock changed while you were filling in the form. Nothing was released; check the quantities and try again.');
            }

            // The slip's "Stock" column: what was on hand just before. Read inside the transaction,
            // where this row is locked by the UPDATE above, so another release cannot slip in between.
            $left = (int) $db->query('SELECT Qty FROM StockItemTB WHERE ItemID = ?', [$itemID])->getRow('Qty');

            $detailModel->insert([
                'WithdrawalID' => $withdrawalID,
                'ItemID'       => $itemID,
                'QtyReleased'  => $qty,
                'StockBefore'  => $left + $qty,
            ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', 'The release could not be saved. Nothing was changed; please try again.');
        }
        $db->transCommit();

        return redirect()->to('/withdrawals')->with('success', wd_no($withdrawalID) . ': items released. The stock has been updated.');
    }

    // Show one release slip with all of its item lines.
    public function view($id)
    {
        $data = $this->findSlip($id);

        return is_array($data) ? view('withdrawals/view', $data) : $data;
    }

    // The same slip on a paper layout, to print and sign.
    public function print($id)
    {
        $data = $this->findSlip($id);

        return is_array($data) ? view('withdrawals/print', $data) : $data;
    }

    // One release slip with its item lines, or a redirect when it is missing or belongs to somebody else.
    // Used by the slip page and by the print page.
    private function findSlip($id)
    {
        $db = db_connect();

        $withdrawal = $db->table('WithdrawalTB w')
            ->select('w.*, u.Fullname, rb.Fullname AS ReleasedByName')
            ->join('UserTB u', 'u.UserID = w.UserID')
            ->join('UserTB rb', 'rb.UserID = w.ReleasedBy', 'left')
            ->where('w.WithdrawalID', $id)
            ->get()->getRowArray();

        if (! $withdrawal) {
            return redirect()->to('/withdrawals')->with('error', 'That release slip was not found.');
        }

        // Staff must not peek at somebody else's slip.
        if (session()->get('UserType') !== 'Admin' && $withdrawal['UserID'] != session()->get('UserID')) {
            return redirect()->to('/withdrawals')->with('error', 'That release slip belongs to somebody else.');
        }

        $details = $db->table('WithdrawalDetailsTB d')
            ->select('d.QtyReleased, d.StockBefore, s.ItemName, s.ItemCode, s.Category, s.Unit')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->where('d.WithdrawalID', $id)
            ->orderBy('d.WithdrawalDetailsID')   // the order they were typed in
            ->get()->getResultArray();

        return ['withdrawal' => $withdrawal, 'details' => $details];
    }

    // Every item withdrawn, one row each: who took it, when, how many and why. Search an item to see who took it.
    public function items()
    {
        $builder = db_connect()->table('WithdrawalDetailsTB d')
            ->select('d.ItemID, d.QtyReleased, s.ItemName, s.ItemCode, s.Unit, w.WithdrawalID, w.UserID, w.ReleaseDate, w.Purpose,
                      u.Fullname, rb.Fullname AS ReleasedByName')
            ->join('WithdrawalTB w', 'w.WithdrawalID = d.WithdrawalID')
            ->join('StockItemTB s', 's.ItemID = d.ItemID')
            ->join('UserTB u', 'u.UserID = w.UserID')
            ->join('UserTB rb', 'rb.UserID = w.ReleasedBy', 'left')
            ->orderBy('w.ReleaseDate', 'DESC')
            ->orderBy('w.WithdrawalID', 'DESC')
            ->orderBy('d.WithdrawalDetailsID', 'ASC');

        // Staff only see what they withdrew themselves (same rule as the slip list).
        if (session()->get('UserType') !== 'Admin') {
            $builder->where('w.UserID', session()->get('UserID'));
        }

        [$lines, $pager] = $this->listPage($builder, 'w.ReleaseDate', ['s.ItemName', 's.ItemCode', 'u.Fullname', 'w.Purpose', self::wdSearch()], 50,
            'COALESCE(SUM(t.QtyReleased), 0) AS units, COUNT(DISTINCT t.WithdrawalID) AS slips, COUNT(DISTINCT t.ItemID) AS items, COUNT(DISTINCT t.UserID) AS people');

        return view('withdrawals/items', ['lines' => $lines, 'pager' => $pager]);
    }
}
