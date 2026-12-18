# BioCraft — Online Bio-data Creation, Customization and Management System

Web Development Lab (24CSL54) case study. Users register, create a bio-data (with photo), customize its look with a **live preview**, save it in MySQL and **download it as a PDF**.

## 1. Technologies
HTML5 · CSS3 · JavaScript · jQuery 3.7 (bundled locally) · **PHP** (PDO + prepared statements) · **MySQL** · Dompdf 2.0.7 (bundled in `lib/dompdf`) · XAMPP

## 2. Features
**Mandatory:** registration / login / logout with PHP sessions and `password_hash()` · full bio-data form (personal details, objective, education, skills, projects, achievements, hobbies, photo) · client-side (jQuery) **and** server-side (PHP) validation · INSERT / SELECT / UPDATE / DELETE in MySQL · customization (font, size, font colour, background colour, heading style, alignment, 5 templates) · live preview · save / edit / retrieve · PDF download that keeps photo and styling · each user can only access their own data.

**Extras:** completeness indicator · 5 templates · CGPA ⇄ percentage calculator (+ SGPA→CGPA) · last login time · total registered users · dynamic add/remove of education & projects · photo preview before upload · dashboard with statistics · print-friendly view · change password · toast notifications · confirmation dialog before delete · duplicate a bio-data · auto-save before PDF download.

**Security:** prepared statements · `password_hash` / `password_verify` · CSRF tokens on every POST (incl. AJAX) · output escaping (`e()`) · ownership check on every view / edit / delete / PDF / photo request · upload validation (real image check, JPG/PNG only, 2 MB, random file names, re-encoded with GD) · photos served only through `actions/photo.php` · `uploads/.htaccess` blocks direct access · login throttling after 5 failures · session ID regenerated on login.

## 3. Folder structure
```
Web_Proj/
├── index.php              landing page entry (http://localhost/Web_Proj/)
├── database.sql           database + tables + demo account
├── Static/
│   ├── style.css          all styling
│   └── js/                jquery.min.js, app.js, biodata-form.js, customize.js, tools.js
├── Templates/             index, login, register, dashboard, biodata, customize, preview, profile, tools (.php)
├── includes/              config.php, db.php, auth.php, functions.php, render.php, header.php, footer.php
├── actions/               logout, delete_biodata, duplicate_biodata, pdf, photo, preview_render, save_customization
├── lib/dompdf/            PDF library (already included)
├── uploads/               uploaded photographs (must be writable)
└── README.md
```

## 4. Setup with XAMPP
1. Install XAMPP (PHP 7.4 or newer; PHP 8.x recommended). Make sure the **gd**, **mbstring** and **dom** PHP extensions are enabled (they are by default).
2. Copy the whole **`Web_Proj`** folder into `C:\xampp\htdocs\` (Linux/macOS: `/opt/lampp/htdocs/`).
3. Open the **XAMPP Control Panel** and **Start Apache** and **Start MySQL**.
4. Open **http://localhost/phpmyadmin** → **Import** tab → choose `Web_Proj/database.sql` → **Go**. This creates the database `biodata_db`, five tables and a demo user.
5. Open **http://localhost/Web_Proj/** in your browser.

Database settings are in `includes/db.php` (host `localhost`, user `root`, empty password, database `biodata_db`). Change them there if your MySQL differs.

**Demo login:** `demo@biocraft.test` / `Demo@1234` (or register a new account).

## 5. Installing Dompdf (only if `lib/dompdf` is missing)
Option A — download the release zip from https://github.com/dompdf/dompdf/releases (file `dompdf-2.0.7.zip`) and extract it so that `Web_Proj/lib/dompdf/autoload.inc.php` exists.
Option B — with Composer: `composer require dompdf/dompdf`, then change the `require_once` line in `actions/pdf.php` to `vendor/autoload.php`.

## 6. How to use
Register → Log in → **Create bio-data** → fill the form → **Save & continue** → choose a template and style it in the **Customize** page (changes appear instantly; **Save settings**) → **Download PDF**, **Print** or manage everything from the **Dashboard**.

## 7. Common errors and solutions
| Problem | Solution |
|---|---|
| "Database connection failed" | Start MySQL in XAMPP and import `database.sql`; check `includes/db.php`. |
| Page not found / blank CSS | The folder must be named `Web_Proj` inside `htdocs`; open `http://localhost/Web_Proj/`. |
| Photo upload fails | Check `uploads/` is writable (Linux: `chmod 775 uploads`); keep files under 2 MB (JPG/PNG). If it still fails raise `upload_max_filesize` in `php.ini`. |
| "Dompdf library not found" | See section 5. |
| PDF is blank or missing the photo | Enable the `gd` extension (`extension=gd` in `php.ini`) and restart Apache. |
| Port 80 busy / Apache will not start | Stop Skype/IIS or change Apache's port, then use `http://localhost:PORT/Web_Proj/`. |
| Demo login does not work | You imported an older SQL file; re-import `database.sql` (the demo user is only added if missing). |

## 8. Database tables
`users` · `biodata` (one user → many) · `education` · `projects` · `customization` (one per bio-data). Child tables use foreign keys with `ON DELETE CASCADE`.
