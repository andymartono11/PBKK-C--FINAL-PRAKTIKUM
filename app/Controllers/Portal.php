<?php
namespace App\Controllers;
use App\Services\BookingService;
use CodeIgniter\Controller;
class Portal extends Controller {
 private $db; private $svc;
 public function initController(\CodeIgniter\HTTP\RequestInterface $request,\CodeIgniter\HTTP\ResponseInterface $response,\Psr\Log\LoggerInterface $logger){
  parent::initController($request,$response,$logger);helper(['url','form']);$this->db=db_connect();$this->svc=new BookingService($this->db);
 }
 private function me(){return session('uid')?$this->db->table('users')->where(['id'=>session('uid'),'active'=>1])->get()->getRowArray():null;}
 private function auth(array $roles){$u=$this->me();if(!$u||!in_array($u['role'],$roles,true))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Akses tidak tersedia.');return $u;}
 private function page($screen,$data=[]){return view('portal',array_merge(['screen'=>$screen,'me'=>$this->me()],$data));}
 private function post($k){return trim((string)$this->request->getPost($k));}
 private function flash($url,$message,$error=false){return redirect()->to(site_url($url))->with($error?'error':'success',$message);}
 private function action($url,$fn,$done='Berhasil disimpan.'){try{$fn();return $this->flash($url,$done);}catch(\RuntimeException $e){return $this->flash($url,$e->getMessage(),true);}}
 public function home(){ $this->svc->expire();$q=trim((string)$this->request->getGet('q'));$b=$this->db->table('events')->where('status','published')->where('event_date >',date('Y-m-d H:i:s'));if($q!=='')$b->like('venue',$q); // cari kota: nama kota ada di kolom venue ("Stadion ..., Kota")
  return $this->page('home',['events'=>$b->orderBy('event_date')->get()->getResultArray(),'q'=>$q,'featured'=>$this->featured()]+$this->tourInfo());}
 // Event terdekat untuk hero, tidak ikut filter pencarian
 // Ringkasan tur untuk section info konser: semua jadwal mendatang + harga termurah per kategori (tidak ikut filter pencarian)
 private function tourInfo(){$now=date('Y-m-d H:i:s');return ['tour'=>$this->db->table('events')->select('venue,event_date')->where('status','published')->where('event_date >',$now)->orderBy('event_date')->get()->getResultArray(),
  'categories'=>$this->db->table('tickets t')->select('t.name')->selectMin('t.price','price')->join('events e','e.id=t.event_id')->where(['t.active'=>1,'e.status'=>'published'])->where('e.event_date >',$now)->groupBy('t.name')->orderBy('price')->get()->getResultArray()];}
 private function featured(){$f=$this->db->table('events')->where('status','published')->where('event_date >',date('Y-m-d H:i:s'))->orderBy('event_date')->get(1)->getRowArray();if($f)$f['min_price']=$this->db->table('tickets')->selectMin('price')->where(['event_id'=>$f['id'],'active'=>1])->get()->getRow()->price;return $f;}
 public function event($id){$this->svc->expire();$e=(new \App\Models\EventModel())->where(['id'=>$id,'status'=>'published'])->first();if(!$e)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();$seats=[];foreach($this->db->table('seats s')->select('s.id,s.ticket_id,s.code,s.booking_id IS NOT NULL AS taken',false)->join('tickets t','t.id=s.ticket_id')->where('t.event_id',$id)->orderBy('s.id')->get()->getResultArray() as $s)$seats[$s['ticket_id']][]=$s;
  return $this->page('event',['event'=>$e,'tickets'=>$this->db->table('tickets')->where(['event_id'=>$id,'active'=>1])->get()->getResultArray(),'seats'=>$seats]);}
 public function login(){return $this->page('login');}
 public function register(){return $this->page('register');}
 public function authenticate(){ $u=$this->db->table('users')->where(['email'=>strtolower($this->post('email')),'active'=>1])->get()->getRowArray();if(!$u||!password_verify($this->post('password'),$u['password']))return $this->flash('login','Email atau password salah.',true);session()->regenerate(true);session()->set('uid',$u['id']);return redirect()->to(site_url($u['role']==='customer'?'':'manage'));}
 public function signup(){ $email=strtolower($this->post('email'));$name=$this->post('name');$pass=$this->post('password');
  // pesan per kesalahan supaya pengguna tahu yang harus diperbaiki; nama & email diisi ulang (password tidak disimpan di sesi)
  $err=!$name?'Nama lengkap wajib diisi.':(!filter_var($email,FILTER_VALIDATE_EMAIL)?'Format email tidak valid.':(strlen($pass)<8?'Password minimal 8 karakter.':($this->db->table('users')->where('email',$email)->countAllResults()?'Email ini sudah terdaftar. Silakan masuk, atau daftar dengan email lain.':'')));
  if($err)return redirect()->to(site_url('register'))->with('error',$err)->with('old',['name'=>$name,'email'=>$email]);$this->db->table('users')->insert(['name'=>$name,'email'=>$email,'password'=>password_hash($pass,PASSWORD_DEFAULT),'role'=>'customer']);return $this->flash('login','Registrasi berhasil. Silakan login.');}
 public function logout(){session()->destroy();return redirect()->to(site_url('/'));}
 public function book(){ $u=$this->auth(['customer']);return $this->action('orders',fn()=>$this->svc->book((int)$u['id'],(int)$this->post('ticket_id'),(int)$this->post('qty'),$this->post('attendee'),(array)($this->request->getPost('seat_ids')??[])));}
 public function orders(){ $u=$this->auth(['customer']);$this->svc->expire();$rows=$this->ordersQuery()->where('b.user_id',$u['id'])->get()->getResultArray();foreach($rows as &$r){$r['etickets']=$this->db->table('etickets x')->select('x.*,s.code AS seat')->join('seats s','s.id=x.seat_id','left')->where('x.booking_id',$r['id'])->get()->getResultArray();$r['seats']=array_column($this->db->table('seats')->select('code')->where('booking_id',$r['id'])->get()->getResultArray(),'code');}return $this->page('orders',['orders'=>$rows]);}
 private function ordersQuery(){return $this->db->table('bookings b')->select('b.*,e.name AS event_name,e.venue,e.event_date,t.name AS ticket_name,u.name AS customer')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id')->join('users u','u.id=b.user_id')->orderBy('b.id','DESC');}
 public function pay($id){$u=$this->auth(['customer']);$method=$this->post('method');if(!in_array($method,['QRIS Demo','Transfer Demo','Virtual Account Demo']))return $this->flash('orders','Metode tidak valid.',true);return $this->action('orders',fn()=>$this->svc->pay((int)$id,(int)$u['id'],$method));}
 // Filter transaksi dari query string (?status=&event=); dipakai tabel dashboard dan laporan CSV/PDF supaya isinya sama
 private function orderFilter($b){$s=(string)$this->request->getGet('status');$e=(int)$this->request->getGet('event');if(in_array($s,['Pending','Paid','Expired'],true))$b->where('b.status',$s);else $s='';if($e)$b->where('e.id',$e);return ['status'=>$s,'event'=>$e];}
 private function allowedEvent($id,$u){$e=$this->db->table('events')->where('id',$id)->get()->getRowArray();if(!$e||($u['role']!=='admin'&&(int)$e['owner_id']!==(int)$u['id']))throw new \RuntimeException('Acara tidak ditemukan atau akses ditolak.');return $e;}
 public function manage(){ $u=$this->auth(['admin','organizer','officer']);$this->svc->expire();$events=$this->db->table('events');$t=$this->db->table('tickets t')->select("t.*,e.name AS event_name,(SELECT COUNT(*) FROM seats s WHERE s.ticket_id=t.id) AS seat_count,(SELECT COUNT(*) FROM seats s WHERE s.ticket_id=t.id AND s.code LIKE 'A-%') AS per_row",false)->join('events e','e.id=t.event_id');$b=$this->ordersQuery();$f=$this->ordersQuery();$filter=$this->orderFilter($f);if($u['role']==='organizer'){$events->where('owner_id',$u['id']);$t->where('e.owner_id',$u['id']);$b->where('e.owner_id',$u['id']);$f->where('e.owner_id',$u['id']);}if($u['role']==='officer')return $this->page('manage',['events'=>[],'tickets'=>[],'orders'=>[],'filtered'=>[],'filter'=>$filter,'users'=>[],'attendance'=>[]]);$attendance=$this->db->table('etickets x')->select('x.status,x.used_at,b.attendee,e.name AS event_name')->join('bookings b','b.id=x.booking_id')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id');if($u['role']==='organizer')$attendance->where('e.owner_id',$u['id']);return $this->page('manage',['attendance'=>$attendance->get()->getResultArray(),'events'=>$events->get()->getResultArray(),'tickets'=>$t->get()->getResultArray(),'orders'=>$b->get()->getResultArray(),'filtered'=>$f->get()->getResultArray(),'filter'=>$filter,'users'=>$u['role']==='admin'?$this->db->table('users')->select('id,name,email,role,active')->get()->getResultArray():[]]);}
 public function saveEvent(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$name=$this->post('name');$date=str_replace('T',' ',$this->post('event_date'));$status=$this->post('status');if(!$name||!strtotime($date)||!in_array($status,['published','draft','archived']))throw new \RuntimeException('Data acara tidak valid.');$data=['name'=>$name,'category'=>$this->post('category'),'description'=>$this->post('description'),'venue'=>$this->post('venue'),'event_date'=>$date,'status'=>$status];if($id){$this->allowedEvent($id,$u);$this->db->table('events')->where('id',$id)->update($data);}else{$data['owner_id']=$u['id'];$this->db->table('events')->insert($data);}});}
 public function saveTicket(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$event=(int)$this->post('event_id');$this->allowedEvent($event,$u);$price=(int)$this->post('price');$quota=(int)$this->post('quota');$name=$this->post('name');if(!$name||$price<0||$quota<1)throw new \RuntimeException('Data kategori tiket tidak valid.');if($id){$old=$this->db->table('tickets')->where('id',$id)->get()->getRowArray();if(!$old)throw new \RuntimeException('Tiket tidak ditemukan.');$this->allowedEvent($old['event_id'],$u);}
  $this->svc->saveTicket($id,['event_id'=>$event,'name'=>$name,'price'=>$price,'quota'=>$quota,'active'=>(int)$this->post('active')?1:0],$this->post('seating')==='kursi',(int)$this->post('per_row')?:20);});}
 public function saveUser(){ $u=$this->auth(['admin']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$role=$this->post('role');if($id==(int)$u['id']||!in_array($role,['customer','admin','organizer','officer']))throw new \RuntimeException('Perubahan tidak diizinkan.');$this->db->table('users')->where('id',$id)->update(['role'=>$role,'active'=>(int)$this->post('active')?1:0]);});}
 public function deleteEvent(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$this->allowedEvent($id,$u);$this->svc->deleteEvent($id);},'Event dihapus.');}
 public function deleteTicket(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$t=$this->db->table('tickets')->where('id',(int)$this->post('id'))->get()->getRowArray();if(!$t)throw new \RuntimeException('Kategori tiket tidak ditemukan.');$this->allowedEvent($t['event_id'],$u);$this->svc->deleteTicket((int)$t['id']);},'Kategori tiket dihapus.');}
 public function deleteUser(){ $u=$this->auth(['admin']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');if($id===(int)$u['id'])throw new \RuntimeException('Tidak bisa menghapus akun sendiri.');$this->svc->deleteUser($id);},'Pengguna dihapus.');}
 public function checkin(){ $u=$this->auth(['admin','organizer','officer']);return $this->action('manage',fn()=>$this->svc->checkin($this->post('token'),(int)$u['id'],$u['role']));}
 public function report(){ $u=$this->auth(['admin','organizer']);$b=$this->ordersQuery();$this->orderFilter($b);if($u['role']==='organizer')$b->where('e.owner_id',$u['id']);$rows=$b->get()->getResultArray();$f=fopen('php://temp','w+');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Booking','Konser','Lokasi','Jadwal Konser','Kategori Tiket','Pemesan','Peserta','Jumlah Tiket','Total (IDR)','Status']);foreach($rows as $r)fputcsv($f,[$r['code'],$r['event_name'],$r['venue'],$r['event_date'],$r['ticket_name'],$r['customer'],$r['attendee'],$r['qty'],$r['total'],$r['status']]);rewind($f);$csv=stream_get_contents($f);fclose($f);return $this->response->download('laporan-tiketindewa19.csv',$csv);}
 public function ticketPdf($id){
  $u=$this->auth(['customer']);$t=$this->db->table('etickets x')->select('x.*,b.code,b.attendee,e.name AS event_name,e.venue,e.event_date,t.name AS ticket_name,s.code AS seat')->join('seats s','s.id=x.seat_id','left')->join('bookings b','b.id=x.booking_id')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id')->where(['x.id'=>$id,'b.user_id'=>$u['id'],'b.status'=>'Paid'])->get()->getRowArray();
  if(!$t)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
  $pdf=\App\Services\PdfService::make('E-Ticket',[$t['event_name'],'Booking: '.$t['code'],'Peserta: '.$t['attendee'],'Kategori: '.$t['ticket_name'].($t['seat']?' - Kursi '.$t['seat']:' - Berdiri'),'Waktu: '.$t['event_date'],'Lokasi: '.$t['venue'],'Token: '.$t['token'],'Status: '.$t['status']],$t['token']);
  return $this->response->download('tiketindewa19-'.$t['id'].'.pdf',$pdf);
 }
 public function reportPdf(){
  $u=$this->auth(['admin','organizer']);$b=$this->ordersQuery();$filter=$this->orderFilter($b);if($u['role']==='organizer')$b->where('e.owner_id',$u['id']);$rows=$b->get()->getResultArray();
  $ev=$filter['event']?($this->db->table('events')->select('name')->where('id',$filter['event'])->get()->getRow()->name??'-'):'Semua event';
  $lines=['Laporan penjualan | '.date('d-m-Y'),'Filter: '.($filter['status']?:'Semua status').' | '.$ev,'Total booking: '.count($rows),'Pendapatan: Rp'.number_format(array_sum(array_column(array_filter($rows,fn($r)=>$r['status']==='Paid'),'total')),0,',','.')];
  foreach($rows as $r){
   $lines[]=$r['code'].' | '.$r['status'].' | '.$r['qty'].' tiket | Rp'.number_format($r['total'],0,',','.');
   $lines[]=$r['event_name'].' | '.$r['ticket_name'];
   $lines[]='Lokasi: '.$r['venue'].' | '.$r['event_date'];
   $lines[]='Pemesan: '.$r['customer'].' | Peserta: '.$r['attendee'];
   $lines[]='';
  }
  return $this->response->download('laporan-tiketindewa19.pdf',\App\Services\PdfService::make('Laporan penjualan',$lines));
 }
}





