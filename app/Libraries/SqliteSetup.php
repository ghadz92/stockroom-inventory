<?php

namespace App\Libraries;

/**
 * Makes the app run on SQLite (one file, no MySQL needed). Does nothing when .env says MySQLi.
 *
 *  - adds the MySQL functions our queries use and SQLite does not have: YEAR, MONTH, CONCAT, LPAD
 *  - first run (no tables yet): creates them from app/Database/sqlite-schema.sql
 *
 * The data file is writable/inventory.db. To back up, close the app and copy that file.
 */
class SqliteSetup
{
    public static function prepare(): void
    {
        if (config('Database')->default['DBDriver'] !== 'SQLite3') {
            return;
        }

        $db = db_connect();
        $db->initialize();
        $sqlite = $db->connID;

        $sqlite->createFunction('YEAR', static fn ($d) => $d === null ? null : (int) substr((string) $d, 0, 4), 1, SQLITE3_DETERMINISTIC);
        $sqlite->createFunction('MONTH', static fn ($d) => $d === null ? null : (int) substr((string) $d, 5, 2), 1, SQLITE3_DETERMINISTIC);
        $sqlite->createFunction('CONCAT', static fn (...$parts) => in_array(null, $parts, true) ? null : implode('', $parts), -1, SQLITE3_DETERMINISTIC);
        // like MySQL, a value longer than $len is cut to $len
        $sqlite->createFunction('LPAD', static fn ($s, $len, $pad) => $s === null ? null : substr(str_pad((string) $s, (int) $len, (string) $pad, STR_PAD_LEFT), 0, (int) $len), 3, SQLITE3_DETERMINISTIC);

        if ($sqlite->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'UserTB'") === 0) {
            // One transaction: either every table is created, or none (and the next start tries again).
            $sqlite->exec('BEGIN IMMEDIATE;' . file_get_contents(APPPATH . 'Database/sqlite-schema.sql') . 'COMMIT;');
        }

        // What is wrong with a damaged delivery line (a database made before this existed gets the column here).
        $cols = [];
        $res  = $sqlite->query('PRAGMA table_info(AcceptanceDetailsTB)');
        while ($c = $res->fetchArray(SQLITE3_ASSOC)) {
            $cols[] = $c['name'];
        }
        if (! in_array('DamageNote', $cols, true)) {
            $sqlite->exec("ALTER TABLE AcceptanceDetailsTB ADD COLUMN DamageNote TEXT COLLATE NOCASE NOT NULL DEFAULT ''");
        }

        // The pick-lists behind the "+" windows (Category, Unit, Mode of procurement, Delivery and Payment terms).
        // Here, not in the schema file, so a database made before they existed gets them too.
        // Values already in use are added every start (nothing is removed); the usual ones only when the list is
        // first made, so a value that was renamed or deleted in the "+" window does not come back.
        $lists = [   // list table => [column, values already in use, the usual values]
            'CategoryTB'        => ['Category', 'SELECT Category FROM StockItemTB', []],
            'UnitTB'            => ['Unit', 'SELECT Unit FROM StockItemTB', ['pcs', 'ream', 'bot.', 'liters', 'box', 'set']],
            'ProcurementModeTB' => ['ModeOfProcurement', 'SELECT ModeOfProcurement FROM OrderTB', ['RFQ', 'Shopping', 'Small Value Procurement', 'Direct Contracting']],
            'DeliveryTermTB'    => ['DeliveryTerm', 'SELECT DeliveryTerm FROM OrderDeliveryTB', ['Twenty days (20) upon serving the PO', 'Seven days (7) upon serving the PO', 'Thirty days (30) upon serving the PO']],
            'SourceFundTB'      => ['Source', 'SELECT Source FROM RequestDetailsTB', ['Fund 05']],
            'PurposeTB'         => ['Purpose', 'SELECT Purpose FROM WithdrawalTB', ['Office use', 'Event', 'Repair / maintenance', 'Classroom']],
            'RequestPurposeTB'  => ['Purpose', 'SELECT Purpose FROM RequestTB', ['For Production Office Use.']],
            'OrderPurposeTB'    => ['Purpose', 'SELECT Purpose FROM OrderTB', ['For Production Office Use.']],
            'SupplierTB'        => ['SupplierName', 'SELECT SupplierName FROM OrderTB', []],
            'PlaceOfDeliveryTB' => ['PlaceOfDelivery', 'SELECT PlaceOfDelivery FROM OrderDeliveryTB', ['Main Campus']],
            'QuoteNoTB'         => ['QuoteNo', 'SELECT QuoteNo FROM OrderTB', []],
            'NotedByTB' => ['NotedBy', 'SELECT NotedBy FROM OrderTB', []],
            'NotedByPositionTB' => ['NotedByPosition', 'SELECT NotedByPosition FROM OrderTB', ['Chief Administrative Officer']],
            'OrderApprovedByTB' => ['ApprovedBy', 'SELECT ApprovedBy FROM OrderTB', []],
            'OrderApprovedByPositionTB' => ['ApprovedByPosition', 'SELECT ApprovedByPosition FROM OrderTB', ['College President']],
            'RequestRequestedByPositionTB' => ['RequestedByPosition', 'SELECT RequestedByPosition FROM RequestTB', []],
            'RequestApprovedByTB' => ['ApprovedBy', 'SELECT ApprovedBy FROM RequestTB', []],
            'RequestApprovedByPositionTB' => ['ApprovedByPosition', 'SELECT ApprovedByPosition FROM RequestTB', ['College President']],
            'PaymentTermTB'     => ['Terms', 'SELECT Terms FROM OrderTB', ['Full payment 30 days after the acceptance of goods', '15 Days', '30 Days', 'COD']],
        ];
        foreach ($lists as $table => [$col, $inUse, $usual]) {
            $isNew = $sqlite->querySingle("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = '{$table}'") === 0;
            $sqlite->exec("CREATE TABLE IF NOT EXISTS {$table} ({$col} TEXT COLLATE NOCASE PRIMARY KEY);
                INSERT OR IGNORE INTO {$table} SELECT TRIM({$col}) FROM ({$inUse}) WHERE TRIM({$col}) <> ''");
            if ($isNew) {
                foreach ($usual as $v) {
                    $sqlite->exec("INSERT OR IGNORE INTO {$table} VALUES ('" . \SQLite3::escapeString($v) . "')");
                }
            }
        }
    }
}
