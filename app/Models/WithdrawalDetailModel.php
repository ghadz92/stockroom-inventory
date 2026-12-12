<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the WithdrawalDetailsTB table (how many of each item were handed out).
class WithdrawalDetailModel extends Model
{
    protected $table         = 'WithdrawalDetailsTB';
    protected $primaryKey    = 'WithdrawalDetailsID';
    protected $returnType    = 'array';
    protected $allowedFields = ['WithdrawalID', 'ItemID', 'QtyReleased', 'StockBefore'];
}
