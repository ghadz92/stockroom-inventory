<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the WithdrawalTB table (the header of a release slip).
class WithdrawalModel extends Model
{
    protected $table         = 'WithdrawalTB';
    protected $primaryKey    = 'WithdrawalID';
    protected $returnType    = 'array';
    protected $allowedFields = ['UserID', 'ReleasedBy', 'ReleaseDate', 'Purpose'];
}
