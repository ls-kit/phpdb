/*!
 * PSearchClient v1 (Axios-based)
 * Drop-in client for api.php
 */

(function (global) {
  function create(opts) {
    opts = opts || {};
    var apiBase = opts.apiBase || './api.php'; // Base URL for the API
    var tokenKey = opts.tokenKey || 'psearch_token'; // Key for storing the token in localStorage
    var axiosLib = opts.axios || (global.axios || null); // Use Axios for HTTP requests
    if (!axiosLib) throw new Error('Axios not found. Add axios CDN first.');

    // --- Token Management ---
    function getToken() { 
      try { return localStorage.getItem(tokenKey) || ''; } 
      catch (e) { return ''; } 
    }
    function setToken(t) { 
      try { t ? localStorage.setItem(tokenKey, t) : localStorage.removeItem(tokenKey); } 
      catch (e) {} 
    }

    // --- Axios Client with Token ---
    function client() {
      var headers = { 'Content-Type': 'application/json' };
      var t = getToken();
      if (t) headers['X-AUTH-TOKEN'] = t; // Add token to headers if available
      return axiosLib.create({ headers: headers });
    }

    // --- API Call Wrapper ---
    async function call(action, payload) {
      payload = payload || {};
      try {
        var res = await client().post(apiBase + '?action=' + encodeURIComponent(action), payload);
        return res.data; // Return the API response
      } catch (e) {
        var data = (e && e.response && e.response.data) ? e.response.data : null;
        return { ok: false, error: (data && data.error) ? data.error : (e.message || 'Request failed'), _raw: data };
      }
    }

    // --- Public API ---
    return {
      // --- Authentication ---
      tokenKey: tokenKey,
      get token() { return getToken(); }, // Get the current token
      set token(t) { setToken(t); }, // Set a new token

      async login(email, password) {
        var r = await call('login', { email: email, password: password });
        if (r && r.ok && r.token) setToken(r.token); // Save token on successful login
        return r;
      },
      async me() { return await call('me', {}); }, // Get current user info
      logout() { setToken(''); }, // Clear the token on logout

      // --- User Management ---
      users: {
        async create(u) { return await call('user_create', u); } // Create a new user (admin only)
      },

      // --- Record Management ---
      records: {
        async list(params) { return await call('records_list', params || {}); }, // List records
        async create(rec) { return await call('records_create', rec || {}); }, // Create a new record
        async update(rec) { return await call('records_update', rec || {}); }, // Update an existing record
        async del(id) { return await call('records_delete', { id: id }); } // Delete a record
      },

      // --- Low-level API Call ---
      call: call // Direct API call for custom actions
    };
  }

  global.PSearchClient = { create: create }; // Expose the client globally
})(window);
