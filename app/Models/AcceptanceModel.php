<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the AcceptanceTB table (the header of a delivery we received).
class AcceptanceModel extends Model
{
    protected $table         = 'AcceptanceTB';
    protected $primaryKey    = 'AcceptanceID';
    protected $returnType    = 'array';
    protected $allowedFields = ['OrderID', 'DRID', 'AcceptanceDate', 'DeliveryNo', 'Remarks',
        'ReviewStatus', 'ReviewedBy', 'ReviewedAt'];

    // A select column, AllDamaged: 1 when nothing in the delivery went into stock (it has damaged lines and no good or
    // pending ones). $alias is how the query names AcceptanceTB. Use the select with escaping off (false).
    public static function allDamagedSql(string $alias): string
    {
        return '(' . self::allDamagedCondition($alias) . ') AS AllDamaged';
    }

    // The same for a whole purchase order: everything delivered against it, over all its deliveries, was damaged.
    // $alias is how the query names OrderTB.
    public static function orderAllDamagedSql(string $alias): string
    {
        $lines = "FROM AcceptanceDetailsTB t JOIN AcceptanceTB a ON a.AcceptanceID = t.AcceptanceID WHERE a.OrderID = {$alias}.OrderID AND t.ItemCondition";

        return "(EXISTS (SELECT 1 {$lines} = 'Damaged') AND NOT EXISTS (SELECT 1 {$lines} IN ('Good', 'Pending'))) AS AllDamaged";
    }

    // The same test as a plain condition, for use inside another subquery.
    public static function allDamagedCondition(string $alias): string
    {
        return "EXISTS (SELECT 1 FROM AcceptanceDetailsTB t WHERE t.AcceptanceID = {$alias}.AcceptanceID AND t.ItemCondition = 'Damaged')"
            . " AND NOT EXISTS (SELECT 1 FROM AcceptanceDetailsTB t WHERE t.AcceptanceID = {$alias}.AcceptanceID AND t.ItemCondition IN ('Good', 'Pending'))";
    }
}
