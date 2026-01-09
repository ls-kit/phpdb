# DBP (PSearch) — Plug & Play CRUD (Short Guide)

## 1) Setup
1. Copy the `dbp/` folder into your project:
   ```
   C:\laragon\www\YOUR_PROJECT\dbp\
   ```

2. Edit database credentials in `dbp/api.php`:
   ```php
   "DB_NAME" => "your_database_name",
   "DB_USER" => "your_database_user",
   "DB_PASS" => "your_database_password",
   ```

3. Initialize the database (creates tables and admin user):
   ```
   http://localhost/YOUR_PROJECT/dbp/api.php?action=init
   ```

   Default admin credentials:
   ```
   Email: admin@local
   Password: admin123
   ```

---

## 2) Add to Any HTML File
Include these scripts in your HTML file:
```html
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="./dbp/psearch-api.js"></script>
<script src="./dbp/psearch-config.js"></script>
```

---

## 3) Centralized Configuration
The `psearch-config.js` file centralizes API initialization, token management, and utility functions. Use it to simplify your integration.

### Example Usage:
```javascript
// Initialize the API
const api = PSearchConfig.api;

// Login
const response = await PSearchConfig.login('admin@local', 'admin123');
if (response.ok) {
  console.log('Login successful:', response.user);
} else {
  console.error('Login failed:', response.error);
}

// Perform CRUD operations
const voters = await api.list('voters', { limit: 10 });
console.log('Voters:', voters.items);
```

---

## 4) Admin Panel (1 Line)
Add this to your HTML file to include the admin panel:
```html
<psearch-admin api="./dbp/api.php"></psearch-admin>
```

---

## 5) Add or Modify Tables
1. Open `dbp/api.php` and edit the `$CFG["ENTITIES"]` array:
   ```php
   "voters" => [
     "table" => "voters",
     "fields" => [
       "ward" => ["type" => "string", "label" => "Ward", "required" => true],
       "mobile" => ["type" => "string", "label" => "Mobile"],
     ]
   ],
   ```

2. Reinitialize the database:
   ```
   http://localhost/YOUR_PROJECT/dbp/api.php?action=init
   ```

---

## 6) Use Plain HTML Forms (No JavaScript)
```html
<form method="POST" action="./dbp/api.php?action=crud_create">
  <input type="hidden" name="entity" value="voters">
  <input name="data[ward]" placeholder="Ward" required>
  <input name="data[mobile]" placeholder="Mobile">
  <button type="submit">Save</button>
</form>
```

---

## Roles and Permissions
- **Admin**: Full CRUD, create users, delete records.
- **Editor**: Create and update records.
- **Viewer**: Read-only access.
