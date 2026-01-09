SIMPLE STARTER — HOW TO USE (Laragon)
====================================

1) Extract files to:
   C:\laragon\www\phpsearch_simple\

   // This is the directory where the project files should be placed.

2) Ensure MySQL has database:
   psearch
   (or change DB_NAME in api.php)

   // The database `psearch` must exist in MySQL. If you want to use a different database name, update the `DB_NAME` in `api.php`.

3) First time (creates tables + default admin):
   http://localhost/phpsearch_simple/api.php?action=init

   // Access this URL to initialize the database tables and create the default admin user.

4) Open UI:
   http://localhost/phpsearch_simple/index.php

   // Open the main user interface for the application.

5) Test API:
   http://localhost/phpsearch_simple/test_api.html

   // Open this page to test the API endpoints.

Default Admin
-------------
Email: admin@local
Pass : admin123

   // Default admin credentials for logging in.

Roles (what each level sees)
----------------------------
admin:
  - Create users
  - Create/Edit/Delete records

editor:
  - Create/Edit records
  - Cannot delete
  - Cannot create users

viewer:
  - Read-only view
  - Cannot create/edit/delete
  - Cannot create users

   // Explanation of the roles and their permissions.

How to Use
----------
1) Initialize the database:
   - Visit `api.php?action=init` to create the necessary tables and the default admin user.

2) Login:
   - Use the default admin credentials (`admin@local` / `admin123`) to log in.

3) Manage Users:
   - Admins can create new users with different roles (admin, editor, viewer).

4) Manage Records:
   - Admins and editors can create, edit, and view records.
   - Viewers can only view records.

5) Test API:
   - Use `test_api.html` to test the API endpoints directly.
   - Login is required to access most endpoints.
   - The token is stored in `localStorage` to persist login across page reloads.

Customize
---------
api.php:
  - $CFG DB settings
  - records table columns: title, details, tag
  - If you want another table: copy records_* endpoints and change SQL

   // Instructions for customizing the database settings and adding new tables or endpoints.
