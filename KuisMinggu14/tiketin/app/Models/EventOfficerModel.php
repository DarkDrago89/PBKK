<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table          = 'event_officers';
    protected $returnType     = 'array';
    protected $allowedFields  = ['event_id', 'officer_id', 'assigned_at'];
    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;
}
