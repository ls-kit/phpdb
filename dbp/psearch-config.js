/*!
 * psearch-config.js — Centralized Configuration and Utilities
 */
const PSearchConfig = (() => {
  const apiBase = `${window.location.origin}/dbp/api.php`; // Dynamically set API base
  const tokenKey = `psearch_token`;

  // Token management
  const getToken = () => localStorage.getItem(tokenKey) || '';
  const setToken = (token) => token ? localStorage.setItem(tokenKey, token) : localStorage.removeItem(tokenKey);

  // API client
  const api = PSearch.create({ apiBase });

  // Attach token to API client
  if (getToken()) {
    api.token = getToken();
  }

  // Utility functions
  const login = async (email, password) => {
    const response = await api.login(email, password);
    if (response.ok) {
      setToken(response.token);
      api.token = response.token;
    }
    return response;
  };

  const logout = () => {
    api.logout();
    setToken('');
  };

  const isLoggedIn = () => !!getToken();

  return {
    apiBase,
    api,
    login,
    logout,
    isLoggedIn,
    getToken,
    setToken,
  };
})();
