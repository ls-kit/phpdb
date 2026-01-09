/*! 
 * psearch-api.js (tiny plug-and-play client)
 * =========================================
 * Requires: axios (global)
 *
 * Usage (any JS/HTML project):
 *   <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
 *   <script src="./psearch-api.js"></script>
 *   <script>
 *     const api = PSearch.create({ apiBase: './api.php' });
 *     await api.login('admin@local','admin123'); // once
 *     const list = await api.records.list({ q:'', limit:50 });
 *   </script>
 *
 * Token persistence:
 *   Stored in localStorage key: psearch_token::<apiBase>
 */
(function(){
  if (typeof axios === 'undefined') {
    console.error('PSearch requires axios. Add: <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>');
    return;
  }

  function key(apiBase){ return `psearch_token::${apiBase}`; }

  function create(opts={}){
    const apiBase = opts.apiBase || './api.php';

    function getToken(){ return localStorage.getItem(key(apiBase)) || ''; }
    function setToken(t){ if(t) localStorage.setItem(key(apiBase), t); else localStorage.removeItem(key(apiBase)); }

    function client(){
      const headers = { 'Content-Type': 'application/json' };
      const t = getToken();
      if(t) headers['X-AUTH-TOKEN'] = t;
      return axios.create({ headers });
    }

    async function call(action, payload={}){
      try{
        const res = await client().post(`${apiBase}?action=${encodeURIComponent(action)}`, payload);
        return res.data;
      }catch(e){
        const data = e?.response?.data || null;
        const msg = data?.error || e.message || 'Request failed';
        return { ok:false, error: msg, _raw: data };
      }
    }

    const api = {
      apiBase,

      // token helpers (optional)
      token: { get:getToken, set:setToken, clear:()=>setToken('') },

      // auth
      login: async (email, password) => {
        const r = await call('login', { email, password });
        if(r?.ok && r?.token) setToken(r.token);
        return r;
      },
      me: async () => call('me', {}),
      logout: async () => { setToken(''); return { ok:true }; },
      ping: async () => {
        try{
          const res = await axios.get(`${apiBase}?action=ping`);
          return res.data;
        }catch(e){
          return { ok:false, error: e?.response?.data?.error || e.message || 'Ping failed' };
        }
      },

      // records CRUD
      records: {
        list:   async ({ q='', limit=50 }={}) => call('records_list', { q, limit }),
        create: async ({ title, details='', tag='' }={}) => call('records_create', { title, details, tag }),
        update: async ({ id, title, details, tag }={}) => call('records_update', { id, title, details, tag }),
        delete: async ({ id }={}) => call('records_delete', { id }),
      },

      // users (admin)
      users: {
        create: async ({ email, name, role='viewer', password='changeme123' }={}) =>
          call('user_create', { email, name, role, password }),
      },

      // convenience: ensure logged-in by trying me()
      ensureLogin: async () => {
        const r = await api.me();
        return r?.ok ? r : { ok:false, error:'Not logged in' };
      }
    };

    return api;
  }

  // global
  window.PSearch = { create };
})();
