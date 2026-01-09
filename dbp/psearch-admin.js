/*!
 * psearch-admin.js — Generic Admin Web Component
 */
(function(){
  if(typeof axios === "undefined"){ console.error("axios required"); return; }
  if(!window.PSearch){ console.error("psearch-api.js required"); return; }

  const tpl=document.createElement('template');
  tpl.innerHTML = `
  <style>
    :host{display:block;font-family:system-ui,Segoe UI,Roboto,Arial,sans-serif}
    .wrap{max-width:1200px;margin:0 auto;padding:16px}
    .top{display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
    h1{margin:0;font-size:16px}
    .muted{color:#93a4c7;font-size:12px}
    .card{background:#0f172a;color:#e5e7eb;border:1px solid #1f2a44;border-radius:14px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.25)}
    .bar{padding:10px 12px;border-bottom:1px solid #1f2a44;display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between}
    .bar .left,.bar .right{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    input,select,textarea{background:#0b1220;border:1px solid #223152;color:#e5e7eb;border-radius:10px;padding:8px 10px;outline:none}
    textarea{min-height:70px;resize:vertical}
    button{border:0;border-radius:11px;padding:8px 12px;font-weight:800;cursor:pointer}
    .btn{background:#2563eb;color:#fff}.btn2{background:#22c55e;color:#052e16}.btn3{background:#f59e0b;color:#2b1900}.btn4{background:#ef4444;color:#2a0b0b}
    .disabled{opacity:.5;pointer-events:none}
    .pill{display:inline-block;padding:4px 10px;border-radius:999px;border:1px solid #223152;background:#0b1220;font-size:12px;color:#93a4c7}
    .split{display:grid;gap:12px;grid-template-columns:1.4fr .9fr}
    @media(max-width:980px){.split{grid-template-columns:1fr}}
    table{width:100%;border-collapse:separate;border-spacing:0;background:#0b1220;border:1px solid #223152;border-radius:12px;overflow:hidden}
    th{background:#0e1a36;color:#cfe1ff;text-align:left;font-size:12px;padding:10px;border-bottom:1px solid #223152;white-space:nowrap}
    td{padding:10px;border-bottom:1px solid #1d2a49;vertical-align:top}
    tr:last-child td{border-bottom:0}
    .ok{color:#bbf7d0}.err{color:#fecaca}
    .toast{position:fixed;right:16px;bottom:16px;background:#0e1a36;border:1px solid #223152;padding:10px 12px;border-radius:12px;color:#cfe1ff;display:none;max-width:460px;box-shadow:0 10px 30px rgba(0,0,0,.35);z-index:99999}
    .grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
    .full{grid-column:1/-1}
    .small{font-size:12px}
  </style>

  <div class="wrap">
    <div class="top">
      <div>
        <h1 id="title"></h1>
        <div class="muted">Default admin: <span class="pill">admin@local</span> / <span class="pill">admin123</span></div>
      </div>
      <div class="muted">
        Init: <a id="initLink" target="_blank" rel="noopener">/dbp/api.php?action=init</a>
        &nbsp;•&nbsp; Ping: <a id="pingLink" target="_blank" rel="noopener">ping</a>
      </div>
    </div>

    <div class="card" id="loginCard">
      <div class="bar">
        <div class="left"><b>Login</b> <span class="muted">Token saved in browser</span></div>
        <div class="right"><button class="btn3" id="btnPing">Ping</button></div>
      </div>
      <div style="padding:12px" class="grid2">
        <div><div class="muted">Email</div><input id="loginEmail" value="admin@local"/></div>
        <div><div class="muted">Password</div><input id="loginPass" type="password" value="admin123"/></div>
        <div class="full">
          <button class="btn2" style="width:100%" id="btnLogin">Login</button>
          <div style="margin-top:8px" class="muted"><span id="statusLine"></span></div>
          <pre id="debug" style="white-space:pre-wrap;background:#0b1220;border:1px solid #223152;padding:10px;border-radius:12px;color:#cfe1ff;max-height:160px;overflow:auto;margin-top:10px">{}</pre>
        </div>
      </div>
    </div>

    <div class="card" id="appCard" style="display:none">
      <div class="bar">
        <div class="left">
          <span class="pill" id="mePill">...</span>
          <select id="entitySelect"></select>
          <input id="search" placeholder="Search..." style="min-width:220px"/>
          <button class="btn" id="btnRefresh">Refresh</button>
        </div>
        <div class="right">
          <button class="btn3" id="btnMe">Me</button>
          <button class="btn4" id="btnLogout">Logout</button>
        </div>
      </div>

      <div style="padding:12px" class="split">
        <div>
          <div class="muted" style="margin-bottom:8px"><b>Table</b> <span class="small" id="entityHint"></span></div>
          <table>
            <thead><tr id="theadRow"></tr></thead>
            <tbody id="rows"><tr><td class="muted">Loading...</td></tr></tbody>
          </table>
        </div>

        <div>
          <div class="card" style="border-radius:12px;margin-bottom:12px">
            <div class="bar"><div class="left"><b>Create Row</b></div></div>
            <div style="padding:12px" id="createForm"></div>
          </div>

          <div class="card" style="border-radius:12px">
            <div class="bar"><div class="left"><b>Create User (Admin only)</b></div></div>
            <div style="padding:12px">
              <div class="muted">Email</div><input id="uEmail" style="width:100%"/>
              <div style="height:8px"></div>
              <div class="muted">Name</div><input id="uName" style="width:100%"/>
              <div style="height:8px"></div>
              <div class="muted">Role</div>
              <select id="uRole" style="width:100%">
                <option value="viewer">viewer</option>
                <option value="editor">editor</option>
                <option value="admin">admin</option>
              </select>
              <div style="height:8px"></div>
              <div class="muted">Password</div><input id="uPass" style="width:100%" value="changeme123"/>
              <div style="height:10px"></div>
              <button class="btn" style="width:100%" id="btnCreateUser">Create User</button>
              <pre id="userDebug" style="white-space:pre-wrap;background:#0b1220;border:1px solid #223152;padding:10px;border-radius:12px;color:#cfe1ff;max-height:140px;overflow:auto;margin-top:10px">{}</pre>
            </div>
          </div>
        </div>
      </div>

      <div class="bar" style="border-top:1px solid #223152;border-bottom:0">
        <div class="muted">Status: <span id="statusBottom"></span></div>
      </div>
    </div>
  </div>

  <div class="toast" id="toast"></div>
  `;

  const esc=(s)=>String(s??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

  function inputFor(fieldKey, meta, value){
    const t = meta.type || 'string';
    const label = meta.label || fieldKey;
    const v = value ?? '';
    if(t==='text'){
      return `<div class="full"><div class="muted">${esc(label)}</div><textarea data-f="${esc(fieldKey)}" style="width:100%">${esc(v)}</textarea></div>`;
    }
    if(t==='date'){
      return `<div><div class="muted">${esc(label)}</div><input data-f="${esc(fieldKey)}" type="date" value="${esc(v)}" style="width:100%"/></div>`;
    }
    if(t==='datetime'){
      return `<div><div class="muted">${esc(label)}</div><input data-f="${esc(fieldKey)}" type="datetime-local" value="${esc(v)}" style="width:100%"/></div>`;
    }
    if(t==='int'){
      return `<div><div class="muted">${esc(label)}</div><input data-f="${esc(fieldKey)}" type="number" value="${esc(v)}" style="width:100%"/></div>`;
    }
    return `<div><div class="muted">${esc(label)}</div><input data-f="${esc(fieldKey)}" value="${esc(v)}" style="width:100%"/></div>`;
  }

  class PSearchAdmin extends HTMLElement{
    constructor(){
      super();
      this.attachShadow({mode:'open'});
      this.shadowRoot.appendChild(tpl.content.cloneNode(true));
      this.apiBase='/dbp/api.php';
      this.api=null;
      this.me=null;
      this.schema=[];
      this.entityKey=null;
      this.entity=null;
      this.items=[];
      this.busy=false;
    }
    connectedCallback(){
      this.apiBase = this.getAttribute('api') || '/dbp/api.php';
      this.api = window.PSearch.create({ apiBase: this.apiBase });

      const title = this.getAttribute('title') || 'PSearch Admin';
      this.$('#title').textContent = title;
      this.$('#initLink').href = this.apiBase + '?action=init';
      this.$('#pingLink').href = this.apiBase + '?action=ping';

      this.$('#btnPing').addEventListener('click', ()=>this.ping());
      this.$('#btnLogin').addEventListener('click', ()=>this.login());
      this.$('#btnLogout').addEventListener('click', ()=>this.logout());
      this.$('#btnRefresh').addEventListener('click', ()=>this.load());
      this.$('#btnMe').addEventListener('click', ()=>this.loadMe());
      this.$('#search').addEventListener('input', this.debounce(()=>this.load(), 250));
      this.$('#btnCreateUser').addEventListener('click', ()=>this.createUser());
      this.$('#entitySelect').addEventListener('change', ()=>this.onEntityChange());

      this.boot();
    }
    $(sel){ return this.shadowRoot.querySelector(sel); }
    toast(msg){
      const el=this.$('#toast');
      el.textContent=msg;
      el.style.display='block';
      clearTimeout(el._t);
      el._t=setTimeout(()=>el.style.display='none', 2000);
    }
    setStatus(ok,msg,raw=null){
      const cls = ok ? 'ok' : 'err';
      this.$('#statusLine').className = cls;
      this.$('#statusBottom').className = cls;
      this.$('#statusLine').textContent = msg;
      this.$('#statusBottom').textContent = msg;
      this.$('#debug').textContent = JSON.stringify(raw||{}, null, 2);
    }
    debounce(fn, ms){ let t=null; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms); }; }
    canWrite(){ return this.me && (this.me.role==='admin' || this.me.role==='editor'); }
    canDelete(){ return this.me && this.me.role==='admin'; }
    isAdmin(){ return this.me && this.me.role==='admin'; }
    setAuthed(yes){
      this.$('#loginCard').style.display = yes ? 'none' : '';
      this.$('#appCard').style.display = yes ? '' : 'none';
    }

    async boot(){
      if(!this.api.token) return;
      await this.loadMe();
      if(this.me){
        this.setAuthed(true);
        await this.loadSchema();
        await this.load();
      }else{
        this.api.logout();
        this.setAuthed(false);
      }
    }

    async ping(){
      try{
        const r = await axios.get(this.apiBase + '?action=ping').then(r=>r.data);
        this.setStatus(true,'Ping OK',r); this.toast('Ping OK');
      }catch(e){
        this.setStatus(false,'Ping failed'); this.toast('Ping failed');
      }
    }

    async login(){
      if(this.busy) return;
      this.busy=true;
      const email=this.$('#loginEmail').value.trim();
      const password=this.$('#loginPass').value;
      const r = await this.api.login(email,password);
      this.setStatus(!!r.ok, r.ok?'Logged in':'Login failed', r);
      if(r.ok){
        this.api.token = r.token;
        this.me = r.user;
        this.$('#mePill').textContent = `${this.me.name} — ${this.me.email} (${this.me.role})`;
        this.setAuthed(true);
        this.toast('Logged in ✅');
        await this.loadSchema();
        await this.load();
      }else{
        this.toast(r.error || 'Login failed');
      }
      this.busy=false;
      this.refreshPermissions();
    }

    async loadMe(){
      const r = await this.api.me();
      if(r.ok){
        this.me=r.user;
        this.$('#mePill').textContent = `${this.me.name} — ${this.me.email} (${this.me.role})`;
        this.setStatus(true,'Session OK',r);
      }else{
        this.me=null;
        this.setStatus(false, r.error || 'Session invalid', r._raw || r);
      }
      this.refreshPermissions();
    }

    refreshPermissions(){
      const canW=this.canWrite();
      const canD=this.canDelete();
      const isA=this.isAdmin();

      this.shadowRoot.querySelectorAll('#createForm input,#createForm textarea,#createForm select').forEach(el=> el.disabled=!canW );
      const btn=this.shadowRoot.querySelector('#createForm button[data-create]');
      if(btn) btn.classList.toggle('disabled', !canW);

      ['#uEmail','#uName','#uRole','#uPass'].forEach(s=>{ this.$(s).disabled = !isA; });
      this.$('#btnCreateUser').classList.toggle('disabled', !isA);

      this.shadowRoot.querySelectorAll('[data-edit]').forEach(el=> el.disabled=!canW );
      this.shadowRoot.querySelectorAll('[data-del]').forEach(el=> el.classList.toggle('disabled', !canD) );
    }

    logout(){
      this.api.logout();
      this.me=null; this.schema=[]; this.entityKey=null; this.entity=null; this.items=[];
      this.setAuthed(false);
      this.$('#rows').innerHTML = `<tr><td class="muted" colspan="99">Logged out</td></tr>`;
      this.toast('Logged out');
    }

    async loadSchema(){
      const r = await this.api.schema();
      if(!r.ok){ this.setStatus(false, r.error||'Schema load failed', r._raw||r); return; }
      this.schema = r.entities || [];
      const sel=this.$('#entitySelect');
      sel.innerHTML = this.schema.map(e=>`<option value="${esc(e.key)}">${esc(e.label||e.key)}</option>`).join('');
      this.entityKey = sel.value || (this.schema[0]?.key || null);
      await this.applyEntity();
    }

    async onEntityChange(){
      this.entityKey = this.$('#entitySelect').value;
      await this.applyEntity();
      await this.load();
    }

    async applyEntity(){
      this.entity = (this.schema||[]).find(e=>e.key===this.entityKey) || null;
      if(!this.entity) return;
      const fields=this.entity.fields || {};
      const keys=Object.keys(fields);

      this.$('#entityHint').textContent = `(${this.entity.table})`;

      const thead=this.$('#theadRow');
      thead.innerHTML = `<th>ID</th>` + keys.map(k=>`<th>${esc(fields[k].label||k)}</th>`).join('') + `<th>Created</th><th>Actions</th>`;

      const form=this.$('#createForm');
      const inputs = keys.map(k=>inputFor(k, fields[k], '')).join('');
      form.innerHTML = `<div class="grid2">${inputs}<div class="full" style="margin-top:6px">
        <button class="btn2" style="width:100%" data-create>Create</button>
        <div class="muted" style="margin-top:8px">Required fields must be filled.</div>
      </div></div>`;
      form.querySelector('button[data-create]').addEventListener('click', ()=>this.createRow());

      this.refreshPermissions();
    }

    collect(container){
      const data={};
      container.querySelectorAll('[data-f]').forEach(el=>{
        data[el.getAttribute('data-f')] = el.value;
      });
      return data;
    }

    async load(){
      if(!this.me || !this.entityKey) return;
      const q=this.$('#search').value.trim();
      const r = await this.api.list(this.entityKey, { q, limit: 200 });
      if(!r.ok){ this.setStatus(false, r.error||'Load failed', r._raw||r); this.toast(r.error||'Load failed'); return; }
      this.items = r.items || [];
      this.renderRows();
      this.setStatus(true, `Loaded ${this.items.length} rows`, r);
      this.refreshPermissions();
    }

    renderRows(){
      if(!this.entity) return;
      const fields=this.entity.fields||{};
      const keys=Object.keys(fields);
      const canW=this.canWrite();
      const canD=this.canDelete();

      if(!this.items.length){
        this.$('#rows').innerHTML = `<tr><td class="muted" colspan="99">No data yet.</td></tr>`;
        return;
      }

      this.$('#rows').innerHTML = this.items.map(row=>{
        const tds = keys.map(k=>{
          const meta=fields[k]||{};
          const v = row[k] ?? '';
          const type = meta.type || 'string';
          if(type==='text'){
            return `<td><textarea data-edit="${esc(k)}" data-id="${esc(row.id)}" style="width:100%" ${canW?'':'disabled'}>${esc(v)}</textarea></td>`;
          }
          if(type==='date'){
            return `<td><input data-edit="${esc(k)}" data-id="${esc(row.id)}" type="date" value="${esc(v)}" style="width:100%" ${canW?'':'disabled'}></td>`;
          }
          if(type==='int'){
            return `<td><input data-edit="${esc(k)}" data-id="${esc(row.id)}" type="number" value="${esc(v)}" style="width:100%" ${canW?'':'disabled'}></td>`;
          }
          return `<td><input data-edit="${esc(k)}" data-id="${esc(row.id)}" value="${esc(v)}" style="width:100%" ${canW?'':'disabled'}></td>`;
        }).join('');

        return `<tr>
          <td>${esc(row.id)}</td>
          ${tds}
          <td class="small">${esc(row.created_at||'')}</td>
          <td style="white-space:nowrap">
            <button class="btn" data-save="${esc(row.id)}" ${canW?'':'disabled'}>Save</button>
            <button class="btn4 ${canD?'':'disabled'}" data-del="${esc(row.id)}">Delete</button>
          </td>
        </tr>`;
      }).join('');

      this.$('#rows').querySelectorAll('[data-save]').forEach(btn=>{
        btn.addEventListener('click', ()=>this.saveRow(parseInt(btn.getAttribute('data-save'),10)));
      });
      this.$('#rows').querySelectorAll('[data-del]').forEach(btn=>{
        btn.addEventListener('click', ()=>this.deleteRow(parseInt(btn.getAttribute('data-del'),10)));
      });
    }

    rowData(id){
      const data={};
      this.shadowRoot.querySelectorAll(`[data-id="${id}"][data-edit]`).forEach(el=>{
        data[el.getAttribute('data-edit')] = el.value;
      });
      return data;
    }

    async saveRow(id){
      if(!this.canWrite()) return;
      const data=this.rowData(id);
      const r = await this.api.update(this.entityKey, id, data);
      if(!r.ok){ this.setStatus(false, r.error||'Save failed', r._raw||r); this.toast(r.error||'Save failed'); return; }
      this.toast('Saved ✅'); this.setStatus(true,'Saved ✅', r);
    }

    async deleteRow(id){
      if(!this.canDelete()) return;
      if(!confirm('Delete this row?')) return;
      const r = await this.api.remove(this.entityKey, id);
      if(!r.ok){ this.setStatus(false, r.error||'Delete failed', r._raw||r); this.toast(r.error||'Delete failed'); return; }
      this.toast('Deleted ✅'); await this.load();
    }

    async createRow(){
      if(!this.canWrite()) return;
      const container=this.$('#createForm');
      const data=this.collect(container);
      const r = await this.api.create(this.entityKey, data);
      if(!r.ok){ this.setStatus(false, r.error||'Create failed', r._raw||r); this.toast(r.error||'Create failed'); return; }
      container.querySelectorAll('[data-f]').forEach(el=>el.value='');
      this.toast('Created ✅'); await this.load();
    }

    async createUser(){
      if(!this.isAdmin()) return;
      const payload = {
        email: this.$('#uEmail').value.trim(),
        name: this.$('#uName').value.trim(),
        role: this.$('#uRole').value,
        password: this.$('#uPass').value
      };
      try{
        const headers={'Content-Type':'application/json','X-AUTH-TOKEN':this.api.token};
        const res=await axios.post(this.apiBase+'?action=user_create', payload, {headers});
        const r=res.data;
        this.$('#userDebug').textContent = JSON.stringify(r||{}, null, 2);
        if(!r.ok){ this.setStatus(false, r.error||'User create failed', r); this.toast(r.error||'User create failed'); return; }
        this.toast('User created ✅'); this.setStatus(true,'User created ✅', r);
        this.$('#uEmail').value=''; this.$('#uName').value=''; this.$('#uRole').value='viewer';
      }catch(e){
        const data=e?.response?.data||null;
        const msg=data?.error||e.message||'Request failed';
        this.$('#userDebug').textContent = JSON.stringify(data||{}, null, 2);
        this.setStatus(false,msg,data); this.toast(msg);
      }
    }
  }

  customElements.define('psearch-admin', PSearchAdmin);
})();
