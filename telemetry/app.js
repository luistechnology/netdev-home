'use strict';
const $ = id => document.getElementById(id);
const hist = { cpu: [], mem: [] };
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function fmtBytes(b){ if(b==null) return '—'; const u=['B','KB','MB','GB','TB']; let i=0; while(b>=1024&&i<4){b/=1024;i++;} return b.toFixed(1)+' '+u[i]; }
function fmtUptime(s){ if(s==null) return '—'; const d=Math.floor(s/86400),h=Math.floor(s%86400/3600),m=Math.floor(s%3600/60);
  return (d?d+'d ':'')+h+'h '+m+'m'; }
function draw(id, data, color){
  const c=$(id); if(!c) return; const dpr=window.devicePixelRatio||1;
  const w=c.clientWidth||300, h=70; c.width=w*dpr; c.height=h*dpr;
  const x=c.getContext('2d'); x.scale(dpr,dpr); x.clearRect(0,0,w,h);
  if(data.length<2) return;
  x.beginPath();
  data.forEach((v,i)=>{ const px=i/(Math.max(data.length-1,29))*w, py=h-4-(Math.min(100,v)/100)*(h-10);
    i?x.lineTo(px,py):x.moveTo(px,py); });
  x.strokeStyle=color; x.lineWidth=2; x.stroke();
  x.lineTo((data.length-1)/Math.max(data.length-1,29)*w,h); x.lineTo(0,h); x.closePath();
  x.fillStyle=color+'33'; x.fill();
}
function badge(ok, txt){ return '<span class="badge '+(ok?'ok':'bad')+'">'+esc(txt)+'</span>'; }
function attemptsHtml(u){
  if(!u || !u.attempts || !u.attempts.length) return '';
  return '<details><summary class="muted small">Diagnóstico de conexión</summary><p class="muted small">'
    +u.attempts.map(a=>esc(a.endpoint)+' → HTTP '+a.http
    +(a.error?' — '+esc(a.error)+(a.errno?' (curl '+a.errno+')':''):'')+' · '+a.ms+' ms').join('<br>')+'</p></details>';
}
function pathsHtml(u){
  if(!u || !u.paths || !u.paths.length) return '';
  return '<p class="muted small">Paths: '+u.paths.map(p=>badge(p.ok,(p.ok?'✓ ':'✗ ')+p.name)).join(' ')
    +'<br>'+u.paths.map(p=>esc(p.name)+': '+esc(p.detail||'')).join('<br>')+'</p>';
}

/* ---------- Dynamic network dashboards (UniFi + UISP) ---------- */
// Accent-insensitive, multi-token search: every word must match somewhere.
const norm = s => String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
function matchesQuery(q, fields){
  const tokens = norm(q).split(/\s+/).filter(Boolean);
  if(!tokens.length) return true;
  const hay = norm(fields.filter(v=>v!=null && v!=='').join(' '));
  return tokens.every(t=>hay.includes(t));
}
function highlight(text, q){
  let out = esc(text ?? '—');
  const tokens = norm(q).split(/\s+/).filter(t=>t.length>1)
    .sort((a,b)=>b.length-a.length)
    .map(t=>t.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'));
  if(tokens.length){
    try{ out = out.replace(new RegExp('('+tokens.join('|')+')','gi'), '<mark>$1</mark>'); }catch(e){}
  }
  return out;
}
function countBy(list, fn){
  const m = new Map();
  list.forEach(x=>{ const k = fn(x); if(k==null||k==='') return; m.set(k,(m.get(k)||0)+1); });
  return [...m.entries()].sort((a,b)=>b[1]-a[1] || String(a[0]).localeCompare(String(b[0])));
}
function breakdownHtml(net, title, entries, activeValue, kind){
  if(!entries.length) return '';
  const max = entries[0][1] || 1;
  return '<div><h3>'+esc(title)+'</h3>'+entries.slice(0,7).map(([k,v])=>
    '<button type="button" class="bd-row'+(String(activeValue)===String(k)?' active':'')+'" data-net="'+net
    +'" data-bd="'+kind+'" data-value="'+esc(k)+'" title="Filtrar por '+esc(k)+'">'
    +'<span>'+esc(k)+'</span><span class="bd-bar"><i style="width:'+Math.round(100*v/max)+'%"></i></span>'
    +'<span class="bd-n">'+v+'</span></button>').join('')+'</div>';
}
function kpi(label, val, sub, cls){
  return '<div class="net-kpi '+(cls||'')+'"><div class="label">'+esc(label)+'</div><div class="val">'
    +esc(val)+'</div>'+(sub?'<div class="sub">'+esc(sub)+'</div>':'')+'</div>';
}
function copyBtn(val){
  return val ? '<button type="button" class="copy-btn" data-copy="'+esc(val)+'" title="Copiar">copiar</button>' : '';
}
function detailGrid(pairs){
  const rows = pairs.filter(([,v])=>v!=null && v!=='');
  if(!rows.length) return '<span class="muted">Sin más detalle.</span>';
  return '<div class="detail-grid">'+rows.map(([k,v])=>'<div><b>'+esc(k)+'</b>'+esc(v)+'</div>').join('')+'</div>';
}
function relTime(v){
  if(v==null || v==='') return null;
  let t = typeof v==='number' ? v : Date.parse(v);
  if(!t || isNaN(t)) return String(v);
  if(t < 1e12) t *= 1000; // seconds -> ms
  const s = Math.max(0, Math.round((Date.now()-t)/1000));
  if(s<90) return 'hace '+s+'s';
  if(s<5400) return 'hace '+Math.round(s/60)+' min';
  if(s<172800) return 'hace '+Math.round(s/3600)+' h';
  return 'hace '+Math.round(s/86400)+' días';
}
function csvDownload(name, headers, rows){
  const cell = v => '"'+String(v ?? '').replace(/"/g,'""')+'"';
  const csv = [headers.map(cell).join(','), ...rows.map(r=>r.map(cell).join(','))].join('\r\n');
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob(['\ufeff'+csv], {type:'text/csv;charset=utf-8'}));
  a.download = name; document.body.appendChild(a); a.click(); a.remove();
  setTimeout(()=>URL.revokeObjectURL(a.href), 2000);
}
function setOptions(sel, values, allLabel, current){
  if(!sel) return;
  const keep = values.includes(current) ? current : 'all';
  sel.innerHTML = '<option value="all">'+esc(allLabel)+'</option>'
    + values.map(v=>'<option value="'+esc(v)+'">'+esc(v)+'</option>').join('');
  sel.value = keep;
  return keep;
}
function syncChips(net, st, counts){
  const cap = net==='unifi' ? 'unifi' : 'uisp';
  if($(cap+'CountAll')) $(cap+'CountAll').textContent = '('+counts.all+')';
  if($(cap+'CountOnline')) $(cap+'CountOnline').textContent = '('+counts.online+')';
  if($(cap+'CountOffline')) $(cap+'CountOffline').textContent = '('+counts.offline+')';
  document.querySelectorAll('[data-net="'+net+'"][data-status]').forEach(b=>
    b.classList.toggle('active', b.dataset.status===st.status));
  document.querySelectorAll('[data-net="'+net+'"][data-tab]').forEach(b=>
    b.classList.toggle('active', b.dataset.tab===st.tab));
}
function netFoot(net, shown, total, st){
  const more = shown < total
    ? '<button type="button" class="btn ghost" data-net="'+net+'" data-action="more">Mostrar más</button>' : '';
  const all = shown < total
    ? '<button type="button" class="btn ghost" data-net="'+net+'" data-action="all">Mostrar todos ('+total+')</button>' : '';
  return '<div class="net-foot"><span class="muted small">Mostrando <b>'+shown+'</b> de <b>'+total
    +'</b>'+(st.q?' para “'+esc(st.q)+'”':'')+'</span><span>'+more+' '+all+'</span></div>';
}
function emptyState(net){
  return '<div class="empty-state">Nada coincide con esos filtros.<br><br>'
    +'<button type="button" class="btn ghost" data-net="'+net+'" data-action="clear">Limpiar filtros</button></div>';
}
function sortRows(rows, st, onlineFn, keys){
  const byName = (a,b)=>String(a.name||'').localeCompare(String(b.name||''), 'es');
  const val = (r,k)=> k==='status' ? (onlineFn(r)?1:0)
    : k==='clients' ? (r.clients ?? -1)
    : k==='uptime' ? (r.uptime ?? -1)
    : norm(r[k] ?? '');
  return rows.slice().sort((a,b)=>{
    if(st.sort==='status'){
      const d = val(a,'status')-val(b,'status'); // offline first
      return d || byName(a,b);
    }
    const va = val(a,st.sort), vb = val(b,st.sort);
    let d = (typeof va==='number' && typeof vb==='number') ? vb-va : String(va).localeCompare(String(vb),'es');
    if(st.dir===-1) d = -d;
    return d || byName(a,b);
  });
}

const netState = {
  unifi:{ q:'', status:'all', type:'all', sort:'status', dir:1, limit:25, tab:'devices',
          expanded:new Set(), data:null, hash:'' },
  uisp:{ q:'', status:'all', type:'all', site:'all', sort:'status', dir:1, limit:25, tab:'devices',
         expanded:new Set(), data:null, hash:'' },
};
function dataHash(u){
  if(!u) return '';
  const c = Object.assign({}, u); delete c.attempts; // ms timings change every refresh
  return JSON.stringify(c);
}
const unifiOnline = d => d.state===1;
const uispOnline = d => d.status==='active' || d.status==='online';

function unifiFiltered(u, st){
  const devices = u.devices || [];
  if(st.tab==='clients'){
    const list = (u.clients && u.clients.list) || [];
    return list.filter(c =>
      (st.type==='all' || (c.wired ? '(cableado)' : (c.ssid||'(sin SSID)'))===st.type) &&
      matchesQuery(st.q, [c.name,c.hostname,c.ip,c.mac,c.ssid,c.band,c.network,c.wired?'cableado wired':'wifi wireless']));
  }
  if(st.tab==='health'){
    return (u.health||[]).filter(s=>matchesQuery(st.q,[s.subsystem,s.status,s.wan_ip]));
  }
  return devices.filter(d =>
    (st.status==='all' || (st.status==='online')===unifiOnline(d)) &&
    (st.type==='all' || (d.type||'(sin tipo)')===st.type) &&
    matchesQuery(st.q, [d.name,d.model,d.type,d.ip,d.mac,d.version,d.wan_ip,
                        unifiOnline(d)?'online en linea':'offline fuera de linea']));
}
function renderUnifi(u, force){
  const st = netState.unifi;
  const summary = $('unifiSummary'), el = $('unifi'), toolbar = $('unifiToolbar'), bd = $('unifiBreakdown');
  if(!summary || !el) return;
  const hash = dataHash(u);
  if(!force && st.data && hash===st.hash) return; // unchanged: keep scroll/focus/expanded
  st.data = u; st.hash = hash;
  if($('unifiLive')) $('unifiLive').textContent = u && u.reachable ? 'en vivo · se refresca solo' : '';
  if(!u || !u.configured){
    toolbar.hidden = true; bd.innerHTML = ''; el.innerHTML = '';
    summary.innerHTML = '<p class="muted">Not configured (API key: '+(u&&u.key_set?'saved':'not set')
      +') — add your UniFi API key in <a href="/settings">Settings</a> (UniFi → Settings → Control Plane → Integrations).</p>';
    return;
  }
  if(!u.reachable){
    toolbar.hidden = true; bd.innerHTML = ''; el.innerHTML = '';
    summary.innerHTML = '<p>'+badge(false,'unreachable')+' <span class="muted">configured ✓ · key saved ✓ · '
      +esc(u.host)+'</span></p><p class="muted">'+esc(u.error||'no response')+'</p>'+pathsHtml(u)+attemptsHtml(u);
    return;
  }
  toolbar.hidden = false;
  const devices = u.devices || [];
  const online = devices.filter(unifiOnline).length;
  const wan = (u.health||[]).find(s=>s.subsystem==='wan');
  const gw = devices.find(d=>d.wan_ip);
  const wanIp = u.wan_ip || (wan&&wan.wan_ip) || (gw&&gw.wan_ip) || '—';
  const pct = devices.length ? Math.round(100*online/devices.length) : 100;
  summary.innerHTML =
    '<div class="row wrap-gap" style="margin-bottom:10px">'+badge(true,'connected'+(u.path?' · '+u.path:(u.via?' · '+u.via:'')))
    +'<span>WAN IP <b>'+esc(wanIp)+'</b>'+copyBtn(wanIp!=='—'?wanIp:'')+'</span>'
    +(wan?'<span class="muted">WAN '+esc(wan.status||'')+(wan.latency!=null?' · '+wan.latency+' ms':'')+'</span>':'')
    +'</div>'
    +'<div class="net-kpis">'
    +kpi('Dispositivos', devices.length, online+' en línea')
    +kpi('En línea', online, pct+'% del total', 'ok')
    +kpi('Fuera de línea', devices.length-online, devices.length-online?'revisar primero':'todo arriba', devices.length-online?'bad':'ok')
    +(u.clients?kpi('Clientes', u.clients.total, (u.clients.wireless ?? (u.clients.total-u.clients.wired))+' WiFi · '+u.clients.wired+' cableados'):'')
    +(u.clients?kpi('SSIDs', Object.keys(u.clients.by_ssid||{}).length, Object.entries(u.clients.by_band||{}).map(([k,v])=>k+': '+v).join(' · ')):'')
    +(u.cloud_sites&&u.cloud_sites.length?kpi('Sites (cloud)', u.cloud_sites.length, u.cloud_sites.map(s=>s.name).join(' · ')):'')
    +'</div>'
    +'<div class="healthbar" title="'+pct+'% en línea"><i style="width:'+pct+'%"></i></div>';

  syncChips('unifi', st, {all:devices.length, online, offline:devices.length-online});
  if($('unifiChips')) $('unifiChips').style.display = st.tab==='devices' ? '' : 'none';
  if(st.tab==='clients'){
    if($('unifiTypeLabel')) $('unifiTypeLabel').textContent = 'SSID';
    st.type = setOptions($('unifiType'),
      [...new Set(((u.clients&&u.clients.list)||[]).map(c=>c.wired?'(cableado)':(c.ssid||'(sin SSID)')))].sort(),
      'Todos', st.type);
  } else {
    if($('unifiTypeLabel')) $('unifiTypeLabel').textContent = 'Tipo';
    st.type = setOptions($('unifiType'),
      [...new Set(devices.map(d=>d.type||'(sin tipo)'))].sort(), 'Todos', st.type);
  }
  if($('unifiSort')) $('unifiSort').value = st.sort;
  if($('unifiSearch') && $('unifiSearch').value !== st.q) $('unifiSearch').value = st.q;

  bd.innerHTML = st.tab==='devices'
    ? '<div class="net-breakdown">'
      + breakdownHtml('unifi','Por tipo — clic para filtrar', countBy(devices,d=>d.type||'(sin tipo)'), st.type, 'type')
      + breakdownHtml('unifi','Por modelo — clic para buscar', countBy(devices,d=>d.model), st.q, 'model')
      + '</div>'
    : (st.tab==='clients' && u.clients
      ? '<div class="net-breakdown">'
        + breakdownHtml('unifi','Clientes por SSID', countBy(u.clients.list||[],c=>c.wired?'(cableado)':(c.ssid||'(sin SSID)')), st.type, 'type')
        + breakdownHtml('unifi','Por banda', Object.entries(u.clients.by_band||{}).sort((a,b)=>b[1]-a[1]), '', 'band')
        + '</div>' : '');

  const rows = unifiFiltered(u, st);
  if(st.tab==='clients'){
    if(!u.clients || !u.clients.list){
      el.innerHTML = '<p class="muted">La lista de clientes llega por la conexión directa/LAN al gateway; '
        +'por Site Manager (cloud) solo vienen totales. '+(u.clients?'Total ahora: <b>'+u.clients.total+'</b>.':'')+'</p>';
      return;
    }
    const sorted = rows.slice().sort((a,b)=>String(a.name||'').localeCompare(String(b.name||''),'es'));
    const page = sorted.slice(0, st.limit);
    el.innerHTML = (page.length
      ? '<div class="table-wrap"><table class="net-table"><thead><tr><th>Cliente</th><th>IP</th><th>Red</th><th>Banda</th><th>Señal</th><th>Conectado</th></tr></thead><tbody>'
        + page.map(c=>'<tr><td><b>'+highlight(c.name,st.q)+'</b>'
          +(c.hostname&&c.hostname!==c.name?'<div class="muted small">'+esc(c.hostname)+'</div>':'')
          +(c.mac?'<div class="muted small">'+esc(c.mac)+copyBtn(c.mac)+'</div>':'')+'</td>'
          +'<td>'+esc(c.ip||'—')+copyBtn(c.ip)+'</td>'
          +'<td>'+(c.wired?badge(true,'cableado'):esc(c.ssid||'—'))+'</td>'
          +'<td>'+esc(c.band||'—')+(c.channel?' · ch '+esc(c.channel):'')+'</td>'
          +'<td>'+(c.signal!=null?esc(c.signal)+' dBm':'—')+'</td>'
          +'<td>'+fmtUptime(c.uptime)+'</td></tr>').join('')
        +'</tbody></table></div>'
      : emptyState('unifi'))
      + netFoot('unifi', page.length, sorted.length, st);
    return;
  }
  if(st.tab==='health'){
    const ssids = u.clients ? Object.entries(u.clients.by_ssid||{}) : [];
    el.innerHTML =
      (rows.length
        ? '<div class="table-wrap"><table class="net-table"><thead><tr><th>Subsistema</th><th>Estado</th><th>Detalle</th></tr></thead><tbody>'
          + rows.map(s=>'<tr><td><b>'+highlight(s.subsystem,st.q)+'</b></td><td>'
            +badge(s.status==='ok'||s.status==='online', s.status||'?')+'</td><td class="muted">'
            +[s.wan_ip?'WAN '+s.wan_ip:'', s.num_sta!=null?s.num_sta+' clientes':'',
              s.latency!=null?s.latency+' ms':'',
              s.tx_bytes_r!=null?'↑ '+fmtBytes(s.tx_bytes_r)+'/s':'',
              s.rx_bytes_r!=null?'↓ '+fmtBytes(s.rx_bytes_r)+'/s':'']
              .filter(Boolean).map(esc).join(' · ')+'</td></tr>').join('')
          +'</tbody></table></div>'
        : (u.health ? emptyState('unifi')
           : '<p class="muted">Salud por subsistema llega por la conexión directa/LAN; por cloud no viene.</p>'))
      +(ssids.length?'<p class="muted">SSID: '+ssids.map(([k,v])=>esc(k)+' <b>'+v+'</b>').join(' · ')+'</p>':'')
      +(u.cloud_hosts&&u.cloud_hosts.length?'<p class="muted">Cloud hosts: '
        +u.cloud_hosts.filter(h=>matchesQuery(st.q,[h.name,h.ip,h.type]))
          .map(h=>esc(h.name)+(h.ip?' ('+esc(h.ip)+')':'')).join(' · ')+'</p>':'')
      +(u.cloud_sites&&u.cloud_sites.length?'<p class="muted">Cloud sites: '
        +u.cloud_sites.filter(s=>matchesQuery(st.q,[s.name]))
          .map(s=>esc(s.name)+(s.clients!=null?' · '+s.clients+' clientes':'')+(s.devices!=null?' · '+s.devices+' dispositivos':'')).join(' | ')+'</p>':'');
    return;
  }
  const sorted = sortRows(rows, st, unifiOnline);
  const page = sorted.slice(0, st.limit);
  el.innerHTML = (page.length
    ? '<div class="table-wrap"><table class="net-table"><thead><tr>'
      +'<th data-net="unifi" data-sort="status">Dispositivo ↕</th><th data-net="unifi" data-sort="model">Modelo ↕</th>'
      +'<th>Tipo</th><th>IP / MAC</th><th data-net="unifi" data-sort="clients">Clientes ↕</th>'
      +'<th data-net="unifi" data-sort="uptime">Uptime ↕</th><th>Firmware</th></tr></thead><tbody>'
      + page.map(d=>{
          const id = d.mac || d.name;
          const open = st.expanded.has(id);
          let tr = '<tr><td><span class="dot'+(unifiOnline(d)?' on':'')+'"></span>'
            +'<button type="button" class="dev-name" data-net="unifi" data-expand="'+esc(id)+'">'
            +highlight(d.name,st.q)+' '+(open?'▾':'▸')+'</button>'
            +'<div>'+badge(unifiOnline(d), unifiOnline(d)?'online':'state '+d.state)+'</div></td>'
            +'<td>'+highlight(d.model||'—',st.q)+'</td><td>'+esc(d.type||'—')+'</td>'
            +'<td>'+esc(d.ip||'—')+copyBtn(d.ip)
            +(d.mac?'<div class="muted small">'+esc(d.mac)+copyBtn(d.mac)+'</div>':'')+'</td>'
            +'<td>'+(d.clients??'—')+'</td><td>'+fmtUptime(d.uptime)+'</td>'
            +'<td class="muted">'+esc(d.version||'—')+'</td></tr>';
          if(open) tr += '<tr class="detail-row"><td colspan="7">'+detailGrid([
            ['Nombre',d.name],['Modelo',d.model],['Tipo',d.type],['IP',d.ip],['MAC',d.mac],
            ['Firmware',d.version],['Clientes',d.clients],['Uptime',fmtUptime(d.uptime)],
            ['WAN IP',d.wan_ip],['TX total',d.tx_bytes!=null?fmtBytes(d.tx_bytes):null],
            ['RX total',d.rx_bytes!=null?fmtBytes(d.rx_bytes):null],
            ['Consola',d.is_console?'sí':null],
          ])+'</td></tr>';
          return tr;
        }).join('')
      +'</tbody></table></div>'
    : emptyState('unifi'))
    + netFoot('unifi', page.length, sorted.length, st)
    + (u.error?'<p class="muted small">'+esc(u.error)+'</p>':'') + pathsHtml(u) + attemptsHtml(u);
}

function uispSiteStats(u){
  const stats = new Map();
  ((u.devices&&u.devices.list)||[]).forEach(d=>{
    if(!d.site) return;
    const s = stats.get(d.site) || {total:0, online:0};
    s.total++; if(uispOnline(d)) s.online++;
    stats.set(d.site, s);
  });
  return stats;
}
function uispFiltered(u, st){
  if(st.tab==='sites'){
    const stats = uispSiteStats(u);
    return ((u.sites&&u.sites.list)||[])
      .map(s=>Object.assign({}, s, {dev_total:(stats.get(s.name)||{}).total ?? null,
                                    dev_online:(stats.get(s.name)||{}).online ?? null}))
      .filter(s =>
        (st.type==='all' || (s.type||'(sin tipo)')===st.type) &&
        (st.status==='all' || (st.status==='online'
           ? (s.dev_online!=null ? s.dev_online>0 : uispOnline(s))
           : (s.dev_total!=null ? s.dev_online<s.dev_total : !uispOnline(s)))) &&
        matchesQuery(st.q,[s.name,s.type,s.status,
                           s.outage_score!=null&&s.outage_score>0?'outage problema':'']));
  }
  return ((u.devices&&u.devices.list)||[]).filter(d =>
    (st.status==='all' || (st.status==='online')===uispOnline(d)) &&
    (st.type==='all' || (d.type||'(sin tipo)')===st.type) &&
    (st.site==='all' || (d.site||'(sin sitio)')===st.site) &&
    matchesQuery(st.q,[d.name,d.hostname,d.model,d.type,d.role,d.site,d.status,d.ip,d.mac,d.version,
                       uispOnline(d)?'online en linea':'offline fuera de linea']));
}
function renderUisp(u, force){
  const st = netState.uisp;
  const summary = $('uispSummary'), el = $('uisp'), toolbar = $('uispToolbar'), bd = $('uispBreakdown');
  if(!summary || !el) return;
  const hash = dataHash(u);
  if(!force && st.data && hash===st.hash) return;
  st.data = u; st.hash = hash;
  if($('uispLive')) $('uispLive').textContent = u && u.reachable ? 'en vivo · se refresca solo' : '';
  if(!u || !u.configured){
    toolbar.hidden = true; bd.innerHTML = ''; el.innerHTML = '';
    summary.innerHTML = '<p class="muted">Not configured (base URL: '+(u&&u.base_set?'set':'missing')
      +' · token: '+(u&&u.token_set?'saved':'missing')+') — add both in <a href="/settings">Settings</a>.</p>';
    return;
  }
  if(!u.reachable){
    toolbar.hidden = true; bd.innerHTML = ''; el.innerHTML = '';
    summary.innerHTML = '<p>'+badge(false,'unreachable')+' <span class="muted">configured ✓ · token saved ✓ · '
      +esc(u.base)+'</span></p><p class="muted">'+esc(u.error||'no response')+'</p>'+attemptsHtml(u);
    return;
  }
  toolbar.hidden = false;
  const devices = (u.devices&&u.devices.list)||[];
  const sites = (u.sites&&u.sites.list)||[];
  const online = devices.filter(uispOnline).length;
  const pct = devices.length ? Math.round(100*online/devices.length) : 100;
  const outageSites = sites.filter(s=>s.outage_score!=null && s.outage_score>0).length;
  summary.innerHTML =
    '<div class="row wrap-gap" style="margin-bottom:10px">'+badge(true,'connected')
    +'<span class="muted">'+esc(u.base)+'</span></div>'
    +'<div class="net-kpis">'
    +kpi('Dispositivos', devices.length, online+' en línea')
    +kpi('En línea', online, pct+'% del total', 'ok')
    +kpi('Fuera de línea', devices.length-online, devices.length-online?'revisar primero':'todo arriba', devices.length-online?'bad':'ok')
    +kpi('Sitios', sites.length, outageSites?outageSites+' con outage':'sin outage reportado', outageSites?'bad':'ok')
    +kpi('Tipos', countBy(devices,d=>d.type).length, countBy(devices,d=>d.type).slice(0,3).map(([k,v])=>k+': '+v).join(' · '))
    +'</div>'
    +'<div class="healthbar" title="'+pct+'% en línea"><i style="width:'+pct+'%"></i></div>';

  syncChips('uisp', st, {all:devices.length, online, offline:devices.length-online});
  st.type = setOptions($('uispType'),
    [...new Set((st.tab==='sites'?sites:devices).map(x=>x.type||'(sin tipo)'))].sort(), 'Todos', st.type);
  st.site = setOptions($('uispSite'),
    [...new Set(devices.map(d=>d.site||'(sin sitio)'))].sort((a,b)=>a.localeCompare(b,'es')),
    'Todos los sitios', st.site);
  if($('uispSort')) $('uispSort').value = st.sort;
  if($('uispSearch') && $('uispSearch').value !== st.q) $('uispSearch').value = st.q;

  bd.innerHTML = '<div class="net-breakdown">'
    + breakdownHtml('uisp','Por tipo — clic para filtrar', countBy(devices,d=>d.type||'(sin tipo)'), st.type, 'type')
    + breakdownHtml('uisp','Por modelo — clic para buscar', countBy(devices,d=>d.model), st.q, 'model')
    + breakdownHtml('uisp','Sitios con más dispositivos — clic para ver', 
        [...uispSiteStats(u).entries()].map(([k,v])=>[k,v.total]).sort((a,b)=>b[1]-a[1]),
        st.site, 'site')
    + '</div>';

  const rows = uispFiltered(u, st);
  if(st.tab==='sites'){
    const sorted = rows.slice().sort((a,b)=>{
      if(st.sort==='name') return String(a.name).localeCompare(String(b.name),'es') * (st.dir===-1?-1:1);
      // default: sites with offline devices / outage first, then name
      const pa = (a.dev_total!=null && a.dev_online<a.dev_total ? 0 : 1) - ((a.outage_score||0)>0 ? .5 : 0);
      const pb = (b.dev_total!=null && b.dev_online<b.dev_total ? 0 : 1) - ((b.outage_score||0)>0 ? .5 : 0);
      return pa-pb || String(a.name).localeCompare(String(b.name),'es');
    });
    const page = sorted.slice(0, st.limit);
    el.innerHTML = (page.length
      ? '<div class="table-wrap"><table class="net-table"><thead><tr><th>Sitio</th><th>Tipo</th>'
        +'<th>Dispositivos</th><th>Outage</th><th>Estado</th></tr></thead><tbody>'
        + page.map(s=>{
            const healthy = s.dev_total==null ? uispOnline(s) : s.dev_online===s.dev_total;
            return '<tr><td><span class="dot'+(healthy?' on':'')+'"></span>'
              +'<button type="button" class="site-link" data-net="uisp" data-site-link="'+esc(s.name)
              +'" title="Ver dispositivos de este sitio">'+highlight(s.name,st.q)+' →</button></td>'
              +'<td>'+esc(s.type||'—')+'</td>'
              +'<td>'+(s.dev_total!=null?'<b>'+s.dev_online+'/'+s.dev_total+'</b> en línea':'—')+'</td>'
              +'<td>'+(s.outage_score!=null?badge(!(s.outage_score>0), 'outage '+s.outage_score):'—')+'</td>'
              +'<td>'+badge(healthy, s.status||(healthy?'ok':'revisar'))+'</td></tr>';
          }).join('')
        +'</tbody></table></div>'
      : emptyState('uisp'))
      + netFoot('uisp', page.length, sorted.length, st)
      + (u.error?'<p class="muted small">'+esc(u.error)+'</p>':'') + attemptsHtml(u);
    return;
  }
  const sorted = sortRows(rows, st, uispOnline);
  const page = sorted.slice(0, st.limit);
  el.innerHTML = (page.length
    ? '<div class="table-wrap"><table class="net-table"><thead><tr>'
      +'<th data-net="uisp" data-sort="status">Dispositivo ↕</th><th data-net="uisp" data-sort="model">Modelo ↕</th>'
      +'<th data-net="uisp" data-sort="type">Tipo ↕</th><th data-net="uisp" data-sort="site">Sitio ↕</th>'
      +'<th>IP / MAC</th><th>Estado</th></tr></thead><tbody>'
      + page.map(d=>{
          const id = d.id || d.mac || d.name;
          const open = st.expanded.has(id);
          let tr = '<tr><td><span class="dot'+(uispOnline(d)?' on':'')+'"></span>'
            +'<button type="button" class="dev-name" data-net="uisp" data-expand="'+esc(id)+'">'
            +highlight(d.name,st.q)+' '+(open?'▾':'▸')+'</button>'
            +(d.hostname&&d.hostname!==d.name?'<div class="muted small">'+esc(d.hostname)+'</div>':'')+'</td>'
            +'<td>'+highlight(d.model||'—',st.q)+'</td><td>'+esc(d.type||'—')+'</td>'
            +'<td>'+(d.site?'<button type="button" class="site-link" data-net="uisp" data-site-link="'
                +esc(d.site)+'">'+highlight(d.site,st.q)+'</button>':'—')+'</td>'
            +'<td>'+esc(d.ip||'—')+copyBtn(d.ip)
            +(d.mac?'<div class="muted small">'+esc(d.mac)+copyBtn(d.mac)+'</div>':'')+'</td>'
            +'<td>'+badge(uispOnline(d), d.status||'?')
            +(d.last_seen&&!uispOnline(d)?'<div class="muted small">visto '+esc(relTime(d.last_seen))+'</div>':'')
            +'</td></tr>';
          if(open) tr += '<tr class="detail-row"><td colspan="6">'+detailGrid([
            ['Nombre',d.name],['Hostname',d.hostname],['Modelo',d.model],['Tipo',d.type],
            ['Rol',d.role],['Sitio',d.site],['Estado',d.status],['IP',d.ip],['MAC',d.mac],
            ['Firmware',d.version],['Última vez visto',relTime(d.last_seen)],
          ])+'</td></tr>';
          return tr;
        }).join('')
      +'</tbody></table></div>'
    : emptyState('uisp'))
    + netFoot('uisp', page.length, sorted.length, st)
    + (u.error?'<p class="muted small">'+esc(u.error)+'</p>':'') + attemptsHtml(u);
}

function rerender(net){
  const st = netState[net];
  if(!st.data) return;
  if(net==='unifi') renderUnifi(st.data, true); else renderUisp(st.data, true);
}
function clearNet(net){
  const st = netState[net];
  st.q=''; st.status='all'; st.type='all'; st.limit=25; st.sort='status'; st.dir=1;
  if(net==='uisp') st.site='all';
  const input = $(net+'Search'); if(input) input.value='';
  rerender(net);
}
function exportCsv(net){
  const st = netState[net], u = st.data;
  if(!u) return;
  const stamp = new Date().toISOString().slice(0,16).replace('T','-').replace(':','');
  if(net==='unifi' && st.tab==='clients'){
    csvDownload('unifi-clientes-'+stamp+'.csv',
      ['Cliente','Hostname','IP','MAC','SSID','Cableado','Banda','Canal','Senal dBm','Conectado'],
      unifiFiltered(u,st).map(c=>[c.name,c.hostname,c.ip,c.mac,c.ssid,c.wired?'si':'no',c.band,c.channel,c.signal,fmtUptime(c.uptime)]));
  } else if(net==='unifi'){
    csvDownload('unifi-dispositivos-'+stamp+'.csv',
      ['Dispositivo','Modelo','Tipo','Estado','IP','MAC','Clientes','Uptime','Firmware'],
      sortRows(unifiFiltered(u,st),st,unifiOnline).map(d=>[d.name,d.model,d.type,unifiOnline(d)?'online':'offline',d.ip,d.mac,d.clients,fmtUptime(d.uptime),d.version]));
  } else if(st.tab==='sites'){
    csvDownload('uisp-sitios-'+stamp+'.csv',
      ['Sitio','Tipo','Dispositivos en linea','Dispositivos total','Outage','Estado'],
      uispFiltered(u,st).map(s=>[s.name,s.type,s.dev_online,s.dev_total,s.outage_score,s.status]));
  } else {
    csvDownload('uisp-dispositivos-'+stamp+'.csv',
      ['Dispositivo','Hostname','Modelo','Tipo','Rol','Sitio','Estado','IP','MAC','Firmware'],
      sortRows(uispFiltered(u,st),st,uispOnline).map(d=>[d.name,d.hostname,d.model,d.type,d.role,d.site,d.status,d.ip,d.mac,d.version]));
  }
}
function bindNetControls(){
  const debounce = {};
  const onSearch = (net, value)=>{
    clearTimeout(debounce[net]);
    debounce[net] = setTimeout(()=>{
      netState[net].q = value; netState[net].limit = 25; rerender(net);
    }, 120);
  };
  ['unifi','uisp'].forEach(net=>{
    const input = $(net+'Search');
    if(input) input.addEventListener('input', e=>onSearch(net, e.target.value));
    const type = $(net+'Type');
    if(type) type.addEventListener('change', e=>{ netState[net].type=e.target.value; netState[net].limit=25; rerender(net); });
    const sort = $(net+'Sort');
    if(sort) sort.addEventListener('change', e=>{ netState[net].sort=e.target.value; netState[net].dir=1; rerender(net); });
  });
  const site = $('uispSite');
  if(site) site.addEventListener('change', e=>{ netState.uisp.site=e.target.value; netState.uisp.limit=25; rerender('uisp'); });

  const global = $('globalNetSearch');
  if(global){
    const params = new URLSearchParams(location.search);
    if(params.get('q')) global.value = params.get('q');
    let t;
    global.addEventListener('input', e=>{
      clearTimeout(t);
      t = setTimeout(()=>{
        const q = e.target.value;
        ['unifi','uisp'].forEach(net=>{
          netState[net].q = q; netState[net].limit = 25;
          const input = $(net+'Search'); if(input) input.value = q;
          rerender(net);
        });
        const url = new URL(location.href);
        if(q) url.searchParams.set('q', q); else url.searchParams.delete('q');
        history.replaceState(null,'',url);
      }, 120);
    });
    if(global.value) global.dispatchEvent(new Event('input'));
  }
  const gClear = $('globalNetClear');
  if(gClear) gClear.addEventListener('click', ()=>{
    if(global){ global.value=''; global.dispatchEvent(new Event('input')); global.focus(); }
  });
  document.addEventListener('keydown', e=>{
    const tag = (e.target && e.target.tagName) || '';
    if(e.key==='/' && !/INPUT|SELECT|TEXTAREA/.test(tag)){
      e.preventDefault(); if(global) global.focus();
    }
    if(e.key==='Escape' && /INPUT/.test(tag) && e.target.value){
      e.target.value=''; e.target.dispatchEvent(new Event('input'));
    }
  });
  document.addEventListener('click', e=>{
    const copy = e.target.closest('[data-copy]');
    if(copy){
      const v = copy.dataset.copy;
      if(navigator.clipboard) navigator.clipboard.writeText(v).catch(()=>{});
      const old = copy.textContent; copy.textContent='copiado ✓';
      setTimeout(()=>copy.textContent=old, 1200);
      return;
    }
    const el = e.target.closest('[data-net]');
    if(!el) return;
    const net = el.dataset.net, st = netState[net];
    if(el.dataset.tab){ st.tab=el.dataset.tab; st.limit=25; st.type='all'; rerender(net); }
    else if(el.dataset.status){ st.status=el.dataset.status; st.limit=25; rerender(net); }
    else if(el.dataset.expand){
      const id = el.dataset.expand;
      st.expanded.has(id) ? st.expanded.delete(id) : st.expanded.add(id);
      rerender(net);
    }
    else if(el.dataset.siteLink){
      st.site = el.dataset.siteLink; st.tab='devices'; st.limit=25; rerender(net);
      const panel = $('uispPanel'); if(panel) panel.scrollIntoView({behavior:'smooth',block:'start'});
    }
    else if(el.dataset.bd){
      const v = el.dataset.value;
      if(el.dataset.bd==='type') st.type = (st.type===v ? 'all' : v);
      else if(el.dataset.bd==='site'){ st.site = (st.site===v ? 'all' : v); st.tab='devices'; }
      else { st.q = (st.q===v ? '' : v); const input=$(net+'Search'); if(input) input.value=st.q; }
      st.limit=25; rerender(net);
    }
    else if(el.dataset.sort){
      if(st.sort===el.dataset.sort) st.dir = st.dir===-1 ? 1 : -1;
      else { st.sort=el.dataset.sort; st.dir=1; }
      rerender(net);
    }
    else if(el.dataset.action==='more'){ st.limit += 25; rerender(net); }
    else if(el.dataset.action==='all'){ st.limit = 100000; rerender(net); }
    else if(el.dataset.action==='clear'){ clearNet(net); }
    else if(el.dataset.action==='csv'){ exportCsv(net); }
  });
}
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded', bindNetControls);
else bindNetControls();

function drawVisits(daily){
  const c=$('chartVisits'); if(!c||!daily||!daily.length) return;
  const dpr=window.devicePixelRatio||1, w=c.clientWidth||600, h=110;
  c.width=w*dpr; c.height=h*dpr; const x=c.getContext('2d'); x.scale(dpr,dpr); x.clearRect(0,0,w,h);
  const max=Math.max(1,...daily.map(d=>d.visits)), bw=w/daily.length;
  daily.forEach((d,i)=>{ const bh=Math.max(d.visits?3:1,(d.visits/max)*(h-28));
    x.fillStyle=i===daily.length-1?'#2dd4bf':'#155e63';
    x.fillRect(i*bw+2,h-18-bh,Math.max(2,bw-4),bh);
    if(i%5===0||i===daily.length-1){ x.fillStyle='#9fb3c8'; x.font='10px system-ui'; x.fillText(d.label,i*bw+2,h-4); }
    if(d.visits){ x.fillStyle='#e6edf3'; x.font='10px system-ui'; x.fillText(d.visits,i*bw+2,h-22-bh); }
  });
}
function renderVisits(v){
  if(!v||!v.totals) return;
  const t=v.totals;
  const card=(label,m,sub)=>'<div class="card"><div class="label">'+label+'</div><div class="big">'+(m?m.visits:0)+'</div><div class="muted">'+(m?m.unique+' unique':'')+(sub?' · '+sub:'')+'</div></div>';
  $('visitCards').innerHTML=
    card('Today',t.today)+card('Yesterday',t.yesterday)+card('Last 7 days',t.last7)+
    card('This week',t.this_week)+card('Last 30 days',t.last30,'avg '+t.avg_per_day_30+'/day')+
    card('This month',t.this_month)+card('Last month',t.last_month)+card('This year',t.this_year)+card('All time',t.total);
  $('visitNote').textContent=(v.first_seen?'tracking since '+v.first_seen+' · ':'')+v.timezone;
  drawVisits(v.daily30);
  document.querySelector('#visitSites tbody').innerHTML=Object.entries(v.by_site).map(([site,m])=>
    '<tr><td><b>'+esc(site)+'</b></td>'+['today','yesterday','last7','this_week','last30','this_month','total']
      .map(k=>'<td>'+m[k].visits+' <span class="muted">('+m[k].unique+'u)</span></td>').join('')+'</tr>').join('');
  const rows=list=>list&&list.length?list.map(r=>'<tr><td>'+esc(r.name)+'</td><td><b>'+r.visits+'</b></td></tr>').join(''):'<tr><td class="muted">No data yet</td><td></td></tr>';
  document.querySelector('#visitPages tbody').innerHTML=rows(v.top_pages_30);
  document.querySelector('#visitRefs tbody').innerHTML=rows(v.top_referrers_30);
}

async function refresh(){
  try{
    const r=await fetch('/api',{credentials:'same-origin'});
    if(r.status===401){ location.href='/securelogin/'; return; }
    const d=await r.json();
    $('host').textContent=d.hostname||'System';
    $('updated').textContent='Updated '+new Date().toLocaleTimeString()+' · server '+d.server_time;
    $('cpu').textContent=d.cpu_pct!=null?d.cpu_pct+'%':'—';
    $('load').textContent='load '+d.load.map(v=>v==null?'—':v.toFixed(2)).join(' / ')+' · '+d.cores+' cores';
    $('mem').textContent=d.memory.used_pct!=null?d.memory.used_pct+'%':'—';
    $('memDetail').textContent=d.memory.total_kb?fmtBytes((d.memory.total_kb-d.memory.available_kb)*1024)+' / '+fmtBytes(d.memory.total_kb*1024):'—';
    $('disk').textContent=d.disk.used_pct!=null?d.disk.used_pct+'%':'—';
    $('diskDetail').textContent=d.disk.path+' · '+fmtBytes(d.disk.free)+' free of '+fmtBytes(d.disk.total);
    $('diskBar').style.width=(d.disk.used_pct||0)+'%';
    $('uptime').textContent=fmtUptime(d.uptime_s);
    $('meta').textContent='PHP '+d.php+' · DB '+d.backend;
    if(d.cpu_pct!=null){ hist.cpu.push(d.cpu_pct); hist.cpu=hist.cpu.slice(-30); }
    if(d.memory.used_pct!=null){ hist.mem.push(d.memory.used_pct); hist.mem=hist.mem.slice(-30); }
    draw('chartCpu',hist.cpu,'#2dd4bf'); draw('chartMem',hist.mem,'#38bdf8');
    $('sites').innerHTML=d.sites.map(s=>'<div class="card"><div class="label">'+esc(s.host)+'</div>'
      +'<div class="big">'+(s.ok?s.ms+' ms':'down')+'</div><div>'+badge(s.ok,'HTTP '+s.status)
      +(s.via?' <span class="muted">via '+esc(s.via)+'</span>':'')+'</div>'
      +(!s.ok&&s.error?'<p class="muted small">'+esc(s.error)+'</p>':'')
      +(s.attempts&&s.attempts.length>1?'<p class="muted small">'+s.attempts.map(a=>esc(a.via)+' → HTTP '+a.status+(a.error?' — '+esc(a.error):'')).join('<br>')+'</p>':'')
      +'</div>').join('');
    renderVisits(d.visits);
    renderUnifi(d.unifi); renderUisp(d.uisp);
    document.querySelector('#logins tbody').innerHTML=d.logins.map(l=>'<tr><td>'+esc(l.at)+'</td><td>'+esc(l.username)
      +'</td><td>'+esc(l.ip||'')+'</td><td>'+badge(+l.ok===1,+l.ok===1?'ok':'failed')+'</td></tr>').join('');
  }catch(e){ $('updated').textContent='refresh failed — retrying'; }
}
refresh(); setInterval(refresh,10000);
