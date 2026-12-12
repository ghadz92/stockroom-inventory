<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the RequestTB table (the header of a request slip).
class RequestModel extends Model
{
    protected $table         = 'RequestTB';
    protected $primaryKey    = 'RequestID';
    protected $returnType    = 'array';
    protected $allowedFields = ['PRNumber', 'UserID', 'DateRequested',
        'Purpose', 'RequestedByPosition', 'ApprovedBy', 'ApprovedByPosition'];   // printed on the PR form
}
