<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
class DemoSeeder extends Seeder {
 public function run(){
  // password akun demo diambil dari .env (demo.password) supaya di server online tidak memakai password bawaan
  foreach(['admin','customer','organizer','officer'] as $role){
   if(!$this->db->table('users')->where('email',"$role@tiketin.test")->countAllResults()) $this->db->table('users')->insert(['name'=>ucfirst($role).' Demo','email'=>"$role@tiketin.test",'password'=>password_hash(env('demo.password','Demo12345!'),PASSWORD_DEFAULT),'role'=>$role]);
  }
  if($this->db->table('events')->countAllResults()) return;
  $owner=$this->db->table('users')->where('role','organizer')->get()->getRowArray()['id'];
  $officer=$this->db->table('users')->where('role','officer')->get()->getRowArray()['id'];
  // Data demo: tur konser Dewa 19 (fiktif), satu event per kota, jarak 2 minggu
  $i=0;
  foreach(['Surabaya'=>'Stadion Gelora Bung Tomo, Surabaya','Jakarta'=>'Jakarta International Stadium, Jakarta','Bandung'=>'Stadion Gelora Bandung Lautan Api, Bandung','Yogyakarta'=>'Stadion Mandala Krida, Yogyakarta'] as $city=>$venue){
   $this->db->table('events')->insert(['owner_id'=>$owner,'name'=>"Dewa 19 Live in Concert — $city",'category'=>'Konser','description'=>"Satu malam bersama Dewa 19 di $city: lagu-lagu hits lintas generasi, dibawakan live dengan tata panggung penuh.",'venue'=>$venue,'event_date'=>date('Y-m-d 19:00:00',strtotime('+'.(30+$i++*14).' days'))]);
   $id=$this->db->insertID();
   // [harga, jumlah baris, kursi per baris]; 0 baris = area berdiri dengan kuota = angka ketiga
   foreach(['Festival'=>[350000,0,300],'Tribun'=>[500000,10,20],'VIP'=>[1250000,5,20],'Platinum'=>[2500000,5,10]] as $name=>[$price,$rows,$per]){
    $quota=$rows?$rows*$per:$per;
    // contoh tiket habis: Platinum Jakarta sudah terjual semua (tampil abu-abu & dicoret di denah)
    $this->db->table('tickets')->insert(['event_id'=>$id,'name'=>$name,'price'=>$price,'quota'=>$quota,'sold'=>$city==='Jakarta'&&$name==='Platinum'?$quota:0]);
    $tid=$this->db->insertID();$seats=[];
    for($r=0;$r<$rows;$r++)for($n=1;$n<=$per;$n++)$seats[]=['ticket_id'=>$tid,'code'=>chr(65+$r).'-'.$n];
    if($seats)$this->db->table('seats')->insertBatch($seats);
   }
   $this->db->table('event_officers')->insert(['event_id'=>$id,'officer_id'=>$officer]);
  }
 }
}
