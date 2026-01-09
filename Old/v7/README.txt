PSearch mini-framework (drop-in)
================================

FILES (minimum):
1) api.php            -> backend API (PHP + MySQL)
2) psearch-client.js  -> frontend client (Axios wrapper, token persistence)

EXAMPLES:
- example_plain.html   (works with any JS project)
- example_alpine.html  (Alpine UI)

SETUP (Laragon):
- put these files in: C:\laragon\www\phpsearch_framework\
- create database: psearch (phpMyAdmin)
- open once to create tables + default admin:
  http://localhost/phpsearch_framework/api.php?action=init

DEFAULT ADMIN:
admin@local / admin123

INTEGRATE INTO ANY PROJECT:
- Keep api.php somewhere on your server
- In your frontend HTML/SPA:
  <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
  <script src="/path/to/psearch-client.js"></script>
  const api = PSearchClient.create({ apiBase: '/path/to/api.php' });

WHY YOU STILL NEED A LITTLE JS:
- UI needs to call the API + store token + refresh state.
- The framework moves all complicated logic into psearch-client.js,
  so your project code stays tiny (just 3-10 lines per page).

FIX for "login gone after reload":
- Your old test.html didn't call a boot/init function on load.
- In Alpine, add x-init="boot()" (see example_alpine.html).
