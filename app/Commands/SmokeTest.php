<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\BookingService;
class SmokeTest extends BaseCommand {
 protected $group='Testing';protected $name='ticketin:smoke';protected $description='Tests business rules on isolated SQLite memory database.';
 public function run(array $params){
  $db=\Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true,'foreignKeys'=>true],false);
  $sql=file_get_contents(ROOTPATH.'schema.sql');
  foreach(explode(';',$sql) as $s){$s=trim($s);if(!str_starts_with($s,'CREATE TABLE'))continue;$s=str_replace('INT AUTO_INCREMENT PRIMARY KEY','INTEGER PRIMARY KEY AUTOINCREMENT',$s);$s=preg_replace('/ENUM\([^)]*\)/','TEXT',$s);$s=str_replace(' UNSIGNED','',$s);$db->query($s);}
  $db->table('users')->insert(['name'=>'Test','email'=>'test@example.test','password'=>password_hash('Test12345',PASSWORD_DEFAULT),'role'=>'customer']);
  $db->table('events')->insert(['owner_id'=>1,'name'=>'Test event','category'=>'Konser','description'=>'Test','event_date'=>date('Y-m-d H:i:s',time()+86400),'venue'=>'Test']);
  $db->table('tickets')->insert(['event_id'=>1,'name'=>'Regular','price'=>100000,'quota'=>2]);
  $service=new BookingService($db);
  $assert=function($ok,$name){if(!$ok)throw new \RuntimeException("FAIL: $name");CLI::write("PASS: $name",'green');};
  require_once APPPATH.'Database/Migrations/2026-12-17-000001_AddEticketSeat.php';
  $legacy=\Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true],false);
  $legacy->query('CREATE TABLE etickets (id INTEGER PRIMARY KEY, token TEXT)');
  $legacy->query("INSERT INTO etickets (id,token) VALUES (1,'legacy-ticket')");
  $migration=new \App\Database\Migrations\AddEticketSeat(\Config\Database::forge($legacy));
  $migration->up();$migration->up();
  $old=$legacy->table('etickets')->get()->getRowArray();
  $assert(array_key_exists('seat_id',$old)&&$old['seat_id']===null&&$old['token']==='legacy-ticket','Legacy migration adds seat_id without losing tickets and can run twice');
  $legacy->query('CREATE TABLE seats (id INTEGER PRIMARY KEY, code TEXT)');
  $joined=$legacy->table('etickets x')->select('x.*,s.code AS seat')->join('seats s','s.id=x.seat_id','left')->get()->getRowArray();
  $assert($joined['seat']===null,'Legacy e-ticket seat join works after migration');
  (new \App\Database\Migrations\AddEticketSeat(\Config\Database::forge($db)))->up();
  $assert($db->fieldExists('seat_id','etickets'),'Migration also accepts current schema');
  $pdf=\App\Services\PdfService::make('Laporan penjualan',['Dewa 19 — Surabaya',str_repeat('Nama konser panjang ',12).'END-OF-ROW']);
  $assert(str_contains($pdf,'TiketinDewa19')&&!str_contains($pdf,'???')&&str_contains($pdf,'END-OF-ROW'),'PDF uses current branding and preserves long concert names');
  $ticket=fn()=>$db->table('tickets')->where('id',1)->get()->getRowArray();
  $service->book(1,1,2,'Test');$assert($ticket()['reserved']==2,'Reservation stock');
  try{$service->book(1,1,1,'Test');throw new \LogicException('Overselling accepted');}catch(\RuntimeException $e){$assert(true,'Reject overselling');}
  $b=$db->table('bookings')->get()->getRowArray();$assert($b['total']==205000,'Server calculated total');
  $db->table('bookings')->where('id',$b['id'])->update(['expires_at'=>'2000-01-01 00:00:00']);$service->expire();$assert($ticket()['reserved']==0,'Expired releases reservation');
  $service->book(1,1,2,'Test');$b=$db->table('bookings')->where('status','Pending')->get()->getRowArray();$service->pay($b['id'],1,'QRIS Demo');$assert($ticket()['sold']==2&&$ticket()['reserved']==0,'Payment moves stock');
  $assert($db->table('etickets')->countAllResults()==2,'One e-ticket per quantity');$t=$db->table('etickets')->get()->getRowArray();
  try{$service->pay($b['id'],1,'QRIS Demo');throw new \LogicException('Double pay accepted');}catch(\RuntimeException $e){$assert(true,'Reject double payment');}
  $service->checkin($t['token'],1,'admin');$assert($db->table('etickets')->where('id',$t['id'])->get()->getRowArray()['status']==='Used','Check-in marks Used');
  try{$service->checkin($t['token'],1,'admin');throw new \LogicException('Double check-in accepted');}catch(\RuntimeException $e){$assert(true,'Reject double check-in');}
  // Kursi bernomor: area VIP (ticket 2) dengan 3 kursi
  $db->table('tickets')->insert(['event_id'=>1,'name'=>'VIP','price'=>200000,'quota'=>3]);
  foreach(['A-1','A-2','A-3'] as $c)$db->table('seats')->insert(['ticket_id'=>2,'code'=>$c]);
  $seat=fn($c)=>$db->table('seats')->where(['ticket_id'=>2,'code'=>$c])->get()->getRowArray();
  $service->book(1,2,0,'Test',[$seat('A-1')['id'],$seat('A-2')['id']]);$sb=$db->table('bookings')->where('ticket_id',2)->get()->getRowArray();
  $assert($sb['qty']==2&&$sb['total']==405000&&$seat('A-1')['booking_id']==$sb['id']&&$seat('A-2')['booking_id']==$sb['id'],'Seat booking claims chosen seats');
  try{$service->book(1,2,0,'Test',[$seat('A-2')['id'],$seat('A-3')['id']]);throw new \LogicException('Taken seat accepted');}catch(\RuntimeException $e){$assert($seat('A-3')['booking_id']===null,'Reject taken seat and roll back');}
  try{$service->book(1,1,1,'Test',[$seat('A-3')['id']]);throw new \LogicException('Seat on standing area accepted');}catch(\RuntimeException $e){$assert(true,'Reject seats on standing area');}
  try{$service->book(1,2,0,'Test',[]);throw new \LogicException('Seated booking without seats accepted');}catch(\RuntimeException $e){$assert(true,'Require seats on seated area');}
  $db->table('bookings')->where('id',$sb['id'])->update(['expires_at'=>'2000-01-01 00:00:00']);$service->expire();
  $assert($seat('A-1')['booking_id']===null&&$seat('A-2')['booking_id']===null,'Expired booking releases seats');
  $service->book(1,2,0,'Test',[$seat('A-3')['id']]);$sb=$db->table('bookings')->where(['ticket_id'=>2,'status'=>'Pending'])->get()->getRowArray();$service->pay($sb['id'],1,'QRIS Demo');
  $et=$db->table('etickets')->where('booking_id',$sb['id'])->get()->getResultArray();
  $assert(count($et)===1&&$et[0]['seat_id']==$seat('A-3')['id'],'E-ticket carries seat');
  // Hapus data: yang sudah punya transaksi ditolak, yang belum terhapus bersih (kategori + kursi)
  $rejects=fn($fn)=>(function()use($fn){try{$fn();return false;}catch(\RuntimeException $e){return true;}})();
  $assert($rejects(fn()=>$service->deleteTicket(2))&&$db->table('seats')->where('ticket_id',2)->countAllResults()==3,'Reject deleting ticket with bookings');
  $assert($rejects(fn()=>$service->deleteEvent(1))&&$db->table('events')->where('id',1)->countAllResults()==1,'Reject deleting event with bookings');
  $db->table('events')->insert(['owner_id'=>1,'name'=>'Event kosong','category'=>'Konser','description'=>'-','event_date'=>date('Y-m-d H:i:s',time()+86400),'venue'=>'-']);$empty=$db->insertID();
  $db->table('tickets')->insert(['event_id'=>$empty,'name'=>'VIP','price'=>1,'quota'=>2]);$et2=$db->insertID();foreach(['A-1','A-2'] as $c)$db->table('seats')->insert(['ticket_id'=>$et2,'code'=>$c]);
  $service->deleteEvent($empty);
  $assert(!$db->table('events')->where('id',$empty)->countAllResults()&&!$db->table('tickets')->where('id',$et2)->countAllResults()&&!$db->table('seats')->where('ticket_id',$et2)->countAllResults(),'Delete empty event with its tickets and seats');
  $assert($rejects(fn()=>$service->deleteUser(1)),'Reject deleting user with bookings');
  $db->table('users')->insert(['name'=>'Baru','email'=>'baru@example.test','password'=>'x','role'=>'customer']);$nu=$db->insertID();$service->deleteUser($nu);
  $assert(!$db->table('users')->where('id',$nu)->countAllResults(),'Delete user without history');
  // Kategori dari dashboard: kursi bernomor dibuat dari kuota (baris A.. x kursi per baris), dikunci setelah ada pesanan
  $codes=fn($id)=>array_column($db->table('seats')->select('code')->where('ticket_id',$id)->orderBy('id')->get()->getResultArray(),'code');
  $nt=$service->saveTicket(0,['event_id'=>1,'name'=>'Tribun','price'=>500000,'quota'=>45,'active'=>1],true,20);$c=$codes($nt);
  $assert(count($c)===45&&$c[0]==='A-1'&&$c[19]==='A-20'&&$c[20]==='B-1'&&end($c)==='C-5','Seated ticket creates seats from quota');
  $service->saveTicket($nt,['event_id'=>1,'name'=>'Tribun','price'=>500000,'quota'=>50,'active'=>1],true,10);$c=$codes($nt);
  $assert(count($c)===50&&$c[10]==='B-1'&&end($c)==='E-10','Changing quota or seats per row rebuilds seats');
  $st=$service->saveTicket(0,['event_id'=>1,'name'=>'Festival','price'=>1,'quota'=>30,'active'=>1],false,20);
  $assert($codes($st)===[],'Standing ticket has no seats');
  $assert($rejects(fn()=>$service->saveTicket(0,['event_id'=>1,'name'=>'X','price'=>1,'quota'=>600,'active'=>1],true,20))&&!$db->table('tickets')->where('name','X')->countAllResults(),'Reject more than 26 rows and roll back');
  $service->book(1,$nt,0,'Test',[$db->table('seats')->where(['ticket_id'=>$nt,'code'=>'A-1'])->get()->getRow()->id]);
  $assert($rejects(fn()=>$service->saveTicket($nt,['event_id'=>1,'name'=>'Tribun','price'=>500000,'quota'=>60,'active'=>1],true,10))&&count($codes($nt))===50,'Lock seat layout after a booking');
  $service->saveTicket($nt,['event_id'=>1,'name'=>'Tribun','price'=>450000,'quota'=>50,'active'=>1],true,10);
  $assert($db->table('tickets')->where('id',$nt)->get()->getRow()->price==450000,'Price still editable after a booking');
 }
}
