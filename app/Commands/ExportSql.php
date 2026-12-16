<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

// Bikin satu file .sql (tabel MySQL + data demo) untuk diimpor lewat phpMyAdmin di hosting tanpa SSH.
// Data dibuat oleh DemoSeeder yang sama, dijalankan di SQLite memori, lalu ditulis ulang sebagai INSERT MySQL.
class ExportSql extends BaseCommand {
 protected $group='Deploy';protected $name='tiketin:export-sql';
 protected $description='Tulis deploy/tiketin-db.sql (skema + data demo) untuk impor phpMyAdmin.';
 protected $usage='tiketin:export-sql [password-akun-demo]';

 public function run(array $params){
  $password=$params[0]??(string)env('demo.password','');
  if(strlen($password)<8){$password=bin2hex(random_bytes(6));CLI::write('Password demo dibuat acak.','yellow');}
  $_ENV['demo.password']=$password;putenv("demo.password=$password");

  $schema=file_get_contents(ROOTPATH.'schema.sql');
  $db=\Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true],false);
  $mysqlTables=[];
  foreach(explode(';',$schema) as $s){$s=trim($s);if(!str_starts_with($s,'CREATE TABLE'))continue;$mysqlTables[]=$s; // skema MySQL apa adanya, tanpa CREATE DATABASE/USE (nama DB di cPanel berawalan user)
   $db->query(str_replace([' UNSIGNED','INT AUTO_INCREMENT PRIMARY KEY'],['','INTEGER PRIMARY KEY AUTOINCREMENT'],preg_replace('/ENUM\([^)]*\)/','TEXT',$s)));}
  (new \CodeIgniter\Database\Seeder(config('Database'),$db))->setSilent(true)->call('DemoSeeder');

  $q=fn($v)=>$v===null?'NULL':(is_int($v)||is_float($v)?(string)$v:"'".str_replace(['\\',"'","\0","\n","\r"],['\\\\',"\\'",'\\0','\\n','\\r'],(string)$v)."'");
  $out=["-- TIKETIN · skema + data demo untuk phpMyAdmin (impor SEKALI ke database kosong)","-- Dibuat ".date('Y-m-d H:i')." oleh: php spark tiketin:export-sql",'SET NAMES utf8mb4;','SET FOREIGN_KEY_CHECKS=0;'];
  foreach($mysqlTables as $s)$out[]=$s.';';
  foreach(['users','events','tickets','seats','event_officers'] as $t){
   $rows=$db->table($t)->get()->getResultArray();if(!$rows)continue;$cols='`'.implode('`,`',array_keys($rows[0])).'`';
   foreach(array_chunk($rows,300) as $chunk)$out[]="INSERT INTO `$t` ($cols) VALUES\n".implode(",\n",array_map(fn($r)=>'('.implode(',',array_map($q,$r)).')',$chunk)).';';
  }
  $out[]='SET FOREIGN_KEY_CHECKS=1;';
  $file=ROOTPATH.'deploy'.DIRECTORY_SEPARATOR.'tiketin-db.sql';file_put_contents($file,implode("\n",$out)."\n");
  file_put_contents(ROOTPATH.'deploy'.DIRECTORY_SEPARATOR.'demo-password.txt',"Password semua akun demo (admin/customer/organizer/officer@tiketin.test): $password\n");
  CLI::write("Selesai: $file",'green');CLI::write('Password demo disimpan di deploy/demo-password.txt (jangan di-commit).');
 }
}
