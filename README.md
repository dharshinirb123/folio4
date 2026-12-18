# Folio Atelier
Online Bio-data Creation, Customization and Management System (24CSL54)
Tech: HTML, CSS, JavaScript, jQuery, PHP 7.4+, MySQL

## Run (XAMPP)
1. Install XAMPP. In its control panel start **Apache** and **MySQL**.
2. Copy the `folio-atelier` folder into `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin → Import → choose `database.sql` → Import.
4. Open http://localhost/folio-atelier/
5. Register, log in, Create Bio-data, Save, Download PDF.

Keep internet on: jQuery and html2pdf.js load from a CDN.
Database settings are in `config.php` (default user `root`, empty password).

## Files
- config.php: database, sessions, CSRF, ownership check
- index.php / logout.php: register, login, logout
- dashboard.php: list, duplicate, delete, change password
- edit.php: form, validation, photo upload, insert/update
- render.php: the single renderer for preview, view and PDF
- preview.php: live preview (AJAX)
- view.php: final page, PDF download, print
- photo.php: serves a photo only to its owner

## Database
users (1) → (many) biodata. Education, projects and style preferences are stored as JSON text.

## Security
password_hash, prepared statements, CSRF tokens, session ID regeneration, output escaping,
owner check on every record, photo type/size check, uploads folder blocked from direct access.

## Extra features
Live preview, strength meter, CGPA calculator, add/remove rows, 3 templates, duplicate versions,
last login, user count, change password, print view, photo preview.
