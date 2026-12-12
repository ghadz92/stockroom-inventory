<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the RestockTB table (stock added straight from the Items page).
class RestockModel extends Model
{
    protected $table         = 'RestockTB';
    protected $primaryKey    = 'RestockID';
    protected $returnType    = 'array';
    protected $allowedFields = ['ItemID', 'UserID', 'QtyAdded', 'Note', 'RestockDate'];
}
