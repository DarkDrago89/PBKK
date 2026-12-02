<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table          = 'roles';
    protected $returnType     = 'array';
    protected $allowedFields  = ['role_name', 'label', 'description'];
    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;
}
