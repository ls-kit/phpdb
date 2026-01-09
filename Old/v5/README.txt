PSearch Admin Web Component (Drop-in)
=====================================

Goal: Use the SAME backend (api.php) with ANY HTML/JS project with almost ZERO code.

Files:
- api.php  (backend API)
- psearch-admin-component.js (one reusable UI component)
- demo.html (example usage)

How to run (Laragon):
1) Put folder in:
   C:\laragon\www\phpsearch_component\

2) DB config is inside api.php:
   DB_NAME: psearch, user: root, pass: blank

3) Create tables:
   http://localhost/phpsearch_component/api.php?action=init

4) Open:
   http://localhost/phpsearch_component/demo.html

Use inside ANY project:
- Copy api.php to your project (or keep one central api.php)
- Copy psearch-admin-component.js
- Add axios CDN
- Add <psearch-admin api="./api.php"></psearch-admin>

Why this is developer friendly:
- No manual page JS needed.
- Token persists automatically in localStorage per api url.
- Role-based UI is handled by component automatically.
