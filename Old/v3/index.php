<?php ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Simple PHP MySQL — Axios + Alpine</title>
  <script src="https://cdn.jsdelivr.net/npm/axios@1.6.8/dist/axios.min.js"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.10/dist/cdn.min.js"></script>
  <style>
    :root{--bg:#0b1220;--panel:#0f1a32;--panel2:#0b1220;--b:#223152;--txt:#e5e7eb;--muted:#93a4c7;--blue:#2563eb;--green:#22c55e;--amber:#f59e0b;--red:#ef4444;}
    body{font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif;margin:0;background:var(--bg);color:var(--txt)}
    .wrap{max-width:1100px;margin:0 auto;padding:18px}
    h1{margin:0;font-size:18px}
    .muted{color:var(--muted);font-size:12px;line-height:1.4}
    .card{background:var(--panel);border:1px solid var(--b);border-radius:14px;box-shadow:0 12px 30px rgba(0,0,0,.28);overflow:hidden}
    .bar{padding:12px;border-bottom:1px solid var(--b);display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between}
    .bar .left,.bar .right{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    input,select,textarea{background:var(--panel2);border:1px solid var(--b);color:var(--txt);border-radius:10px;padding:9px 10px;outline:none}
    textarea{min-height:70px;resize:vertical}
    button{border:0;border-radius:11px;padding:9px 12px;font-weight:800;cursor:pointer}
    .btn{background:var(--blue);color:#fff}.btn2{background:var(--green);color:#052e16}.btn3{background:var(--amber);color:#2b1900}.btn4{background:var(--red);color:#2a0b0b}
    .grid{width:100%;border-collapse:separate;border-spacing:0;background:var(--panel2);border:1px solid var(--b);border-radius:12px;overflow:hidden}
    .grid th{background:#0e1a36;color:#cfe1ff;text-align:left;font-size:12px;padding:10px;border-bottom:1px solid var(--b);white-space:nowrap}
    .grid td{padding:10px;border-bottom:1px solid #1d2a49;vertical-align:top}
    .grid tr:last-child td{border-bottom:0}
    .pill{display:inline-block;padding:4px 10px;border-radius:999px;border:1px solid var(--b);background:var(--panel2);font-size:12px;color:var(--muted)}
    .split{display:grid;gap:12px;grid-template-columns:1fr 1fr}@media(max-width:980px){.split{grid-template-columns:1fr}}
    .toast{position:fixed;right:16px;bottom:16px;background:#0e1a36;border:1px solid var(--b);padding:10px 12px;border-radius:12px;color:#cfe1ff;display:none;max-width:460px;box-shadow:0 10px 30px rgba(0,0,0,.35)}
    a{color:#93c5fd}
    .disabled{opacity:.5;pointer-events:none}
    .err{color:#fecaca}
    .ok{color:#bbf7d0}
  </style>
</head>
<body>
<div class="wrap" x-data="app()" x-init="boot()">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px">
    <div>
      <h1>Simple PHP MySQL — Axios + Alpine</h1>
      <div class="muted">Default admin: <span class="pill">admin@local</span> / <span class="pill">admin123</span></div>
    </div>
    <div class="muted">
      Init: <a :href="apiBase + '?action=init'" target="_blank">api.php?action=init</a>
      &nbsp;•&nbsp;
      Ping: <a :href="apiBase + '?action=ping'" target="_blank">ping</a>
    </div>
  </div>

  <div class="card" x-show="!authed" x-transition>
    <div class="bar">
      <div class="left"><b>Login</b> <span class="muted">Token saved in browser</span></div>
      <div class="right"><button class="btn3" @click="ping()">Ping</button></div>
    </div>
    <div style="padding:12px" class="split">
      <div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div><div class="muted">Email</div><input x-model.trim="login.email"></div>
          <div><div class="muted">Password</div><input x-model="login.password" type="password"></div>
        </div>
        <div style="height:10px"></div>
        <button class="btn2" style="width:100%" :class="{disabled: busy}" @click="doLogin()">Login</button>

        <div style="margin-top:10px" class="muted">
          <div :class="last.ok ? 'ok' : 'err'" x-text="last.msg"></div>
        </div>
        <pre style="white-space:pre-wrap;background:#0b1220;border:1px solid var(--b);padding:10px;border-radius:12px;color:#cfe1ff;max-height:180px;overflow:auto;margin-top:10px"
             x-text="JSON.stringify(last.raw || {}, null, 2)">{}</pre>
      </div>
      <div>
        <div class="muted"><b>Role permission</b></div>
        <ul class="muted">
          <li><b>admin</b>: create users, add/edit/delete records</li>
          <li><b>editor</b>: add/edit records, <b>cannot delete</b>, cannot create users</li>
          <li><b>viewer</b>: view only (read-only)</li>
        </ul>
      </div>
    </div>
  </div>

  <div class="card" x-show="authed" x-transition>
    <div class="bar">
      <div class="left">
        <span class="pill" x-text="me ? (me.name+' — '+me.email+' ('+me.role+')') : '...'"></span>
        <input x-model.trim="q" placeholder="Search records..." style="min-width:220px" @input.debounce.250ms="loadRecords()">
        <button class="btn" :class="{disabled: busy}" @click="loadRecords()">Refresh</button>
      </div>
      <div class="right">
        <button class="btn3" :class="{disabled: busy}" @click="loadMe()">Me</button>
        <button class="btn4" @click="logout()">Logout</button>
      </div>
    </div>

    <div style="padding:12px" class="split">
      <div>
        <div class="muted" style="margin-bottom:8px"><b>Records (Excel-like table)</b></div>
        <table class="grid">
          <thead><tr><th>ID</th><th>Title</th><th>Details</th><th>Tag</th><th>Actions</th></tr></thead>
          <tbody>
            <template x-for="row in records" :key="row.id">
              <tr>
                <td x-text="row.id"></td>
                <td><input style="width:100%" x-model="row.title" :disabled="!canWrite"></td>
                <td><textarea style="width:100%" x-model="row.details" :disabled="!canWrite"></textarea></td>
                <td><input style="width:100%" x-model="row.tag" :disabled="!canWrite"></td>
                <td style="white-space:nowrap">
                  <button class="btn" :class="{disabled: !canWrite || busy}" @click="saveRow(row)">Save</button>
                  <button class="btn4" :class="{disabled: !canDelete || busy}" @click="delRow(row)">Delete</button>
                </td>
              </tr>
            </template>
            <tr x-show="!records.length"><td colspan="5" class="muted">No records yet. Create one on the right.</td></tr>
          </tbody>
        </table>
      </div>

      <div>
        <div class="card" style="border-radius:12px;margin-bottom:12px">
          <div class="bar"><div class="left"><b>Create Record</b></div></div>
          <div style="padding:12px">
            <div class="muted">Title</div><input style="width:100%" x-model.trim="newRec.title" :disabled="!canWrite">
            <div style="height:8px"></div>
            <div class="muted">Details</div><textarea style="width:100%" x-model.trim="newRec.details" :disabled="!canWrite"></textarea>
            <div style="height:8px"></div>
            <div class="muted">Tag</div><input style="width:100%" x-model.trim="newRec.tag" :disabled="!canWrite">
            <div style="height:10px"></div>
            <button class="btn2" style="width:100%" :class="{disabled: !canWrite || busy}" @click="createRecord()">Create</button>
          </div>
        </div>

        <div class="card" style="border-radius:12px">
          <div class="bar"><div class="left"><b>Create User (Admin only)</b></div></div>
          <div style="padding:12px">
            <div class="muted">Email</div><input style="width:100%" x-model.trim="newUser.email" :disabled="!isAdmin">
            <div style="height:8px"></div>
            <div class="muted">Name</div><input style="width:100%" x-model.trim="newUser.name" :disabled="!isAdmin">
            <div style="height:8px"></div>
            <div class="muted">Role</div>
            <select style="width:100%" x-model="newUser.role" :disabled="!isAdmin">
              <option value="viewer">viewer</option><option value="editor">editor</option><option value="admin">admin</option>
            </select>
            <div style="height:8px"></div>
            <div class="muted">Password</div><input style="width:100%" x-model="newUser.password" :disabled="!isAdmin">
            <div style="height:10px"></div>
            <button class="btn" style="width:100%" :class="{disabled: !isAdmin || busy}" @click="createUser()">Create User</button>
            <pre style="white-space:pre-wrap;background:#0b1220;border:1px solid var(--b);padding:10px;border-radius:12px;color:#cfe1ff;max-height:140px;overflow:auto;margin-top:10px"
                 x-text="JSON.stringify(lastUserRaw || {}, null, 2)">{}</pre>
          </div>
        </div>
      </div>
    </div>

    <div class="bar" style="border-top:1px solid var(--b);border-bottom:0">
      <div class="muted">Status: <span :class="last.ok ? 'ok' : 'err'" x-text="last.msg"></span></div>
    </div>
  </div>

  <div class="toast" id="toast"></div>
</div>

<script>
function app(){
  return {
    apiBase: './api.php',
    tokenKey: 'simple_token',
    authed: false,
    busy: false,

    me: null,
    q: '',
    records: [],

    login: { email: 'admin@local', password: 'admin123' },
    newRec: { title: '', details: '', tag: '' },
    newUser: { email: '', name: '', role: 'viewer', password: 'changeme123' },

    last: { ok: true, msg: 'Ready', raw: null },
    lastUserRaw: null,

    get token(){ return localStorage.getItem(this.tokenKey) || ''; },
    set token(v){ if(v) localStorage.setItem(this.tokenKey, v); else localStorage.removeItem(this.tokenKey); },

    get isAdmin(){ return this.me && this.me.role === 'admin'; },
    get canWrite(){ return this.me && (this.me.role === 'admin' || this.me.role === 'editor'); },
    get canDelete(){ return this.me && this.me.role === 'admin'; },

    toast(msg){
      const el=document.getElementById('toast');
      el.textContent=msg;
      el.style.display='block';
      clearTimeout(el._t);
      el._t=setTimeout(()=>el.style.display='none',2000);
    },

    axios(){
      const headers = { 'Content-Type': 'application/json' };
      if(this.token) headers['X-AUTH-TOKEN'] = this.token;
      return axios.create({ headers });
    },

    async call(action, payload={}){
      try{
        const client=this.axios();
        const res=await client.post(this.apiBase + '?action=' + encodeURIComponent(action), payload);
        return res.data;
      }catch(e){
        const data = e?.response?.data || null;
        const msg = data?.error || e.message || 'Request failed';
        return { ok:false, error: msg, _raw: data };
      }
    },

    async ping(){
      try{
        const res = await axios.get(this.apiBase + '?action=ping');
        this.last = { ok: !!res.data?.ok, msg: 'Ping OK', raw: res.data };
        this.toast('Ping OK');
      }catch(e){
        this.last = { ok:false, msg: 'Ping failed', raw: e?.response?.data || null };
        this.toast('Ping failed');
      }
    },

    async boot(){
      if(this.token){
        await this.loadMe();
        if(this.me){
          this.authed=true;
          await this.loadRecords();
        }else{
          this.token='';
        }
      }
    },

    async doLogin(){
      if(this.busy) return;
      this.busy=true;
      this.last = { ok:true, msg:'Logging in...', raw:null };

      const r = await this.call('login', { email: this.login.email, password: this.login.password });
      this.last.raw = r;

      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'Login failed', raw: r._raw || r };
        this.toast(this.last.msg);
        this.busy=false;
        return;
      }

      this.token = r.token;
      this.me = r.user;
      this.authed = true;
      this.last = { ok:true, msg:'Logged in', raw: r };
      this.toast('Logged in ✅');

      await this.loadRecords();
      this.busy=false;
    },

    async loadMe(){
      const r = await this.call('me', {});
      if(r.ok){
        this.me = r.user;
        this.last = { ok:true, msg:'Session OK', raw: r };
      }else{
        this.me = null;
        this.last = { ok:false, msg: r.error || 'Session invalid', raw: r._raw || r };
      }
    },

    logout(){
      this.token = '';
      this.me = null;
      this.authed = false;
      this.records = [];
      this.toast('Logged out');
    },

    async loadRecords(){
      if(!this.authed) return;
      const r = await this.call('records_list', { q: this.q, limit: 100 });
      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'Load failed', raw: r._raw || r };
        this.toast(this.last.msg);
        return;
      }
      this.records = (r.items || []).map(x => ({
        id: x.id,
        title: x.title || '',
        details: x.details || '',
        tag: x.tag || '',
      }));
      this.last = { ok:true, msg: `Loaded ${this.records.length} records`, raw: r };
    },

    async createRecord(){
      if(!this.canWrite || this.busy) return;
      if(!this.newRec.title){
        this.toast('Title required');
        return;
      }
      this.busy=true;
      const r = await this.call('records_create', this.newRec);
      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'Create failed', raw: r._raw || r };
        this.toast(this.last.msg);
        this.busy=false;
        return;
      }
      this.toast('Created ✅');
      this.newRec = { title:'', details:'', tag:'' };
      await this.loadRecords();
      this.busy=false;
    },

    async saveRow(row){
      if(!this.canWrite || this.busy) return;
      this.busy=true;
      const r = await this.call('records_update', { id: row.id, title: row.title, details: row.details, tag: row.tag });
      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'Save failed', raw: r._raw || r };
        this.toast(this.last.msg);
        this.busy=false;
        return;
      }
      this.toast('Saved ✅');
      this.last = { ok:true, msg:'Saved', raw: r };
      this.busy=false;
    },

    async delRow(row){
      if(!this.canDelete || this.busy) return;
      if(!confirm('Delete this record?')) return;
      this.busy=true;
      const r = await this.call('records_delete', { id: row.id });
      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'Delete failed', raw: r._raw || r };
        this.toast(this.last.msg);
        this.busy=false;
        return;
      }
      this.toast('Deleted ✅');
      await this.loadRecords();
      this.busy=false;
    },

    async createUser(){
      if(!this.isAdmin || this.busy) return;
      if(!this.newUser.email || !this.newUser.name){
        this.toast('Email & Name required');
        return;
      }
      this.busy=true;
      const r = await this.call('user_create', this.newUser);
      this.lastUserRaw = r;
      if(!r.ok){
        this.last = { ok:false, msg: r.error || 'User create failed', raw: r._raw || r };
        this.toast(this.last.msg);
        this.busy=false;
        return;
      }
      this.last = { ok:true, msg:'User created', raw: r };
      this.toast('User created ✅');
      this.newUser.email='';
      this.newUser.name='';
      this.newUser.role='viewer';
      this.busy=false;
    },
  };
}
</script>
</body>
</html>
