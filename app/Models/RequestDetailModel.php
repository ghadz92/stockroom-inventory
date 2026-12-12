<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the RequestDetailsTB table (the item lines of a request slip).
class RequestDetailModel extends Model
{
    protected $table         = 'RequestDetailsTB';
    protected $primaryKey    = 'RequestDetailsID';
    protected $returnType    = 'array';
    protected $allowedFields = ['RequestID', 'ItemID', 'Source', 'QtyRequested', 'UnitPrice', 'QuotedPrice'];
}
