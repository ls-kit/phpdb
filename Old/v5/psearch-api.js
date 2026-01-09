/*!
 * PSearch API Utility
 * Provides reusable methods for interacting with the backend.
 */

const PSearchAPI = (() => {
  const apiBase = './api.php';

  // Helper to make API calls
  async function call(action, payload = {}, method = 'POST') {
    const headers = { 'Content-Type': 'application/json' };
    const token = localStorage.getItem(`psearch_token::${apiBase}`);
    if (token) headers['X-AUTH-TOKEN'] = token;

    try {
      const res = await fetch(`${apiBase}?action=${encodeURIComponent(action)}`, {
        method,
        headers,
        body: method === 'POST' ? JSON.stringify(payload) : null,
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Request failed');
      return data;
    } catch (error) {
      console.error(`API call failed: ${action}`, error);
      return { ok: false, error: error.message };
    }
  }

  // Public API methods
  return {
    login: (email, password) => call('login', { email, password }),
    getSession: () => call('me', {}, 'GET'),
    createUser: (email, name, role, password) =>
      call('user_create', { email, name, role, password }),
    createRecord: (title, details, tag) =>
      call('records_create', { title, details, tag }),
    updateRecord: (id, fields) => call('records_update', { id, ...fields }),
    deleteRecord: (id) => call('records_delete', { id }),
    searchRecords: (query, limit = 50) =>
      call('records_list', { q: query, limit }),
    ping: () => call('ping', {}, 'GET'),
  };
})();
