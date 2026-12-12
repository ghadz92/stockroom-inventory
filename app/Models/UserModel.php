<?php

namespace App\Models;

use CodeIgniter\Model;

// Handles the UserTB table (the people who can log in).
class UserModel extends Model
{
    protected $table         = 'UserTB';
    protected $primaryKey    = 'UserID';
    protected $returnType    = 'array';
    protected $allowedFields = ['Username', 'Password', 'Fullname', 'UserType', 'isActive'];
}
