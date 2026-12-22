# Lumina LMS
A small learning platform in plain PHP 8.1+ and MySQL/MariaDB. This is a core release.

## Features
Visitors search and view published courses. Users register, sign in, enroll, read lessons, mark them complete and see progress. Timed quizzes with attempt limits and results. Instructors create courses, add and edit lessons, add quiz questions and publish. Admins manage users and course status. Light and dark themes.

## Install on XAMPP
1. Unzip into `htdocs/lumina-lms`.
2. Start Apache and MySQL.
3. In that folder run `C:\xampp\php\php.exe bin/install.php`. Set DB_HOST, DB_NAME, DB_USER or DB_PASS first if you do not use the defaults.
4. Open http://localhost/lumina-lms/public/

## Accounts
admin@lms.test / Admin123!, instructor1@ and instructor2@lms.test / Instructor123!, student1@ to student4@lms.test / Student123!
These are demo passwords. Change or remove the accounts before any real use.

## Tests
`php tests/run.php` (needs pdo_sqlite, enabled in php.ini).

## Layout
`public/` web root, `src/` logic, `views/` templates, `database/` schema and seed, `bin/` installer, `tests/`.

## Security
Prepared statements, escaped output, CSRF tokens, session regeneration and timeouts, password hashing, login throttling, enrollment checks, security headers, errors logged to `storage/logs`.

## Not included
Editing or deleting existing questions, quiz settings, drag-and-drop course builder, course deletion, admin dashboard, uploads, materials, profile, exports, charts, activity log, settings. Upgrading from the first version needs an empty database.

## Screenshots
To be added.

## License
No license has been chosen.
