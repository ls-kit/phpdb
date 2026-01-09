/*!
 * psearch-api.js — minimal Axios client
 */
(function(global){
  function create(opts){
    const apiBase = opts?.apiBase || `${window.location.origin}/dbp/api.php`; // Dynamically set API base
    const tokenKey = `psearch_token::${apiBase}`;

    const getToken = () => localStorage.getItem(tokenKey) || '';
    const setToken = (t) => t ? localStorage.setItem(tokenKey, t) : localStorage.removeItem(tokenKey);

    const ax = () => {
      const headers = { 'Content-Type': 'application/json' };
      const t = getToken();
      if (t) headers['X-AUTH-TOKEN'] = t;
      return axios.create({ headers });
    };

    const post = async (action, payload) => {
      try{
        const res = await ax().post(apiBase+'?action='+encodeURIComponent(action), payload||{});
        return res.data;
      }catch(e){
        const data = e?.response?.data || null;
        return { ok:false, error:(data?.error || e.message || 'Request failed'), _raw:data };
      }
    };

    return {
      apiBase,
      get token() { return getToken(); },
      set token(v) { setToken(v); },
      logout() { setToken(''); },

      login: (email, password) => post('login', { email, password }),
      me:()=>post('me',{}),
      schema:()=>post('schema',{}),

      list:(entity, opts)=>post('crud_list',{entity,...(opts||{})}),
      create:(entity, data)=>post('crud_create',{entity, data:(data||{})}),
      update:(entity, id, data)=>post('crud_update',{entity, id, data:(data||{})}),
      remove:(entity, id)=>post('crud_delete',{entity, id}),
    };
  }

  global.PSearch = { create };
})(window);
