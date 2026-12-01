# Tests and manual verification

The project is a no-dependency PHP/XAMPP app, so verification is provided as a focused manual test plan plus PHP syntax checks.

## Automated syntax checks

Run before release:

```powershell
Get-ChildItem C:\xampp\htdocs\HOUSE-ENTRY-SYSTEM-main\*.php | ForEach-Object {
  C:\xampp\php\php.exe -l $_.FullName
}
```

## Manual test plan and results

| ID | Test | Steps | Expected | Result |
|---|---|---|---|---|
| M1 | Setup endpoint | Open `check.php` with local PHP and MySQL running | PHP, DB, GD, and upload folder report OK | PASS on 2026-11-30 |
| M2 | Visitor form | Open `index.php` | HTTP 200; consent field and privacy text present | PASS on 2026-11-30 |
| M3 | Public API | Request `api.php` | Valid JSON; phone/profile token are not response fields | PASS on 2026-11-30 |
| M4 | PHP syntax | Run the automated syntax command above | All PHP files report no syntax errors | PASS on 2026-11-30 |
| M5 | Happy path and public consent | Submit valid details/photo with consent | Entry inserted and shown on TV | NOT RUN: requires visitor form submission |
| M6 | Private entry | Submit valid entry without consent | Staff can see it; API and TV exclude it | NOT RUN: requires visitor form submission |
| M7 | Returning visitor | Submit once, reopen index in same browser | Name and phone prefilled | NOT RUN: requires visitor form submission |
| M8 | Invalid file / oversize | Submit a non-image renamed `.jpg`, then image over 10 MB and a >20-megapixel image | All rejected with clear error | NOT RUN: requires browser upload |
| M9 | CSRF | Submit with stale/removed hidden CSRF value | Submission rejected | NOT RUN: requires form submission |
| M10 | Cursor batch pagination | Insert 35 consenting test rows; request `after` pages of 30 | All 35 IDs appear once in ascending 30 + 5 batches | PASS on 2026-11-30; temporary rows removed |
| M11 | Concurrent form uploads | Submit multiple visitor forms simultaneously | No file overwrites; all requests complete | NOT RUN: requires concurrent browser submissions |
| M12 | Admin deletion | Delete an entry in admin | Row and matching photo removed | NOT RUN: requires admin login |

Repeat browser-dependent tests after deployment because camera, upload limits, and web-server settings vary.
