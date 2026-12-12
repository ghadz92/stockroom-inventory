<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the AcceptanceDetailsTB table (how many of each item actually arrived).
class AcceptanceDetailModel extends Model
{
    protected $table         = 'AcceptanceDetailsTB';
    protected $primaryKey    = 'AcceptanceDetailsID';
    protected $returnType    = 'array';
    protected $allowedFields = ['AcceptanceID', 'ItemID', 'QtyAccepted', 'ItemCondition'];
}
