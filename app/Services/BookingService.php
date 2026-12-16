<?php
namespace App\Services;
use RuntimeException;
class BookingService {
 public function __construct(private $db){}
 private function lock(){return $this->db->DBDriver === 'SQLite3' ? '' : ' FOR UPDATE';}
 private function transaction(callable $fn){
  $this->db->transBegin();
  try { $result=$fn(); if(!$this->db->transStatus()) throw new RuntimeException('Transaksi gagal.'); $this->db->transCommit(); return $result; }
  catch(\Throwable $e){$this->db->transRollback();throw $e;}
 }
 // Simpan kategori tiket + kursinya dalam satu transaksi. Kursi bernomor dibuat dari kuota: baris A, B, C, ... masing-masing $perRow kursi
 // (baris terakhir boleh kurang). Setelah ada pesanan, tipe area / kuota kursi / kursi per baris dikunci supaya kursi yang sudah dibeli tidak hilang.
 public function saveTicket($id,array $data,$seated,$perRow){
  return $this->transaction(function()use($id,$data,$seated,$perRow){
   $quota=(int)$data['quota'];
   if($seated&&($perRow<1||$perRow>50||ceil($quota/$perRow)>26))throw new RuntimeException('Kursi per baris harus 1–50 dan maksimal 26 baris (A–Z). Perbesar kursi per baris atau kecilkan kuota.');
   if($id){
    $old=$this->db->table('tickets')->where('id',$id)->get()->getRowArray();
    if(!$old||$old['event_id']!=$data['event_id']||$quota<$old['reserved']+$old['sold'])throw new RuntimeException('Kuota atau acara tidak valid.');
    $this->db->table('tickets')->where('id',$id)->update($data);
   }else{$this->db->table('tickets')->insert($data);$id=(int)$this->db->insertID();$old=['reserved'=>0,'sold'=>0];}
   $codes=array_column($this->db->table('seats')->select('code')->where('ticket_id',$id)->get()->getResultArray(),'code');
   $want=$seated?$quota:0;$width=count(array_filter($codes,fn($c)=>str_starts_with($c,'A-')));
   if(count($codes)===$want&&(!$seated||$width===min($perRow,$quota)))return $id; // tata letak kursi tidak berubah
   if($old['reserved']+$old['sold']>0)throw new RuntimeException('Kategori ini sudah punya pesanan, jadi tipe area, kuota, dan kursi per baris tidak bisa diubah lagi.');
   $this->db->table('seats')->where('ticket_id',$id)->delete();
   $rows=[];for($i=0;$i<$want;$i++)$rows[]=['ticket_id'=>$id,'code'=>chr(65+intdiv($i,$perRow)).'-'.($i%$perRow+1)];
   if($rows)$this->db->table('seats')->insertBatch($rows);
   return $id;
  });
 }
 // Hapus data master. Yang sudah punya transaksi ditolak supaya riwayat pembayaran & e-ticket tetap utuh (pakai arsip/nonaktif).
 public function deleteTicket($id){
  return $this->transaction(function()use($id){
   if($this->db->table('bookings')->where('ticket_id',$id)->countAllResults())throw new RuntimeException('Kategori tiket ini sudah punya transaksi, tidak bisa dihapus. Ubah statusnya jadi nonaktif (0).');
   $this->db->table('seats')->where('ticket_id',$id)->delete();
   $this->db->table('tickets')->where('id',$id)->delete();
  });
 }
 public function deleteEvent($id){
  return $this->transaction(function()use($id){
   $tickets=array_column($this->db->table('tickets')->select('id')->where('event_id',$id)->get()->getResultArray(),'id');
   if($tickets&&$this->db->table('bookings')->whereIn('ticket_id',$tickets)->countAllResults())throw new RuntimeException('Event ini sudah punya transaksi, tidak bisa dihapus. Ubah statusnya jadi archived.');
   if($tickets){$this->db->table('seats')->whereIn('ticket_id',$tickets)->delete();$this->db->table('tickets')->whereIn('id',$tickets)->delete();}
   $this->db->table('event_officers')->where('event_id',$id)->delete();
   $this->db->table('events')->where('id',$id)->delete();
  });
 }
 public function deleteUser($id){
  return $this->transaction(function()use($id){
   if($this->db->table('bookings')->where('user_id',$id)->countAllResults()||$this->db->table('events')->where('owner_id',$id)->countAllResults()||$this->db->table('etickets')->where('officer_id',$id)->countAllResults())
    throw new RuntimeException('Pengguna ini sudah punya transaksi, event, atau riwayat check-in, tidak bisa dihapus. Nonaktifkan saja.');
   $this->db->table('event_officers')->where('officer_id',$id)->delete();
   $this->db->table('users')->where('id',$id)->delete();
  });
 }
 public function expire(){
  $this->transaction(function(){
   $rows=$this->db->query("SELECT * FROM bookings WHERE status='Pending' AND expires_at <= ?".$this->lock(),[date('Y-m-d H:i:s')])->getResultArray();
   foreach($rows as $r){$this->db->query('UPDATE tickets SET reserved=reserved-? WHERE id=?',[$r['qty'],$r['ticket_id']]);$this->db->table('seats')->where('booking_id',$r['id'])->update(['booking_id'=>null]);$this->db->table('bookings')->where('id',$r['id'])->update(['status'=>'Expired']);}
  });
 }
 // Area bernomor: $seats wajib diisi dan jumlah tiket = jumlah kursi. Area tanpa kursi (berdiri): pakai $qty.
 // shortcut: kursi hanya dibuat oleh seeder; kategori baru dari dashboard otomatis jadi area berdiri. Tambah generator kursi di saveTicket kalau perlu.
 public function book($user,$ticket,$qty,$name,array $seats=[]){
  $this->expire();
  return $this->transaction(function()use($user,$ticket,$qty,$name,$seats){
   $seated=$this->db->table('seats')->where('ticket_id',$ticket)->countAllResults()>0;
   $seats=array_values(array_unique(array_map('intval',$seats)));
   if($seated)$qty=count($seats);elseif($seats)throw new RuntimeException('Area ini tidak memakai nomor kursi.');
   $t=$this->db->query("SELECT t.* FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.id=? AND t.active=1 AND e.status='published' AND e.event_date>?".$this->lock(),[$ticket,date('Y-m-d H:i:s')])->getRowArray();
   if(!$t||$qty<1||$qty>$t['max_qty']||$qty>$t['quota']-$t['reserved']-$t['sold']||trim($name)==='')throw new RuntimeException('Jumlah tiket atau data peserta tidak valid.');
   $this->db->query('UPDATE tickets SET reserved=reserved+? WHERE id=?',[$qty,$ticket]);
   $this->db->table('bookings')->insert(['code'=>'TK-'.strtoupper(bin2hex(random_bytes(6))),'user_id'=>$user,'ticket_id'=>$ticket,'qty'=>$qty,'unit_price'=>$t['price'],'total'=>$qty*$t['price']+5000,'attendee'=>$name,'expires_at'=>date('Y-m-d H:i:s',time()+900)]);
   // klaim kursi hanya jika masih kosong; kalau ada yang keduluan, seluruh transaksi dibatalkan
   if($seated){$this->db->table('seats')->where('ticket_id',$ticket)->whereIn('id',$seats)->where('booking_id',null)->update(['booking_id'=>$this->db->insertID()]);
    if($this->db->affectedRows()!==$qty)throw new RuntimeException('Sebagian kursi yang dipilih sudah diambil. Silakan pilih kursi lain.');}
  });
 }
 public function pay($id,$user,$method){
  $this->expire();
  return $this->transaction(function()use($id,$user,$method){
   $b=$this->db->query("SELECT * FROM bookings WHERE id=? AND user_id=?".$this->lock(),[$id,$user])->getRowArray();
   if(!$b||$b['status']!=='Pending')throw new RuntimeException('Booking tidak tersedia atau sudah dibayar.');
   $this->db->query('UPDATE tickets SET reserved=reserved-?, sold=sold+? WHERE id=?',[$b['qty'],$b['qty'],$b['ticket_id']]);
   $this->db->table('payments')->insert(['booking_id'=>$id,'method'=>$method,'amount'=>$b['total']]);
   $this->db->table('bookings')->where('id',$id)->update(['status'=>'Paid']);
   $seats=array_column($this->db->table('seats')->select('id')->where('booking_id',$id)->get()->getResultArray(),'id');
   foreach($seats?:array_fill(0,$b['qty'],null) as $seat)$this->db->table('etickets')->insert(['booking_id'=>$id,'seat_id'=>$seat,'token'=>bin2hex(random_bytes(16))]);
  });
 }
 public function checkin($token,$user,$role){
  return $this->transaction(function()use($token,$user,$role){
   $t=$this->db->query("SELECT x.*,b.status AS paid,t.event_id,e.owner_id FROM etickets x JOIN bookings b ON b.id=x.booking_id JOIN tickets t ON t.id=b.ticket_id JOIN events e ON e.id=t.event_id WHERE x.token=?".$this->lock(),[$token])->getRowArray();
   if(!$t||$t['paid']!=='Paid')throw new RuntimeException('Tiket tidak valid.');
   if($role==='organizer'&&(int)$t['owner_id']!==$user)throw new RuntimeException('Akses ditolak.');
   if($role==='officer'&&!$this->db->table('event_officers')->where(['event_id'=>$t['event_id'],'officer_id'=>$user])->countAllResults())throw new RuntimeException('Acara tidak ditugaskan.');
   if($t['status']==='Used')throw new RuntimeException('Tiket sudah digunakan!');
   $this->db->table('etickets')->where('id',$t['id'])->update(['status'=>'Used','used_at'=>date('Y-m-d H:i:s'),'officer_id'=>$user]);
  });
 }
}

