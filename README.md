# Visitor Entry System

A PHP/MySQL visitor kiosk for an entrance. Visitors enter their details and photo, choose a floor, optionally consent to public display, and receive a confirmation. The TV view shows recent consenting visitors and queues simultaneous arrivals. An authenticated admin page supports filtering, CSV export, and deletion.

## Tech stack

- PHP 7.4+ (PHP 8.2 tested)
- MySQL/MariaDB with PDO
- Apache/XAMPP or PHP's built-in server
- Plain HTML, CSS, JavaScript, and ES5 JavaScript for TV browsers
- GD (recommended) for image resizing and JPEG normalization

## Setup

1. Start Apache and MySQL in XAMPP.
2. Create a database named `entry_system` in phpMyAdmin.
3. Import `schema.sql`, or let `config.php` create and migrate the tables on first request.
4. Configure the environment variables shown in `.env.example` in your host, or change the defaults in `config.php` for XAMPP. PHP does not load `.env` files automatically.
5. Make `uploads/` writable by PHP.
6. Open `http://localhost/house-entry-system-main/check.php` in XAMPP Apache, or start the built-in server and open `http://127.0.0.1:8080/check.php`.
7. Ensure PHP's `upload_max_filesize` is at least `10M` and `post_max_size` is at least `12M`.

## Run

From the project directory:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t C:\xampp\htdocs\HOUSE-ENTRY-SYSTEM-main
```

Then open:

- Visitor form: `http://localhost:8080/index.php`
- TV/all floors: `http://localhost:8080/tv.php`
- Floor TV: `http://localhost:8080/tv.php?floor=1`
- Admin: `http://localhost:8080/admin.php`
- QR page: `http://localhost:8080/qr.php`

For phones, use the workstation's LAN IP or deploy behind HTTPS (camera capture is more reliable). Do not use `localhost` in the phone-visible QR URL.

## Privacy

Public display requires a separate checkbox on every entry. Without consent, the entry remains available to authenticated staff but is excluded from `api.php` and TV screens. Admin deletion removes both the database row and the image file. The return-visitor cookie is random, HttpOnly, scoped to the site, and stored as a SHA-256 hash in the database; profile data is not included in public API responses.

Upload limit: 10 MB and at most 20 megapixels; JPEG, PNG, WebP, and GIF files are validated using image metadata, re-encoded/resized when GD is available, and saved under random names. `uploads/.htaccess` prevents direct PHP/script execution. Concurrent submissions are independent: random names prevent overwrites and the TV feed pages new public entry IDs in batches of 30, queuing them oldest-first until caught up.

No deployed public link is available in this local XAMPP environment.
