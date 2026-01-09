<?php ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Simple PHP MySQL User + CRUD</title>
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
  </style>
</head>
<body>
<div class="wrap">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px">
    <div>
      <h1>Simple PHP MySQL — Users + Records</h1>
      <div class="muted">Default admin: <span class="pill">admin@local</span> / <span class="pill">admin123</span></div>
    </div>
    <div class="muted">Init (first time): <a href="./api.php?action=init" target="_blank">api.php?action=init</a></div>
  </div>

  <!-- Login Card -->
  <div class="card" id="loginCard">
    <div class="bar">
      <div class="left"><b>Login</b> <span class="muted">Token saved in browser</span></div>
      <div class="right"><button class="btn3" id="btnPing">Ping</button></div>
    </div>
    <div style="padding:12px" class="split">
      <div>
        <!-- Login form -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div><div class="muted">Email</div><input id="email" value="admin@local"></div>
          <div><div class="muted">Password</div><input id="password" type="password" value="admin123"></div>
        </div>
        <div style="height:10px"></div>
        <button class="btn2" id="btnLogin" style="width:100%">Login</button>
        <pre id="loginOut" style="white-space:pre-wrap;background:#0b1220;border:1px solid var(--b);padding:10px;border-radius:12px;color:#cfe1ff;max-height:180px;overflow:auto;margin-top:10px">{}</pre>
      </div>
      <div>
        <!-- Role descriptions -->
        <div class="muted"><b>What each role sees</b></div>
        <ul class="muted">
          <li><b>admin</b>: create users, add/edit/delete records</li>
          <li><b>editor</b>: add/edit records, <b>cannot delete</b>, cannot create users</li>
          <li><b>viewer</b>: only view records (read-only)</li>
        </ul>
        <div class="muted">If no data shows: click <span class="pill">init</span> once.</div>
      </div>
    </div>
  </div>

  <!-- App Card (hidden until login) -->
  <div class="card" id="appCard" style="display:none">
    <div class="bar">
      <div class="left">
        <span class="pill" id="who">Not logged</span>
        <input id="q" placeholder="Search records..." style="min-width:220px">
        <button class="btn" id="btnRefresh">Refresh</button>
      </div>
      <div class="right">
        <button class="btn3" id="btnMe">Me</button>
        <button class="btn4" id="btnLogout">Logout</button>
      </div>
    </div>

    <!-- Records and User Management -->
    <div style="padding:12px" class="split">
      <div>
        <!-- Records Table -->
        <div class="muted" style="margin-bottom:8px"><b>Records (example table)</b></div>
        <table class="grid">
          <thead>
            <tr><th>ID</th><th>Title</th><th>Details</th><th>Tag</th><th>Actions</th></tr>
          </thead>
          <tbody id="rows"></tbody>
        </table>
      </div>

      <div>
        <!-- Create Record Form -->
        <div class="card" style="border-radius:12px;margin-bottom:12px">
          <div class="bar"><div class="left"><b>Create Record</b></div></div>
          <div style="padding:12px">
            <div class="muted">Title</div><input id="r_title" style="width:100%" placeholder="e.g. Ward-12 - note">
            <div style="height:8px"></div>
            <div class="muted">Details</div><textarea id="r_details" style="width:100%" placeholder="Any details..."></textarea>
            <div style="height:8px"></div>
            <div class="muted">Tag</div><input id="r_tag" style="width:100%" placeholder="e.g. urgent">
            <div style="height:10px"></div>
            <button class="btn2" id="btnCreateRec" style="width:100%">Create</button>
          </div>
        </div>

        <!-- Create User Form -->
        <div class="card" style="border-radius:12px">
          <div class="bar"><div class="left"><b>Create User (Admin only)</b></div></div>
          <div style="padding:12px">
            <div class="muted">Email</div><input id="u_email" style="width:100%" placeholder="new@local">
            <div style="height:8px"></div>
            <div class="muted">Name</div><input id="u_name" style="width:100%" placeholder="New User">
            <div style="height:8px"></div>
            <div class="muted">Role</div>
            <select id="u_role" style="width:100%">
              <option value="viewer">viewer</option>
              <option value="editor">editor</option>
              <option value="admin">admin</option>
            </select>
            <div style="height:8px"></div>
            <div class="muted">Password</div><input id="u_pass" style="width:100%" value="changeme123">
            <div style="height:10px"></div>
            <button class="btn" id="btnCreateUser" style="width:100%">Create User</button>
            <pre id="userOut" style="white-space:pre-wrap;background:#0b1220;border:1px solid var(--b);padding:10px;border-radius:12px;color:#cfe1ff;max-height:140px;overflow:auto;margin-top:10px">{}</pre>
          </div>
        </div>
      </div>
    </div>

    <div class="bar" style="border-top:1px solid var(--b);border-bottom:0">
      <div class="muted">Editor can't delete. Viewer can't create/update/delete. Buttons disable automatically.</div>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const toast = document.getElementById("toast");
function t(msg){ toast.textContent=msg; toast.style.display="block"; clearTimeout(t._); t._=setTimeout(()=>toast.style.display="none",2000); }

const API = "./api.php";
const storageKey="simple_token";

function getToken(){ return localStorage.getItem(storageKey)||""; }
function setToken(v){ localStorage.setItem(storageKey,v); }
function clearToken(){ localStorage.removeItem(storageKey); }

async function post(action, body){
  const headers={"Content-Type":"application/json"};
  const tok=getToken(); if(tok) headers["X-AUTH-TOKEN"]=tok;
  const r=await fetch(`${API}?action=${encodeURIComponent(action)}`, {method:"POST", headers, body: JSON.stringify(body||{})});
  return r.json();
}

let me=null;

document.getElementById("btnPing").onclick=async()=>{
  const r=await fetch(`${API}?action=ping`).then(x=>x.json());
  document.getElementById("loginOut").textContent=JSON.stringify(r,null,2);
  t(r.ok?"API OK":"Ping error");
};

document.getElementById("btnLogin").onclick=async()=>{
  const email=document.getElementById("email").value.trim();
  const password=document.getElementById("password").value;
  const r=await post("login",{email,password});
  document.getElementById("loginOut").textContent=JSON.stringify(r,null,2);
  if(!r.ok){ t("Login failed"); return; }
  setToken(r.token);
  await loadMe();
  showApp();
};

document.getElementById("btnLogout").onclick=()=>{
  clearToken(); location.reload();
};

document.getElementById("btnMe").onclick=async()=>{
  await loadMe(); t(me?`${me.email} (${me.role})`:"No session");
};

document.getElementById("btnRefresh").onclick=()=>loadRecords();
document.getElementById("q").oninput=()=>loadRecords();

document.getElementById("btnCreateRec").onclick=async()=>{
  if(!me) return;
  const title=document.getElementById("r_title").value.trim();
  const details=document.getElementById("r_details").value.trim();
  const tag=document.getElementById("r_tag").value.trim();
  const r=await post("records_create",{title,details,tag});
  if(!r.ok){ t(r.error||"Create failed"); return; }
  t("Created ✅");
  document.getElementById("r_title").value="";
  document.getElementById("r_details").value="";
  document.getElementById("r_tag").value="";
  loadRecords();
};

document.getElementById("btnCreateUser").onclick=async()=>{
  const email=document.getElementById("u_email").value.trim();
  const name=document.getElementById("u_name").value.trim();
  const role=document.getElementById("u_role").value;
  const password=document.getElementById("u_pass").value;
  const r=await post("user_create",{email,name,role,password});
  document.getElementById("userOut").textContent=JSON.stringify(r,null,2);
  if(!r.ok){ t(r.error||"User create failed"); return; }
  t("User created ✅");
};

async function loadMe(){
  const r=await post("me",{});
  me=r.ok?r.user:null;
  if(me){
    document.getElementById("who").textContent = `${me.name} — ${me.email} (${me.role})`;
  }
}

function showApp(){
  document.getElementById("loginCard").style.display="none";
  document.getElementById("appCard").style.display="";
  applyRoleUI();
  loadRecords();
}

function applyRoleUI(){
  const isAdmin = me && me.role==="admin";
  const canWrite = me && (me.role==="admin" || me.role==="editor");
  const canDelete = me && me.role==="admin";

  document.getElementById("btnCreateRec").disabled = !canWrite;
  document.getElementById("btnCreateRec").style.opacity = canWrite?1:.5;

  document.getElementById("btnCreateUser").disabled = !isAdmin;
  document.getElementById("btnCreateUser").style.opacity = isAdmin?1:.5;

  ["r_title","r_details","r_tag"].forEach(id=>{
    document.getElementById(id).disabled = !canWrite;
    document.getElementById(id).style.opacity = canWrite?1:.6;
  });
}

function esc(s){ return (s??"").toString().replace(/[&<>"]/g, c=>({ "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;" }[c])); }

async function loadRecords(){
  if(!me) return;
  const q=document.getElementById("q").value.trim();
  const r=await post("records_list",{q,limit:100});
  if(!r.ok){ t(r.error||"Load failed"); return; }
  const canWrite = me.role==="admin" || me.role==="editor";
  const canDelete = me.role==="admin";
  const tb=document.getElementById("rows");
  tb.innerHTML="";
  (r.items||[]).forEach(row=>{
    const tr=document.createElement("tr");
    tr.innerHTML = `
      <td>${esc(row.id)}</td>
      <td><input data-id="${row.id}" data-k="title" value="${esc(row.title)}" style="width:100%" ${canWrite?"":"disabled"}></td>
      <td><textarea data-id="${row.id}" data-k="details" style="width:100%" ${canWrite?"":"disabled"}>${esc(row.details||"")}</textarea></td>
      <td><input data-id="${row.id}" data-k="tag" value="${esc(row.tag||"")}" style="width:100%" ${canWrite?"":"disabled"}></td>
      <td>
        <button class="btn" data-save="${row.id}" ${canWrite?"":"disabled"} style="opacity:${canWrite?1:.5}">Save</button>
        <button class="btn4" data-del="${row.id}" ${canDelete?"":"disabled"} style="opacity:${canDelete?1:.5}">Delete</button>
      </td>
    `;
    tb.appendChild(tr);
  });

  tb.querySelectorAll("button[data-save]").forEach(b=>{
    b.onclick=async()=>{
      const id=Number(b.dataset.save);
      const f=(k)=>tb.querySelector(`[data-id="${id}"][data-k="${k}"]`).value;
      const r=await post("records_update",{id, title:f("title"), details:f("details"), tag:f("tag")});
      t(r.ok?"Saved ✅":(r.error||"Save failed"));
      loadRecords();
    };
  });
  tb.querySelectorAll("button[data-del]").forEach(b=>{
    b.onclick=async()=>{
      const id=Number(b.dataset.del);
      const r=await post("records_delete",{id});
      t(r.ok?"Deleted ✅":(r.error||"Delete failed"));
      loadRecords();
    };
  });
}

(async()=>{
  if(getToken()){
    await loadMe();
    if(me) showApp();
  }
})();
</script>
</body>
</html>
