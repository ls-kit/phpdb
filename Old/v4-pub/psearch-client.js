/*!
 * PSearchClient v1 (Axios-based)
 * Drop-in client for api.php
 *
 * Usage:
 *   const api = PSearchClient.create({ apiBase: './api.php' });
 *   await api.login('admin@local','admin123');
 *   const items = await api.records.list({ q:'', limit:100 });
 *
 * What you usually customize:
 *   - apiBase (url)
 *   - tokenKey (localStorage key)
 */
(function (global) {
  function create(opts) {
    opts = opts || {};
    var apiBase = opts.apiBase || './api.php';
    var tokenKey = opts.tokenKey || 'psearch_token';
    var axiosLib = opts.axios || (global.axios || null);
    if (!axiosLib) throw new Error('Axios not found. Add axios CDN first.');

    function getToken() { try { return localStorage.getItem(tokenKey) || ''; } catch (e) { return ''; } }
    function setToken(t) { try { t ? localStorage.setItem(tokenKey, t) : localStorage.removeItem(tokenKey); } catch (e) {} }

    function client() {
      var headers = { 'Content-Type': 'application/json' };
      var t = getToken();
      if (t) headers['X-AUTH-TOKEN'] = t;
      return axiosLib.create({ headers: headers });
    }

    async function call(action, payload) {
      payload = payload || {};
      try {
        var res = await client().post(apiBase + '?action=' + encodeURIComponent(action), payload);
        return res.data;
      } catch (e) {
        var data = (e && e.response && e.response.data) ? e.response.data : null;
        return { ok: false, error: (data && data.error) ? data.error : (e.message || 'Request failed'), _raw: data };
      }
    }

    // --- Public API ---
    return {
      // Auth
      tokenKey: tokenKey,
      get token() { return getToken(); },
      set token(t) { setToken(t); },

      async login(email, password) {
        var r = await call('login', { email: email, password: password });
        if (r && r.ok && r.token) setToken(r.token);
        return r;
      },
      async me() { return await call('me', {}); },
      logout() { setToken(''); },

      // Users
      users: {
        async create(u) { return await call('user_create', u); } // admin only
      },

      // Records
      records: {
        async list(params) { return await call('records_list', params || {}); },
        async create(rec) { return await call('records_create', rec || {}); }, // admin/editor
        async update(rec) { return await call('records_update', rec || {}); }, // admin/editor
        async del(id) { return await call('records_delete', { id: id }); }    // admin only
      },

      // Low-level
      call: call
    };
  }

  global.PSearchClient = { create: create };
})(window);
