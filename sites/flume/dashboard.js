
(function(){
const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
const $=id=>document.getElementById(id);
let bw=3.12,down=2.18,up=.94,lat=18,util=64,active=87;
const hist=Array.from({length:48},(_,i)=>2.1+Math.sin(i/5)*.45+Math.random()*.25);
function fmt(n,d=2){return n.toFixed(d)}
function tick(){
 bw=Math.max(2.35,Math.min(4.15,bw+(Math.random()-.48)*.18));
 down=bw*.69;up=bw*.31;lat=Math.max(12,Math.min(29,lat+(Math.random()-.5)*3));
 util=Math.max(48,Math.min(86,util+(Math.random()-.5)*5));
 hist.push(bw);hist.shift();
 if($('bw-total')){$('bw-total').textContent=fmt(bw);$('bw-down').textContent=fmt(down);$('bw-up').textContent=fmt(up);$('latency').textContent=Math.round(lat);$('util-val').textContent=Math.round(util)+'%';}
 document.querySelectorAll('.gauge .val').forEach((g,i)=>{const vals=[util,99.9,78];const c=2*Math.PI*44;g.style.strokeDasharray=c;g.style.strokeDashoffset=c*(1-vals[i]/100);});
 drawChart();
}
function drawChart(){const c=$('traffic-chart');if(!c)return;const x=c.getContext('2d'),W=c.width=c.clientWidth*devicePixelRatio,H=c.height=c.clientHeight*devicePixelRatio;x.clearRect(0,0,W,H);
 x.strokeStyle='rgba(148,184,230,.14)';for(let i=1;i<4;i++){x.beginPath();x.moveTo(0,H*i/4);x.lineTo(W,H*i/4);x.stroke();}
 const grad=x.createLinearGradient(0,0,0,H);grad.addColorStop(0,'rgba(45,212,191,.45)');grad.addColorStop(1,'rgba(59,130,246,0)');
 x.beginPath();hist.forEach((v,i)=>{const px=i/(hist.length-1)*W,py=H-(v/4.6)*H*.88-H*.05;i?x.lineTo(px,py):x.moveTo(px,py)});x.strokeStyle='#2dd4bf';x.lineWidth=3*devicePixelRatio;x.stroke();x.lineTo(W,H);x.lineTo(0,H);x.closePath();x.fillStyle=grad;x.fill();
}
const map=$('flume-map');let t=0,visible=true;
if(map&&'IntersectionObserver'in window)new IntersectionObserver(e=>visible=e[0].isIntersecting).observe(map);
function drawMap(){if(!map)return;const x=map.getContext('2d'),W=map.width=map.clientWidth*devicePixelRatio,H=map.height=map.clientHeight*devicePixelRatio;x.clearRect(0,0,W,H);
 // dotted world hint
 x.fillStyle='rgba(96,165,250,.28)';
 for(let i=0;i<70;i++)for(let j=0;j<28;j++){const px=(i/69)*W,py=(j/27)*H;const land=Math.sin(i*.32+j*.18)+Math.cos(j*.45-i*.08)>0.55;if(land){x.beginPath();x.arc(px,py,1.5*devicePixelRatio,0,7);x.fill();}}
 const P=(a,b)=>[a*W,b*H];
 const nodes={Miami:P(.18,.34),NY:P(.25,.18),Panama:P(.22,.72),Madrid:P(.84,.25),Santiago:P(.505,.47),PuertoPlata:P(.525,.405),SantoDomingo:P(.56,.56)};
 // DR island stylized
 x.beginPath();const dr=[[.40,.46],[.45,.40],[.53,.385],[.60,.43],[.625,.52],[.58,.60],[.48,.615],[.415,.56]];dr.forEach((p,i)=>i?x.lineTo(p[0]*W,p[1]*H):x.moveTo(p[0]*W,p[1]*H));x.closePath();x.fillStyle='rgba(45,212,191,.13)';x.fill();x.strokeStyle='rgba(94,234,212,.75)';x.lineWidth=2*devicePixelRatio;x.stroke();
 // arcs + packets
 [['Miami','Santiago'],['NY','PuertoPlata'],['Panama','SantoDomingo'],['Madrid','SantoDomingo'],['Santiago','PuertoPlata'],['Santiago','SantoDomingo']].forEach((pair,k)=>{
  const a=nodes[pair[0]],b=nodes[pair[1]],mx=(a[0]+b[0])/2,my=Math.min(a[1],b[1])-H*.16;
  x.beginPath();x.moveTo(a[0],a[1]);x.quadraticCurveTo(mx,my,b[0],b[1]);x.strokeStyle='rgba(94,234,212,.38)';x.lineWidth=1.6*devicePixelRatio;x.stroke();
  const u=reduced?.5:((t*.0035)+k*.17)%1,px=(1-u)*(1-u)*a[0]+2*(1-u)*u*mx+u*u*b[0],py=(1-u)*(1-u)*a[1]+2*(1-u)*u*my+u*u*b[1];
  x.beginPath();x.arc(px,py,4*devicePixelRatio,0,7);x.fillStyle='#5eead4';x.shadowColor='#2dd4bf';x.shadowBlur=14*devicePixelRatio;x.fill();x.shadowBlur=0;
 });
 Object.entries(nodes).forEach(([name,p])=>{const main=['Santiago','PuertoPlata','SantoDomingo'].includes(name);const r=(main?7:5)*devicePixelRatio;
  x.beginPath();x.arc(p[0],p[1],r+((t/18)%10)*devicePixelRatio/2,0,7);x.strokeStyle='rgba(45,212,191,.35)';x.stroke();
  x.beginPath();x.arc(p[0],p[1],r,0,7);x.fillStyle=main?'#2dd4bf':'#60a5fa';x.fill();x.strokeStyle='#fff';x.lineWidth=1.5*devicePixelRatio;x.stroke();
  x.fillStyle='#e8eef7';x.font=`${(main?13:11)*devicePixelRatio}px Inter,sans-serif`;x.fillText(name==='PuertoPlata'?'Puerto Plata':name==='SantoDomingo'?'Santo Domingo':name,p[0]+10*devicePixelRatio,p[1]-8*devicePixelRatio);});
 t++;
 if(!reduced&&visible)requestAnimationFrame(drawMap);else if(!reduced)setTimeout(()=>requestAnimationFrame(drawMap),500);
}
tick();drawMap();addEventListener('resize',()=>{drawChart();if(reduced)drawMap()});
if(!reduced)setInterval(tick,1800);
})();
