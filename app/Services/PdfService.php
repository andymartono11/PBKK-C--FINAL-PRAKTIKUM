<?php
namespace App\Services;
/** Minimal PDF writer for local demo exports using a standard PDF font. */
class PdfService {
 private static function text($s){
  $s=self::plain($s);
  return str_replace(['\\','(',')'],['\\\\','\\(','\\)'],$s);
 }
 private static function plain($s):string{
  // Font PDF standar memakai ASCII; normalisasi tanda baca UTF-8 sebelum transliterasi.
  $s=strtr((string)$s,['—'=>'-','–'=>'-','’'=>"'",'‘'=>"'",'“'=>'"','”'=>'"','…'=>'...']);
  $ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
  return preg_replace('/[^\x20-\x7e]/','?', $ascii===false?$s:$ascii);
 }
 public static function make($title,array $lines,?string $token=null):string{
  $wrapped=[];foreach($lines as $line)foreach(explode("\n",wordwrap(self::plain($line),76,"\n",true)) as $part)$wrapped[]=$part;
  $pages=array_chunk($wrapped,$token===null?32:20);if(!$pages)$pages=[[]];
  $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];$kids=[];
  foreach($pages as $i=>$page){
   $pid=4+$i*2;$sid=$pid+1;$kids[]="$pid 0 R";
   $content="0.07 0.23 0.45 rg 35 755 525 54 re f\n1 1 1 rg BT /F1 23 Tf 50 775 Td (TiketinDewa19) Tj ET\n0.07 0.23 0.45 rg BT /F1 18 Tf 50 720 Td (".self::text($title).") Tj ET\n0 0 0 rg\n";
   $y=688;foreach($page as $line){$content.="BT /F1 11 Tf 50 $y Td (".self::text($line).") Tj ET\n";$y-=19;}
   if($token!==null&&$i===0){$matrix=self::qr($token);$qrY=min(335,$y-180);$content.="1 1 1 rg 48 $qrY 165 165 re f\n0 0 0 rg\n";foreach($matrix as $r=>$row)foreach($row as $c=>$v)if($v)$content.=(68+$c*5).' '.($qrY+20+(24-$r)*5)." 5 5 re f\n";}
   $content.="BT /F1 9 Tf 50 35 Td (TiketinDewa19 - Laporan & E-Ticket | ".($i+1)."/".count($pages).") Tj ET\n";
   $objects[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents $sid 0 R >>";
   $objects[$sid]='<< /Length '.strlen($content)." >>\nstream\n$content"."endstream";
  }
  $objects[2]='<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ',$kids).'] >>';ksort($objects);
  $pdf="%PDF-1.4\n";$offsets=[0];foreach($objects as $id=>$body){$offsets[$id]=strlen($pdf);$pdf.="$id 0 obj\n$body\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";for($i=1;$i<count($offsets);$i++)$pdf.=sprintf("%010d 00000 n \n",$offsets[$i]);return $pdf."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
 }
 /** QR version 2, low correction, byte mode, mask 0; 32 hex characters. */
 private static function qr($token){
  if(!preg_match('/^[0-9a-f]{32}$/D',$token))throw new \InvalidArgumentException('Invalid token');
  $n=25;$m=array_fill(0,$n,array_fill(0,$n,null));
  $set=function($x,$y,$v)use(&$m,$n){if($x>=0&&$y>=0&&$x<$n&&$y<$n)$m[$y][$x]=(int)(bool)$v;};
  foreach([[0,0],[18,0],[0,18]] as [$x,$y])for($dy=-1;$dy<=7;$dy++)for($dx=-1;$dx<=7;$dx++)$set($x+$dx,$y+$dy,$dx>=0&&$dy>=0&&$dx<7&&$dy<7&&($dx===0||$dx===6||$dy===0||$dy===6||($dx>=2&&$dx<=4&&$dy>=2&&$dy<=4)));
  for($i=8;$i<17;$i++){$set($i,6,$i%2===0);$set(6,$i,$i%2===0);}
  for($y=-2;$y<=2;$y++)for($x=-2;$x<=2;$x++)$set(18+$x,18+$y,max(abs($x),abs($y))!==1);
  $bit=fn($i)=>(0x77c4>>$i)&1;for($i=0;$i<=5;$i++)$set(8,$i,$bit($i));$set(8,7,$bit(6));$set(8,8,$bit(7));$set(7,8,$bit(8));for($i=9;$i<15;$i++)$set(14-$i,8,$bit($i));for($i=0;$i<8;$i++)$set(24-$i,8,$bit($i));for($i=8;$i<15;$i++)$set(8,10+$i,$bit($i));$set(8,17,1);
  $bits='0100'.str_pad(decbin(32),8,'0',STR_PAD_LEFT);foreach(str_split($token) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);$bits.='0000';$data=array_map('bindec',str_split($bits,8));
  $mul=function($a,$b){$r=0;while($b){if($b&1)$r^=$a;$b>>=1;$a<<=1;if($a&256)$a^=285;}return $r;};$g=[1];$root=1;
  for($i=0;$i<10;$i++){$next=array_fill(0,count($g)+1,0);foreach($g as $j=>$v){$next[$j]^=$v;$next[$j+1]^=$mul($v,$root);}$g=$next;$root=$mul($root,2);}
  $rem=array_merge($data,array_fill(0,10,0));for($i=0;$i<34;$i++){$v=$rem[$i];foreach($g as $j=>$c)$rem[$i+$j]^=$mul($c,$v);}
  $bits='';foreach(array_merge($data,array_slice($rem,34)) as $v)$bits.=str_pad(decbin($v),8,'0',STR_PAD_LEFT);$idx=0;$up=true;
  for($right=24;$right>=1;$right-=2){if($right===6)$right--;for($i=0;$i<$n;$i++){$y=$up?24-$i:$i;for($j=0;$j<2;$j++){$x=$right-$j;if($m[$y][$x]===null)$set($x,$y,((int)($bits[$idx++]??0))^(($x+$y)%2===0?1:0));}}$up=!$up;}
  return $m;
 }
}
