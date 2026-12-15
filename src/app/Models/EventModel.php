<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table         = 'events';
    protected $allowedFields = ['organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'status', 'deleted_at'];
    protected $useTimestamps = true;
}
