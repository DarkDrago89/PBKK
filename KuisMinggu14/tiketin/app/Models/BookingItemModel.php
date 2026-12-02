<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingItemModel extends Model
{
    protected $table          = 'booking_items';
    protected $returnType     = 'array';
    protected $allowedFields  = ['booking_id', 'ticket_category_id', 'ticket_name', 'quantity', 'unit_price', 'subtotal', 'attendees'];
    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;
}
