<?php
require __DIR__ . '/auth.php';
require_auth_page();
page_head('Dashboard');
?>
<header class="top"><div class="brand">⚡ Telemetry</div>
<nav><a href="/dashboard" class="active">Dashboard</a><a href="/settings">Settings</a>
<span class="muted"><?=h(current_user())?></span><a href="/logout">Sign out</a></nav></header>
<main class="wrap">
  <div class="row between"><h1 id="host">System</h1><span class="muted" id="updated">loading…</span></div>
  <section class="grid">
    <div class="card"><div class="label">CPU load (1m)</div><div class="big" id="cpu">—</div>
      <div class="muted" id="load">—</div><canvas id="chartCpu" height="70"></canvas></div>
    <div class="card"><div class="label">Memory</div><div class="big" id="mem">—</div>
      <div class="muted" id="memDetail">—</div><canvas id="chartMem" height="70"></canvas></div>
    <div class="card"><div class="label">Disk</div><div class="big" id="disk">—</div>
      <div class="muted" id="diskDetail">—</div><div class="bar"><i id="diskBar"></i></div></div>
    <div class="card"><div class="label">Uptime</div><div class="big" id="uptime">—</div>
      <div class="muted" id="meta">—</div></div>
  </section>

  <h2>Website visits</h2>
  <section class="grid" id="visitCards"></section>
  <section class="panel"><div class="row between"><b>Last 30 days</b><span class="muted" id="visitNote"></span></div>
    <canvas id="chartVisits" height="110"></canvas>
    <table id="visitSites"><thead><tr><th>Site</th><th>Today</th><th>Yesterday</th><th>7 days</th><th>This week</th><th>30 days</th><th>This month</th><th>Total</th></tr></thead><tbody></tbody></table>
    <div class="grid" style="margin-top:14px">
      <div><div class="label">Top pages · 30 days</div><table id="visitPages"><tbody></tbody></table></div>
      <div><div class="label">Top referrers · 30 days</div><table id="visitRefs"><tbody></tbody></table></div>
    </div>
    <p class="muted small">First-party counter on the public pages — no cookies, no raw IPs stored. “Unique” is an approximate hashed-visitor count. Bots and portal pages are excluded.</p>
  </section>

  <h2>Sites</h2>
  <section class="grid" id="sites"></section>

  <h2>Redes · UniFi + UISP</h2>
  <section class="panel net-global">
    <label for="globalNetSearch">Buscar en UniFi y UISP a la vez</label>
    <div class="net-search-row">
      <input id="globalNetSearch" type="search" autocomplete="off" spellcheck="false"
             placeholder="Nombre, modelo, sitio, IP, MAC, SSID…  (tecla / )">
      <button type="button" class="btn ghost" id="globalNetClear">Limpiar</button>
    </div>
    <p class="muted small">Sin acentos; varias palabras = todas deben coincidir. Cada red también tiene su propia búsqueda, filtros, orden y export CSV de lo filtrado.</p>
  </section>

  <div class="row between"><h2>UniFi Network</h2><span class="muted small" id="unifiLive"></span></div>
  <section class="panel net-panel" id="unifiPanel">
    <div id="unifiSummary"><p class="muted">Loading…</p></div>
    <div class="net-toolbar" id="unifiToolbar" hidden>
      <div class="net-tabs" role="tablist">
        <button type="button" data-net="unifi" data-tab="devices" class="tab active">Dispositivos</button>
        <button type="button" data-net="unifi" data-tab="clients" class="tab">Clientes</button>
        <button type="button" data-net="unifi" data-tab="health" class="tab">Salud / SSID</button>
      </div>
      <input id="unifiSearch" type="search" autocomplete="off" spellcheck="false" placeholder="Buscar en UniFi…">
      <div class="net-chips" id="unifiChips">
        <button type="button" data-net="unifi" data-status="all" class="chip active">Todos <span id="unifiCountAll"></span></button>
        <button type="button" data-net="unifi" data-status="online" class="chip ok">En línea <span id="unifiCountOnline"></span></button>
        <button type="button" data-net="unifi" data-status="offline" class="chip bad">Fuera de línea <span id="unifiCountOffline"></span></button>
      </div>
      <label class="net-select"><span id="unifiTypeLabel">Tipo</span>
        <select id="unifiType"><option value="all">Todos</option></select></label>
      <label class="net-select"><span>Orden</span>
        <select id="unifiSort">
          <option value="status">Offline primero</option>
          <option value="name">Nombre A–Z</option>
          <option value="model">Modelo</option>
          <option value="clients">Más clientes</option>
          <option value="uptime">Mayor uptime</option>
        </select></label>
      <button type="button" class="btn ghost" data-net="unifi" data-action="csv">CSV</button>
      <button type="button" class="btn ghost" data-net="unifi" data-action="clear">Limpiar</button>
    </div>
    <div id="unifiBreakdown"></div>
    <div id="unifi"></div>
  </section>

  <div class="row between"><h2>UISP</h2><span class="muted small" id="uispLive"></span></div>
  <section class="panel net-panel" id="uispPanel">
    <div id="uispSummary"><p class="muted">Loading…</p></div>
    <div class="net-toolbar" id="uispToolbar" hidden>
      <div class="net-tabs" role="tablist">
        <button type="button" data-net="uisp" data-tab="devices" class="tab active">Dispositivos</button>
        <button type="button" data-net="uisp" data-tab="sites" class="tab">Sitios</button>
      </div>
      <input id="uispSearch" type="search" autocomplete="off" spellcheck="false" placeholder="Buscar en UISP…">
      <div class="net-chips" id="uispChips">
        <button type="button" data-net="uisp" data-status="all" class="chip active">Todos <span id="uispCountAll"></span></button>
        <button type="button" data-net="uisp" data-status="online" class="chip ok">En línea <span id="uispCountOnline"></span></button>
        <button type="button" data-net="uisp" data-status="offline" class="chip bad">Fuera de línea <span id="uispCountOffline"></span></button>
      </div>
      <label class="net-select"><span>Tipo</span>
        <select id="uispType"><option value="all">Todos</option></select></label>
      <label class="net-select"><span>Sitio</span>
        <select id="uispSite"><option value="all">Todos los sitios</option></select></label>
      <label class="net-select"><span>Orden</span>
        <select id="uispSort">
          <option value="status">Offline primero</option>
          <option value="name">Nombre A–Z</option>
          <option value="model">Modelo</option>
          <option value="site">Sitio</option>
          <option value="type">Tipo</option>
        </select></label>
      <button type="button" class="btn ghost" data-net="uisp" data-action="csv">CSV</button>
      <button type="button" class="btn ghost" data-net="uisp" data-action="clear">Limpiar</button>
    </div>
    <div id="uispBreakdown"></div>
    <div id="uisp"></div>
  </section>

  <h2>Recent logins</h2>
  <section class="panel"><table id="logins"><thead><tr><th>When (UTC)</th><th>User</th><th>IP</th><th>Result</th></tr></thead><tbody></tbody></table></section>
</main>
<script src="/app.js?v=9"></script>
</body></html>
