PSearch Plug & Play (Minimal)
==========================

Goal:
- Use ONE backend (api.php) for database CRUD
- Use ONE reusable admin UI component: <psearch-admin>
- Use ONE tiny client for any project page: PSearch.create(...)

Files:
- api.php                     (backend)
- psearch-api.js               (tiny JS client, axios-based)
- psearch-admin-component.js   (drop-in admin panel web component)
- demo.html                    (shows: Admin + external form + search + update + delete)
- README.txt

Setup (Laragon):
1) Put files in:
   C:\laragon\www\phpsearch_pp\

2) Create database:
   psearch (phpMyAdmin)

3) Initialize tables + default admin:
   http://localhost/phpsearch_pp/api.php?action=init

4) Open demo:
   http://localhost/phpsearch_pp/demo.html

Default admin:
- email: admin@local
- pass : admin123

How to use in ANY project page:
1) Add axios:
   <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

2) Add client:
   <script src="/path/to/psearch-api.js"></script>

3) Call:
   const api = PSearch.create({ apiBase: '/path/to/api.php' });
   await api.records.create({ title:'Hello', details:'...', tag:'myapp' });

Auth:
- Token is saved automatically in localStorage under: psearch_token::<apiBase>
- Your external forms can save after you login once (via admin panel or api.login()).

Admin events (optional):
- login-success, login-failed, logout
- records-loaded
- record-created, record-updated, record-deleted
- user-created
