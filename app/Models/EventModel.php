<?php
namespace App\Models;
use CodeIgniter\Model;
class EventModel extends Model {
 protected $table='events';
 protected $allowedFields=['owner_id','name','category','description','event_date','venue','status'];
}
