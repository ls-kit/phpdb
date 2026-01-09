/*!
 * PSearch Admin Web Component (drop-in)
 * Usage:
 *   <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
 *   <script src="./psearch-admin-component.js"></script>
 *   <psearch-admin api="./api.php"></psearch-admin>
 *
 * Attributes:
 *   api   : URL to api.php (default: ./api.php)
 *   title : optional title
 *
 * Notes:
 * - Requires axios global.
 * - Stores token in localStorage key: psearch_token::<apiBase>
 */

(function(){
  if (typeof axios === "undefined") {
    console.error("PSearch component requires axios. Add: <script src='https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js'></script>");
    return;
  }

  // Extract template and styles into separate functions for better readability
  const template = `
  <div class="wrap">
    <div class="top">
      <div>
        <h1 id="title"></h1>
        <div class="muted">Default admin: <span class="pill">admin@local</span> / <span class="pill">admin123</span></div>
      </div>
      <div class="muted">
        Init: <a id="initLink" target="_blank" rel="noopener">api.php?action=init</a>
        &nbsp;•&nbsp;
        Ping: <a id="pingLink" target="_blank" rel="noopener">ping</a>
      </div>
    </div>

    <!-- Login -->
    <div class="card" id="loginCard">
      <div class="bar">
        <div class="left"><b>Login</b> <span class="muted">Token saved in browser</span></div>
        <div class="right">
          <button class="btn3" id="btnPing">Ping</button>
        </div>
      </div>
      <div style="padding:12px" class="split">
        <div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div>
              <div class="muted">Email</div>
              <input id="loginEmail" value="admin@local"/>
            </div>
            <div>
              <div class="muted">Password</div>
              <input id="loginPass" type="password" value="admin123"/>
            </div>
          </div>
          <div style="height:10px"></div>
          <button class="btn2" style="width:100%" id="btnLogin">Login</button>

          <div style="margin-top:10px" class="muted">
            <div id="statusLine"></div>
          </div>
          <pre id="debug" style="white-space:pre-wrap;background:#0b1220;border:1px solid #223152;padding:10px;border-radius:12px;color:#cfe1ff;max-height:180px;overflow:auto;margin-top:10px">{}</pre>
        </div>

        <div>
          <div class="muted"><b>Role permission</b></div>
          <ul class="muted">
            <li><b>admin</b>: create users, add/edit/delete records</li>
            <li><b>editor</b>: add/edit records, <b>cannot delete</b>, cannot create users</li>
            <li><b>viewer</b>: view only (read-only)</li>
          </ul>
          <div class="muted">If no data shows: open <span class="pill">api.php?action=init</span> once.</div>
        </div>
      </div>
    </div>

    <!-- App -->
    <div class="card" id="appCard" style="display:none">
      <div class="bar">
        <div class="left">
          <span class="pill" id="mePill">...</span>
          <input id="search" placeholder="Search records..." style="min-width:220px"/>
          <button class="btn" id="btnRefresh">Refresh</button>
        </div>
        <div class="right">
          <button class="btn3" id="btnMe">Me</button>
          <button class="btn4" id="btnLogout">Logout</button>
        </div>
      </div>

      <div style="padding:12px" class="split">
        <div>
          <div class="muted" style="margin-bottom:8px"><b>Records (Excel-like table)</b></div>
          <table>
            <thead>
              <tr><th>ID</th><th>Title</th><th>Details</th><th>Tag</th><th>Actions</th></tr>
            </thead>
            <tbody id="rows">
              <tr><td colspan="5" class="muted">Loading...</td></tr>
            </tbody>
          </table>
        </div>

        <div>
          <div class="card" style="border-radius:12px;margin-bottom:12px">
            <div class="bar"><div class="left"><b>Create Record</b></div></div>
            <div style="padding:12px">
              <div class="muted">Title</div><input id="newTitle" style="width:100%"/>
              <div style="height:8px"></div>
              <div class="muted">Details</div><textarea id="newDetails" style="width:100%"></textarea>
              <div style="height:8px"></div>
              <div class="muted">Tag</div><input id="newTag" style="width:100%"/>
              <div style="height:10px"></div>
              <button class="btn2" style="width:100%" id="btnCreateRecord">Create</button>
            </div>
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

  const styles = `
  <style>
    :host { display: block; font-family: system-ui, Segoe UI, Roboto, Arial, sans-serif; }
    :root{}
    .wrap{max-width:1100px;margin:0 auto;padding:16px}
    .top{display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}
    h1{margin:0;font-size:16px}
    .muted{color:#64748b;font-size:12px}
    .card{background:#0f172a;color:#e5e7eb;border:1px solid #1f2a44;border-radius:14px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.25)}
    .bar{padding:10px 12px;border-bottom:1px solid #1f2a44;display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between}
    .bar .left,.bar .right{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    input,select,textarea{background:#0b1220;border:1px solid #223152;color:#e5e7eb;border-radius:10px;padding:8px 10px;outline:none}
    textarea{min-height:70px;resize:vertical}
    button{border:0;border-radius:11px;padding:8px 12px;font-weight:800;cursor:pointer}
    .btn{background:#2563eb;color:#fff}.btn2{background:#22c55e;color:#052e16}.btn3{background:#f59e0b;color:#2b1900}.btn4{background:#ef4444;color:#2a0b0b}
    .disabled{opacity:.5;pointer-events:none}
    .pill{display:inline-block;padding:4px 10px;border-radius:999px;border:1px solid #223152;background:#0b1220;font-size:12px;color:#93a4c7}
    .split{display:grid;gap:12px;grid-template-columns:1fr 1fr}
    @media(max-width:980px){.split{grid-template-columns:1fr}}
    table{width:100%;border-collapse:separate;border-spacing:0;background:#0b1220;border:1px solid #223152;border-radius:12px;overflow:hidden}
    th{background:#0e1a36;color:#cfe1ff;text-align:left;font-size:12px;padding:10px;border-bottom:1px solid #223152;white-space:nowrap}
    td{padding:10px;border-bottom:1px solid #1d2a49;vertical-align:top}
    tr:last-child td{border-bottom:0}
    a{color:#93c5fd}
    .ok{color:#bbf7d0}
    .err{color:#fecaca}
    .toast{position:fixed;right:16px;bottom:16px;background:#0e1a36;border:1px solid #223152;padding:10px 12px;border-radius:12px;color:#cfe1ff;display:none;max-width:460px;box-shadow:0 10px 30px rgba(0,0,0,.35);z-index:99999}
  </style>
  `;

  class PSearchAdmin extends HTMLElement{
    constructor(){
      super();
      this.attachShadow({mode:'open'});
      this.shadowRoot.innerHTML = `${styles}${template}`;

      // state
      this.apiBase = './api.php';
      this.busy = false;
      this.me = null;
      this.records = [];
      this.q = '';
    }

    connectedCallback(){
      this.apiBase = this.getAttribute('api') || './api.php';
      const title = this.getAttribute('title') || 'PSearch Admin';
      this.$('#title').textContent = title;
      this.$('#initLink').href = this.apiBase + '?action=init';
      this.$('#pingLink').href = this.apiBase + '?action=ping';

      // wire events
      this.$('#btnPing').addEventListener('click', ()=>this.ping());
      this.$('#btnLogin').addEventListener('click', ()=>this.login());
      this.$('#btnLogout').addEventListener('click', ()=>this.logout());
      this.$('#btnRefresh').addEventListener('click', ()=>this.loadRecords());
      this.$('#btnMe').addEventListener('click', ()=>this.loadMe());
      this.$('#search').addEventListener('input', this.debounce(()=>this.loadRecords(), 250));
      this.$('#btnCreateRecord').addEventListener('click', ()=>this.createRecord());
      this.$('#btnCreateUser').addEventListener('click', ()=>this.createUser());

      // boot: restore token
      this.boot();
    }

    $(sel){ return this.shadowRoot.querySelector(sel); }

    tokenKey(){ return `psearch_token::${this.apiBase}`; }
    get token(){ return localStorage.getItem(this.tokenKey()) || ''; }
    set token(v){ if(v) localStorage.setItem(this.tokenKey(), v); else localStorage.removeItem(this.tokenKey()); }

    toast(msg){
      const el=this.$('#toast');
      el.textContent=msg;
      el.style.display='block';
      clearTimeout(el._t);
      el._t=setTimeout(()=>el.style.display='none', 2000);
    }

    setStatus(ok,msg,raw=null){
      const line=this.$('#statusLine');
      const bottom=this.$('#statusBottom');
      const cls = ok ? 'ok' : 'err';
      line.className = cls;
      bottom.className = cls;
      line.textContent = msg;
      bottom.textContent = msg;
      this.$('#debug').textContent = JSON.stringify(raw||{}, null, 2);
    }

    axios(){
      const headers = { 'Content-Type': 'application/json' };
      if(this.token) headers['X-AUTH-TOKEN'] = this.token;
      return axios.create({ headers });
    }

    async call(action, payload={}){
      try{
        const res = await this.axios().post(this.apiBase + '?action=' + encodeURIComponent(action), payload);
        return res.data;
      }catch(e){
        const data = e?.response?.data || null;
        const msg = data?.error || e.message || 'Request failed';
        return { ok:false, error: msg, _raw: data };
      }
    }

    canWrite(){ return this.me && (this.me.role==='admin' || this.me.role==='editor'); }
    canDelete(){ return this.me && this.me.role==='admin'; }
    isAdmin(){ return this.me && this.me.role==='admin'; }

    setAuthed(yes){
      this.$('#loginCard').style.display = yes ? 'none' : '';
      this.$('#appCard').style.display = yes ? '' : 'none';
    }

    debounce(fn, ms){
      let t=null;
      return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms); };
    }

    async boot(){
      if(!this.token) return;
      await this.loadMe();
      if(this.me){
        this.setAuthed(true);
        await this.loadRecords();
      }else{
        this.token='';
        this.setAuthed(false);
      }
    }

    async ping(){
      try{
        const res = await axios.get(this.apiBase + '?action=ping');
        this.setStatus(true, 'Ping OK', res.data);
        this.toast('Ping OK');
      }catch(e){
        this.setStatus(false, 'Ping failed', e?.response?.data || null);
        this.toast('Ping failed');
      }
    }

    // Emit custom events for parent applications to listen to
    emitEvent(name, detail = {}) {
      this.dispatchEvent(new CustomEvent(name, { detail, bubbles: true, composed: true }));
    }

    async login(){
      if(this.busy) return;
      this.busy=true;
      const email=this.$('#loginEmail').value.trim();
      const password=this.$('#loginPass').value;
      const r = await this.call('login', { email, password });
      this.setStatus(!!r.ok, r.ok?'Logged in':'Login failed', r);
      if(r.ok){
        this.token = r.token;
        this.me = r.user;
        this.$('#mePill').textContent = `${this.me.name} — ${this.me.email} (${this.me.role})`;
        this.setAuthed(true);
        this.toast('Logged in ✅');
        this.emitEvent('login-success', { user: this.me });
        await this.loadRecords();
      }else{
        this.toast(r.error || 'Login failed');
        this.emitEvent('login-failed', { error: r.error });
      }
      this.busy=false;
      this.refreshPermissions();
    }

    async loadMe(){
      const r = await this.call('me', {});
      if(r.ok){
        this.me = r.user;
        this.$('#mePill').textContent = `${this.me.name} — ${this.me.email} (${this.me.role})`;
        this.setStatus(true,'Session OK', r);
      }else{
        this.me = null;
        this.setStatus(false, r.error || 'Session invalid', r._raw || r);
      }
      this.refreshPermissions();
    }

    refreshPermissions(){
      const canW=this.canWrite();
      const canD=this.canDelete();
      const isA=this.isAdmin();

      // Record create
      this.$('#newTitle').disabled = !canW;
      this.$('#newDetails').disabled = !canW;
      this.$('#newTag').disabled = !canW;
      this.$('#btnCreateRecord').classList.toggle('disabled', !canW);

      // User create
      this.$('#uEmail').disabled = !isA;
      this.$('#uName').disabled = !isA;
      this.$('#uRole').disabled = !isA;
      this.$('#uPass').disabled = !isA;
      this.$('#btnCreateUser').classList.toggle('disabled', !isA);

      // Existing rows
      this.shadowRoot.querySelectorAll('[data-field]').forEach(inp=>{
        inp.disabled = !canW;
      });
      this.shadowRoot.querySelectorAll('[data-del]').forEach(btn=>{
        btn.classList.toggle('disabled', !canD);
      });
    }

    logout(){
      this.token='';
      this.me=null;
      this.records=[];
      this.setAuthed(false);
      this.$('#rows').innerHTML = `<tr><td colspan="5" class="muted">Logged out</td></tr>`;
      this.toast('Logged out');
      this.emitEvent('logout', {});

      this.refreshPermissions();
    }

    async loadRecords(){
      if(!this.me) return;
      this.q = this.$('#search').value.trim();
      const r = await this.call('records_list', { q: this.q, limit: 100 });
      if(!r.ok){
        this.setStatus(false, r.error || 'Load failed', r._raw || r);
        this.toast(r.error || 'Load failed');
        return;
      }
      this.records = (r.items || []).map(x=>({
        id: x.id,
        title: x.title || '',
        details: x.details || '',
        tag: x.tag || '',
      }));
      this.renderRows();
      this.setStatus(true, `Loaded ${this.records.length} records`, r);
      this.emitEvent('records-loaded', { count: this.records.length });

      this.refreshPermissions();
    }

    renderRows(){
      const canW=this.canWrite();
      const canD=this.canDelete();

      if(!this.records.length){
        this.$('#rows').innerHTML = `<tr><td colspan="5" class="muted">No records yet.</td></tr>`;
        return;
      }

      this.$('#rows').innerHTML = this.records.map(row=>`
        <tr>
          <td>${esc(row.id)}</td>
          <td><input data-field="title" data-id="${esc(row.id)}" value="${esc(row.title)}" style="width:100%" ${canW?'':'disabled'}></td>
          <td><textarea data-field="details" data-id="${esc(row.id)}" style="width:100%" ${canW?'':'disabled'}>${esc(row.details)}</textarea></td>
          <td><input data-field="tag" data-id="${esc(row.id)}" value="${esc(row.tag)}" style="width:100%" ${canW?'':'disabled'}></td>
          <td style="white-space:nowrap">
            <button class="btn" data-save="${esc(row.id)}" ${canW?'':'disabled'}>Save</button>
            <button class="btn4 ${canD?'':'disabled'}" data-del="${esc(row.id)}">Delete</button>
          </td>
        </tr>
      `).join('');

      // Wire save/delete
      this.$('#rows').querySelectorAll('[data-save]').forEach(btn=>{
        btn.addEventListener('click', ()=>this.saveRow(parseInt(btn.getAttribute('data-save'),10)));
      });
      this.$('#rows').querySelectorAll('[data-del]').forEach(btn=>{
        btn.addEventListener('click', ()=>this.deleteRow(parseInt(btn.getAttribute('data-del'),10)));
      });
    }

    rowValues(id){
      const get = (field)=>{
        const el=this.$(`#rows [data-field="${field}"][data-id="${id}"]`);
        return el ? el.value : '';
      };
      const getTa = (field)=>{
        const el=this.$(`#rows textarea[data-field="${field}"][data-id="${id}"]`);
        return el ? el.value : '';
      };
      return {
        title: get('title'),
        details: getTa('details'),
        tag: get('tag')
      };
    }

    async saveRow(id){
      if(!this.canWrite()) return;
      const v=this.rowValues(id);
      const r = await this.call('records_update', { id, ...v });
      if(!r.ok){
        this.setStatus(false, r.error || 'Save failed', r._raw || r);
        this.toast(r.error || 'Save failed');
        return;
      }
      this.setStatus(true, 'Saved ✅', r);
      this.toast('Saved ✅');
      this.emitEvent('record-updated', { id });

    }

    async deleteRow(id){
      if(!this.canDelete()) return;
      if(!confirm('Delete this record?')) return;
      const r = await this.call('records_delete', { id });
      if(!r.ok){
        this.setStatus(false, r.error || 'Delete failed', r._raw || r);
        this.toast(r.error || 'Delete failed');
        return;
      }
      this.toast('Deleted ✅');
      this.emitEvent('record-deleted', { id });

      await this.loadRecords();
    }

    async createRecord(){
      if(!this.canWrite()) return;
      const title=this.$('#newTitle').value.trim();
      const details=this.$('#newDetails').value.trim();
      const tag=this.$('#newTag').value.trim();
      if(!title){ this.toast('Title required'); return; }
      const r = await this.call('records_create', { title, details, tag });
      if(!r.ok){
        this.setStatus(false, r.error || 'Create failed', r._raw || r);
        this.toast(r.error || 'Create failed');
        return;
      }
      this.$('#newTitle').value='';
      this.$('#newDetails').value='';
      this.$('#newTag').value='';
      this.toast('Created ✅');
      this.emitEvent('record-created', { id: r.id });

      await this.loadRecords();
    }

    async createUser(){
      if(!this.isAdmin()) return;
      const email=this.$('#uEmail').value.trim();
      const name=this.$('#uName').value.trim();
      const role=this.$('#uRole').value;
      const password=this.$('#uPass').value;
      if(!email || !name){ this.toast('Email & Name required'); return; }
      const r = await this.call('user_create', { email, name, role, password });
      this.$('#userDebug').textContent = JSON.stringify(r||{}, null, 2);
      if(!r.ok){
        this.setStatus(false, r.error || 'User create failed', r._raw || r);
        this.toast(r.error || 'User create failed');
        return;
      }
      this.setStatus(true, 'User created ✅', r);
      this.toast('User created ✅');
      this.emitEvent('user-created', { id: r.id, email });

      this.$('#uEmail').value='';
      this.$('#uName').value='';
      this.$('#uRole').value='viewer';
    }
  }

  customElements.define('psearch-admin', PSearchAdmin);
})();
