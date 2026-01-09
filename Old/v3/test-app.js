function testApp(apiBase = './api.php') {
  return {
    apiBase,
    tokenKey: 'simple_token',
    authed: false,
    busy: false,
    login: { email: 'admin@local', password: 'admin123' },
    newRecord: { title: '', details: '', tag: '' },
    newUser: { email: '', name: '', role: 'viewer', password: 'changeme123' },
    records: [],
    q: '',
    lastMessage: '',
    me: null,

    get token() { return localStorage.getItem(this.tokenKey) || ''; },
    set token(value) { value ? localStorage.setItem(this.tokenKey, value) : localStorage.removeItem(this.tokenKey); },

    get isAdmin() { return this.me && this.me.role === 'admin'; },

    axios() {
      const headers = { 'Content-Type': 'application/json' };
      if (this.token) headers['X-AUTH-TOKEN'] = this.token;
      return axios.create({ headers });
    },

    async call(action, payload = {}) {
      try {
        const res = await this.axios().post(`${this.apiBase}?action=${action}`, payload);
        return res.data;
      } catch (e) {
        return { ok: false, error: e.response?.data?.error || e.message };
      }
    },

    async doLogin() {
      this.busy = true;
      const res = await this.call('login', this.login);
      if (res.ok) {
        this.token = res.token;
        this.me = res.user;
        this.authed = true;
        this.lastMessage = 'Login successful!';
      } else {
        this.lastMessage = res.error || 'Login failed';
      }
      this.busy = false;
    },

    async loadRecords() {
      this.busy = true;
      const res = await this.call('records_list', { q: this.q });
      if (res.ok) {
        this.records = res.items;
        this.lastMessage = `Loaded ${res.items.length} records.`;
      } else {
        this.lastMessage = res.error || 'Failed to load records.';
      }
      this.busy = false;
    },

    async createRecord() {
      this.busy = true;
      const res = await this.call('records_create', this.newRecord);
      if (res.ok) {
        this.lastMessage = 'Record created successfully!';
        this.newRecord = { title: '', details: '', tag: '' };
        this.loadRecords();
      } else {
        this.lastMessage = res.error || 'Failed to create record.';
      }
      this.busy = false;
    },

    async createUser() {
      this.busy = true;
      const res = await this.call('user_create', this.newUser);
      if (res.ok) {
        this.lastMessage = 'User created successfully!';
        this.newUser = { email: '', name: '', role: 'viewer', password: 'changeme123' };
      } else {
        this.lastMessage = res.error || 'Failed to create user.';
      }
      this.busy = false;
    }
  };
}
