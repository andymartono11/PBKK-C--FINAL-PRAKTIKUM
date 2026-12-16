/* Version 2-L, byte mode, mask 0. Fixed 32-character hexadecimal tokens. */
function ticketQR(token){
 if(!/^[0-9a-f]{32}$/.test(token))return '';
 const n=25,m=Array.from({length:n},()=>Array(n).fill(null));
 const set=(x,y,v)=>{if(x>=0&&y>=0&&x<n&&y<n)m[y][x]=v?1:0};
 const finder=(x,y)=>{for(let dy=-1;dy<=7;dy++)for(let dx=-1;dx<=7;dx++)set(x+dx,y+dy,dx>=0&&dy>=0&&dx<7&&dy<7&&(dx===0||dx===6||dy===0||dy===6||(dx>=2&&dx<=4&&dy>=2&&dy<=4)))};
 finder(0,0);finder(n-7,0);finder(0,n-7);
 for(let i=8;i<n-8;i++){set(i,6,i%2===0);set(6,i,i%2===0)}
 for(let dy=-2;dy<=2;dy++)for(let dx=-2;dx<=2;dx++)set(18+dx,18+dy,Math.max(Math.abs(dx),Math.abs(dy))!==1);
 const format=0x77c4, bit=i=>(format>>i)&1;
 for(let i=0;i<=5;i++)set(8,i,bit(i));set(8,7,bit(6));set(8,8,bit(7));set(7,8,bit(8));for(let i=9;i<15;i++)set(14-i,8,bit(i));
 for(let i=0;i<8;i++)set(n-1-i,8,bit(i));for(let i=8;i<15;i++)set(8,n-15+i,bit(i));set(8,n-8,1);
 const bits=[];function append(v,k){for(let i=k-1;i>=0;i--)bits.push((v>>i)&1)}
 append(4,4);append(token.length,8);for(const c of token)append(c.charCodeAt(0),8);append(0,4);
 const data=[];for(let i=0;i<bits.length;i+=8)data.push(bits.slice(i,i+8).reduce((a,b)=>a*2+b,0));while(data.length<34)data.push(data.length%2?17:236);
 function mul(a,b){let r=0;while(b){if(b&1)r^=a;b>>=1;a<<=1;if(a&256)a^=285}return r}
 let g=[1],root=1;for(let i=0;i<10;i++){const next=Array(g.length+1).fill(0);g.forEach((v,j)=>{next[j]^=v;next[j+1]^=mul(v,root)});g=next;root=mul(root,2)}
 const rem=data.concat(Array(10).fill(0));for(let i=0;i<data.length;i++){const v=rem[i];for(let j=0;j<g.length;j++)rem[i+j]^=mul(g[j],v)}
 const all=data.concat(rem.slice(34)).flatMap(v=>Array.from({length:8},(_,i)=>(v>>(7-i))&1));let idx=0,up=true;
 for(let right=n-1;right>=1;right-=2){if(right===6)right--;for(let i=0;i<n;i++){const y=up?n-1-i:i;for(let j=0;j<2;j++){const x=right-j;if(m[y][x]===null)set(x,y,(all[idx++]||0)^((x+y)%2===0?1:0))}}up=!up}
 let path='';for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(m[y][x])path+='M'+(x+4)+' '+(y+4)+'h1v1h-1z';
 return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 33 33" role="img" aria-label="QR token tiket" shape-rendering="crispEdges" style="width:100%;background:white"><path fill="black" d="'+path+'"/></svg>';
}
document.querySelectorAll('.qr[data-token]').forEach(el=>{el.innerHTML=ticketQR(el.dataset.token)+'<small>Scan QR check-in</small>'});
const scan=document.querySelector('#qr-file');
if(scan)scan.addEventListener('change',async()=>{
 const message=document.querySelector('#scan-result'),file=scan.files[0];if(!file)return;
 if(!('BarcodeDetector' in window)){message.textContent='Browser tidak mendukung scan gambar. Salin token secara manual.';return}
 try{const img=await createImageBitmap(file);const codes=await new BarcodeDetector({formats:['qr_code']}).detect(img);img.close();if(!codes.length)throw Error();document.querySelector('#token-input').value=codes[0].rawValue;message.textContent='QR ditemukan. Klik Validasi tiket.'}catch{message.textContent='QR tidak terbaca; salin token secara manual.'}
});
