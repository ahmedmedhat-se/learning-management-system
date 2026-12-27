# Learning Management System

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-Custom%20MVC-0A7E8C)
![License](https://img.shields.io/badge/License-Proprietary-red)

A role-based Learning Management System built with **PHP 8.2**, **MySQL**, **Bootstrap 5.3** and **vanilla JavaScript** on a custom MVC framework, with no Composer or third-party PHP packages.
This document serves two purposes: it is the **project reference**, and it is a **guided course** that teaches backend development through this codebase.

**Author:** Ahmed Medhat Ramadan

---
## Contents
**Project**
- [Overview](#overview)
- [Getting started](#getting-started)

**Course**
- [Course guide](#course-guide)
- [Module 1: The request and response cycle](#module-1-the-request-and-response-cycle)
- [Module 2: System architecture](#module-2-system-architecture)
- [Module 3: Front controller and router](#module-3-front-controller-and-router)
- [Module 4: MVC](#module-4-mvc)
- [Module 5: Data model](#module-5-data-model)
- [Module 6: Accounts, passwords and sessions](#module-6-accounts-passwords-and-sessions)
- [Module 7: Authorization](#module-7-authorization)
- [Module 8: Approval workflows](#module-8-approval-workflows)
- [Module 9: Learning features](#module-9-learning-features)
- [Module 10: Secure file handling](#module-10-secure-file-handling)
- [Module 11: Administration at scale](#module-11-administration-at-scale)
- [Module 12: Security](#module-12-security)
- [Module 13: Testing](#module-13-testing)

**Reference**
- [Routes](#routes)
- [Configuration](#configuration)
- [Project structure](#project-structure)
- [Design decisions](#design-decisions)
- [Troubleshooting](#troubleshooting)
- [Roadmap](#roadmap)
- [License](#license)

---
## Overview
The system supports four roles. Accounts, course content, enrollments and name changes pass through review before they take effect.

| Area | Capabilities |
|---|---|
| Accounts | Registration, email verification, admin approval, suspension, profile, avatar, moderated name changes |
| Teaching | Courses, lessons, quizzes and materials with review states |
| Learning | Enrollment requests, scored quizzes, progress tracking per lesson |
| Administration | Pagination, bulk actions, search across admin views, assistant assignment, login unlock, audit log |
| Security | Argon2id, CSRF tokens, prepared statements, rate limiting, security headers |
| Quality | 224 automated tests covering models and controllers, including over HTTP |

---
## Getting started
### Requirements

- PHP 8.2+ with `pdo_mysql`, `fileinfo`, Argon2 support, and `curl` for HTTP tests
- MySQL 5.7.8+ or MariaDB 10.2.7+ (the schema uses a `JSON` column)
- Apache (XAMPP is supported). `mod_rewrite` is not required
- `upload_max_filesize` and `post_max_size` of at least `12M` in `php.ini`

### Installation (XAMPP on Windows)
1. Copy the project to `C:\xampp\htdocs\learning-management-system`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. In Command Prompt, from the project folder, import the schema. This creates the `lms` database.

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

4. Confirm that the application connects to `lms` (`DB_NAME`, or `config/database.php`).
5. Ensure `storage/logs/`, `storage/materials/` and `public/uploads/avatars/` are writable.
6. Open `http://localhost/learning-management-system/public/` and register an account.
7. Promote that account to the first administrator:

   ```sql
   USE lms;
   UPDATE users
   SET role = 'admin', status = 'active', email_verified_at = UTC_TIMESTAMP()
   WHERE email = 'you@example.com';
   ```

Without an SMTP server, copy verification links from `storage/logs/mail.log`.

> [!WARNING]
> The schema uses `CREATE TABLE IF NOT EXISTS`, so re-importing it does **not** add new columns to existing tables. Upgrade an older database with `ALTER TABLE`. Drop and re-import only disposable development data.

---
## Course guide
**Audience:** learners who know variables, conditions, loops, functions and basic HTML, and want to understand how a backend works.

**Outcome:** by the end, you can trace any request in this project from the browser to the database and back, and explain the security decisions along the way.

**Method:** each module explains one concept, points to the files that implement it, and closes with an exercise or a knowledge check.

```mermaid
flowchart LR
    A["Foundations<br/>Modules 1–4"] --> B["Data and identity<br/>Modules 5–7"]
    B --> C["Features<br/>Modules 8–11"]
    C --> D["Quality<br/>Modules 12–13"]
```

> Code samples are simplified for teaching. The files in `src/` are the authoritative implementation.

---
## Module 1: The request and response cycle
**Objective:** understand what happens when a user opens a page.

The browser sends a **request**. Apache and PHP process it, query MySQL when needed, and return a **response**.

```mermaid
sequenceDiagram
    participant B as Browser
    participant S as Apache and PHP
    participant D as MySQL
    B->>S: GET /index.php?route=/courses
    S->>D: SELECT published courses
    D-->>S: Rows
    S-->>B: 200 OK with HTML
```

| Term | Meaning | In this project |
|---|---|---|
| `GET` | Read data | Open the catalog |
| `POST` | Change data | Request enrollment |
| `302` | Redirect | After login |
| `403` | Forbidden | A student opens `/admin` |
| `404` | Not found | Unknown route |

**Exercise:** open the browser's Network tab and log in. Identify the `POST` request and the `302` that follows.

**Knowledge check:** why must deleting a course never be a `GET` link?
<details><summary>Answer</summary>

Link previews, crawlers or an image tag on another site can trigger `GET` requests. Changes use `POST` with a CSRF token.
</details>

---
## Module 2: System architecture
**Objective:** know the layers of the application and where each one lives.

```mermaid
flowchart TB
    Browser["Browser"]
    CDN["jsDelivr and Google Fonts"]
    subgraph Server["Apache + PHP 8.2"]
        Front["public/index.php"]
        App["Core: App, Router, Request"]
        MW["Middleware: Auth, Role, CSRF"]
        Ctl["Controllers"]
        Models["Models"]
        Views["Views"]
        Support["Security and Support classes"]
    end
    DB[("MySQL: lms")]
    Files[/"storage/materials"/]
    Logs[/"storage/logs"/]

    Browser -->|request| Front --> App --> MW --> Ctl
    Ctl --> Models --> DB
    Ctl --> Views -->|HTML| Browser
    Ctl --> Support
    Ctl --> Files
    Support --> Logs
    Browser -.-> CDN
```

| Layer | Responsibility | Folder |
|---|---|---|
| Front controller | Single entry point | `public/` |
| Core | Routing and framework services | `src/Core/` |
| Middleware | Request guards | `src/Middleware/` |
| Controllers | Coordinate each use case | `src/Controllers/` |
| Models | Database access | `src/Models/` |
| Views | HTML output | `views/` |

Only `public/` should be reachable from the web. In production, set it as the document root.

---
## Module 3: Front controller and router
**Objective:** follow how a URL becomes a method call.

Every request enters through `public/index.php`. It registers a PSR-4 autoloader (`App\Models\User` loads `src/Models/User.php`), boots the configuration, registers routes and dispatches the request.

```php
$router->get('/courses/{id}', [CourseController::class, 'show'], [AuthMiddleware::class]);
$router->post('/courses/{id}/enroll', [EnrollmentController::class, 'request'],
    [AuthMiddleware::class, CsrfMiddleware::class]);
```

```mermaid
flowchart TD
    A["Request: method and ?route="] --> B["Normalize the path"]
    B --> C{"Route matches?"}
    C -->|No| N["404"]
    C -->|Yes| D["Extract parameters"]
    D --> E["Run middleware in order"]
    E --> F{"All passed?"}
    F -->|No| G["Redirect or 403"]
    F -->|Yes| H["Call controller action"]
```

**Study:** `public/index.php`, `src/Core/App.php`, `src/Core/Router.php`, `src/Core/Request.php`
**Exercise:** add a `GET /hello` route that displays a greeting.
**Knowledge check:** what does `{id}` match?
<details><summary>Answer</summary>

Any run of characters except `/`. It is not guaranteed to be a number, so controllers must validate it.
</details>

---
## Module 4: MVC
**Objective:** separate decisions, data and presentation.
```mermaid
flowchart LR
    R["Request"] --> C["Controller"]
    C --> M["Model"] --> D[("Database")]
    C --> V["View"] --> O["Response"]
```

```php
// Controller: coordinates, contains no SQL
public function show(Request $request, string $id): void
{
    $course = Course::findWithInstructor((int) $id);
    // handle "not found" and permissions here
    $this->view('courses/show', ['course' => $course]);
}
```

```php
<!-- View: displays and escapes -->
<h1><?= View::escape($course['title']) ?></h1>
```

| Domain | Controllers | Models |
|---|---|---|
| Identity | Auth, Profile, Admin | User, EmailVerification, LoginAttempt |
| Learning | Dashboard, Course, Enrollment, Lesson, Quiz | Course, Lesson, Enrollment, Quiz, Attempt |
| Authoring | Teach, QuizAuthoring, Assistant | Course, Quiz, CourseMaterial, CourseAssistant |

**Study:** `src/Core/Controller.php`, `src/Core/Model.php`, `src/Core/View.php`, `src/Controllers/CourseController.php`

**Exercise:** trace `GET /courses` through controller, model and view, listing each method called.

---
## Module 5: Data model
**Objective:** read the schema and query it safely.
The `lms` database contains **13 InnoDB tables**.

```mermaid
erDiagram
    users ||--o{ users : approves
    users ||--o{ email_verifications : has
    users ||--o{ role_audit : "subject of"
    users ||--o{ role_audit : makes
    users ||--o{ courses : teaches
    users ||--o{ courses : reviews
    users ||--o{ enrollments : requests
    users ||--o{ enrollments : reviews
    users ||--o{ quiz_attempts : submits
    users ||--o{ course_assistants : assists
    users ||--o{ course_assistants : assigns
    users ||--o{ course_materials : uploads
    users ||--o{ approval_requests : raises
    users ||--o{ approval_requests : reviews
    courses ||--o{ lessons : contains
    courses ||--o{ course_materials : has
    courses ||--o{ course_assistants : "staffed by"
    courses ||--o{ enrollments : receives
    courses ||--o{ quizzes : includes
    quizzes ||--o{ quiz_questions : contains
    quizzes ||--o{ quiz_attempts : records

    users {
        int id PK
        string email UK
        string name
        string pending_name
        string avatar
        string password
        enum role
        enum status
        datetime email_verified_at
        int approved_by FK
    }
    courses {
        int id PK
        int instructor_id FK
        string title
        text description
        enum status
        boolean published
        int reviewed_by FK
    }
    lessons {
        int id PK
        int course_id FK
        string title
        text content
        int position
        enum status
    }
    course_materials {
        int id PK
        int course_id FK
        int uploaded_by FK
        string title
        string file_path
        string file_name
        int file_size
        string mime_type
        enum status
    }
    course_assistants {
        int id PK
        int course_id FK
        int assistant_id FK
        int assigned_by FK
    }
    enrollments {
        int id PK
        int user_id FK
        int course_id FK
        enum status
        int reviewed_by FK
    }
    quizzes {
        int id PK
        int course_id FK
        string title
        enum status
    }
    quiz_questions {
        int id PK
        int quiz_id FK
        text question
        string option_a
        string option_b
        string option_c
        string option_d
        char correct_option
    }
    quiz_attempts {
        int id PK
        int quiz_id FK
        int user_id FK
        int score
        int total
    }
    email_verifications {
        int id PK
        int user_id FK
        string token UK
        datetime expires_at
        datetime used_at
    }
    role_audit {
        int id PK
        int user_id FK
        int changed_by FK
        string old_role
        string new_role
        string old_status
        string new_status
    }
    login_attempts {
        int id PK
        string email
        string ip
        enum kind
        boolean success
        datetime attempted_at
    }
    approval_requests {
        int id PK
        enum action_type
        int entity_id
        int actor_id FK
        json payload
        enum status
        int reviewed_by FK
    }
```

| Concept | Example in this schema |
|---|---|
| One-to-many | A course has many lessons |
| Many-to-many | Users and courses, joined by `enrollments` |
| Unique constraint | One enrollment per `(user_id, course_id)` |
| `ON DELETE CASCADE` | Deleting a course removes its lessons and quizzes |
| `ON DELETE SET NULL` | Deleting a reviewer keeps the reviewed record |
| Index | `login_attempts(email, attempted_at)` speeds up throttling |

A cascade removes database rows, not files on disk. Course deletion must also clean up uploaded materials.
User input is never concatenated into SQL:

```php
$stmt = self::db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();
```

**Study:** `database/schema.sql`, `src/Core/Database.php`

**Exercise:** list each course with its instructor's name.
<details><summary>Solution</summary>

```sql
SELECT c.title, u.name AS instructor
FROM courses c
JOIN users u ON u.id = c.instructor_id;
```
</details>

---
## Module 6: Accounts, passwords and sessions
**Objective:** understand how a user is registered, verified and remembered.

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant A as LMS
    participant D as MySQL
    actor Ad as Admin
    U->>A: Register
    A->>A: Check CSRF, throttle and input
    A->>D: Insert pending student
    A->>D: Insert token, valid 24 hours
    A-->>U: Verification email
    U->>A: Open the link
    A->>D: Set email_verified_at, mark token used
    Ad->>A: Approve and choose a role
    A->>D: Activate and write role_audit
    U->>A: Log in
    A-->>U: Role dashboard
```

```mermaid
stateDiagram-v2
    [*] --> pending : register
    pending --> active : admin approves
    active --> suspended : admin suspends
    suspended --> active : admin reactivates
```

Email verification (`email_verified_at`) and account approval (`status`) are independent facts.
Only an Argon2id hash of each password is stored:

```php
$hash = password_hash($password, PASSWORD_ARGON2ID);   // registration
$ok   = password_verify($password, $hash);             // login
```

After login, the session ID is regenerated. The session cookie holds only a random identifier and is `HttpOnly` and `SameSite=Lax`.

**Study:** `src/Controllers/AuthController.php`, `src/Core/Session.php`, `src/Security/Hash.php`, `src/Models/EmailVerification.php`, `src/Support/Mailer.php`

**Knowledge check:** why regenerate the session ID at login?
<details><summary>Answer</summary>

To prevent session fixation: an ID planted by an attacker before login becomes useless.
</details>

---
## Module 7: Authorization
**Objective:** distinguish *who you are* (authentication) from *what you may do* (authorization).

```mermaid
flowchart TD
    A["Protected request"] --> B{"Signed in?"}
    B -->|No| L["Login page"]
    B -->|Yes| C{"Idle too long?"}
    C -->|Yes| X["Destroy session"]
    C -->|No| D{"User still exists?"}
    D -->|No| X
    D -->|Yes| E["Reload role and status"]
    E --> F{"Exempt path such as /profile?"}
    F -->|Yes| OK["Continue"]
    F -->|No| G{"Active?"}
    G -->|No| P["Pending or suspended page"]
    G -->|Yes| H{"Role allowed?"}
    H -->|No| Z["403"]
    H -->|Yes| OK
```

The user is reloaded on every request, so a suspension applies on the next click.

A role check alone is not enough; **ownership** is checked too. Without it, one instructor could edit another's course by changing the ID in the URL (an IDOR vulnerability).

```php
if ((int) $course['instructor_id'] !== $currentUserId) {
    http_response_code(403);
    exit;
}
```

**Study:** `src/Middleware/`, `src/Core/Role.php`
**Exercise:** sign in as a student, request `/admin`, and confirm the `403` response.

---
## Module 8: Approval workflows
**Objective:** model changes that are proposed first and reviewed later.
Pending actions are recorded in `approval_requests`.

| `action_type` | Awaiting review | Related state |
|---|---|---|
| `enrollment` | A student joining a course | `enrollments.status` |
| `course_create` | A new course | `courses.status` |
| `course_edit` | Course changes | Proposed data in `payload` |
| `lesson_create` | A new lesson | `lessons.status` |
| `quiz_create` | A new quiz | `quizzes.status` |
| `material_upload` | A new file | `course_materials.status` |
| `name_change` | A new display name | `users.pending_name` |

```mermaid
sequenceDiagram
    autonumber
    actor A as Author
    participant L as LMS
    participant D as MySQL
    actor R as Reviewer
    A->>L: Submit a change
    L->>D: Save as pending
    L->>D: Insert approval_requests row
    R->>L: Open the queue
    alt Approve
        L->>D: Apply and mark approved
    else Reject
        L->>D: Mark rejected
    end
    L->>D: Store reviewed_by and reviewed_at
```

`lessons.status` uses `published` where other tables use `approved`. `entity_id` has no foreign key because its target table depends on `action_type`, so the application is responsible for consistency.

**Key concept: transactions.** When an approval updates two tables, both changes should succeed or neither:

```php
$db->beginTransaction();
try {
    // 1. update the item's status
    // 2. update approval_requests
    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    throw $e;
}
```

**Knowledge check:** why confirm `status = 'pending'` before approving?
<details><summary>Answer</summary>

It prevents two reviewers, or a double click, from processing the same request twice.
</details>

---

## Module 9: Learning features
**Objective:** follow the path from course creation to student progress.
### Course lifecycle
```mermaid
stateDiagram-v2
    [*] --> Pending : instructor creates
    Pending --> Approved : admin approves
    Pending --> Rejected : admin rejects
    Approved --> Published : instructor publishes
    Published --> Approved : instructor unpublishes
    Published --> Rejected : admin rejects
```

The catalog lists only courses that are both `approved` and `published`.

### Enrollment
```mermaid
sequenceDiagram
    autonumber
    actor S as Student
    participant L as LMS
    actor R as Instructor or Admin
    S->>L: Request enrollment
    L->>L: Check role, course and duplicates
    L-->>S: Pending
    R->>L: Approve or reject
    L->>L: Check course ownership (admin bypasses)
    L-->>S: Status on dashboard
```

### Quizzes
```mermaid
flowchart LR
    A["Answers submitted"] --> B["Load correct options"]
    B --> C["Score on the server"]
    C --> D["Save quiz attempt"]
    D --> E["Show result"]
```

Scoring happens on the server because anything sent by the browser can be altered.

### Lesson progress
The system tracks completion lesson by lesson:
`progress = completed lessons ÷ available lessons × 100`
For example, 6 of 8 lessons is 75%. A course with no lessons must be handled separately to avoid division by zero.

**Study:** `src/Controllers/EnrollmentController.php`, `src/Controllers/QuizController.php`, `src/Controllers/DashboardController.php`
**Exercise:** create a course as an instructor, approve it as admin, publish it, then enroll as a student.

---
## Module 10: Secure file handling
**Objective:** accept and serve files without trusting them.

```mermaid
flowchart TD
    U["Upload"] --> A{"Assigned assistant?"}
    A -->|No| R["Reject"]
    A -->|Yes| B{"At most 10 MB?"}
    B -->|No| R
    B -->|Yes| C{"Real type allowed?"}
    C -->|No| R
    C -->|Yes| D["Random name, stored outside public"]
    D --> E[("course_materials: pending")]
```

```mermaid
flowchart TD
    Q["Download request"] --> K{"Admin, owner, assigned assistant or approved student?"}
    K -->|No| Z["403"]
    K -->|Yes| T["Stream as attachment"]
```

| Rule | Reason |
|---|---|
| Detect type with `finfo` | A file name can be false |
| Random stored name | Prevents guessing and overwriting |
| Store outside `public/` | No direct URL access |
| `Content-Disposition: attachment` | Downloads instead of rendering |

**Allowed types:** pdf, doc, docx, ppt, pptx, xls, xlsx, txt, jpg, png, webp, mp4, mp3.

**Study:** `src/Controllers/AssistantController.php`, `src/Models/CourseMaterial.php`, `CourseController::downloadMaterial()`

---
## Module 11: Administration at scale
**Objective:** keep admin screens usable as data grows.
**Pagination** shows 20 rows per page by default, using `offset = (page − 1) × 20`.

```php
$stmt = $db->prepare('SELECT * FROM users ORDER BY id DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', 20, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * 20, PDO::PARAM_INT);
$stmt->execute();
```

**Search** must run in the database, so that matches on other pages are not missed.

```mermaid
flowchart LR
    A["Term, filter, page"] --> B["Build WHERE with placeholders"]
    B --> C["Count matches"]
    C --> D["Paginate"]
    D --> E["Select one page"]
    E --> F["Links keep term and filter"]
```

**Bulk actions** act on several records at once and must enforce the same rules as single actions, such as no self-suspension.

```mermaid
flowchart TD
    A["Select rows and action"] --> B["POST with CSRF token"]
    B --> C{"Admin and action allowed?"}
    C -->|No| X["403"]
    C -->|Yes| D["Validate every ID"]
    D --> E["Apply single-action rules"]
    E --> F["Write audit entries"]
    F --> G["Report outcome"]
```

**Study:** `src/Support/Paginator.php`, `src/Controllers/AdminController.php`, `views/admin/`

**Knowledge check:** with 45 users at 20 per page, how many pages are there, and how many rows are on the last?
<details><summary>Answer</summary>

Three pages, with 5 rows on the last.
</details>

---
## Module 12: Security
**Objective:** recognize common attacks and the layer that stops each one.

| Attack | Defence in this project |
|---|---|
| SQL injection | Prepared statements with emulation disabled |
| Cross-site scripting (XSS) | `View::escape()` and Content Security Policy |
| Cross-site request forgery (CSRF) | Token verified with `hash_equals()` |
| Brute force | Lock for 15 minutes after 5 failures; 10 registrations per hour per IP |
| Session theft or fixation | Cookie flags, ID regeneration, idle timeout |
| Insecure direct object reference (IDOR) | Ownership checks |
| Malicious upload | Type and size checks, storage outside `public/` |

```mermaid
flowchart TD
    A["Login attempt"] --> B{"5 recent failures for email or IP?"}
    B -->|Yes| C["Locked"]
    B -->|No| D{"Password correct?"}
    D -->|No| E["Record failure"]
    D -->|Yes| F["Clear failures, new session ID"]
```

Every form that uses `POST` includes a token:
```php
<form method="post"><?= Csrf::field() ?> ... </form>
```

### Production checklist
- [ ] Enable HTTPS and the secure cookie flag
- [ ] Disable debug mode
- [ ] Use a least-privilege database user, not `root`
- [ ] Configure real mail delivery
- [ ] Set the document root to `public/`
- [ ] Back up the database and `storage/materials/`
- [ ] Review access checks on every route that takes an ID

---
## Module 13: Testing
**Objective:** verify behaviour so that changes do not silently break it.
The project includes **224 automated tests** for models and controllers.

```bash
php tests/run.php        # model-level tests
php tests/http/run.php   # HTTP tests (Apache must be running)
```

HTTP tests expect `http://localhost/learning-management-system/public`.
> [!CAUTION]
> Tests create fixture data. Never run them against production.

Each test follows **arrange, act, assert**:
```php
$id = createTestUser('student', 'active');                    // Arrange
$user = User::find($id);                                      // Act
$t->assertSame('student', $user['role'], 'role is stored');   // Assert
cleanupUser($id);
```

---
## Routes
Use paths as `public/index.php?route=/path`. Every `POST` requires a CSRF token.

| Access | Routes |
|---|---|
| Public | `GET /` · `GET, POST /login` · `GET, POST /register` · `GET /pending` · `GET /verify-notice` · `GET /verify-email` |
| Signed in | `POST /logout` · `POST /verify-email/resend` · `GET, POST /profile` · `POST /profile/avatar/remove` |
| Active user | `GET /dashboard` · `GET /courses` · `GET /courses/{id}` · `GET /lessons/{id}` · `GET /quizzes/{id}` · `POST /quizzes/{id}/submit` · `GET /quizzes/{id}/result/{attemptId}` · `GET /materials/{materialId}/download` |
| Student | `POST /courses/{id}/enroll` |
| Instructor or admin | `GET /enrollments` · `POST /enrollments/{id}/approve` · `POST /enrollments/{id}/reject` |

<details><summary><strong>Instructor routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/teach` · `/teach/courses/{id}/edit` · `/teach/courses/{id}/lessons` · `/teach/quizzes` · `/teach/quizzes/{id}` |
| POST | `/teach/courses` · `/teach/courses/{id}` · `/teach/courses/{id}/delete` |
| POST | `/teach/courses/{id}/publish` · `/teach/courses/{id}/unpublish` · `/teach/lessons` |
| POST | `/teach/courses/{courseId}/assistants` · `/teach/courses/{courseId}/assistants/{assistantId}/remove` |
| POST | `/teach/quizzes` · `/teach/quizzes/{id}/questions` · `/teach/quizzes/{id}/delete` |
| POST | `/teach/quizzes/{quizId}/questions/{questionId}/delete` |

</details>

<details><summary><strong>Teaching assistant routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/assistant` · `/assistant/materials/{id}/edit` |
| POST | `/assistant/upload` · `/assistant/materials/{id}` · `/assistant/materials/{id}/delete` |

</details>

<details><summary><strong>Administrator routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/admin` · `/admin/audit` · `/admin/assistants` |
| POST | `/admin/users/{id}/approve` · `/admin/users/{id}/role` · `/admin/users/{id}/status` · `/admin/users/{id}/unlock` |
| POST | `/admin/users/{id}/name/approve` · `/admin/users/{id}/name/reject` |
| POST | `/admin/courses/{id}/approve` · `/admin/courses/{id}/reject` |
| POST | `/admin/assistants` · `/admin/assistants/{courseId}/{assistantId}/remove` |

</details>

---
## Configuration
| File | Settings |
|---|---|
| `config/app.php` | Name, environment, debug, URL, timezone, mail sender, TTL |
| `config/database.php` | Host, port, database, username, password, charset |
| `config/security.php` | Session, cookie, CSRF, password algorithm, throttle limits |

Deployment values such as `APP_URL` can come from environment variables. Never commit real credentials.

## Project structure
```bash
learning-management-system/
├── public/
│   ├── index.php          # Front controller
│   └── assets/            # CSS and JavaScript
├── src/
│   ├── Core/              # Mini framework
│   ├── Controllers/       # Use cases
│   ├── Models/            # Database access
│   ├── Middleware/        # Request guards
│   ├── Security/          # CSRF, hashing, cleaning
│   └── Support/           # Flash, mail, pagination
├── views/                 # HTML templates
├── config/
├── database/schema.sql
├── storage/               # Logs and private uploads
└── tests/
```

## Design decisions
| Decision | Benefit | Trade-off |
|---|---|---|
| Custom MVC, no Composer | Every layer is visible | Framework features are maintained by hand |
| `?route=` URLs | No rewrite rules | Less readable URLs |
| Server-rendered views | Simple, little JavaScript | No REST API |
| Files outside `public/` | Every download is authorized | PHP does the streaming |
| Reload user per request | Immediate suspension | One extra query |
| Central approval table | One record of pending actions | Must stay in sync with item status |
| UTC database session | Consistent timestamps | Conversion needed for display |

## Troubleshooting
| Problem | What to check |
|---|---|
| "Service unavailable" | MySQL is running and the application points to `lms` |
| Unknown column or table | The database is older than the schema |
| `403 CSRF token mismatch` | Reload the form and check that cookies are enabled |
| No verification email | `storage/logs/mail.log` |
| Upload fails | `php.ini` limits and folder permissions |
| Blank or 500 page | `storage/logs/error.log` |

## Roadmap
- [ ] Password reset
- [ ] Notifications
- [ ] Discussion forum
- [ ] Deadlines and calendar
- [ ] Certificates
- [ ] CSV import and grade export
- [ ] REST API
- [ ] Internationalization
- [ ] Dark mode
- [ ] Multi-tenancy

## License
**Proprietary License.** © 2026 Learning Management System. All rights reserved.
This is a capstone project. The software and its documentation are proprietary and confidential. No part may be reproduced, distributed or transmitted in any form without prior written permission from the author.