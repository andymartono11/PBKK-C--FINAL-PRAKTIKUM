<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreateTicketin extends Migration {
 public function up(){
  $sql=file_get_contents(ROOTPATH.'schema.sql');
  foreach(explode(';',$sql) as $statement){$statement=trim($statement);if(str_starts_with($statement,'CREATE TABLE'))$this->db->query($statement);}
 }
 public function down(){
  foreach(['event_officers','etickets','seats','payments','bookings','tickets','events','users'] as $table)$this->forge->dropTable($table,true);
 }
}
