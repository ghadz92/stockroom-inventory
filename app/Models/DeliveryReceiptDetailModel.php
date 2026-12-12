<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the DeliveryReceiptDetailsTB table (the item lines of a delivery receipt).
class DeliveryReceiptDetailModel extends Model
{
    protected $table         = 'DeliveryReceiptDetailsTB';
    protected $primaryKey    = 'DRDetailsID';
    protected $returnType    = 'array';
    protected $allowedFields = ['DRID', 'ItemID', 'QtyDelivered'];
}
