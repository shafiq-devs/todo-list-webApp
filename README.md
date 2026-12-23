# Universal Raw PHP Admin Starter (`raw_php_gloval_dash`)

Clean, modular PHP 8.3 admin starter dashboard (matching the Laravel starter layout & RBAC structure) running on Laragon / Apache + MySQL.

## Folder Structure

```text
raw_php_gloval_dash/
├── config/
│   ├── app.php                 # Path constants, timezone, centralized error logging
│   ├── database.php            # Active MySQLi connection (raw_php_gloval_dash)
│   └── database.example.php    # Sample DB config template
├── core/
│   ├── bootstrap.php           # Single entrypoint + autoloader for admin/classes/
│   ├── Auth.php                # Session security, login, brute-force lock, RBAC helpers
│   ├── Helpers.php             # esc(), is_active(), flash, validation, CSRF, DB helpers
│   └── Router.php              # Maps clean nested slugs to admin/page/ with permission checks
├── admin/
│   ├── .htaccess               # Routes clean admin slugs to admin/page.php?route=...
│   ├── index.php               # Redirects authenticated users to dashboard, else login.php
│   ├── login.php               # 3D Sky-Blue Admin sign-in page
│   ├── process_login.php       # Login POST handler
│   ├── logout.php              # Session destroy + redirect
│   ├── page.php                # Master layout renderer (captures Router output into $content)
│   ├── layout/main.php         # AdminLTE master template
│   ├── components/             # header.php, sidebar.php, footer.php, flash.php
│   ├── page/                   # dashboard/, demo/, users/, roles/, permissions/, settings/, profile/
│   ├── actions/                # POST/CRUD handlers for users/, roles/, permissions/, settings/, profile/
│   └── assets/                 # Bootstrap, AdminLTE, jQuery, Select2, JSColor, CKEditor
├── database.sql                # Clean starter schema & seeded admin/roles/permissions/settings
├── storage/logs/               # php_error.log
├── uploads/logos/              # Uploaded site logo & favicon
└── images/logo/                # Default brand logo & favicon
```

## Local Setup (Laragon)

1. Import `database.sql` into MySQL (creates the `raw_php_gloval_dash` database).
2. Ensure `config/database.php` matches your MySQL credentials (`DATABASE = 'raw_php_gloval_dash'`).
3. Visit `http://localhost/raw_php_gloval_dash/admin/`
   - Default Login: `admin@gmail.com` (or username `admin`)
   - Password: `password`

## Included Starter Modules

- **Dashboard** (`/admin/dashboard`) — KPI overview, quick blueprint links, recent users
- **UI & Form Demo** (`/admin/demo/forms`, `/admin/demo/tables`, `/admin/demo/widgets`) — Static reference blueprints for new modules
- **User & Access** (`/admin/users`, `/admin/roles`, `/admin/permissions`) — Dynamic RBAC with roles, permissions, and direct user permissions
- **Settings & Profile** (`/admin/settings/general`, `/admin/profile`) — Dynamic site branding, logos, contact & social links, profile update
