<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the StockItemTB table (the items inside the stockroom).
class StockItemModel extends Model
{
    protected $table         = 'StockItemTB';
    protected $primaryKey    = 'ItemID';
    protected $returnType    = 'array';
    protected $allowedFields = ['ItemCode', 'ItemName', 'Category', 'Unit', 'Qty', 'ReorderLevel', 'InStockroom'];

    // The Unit and Category lists an item picks from (the "+" window edits them): [units, categories], sorted.
    public function choices(): array
    {
        $col = fn (string $t, string $f) => array_column($this->db->table($t)->orderBy($f)->get()->getResultArray(), $f);

        return [$col('UnitTB', 'Unit'), $col('CategoryTB', 'Category')];
    }
}
