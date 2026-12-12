<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the DeliveryReceiptTB table (the store's delivery receipt for a purchase order).
class DeliveryReceiptModel extends Model
{
    protected $table         = 'DeliveryReceiptTB';
    protected $primaryKey    = 'DRID';
    protected $returnType    = 'array';
    protected $allowedFields = ['OrderID', 'DRNo', 'DRDate', 'DeliveredBy', 'Remarks', 'UserID'];
}
