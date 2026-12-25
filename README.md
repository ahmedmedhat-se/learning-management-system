# Learning Management System
A full-stack Learning Management System built with **PHP 8.2**, **MySQL**, **Bootstrap 5.3** and **vanilla JavaScript** on a custom MVC framework, with no Composer or third-party PHP packages.

It supports four roles with approval workflows, course authoring, quizzes, enrollment, gated file downloads, rate limiting, email verification and an audit trail.

> Developed by **Ahmed Medhat Ramadan**

## Contents
- [Features](#features)
- [Technology stack](#technology-stack)
- [System architecture](#system-architecture)
- [Request lifecycle](#request-lifecycle)
- [Roles and permissions](#roles-and-permissions)
- [Core workflows](#core-workflows)
- [File management](#file-management)
- [Database design](#database-design)
- [Security](#security)
- [Design decisions](#design-decisions)
- [Installation](#installation)
- [Configuration](#configuration)
- [Routes](#routes)
- [Testing](#testing)
- [Project structure](#project-structure)
- [Limitations and roadmap](#limitations-and-roadmap)

## Features
| Area | Highlights |
|---|---|
| Accounts | Registration, email verification, admin approval, suspension, profile and avatar, moderated name changes |
| Courses | Authoring, admin review, publish and unpublish, lessons, searchable catalog |
| Learning | Enrollment requests, multiple-choice quizzes, scoring, progress dashboard |
| Materials | Upload by teaching assistants, access-controlled download |
| Administration | User and course management, assistant assignment, login unlock, audit log |
| Interface | Mobile-first Bootstrap UI, role-aware navigation, client-side validation, accessibility basics |

## Technology stack
| Layer | Technology |
|---|---|
| Backend | PHP 8.2, strict types, OOP, custom MVC |
| Database | MySQL (InnoDB, utf8mb4), PDO prepared statements |
| Frontend | Server-rendered PHP views, Bootstrap 5.3.3, Bootstrap Icons, vanilla JS |
| Server | Apache (XAMPP supported), no `mod_rewrite` needed |
| Autoloading | PSR-4 through `spl_autoload_register` (`App\` → `src/`) |
| Passwords | Argon2id |
| Tests | Custom model-level and HTTP-level runners |

## System architecture
A single front controller passes each request through routing and middleware into a layered MVC application.

```mermaid
flowchart TB
    Browser["Browser"]
    CDN["CDNs: jsDelivr and Google Fonts"]

    subgraph Server["Apache + PHP 8.2"]
        Front["public/index.php<br/>Front controller"]
        App["App::boot<br/>Config, session, headers, errors"]
        Router["Router"]
        MW["Middleware<br/>Auth, Role, CSRF"]
        Ctl["Controllers (11)"]
        Models["Models (10)"]
        Views["Views and layout"]
        Sec["Security<br/>Csrf, Hash, Sanitizer"]
        Sup["Support<br/>Flash, Mailer, Paginator"]
    end

    DB[("MySQL")]
    Files[/"storage/materials"/]
    Avatars[/"public/uploads/avatars"/]
    Logs[/"storage/logs"/]

    Browser -->|"index.php?route=/path"| Front
    Browser -.->|"CSS, JS, fonts"| CDN
    Front --> App --> Router --> MW --> Ctl
    Ctl --> Models --> DB
    Ctl --> Views --> Browser
    Ctl --> Sec
    Ctl --> Sup
    Ctl --> Files
    Ctl --> Avatars
    Sup --> Logs
    App --> Logs
```

### Layer responsibilities
| Path | Responsibility |
|---|---|
| `src/Core/` | Bootstrap, routing, request and response, sessions, views, validation, database, roles, course status, throttling |
| `src/Controllers/` | Use cases and authorization checks |
| `src/Models/` | Persistence through PDO |
| `src/Middleware/` | Authentication, role and CSRF gates |
| `src/Security/` | CSRF tokens, password hashing, input cleaning |
| `src/Support/` | Flash messages, mail, pagination |
| `views/` | Layout, partials and feature templates |

### Controllers and models
```mermaid
flowchart LR
    subgraph Identity
        AC["Auth, Profile, Admin"] --> IM["User, EmailVerification, LoginAttempt"]
    end
    subgraph Learning
        LC["Dashboard, Course, Enrollment,<br/>Lesson, Quiz"] --> LM["Course, Lesson, Enrollment,<br/>Quiz, Attempt"]
    end
    subgraph Authoring
        TC["Teach, QuizAuthoring, Assistant"] --> TM["Course, Lesson, Quiz,<br/>CourseMaterial, CourseAssistant"]
    end
```

## Request lifecycle
```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Front as index.php
    participant Router
    participant MW as Middleware
    participant Ctl as Controller
    participant Model
    participant DB as MySQL

    User->>Front: Request with ?route=
    Front->>Front: App boot (session, security headers)
    Front->>Router: dispatch(Request)
    alt No route matches
        Router-->>User: 404 error page
    else Route matches
        Router->>MW: Run middleware chain
        alt Rejected
            MW-->>User: Redirect or 403
        else Allowed
            Router->>Ctl: Call action
            Ctl->>Model: Domain operation
            Model->>DB: Prepared statement
            DB-->>Model: Rows
            Model-->>Ctl: Data
            Ctl-->>User: Rendered view, redirect or download
        end
    end
```

`AuthMiddleware` reloads the user on every request, so a suspension or role change applies on the next click.

```mermaid
flowchart TD
    A["Protected request"] --> B{"Signed in?"}
    B -->|No| L["Redirect /login"]
    B -->|Yes| C{"Idle timeout exceeded?"}
    C -->|Yes| D["Destroy session, redirect /login"]
    C -->|No| E{"User still exists?"}
    E -->|No| D
    E -->|Yes| F["Refresh role and status"]
    F --> G{"Exempt path?"}
    G -->|Yes| OK["Continue to controller"]
    G -->|No| H{"Status active?"}
    H -->|No| P["Redirect /pending"]
    H -->|Yes| I{"Role allowed?"}
    I -->|No| X["403"]
    I -->|Yes| OK
```

## Roles and permissions
| Capability | Student | Teaching assistant | Instructor | Admin |
|---|:---:|:---:|:---:|:---:|
| Enroll in courses | ✅ | | | |
| Author courses, lessons, quizzes | | | ✅ (own) | |
| Upload and manage materials | | ✅ (assigned) | | |
| Download materials | ✅ (approved enrollment) | ✅ (assigned) | ✅ (own) | ✅ |
| Review enrollments | | | ✅ (own) | ✅ |
| Assign assistants | | | ✅ (own) | ✅ |
| Approve users and courses | | | | ✅ |
| View audit log | | | | ✅ |

## Core workflows
### Registration and activation
```mermaid
sequenceDiagram
    autonumber
    actor User
    participant App as LMS
    participant DB as MySQL
    actor Admin

    User->>App: Register (CSRF and throttle checked)
    App->>DB: Create pending student
    App->>DB: Store token (24 h TTL)
    App-->>User: Email link and verify notice
    User->>App: Open verification link
    App->>DB: Set email_verified_at, mark token used
    App-->>User: Pending approval page
    Admin->>App: Approve and choose role
    App->>DB: Activate user, write audit row
    User->>App: Open dashboard
    App-->>User: Role-specific dashboard
```

### Account states
```mermaid
stateDiagram-v2
    [*] --> pending : register
    pending --> active : admin approves
    active --> suspended : admin suspends
    suspended --> active : admin reactivates
```

Email verification is tracked separately in `email_verified_at`.

### Course publication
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

### Enrollment and learning
```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant App as LMS
    actor Reviewer as Instructor or Admin

    Student->>App: Request enrollment
    App->>App: Check role, course status and duplicates
    App-->>Student: Pending
    Reviewer->>App: Approve or reject
    App->>App: Check course ownership (admin bypasses)
    alt Approved
        Student->>App: Open lessons, materials, quizzes
        Student->>App: Submit quiz
        App->>App: Score on the server and save attempt
        App-->>Student: Result
    else Rejected
        App-->>Student: No material access
    end
```

### Name change moderation
```mermaid
flowchart LR
    A["User submits new name"] --> B{"Admin?"}
    B -->|Yes| C["Update name at once"]
    B -->|No| D["Save as pending_name"]
    D --> E{"Admin review"}
    E -->|Approve| C
    E -->|Reject| F["Clear pending_name"]
```

### Login throttling
```mermaid
flowchart TD
    A["Login attempt"] --> B{"5 recent failures for<br/>this email or IP?"}
    B -->|Yes| C["Locked for up to 15 minutes"]
    B -->|No| D{"Password correct?"}
    D -->|No| E["Record failure"]
    D -->|Yes| F["Record success, clear failures"]
    F --> G["Regenerate session ID"]
```

Registration is limited to 10 attempts per hour per IP.

## File management
Course materials live outside the web root and are served only after an access check.

```mermaid
flowchart TD
    subgraph Upload
        U["Assistant uploads"] --> V{"Assigned to course?"}
        V -->|No| R["Reject"]
        V -->|Yes| W{"10 MB or less and<br/>allowed type?"}
        W -->|No| R
        W -->|Yes| S["Random filename in storage/materials"]
        S --> M[("course_materials")]
    end
    subgraph Download
        Q["GET /materials/id/download"] --> K{"Admin, owner, assigned TA<br/>or approved student?"}
        K -->|No| Z["403"]
        K -->|Yes| T["Stream as attachment"]
    end
```

Allowed types: pdf, doc, docx, ppt, pptx, xls, xlsx, txt, jpg, png, webp, mp4, mp3. The content type is detected with `finfo`. An uploaded file cannot be replaced; delete it and upload again.

## Database design
Twelve InnoDB tables with foreign keys (`CASCADE` or `SET NULL`).
```mermaid
erDiagram
    users ||--o{ email_verifications : verifies
    users ||--o{ role_audit : "is audited"
    users ||--o{ courses : instructs
    users ||--o{ enrollments : requests
    users ||--o{ quiz_attempts : makes
    users ||--o{ course_assistants : assists
    users ||--o{ course_materials : uploads
    courses ||--o{ lessons : contains
    courses ||--o{ course_materials : has
    courses ||--o{ course_assistants : "staffed by"
    courses ||--o{ enrollments : receives
    courses ||--o{ quizzes : includes
    quizzes ||--o{ quiz_questions : contains
    quizzes ||--o{ quiz_attempts : records

    users {
        int id PK
        string name
        string pending_name
        string email UK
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
        enum status
        boolean published
        int reviewed_by FK
    }
    enrollments {
        int id PK
        int user_id FK
        int course_id FK
        enum status
        int reviewed_by FK
    }
    course_materials {
        int id PK
        int course_id FK
        int uploaded_by FK
        string file_path
        string file_name
        string mime_type
    }
    course_assistants {
        int id PK
        int course_id FK
        int assistant_id FK
        int assigned_by FK
    }
    quiz_attempts {
        int id PK
        int quiz_id FK
        int user_id FK
        int score
        int total
    }
    login_attempts {
        int id PK
        string email
        string ip
        enum kind
        boolean success
        datetime attempted_at
    }
```

`(user_id, course_id)` is unique in `enrollments`, and `(course_id, assistant_id)` is unique in `course_assistants`. `login_attempts` has no foreign keys. The full schema is in `database/schema.sql`.

## Security
| Concern | Control |
|---|---|
| SQL injection | PDO prepared statements, emulation disabled |
| XSS | `View::escape()` on output, input cleaning, Content-Security-Policy |
| CSRF | Session token on POST routes, compared with `hash_equals()`, 403 on failure |
| Passwords | Argon2id, minimum 8 characters |
| Sessions | ID regeneration on login and registration, HTTP-only and SameSite=Lax cookies, idle timeout |
| Authorization | Role middleware, role and ownership checks in controllers, no self-demotion or self-suspension |
| Uploads | Content sniffing, type allowlist, size cap, random names, storage outside `public/` |
| Brute force | Login and registration throttling, admin unlock |
| Headers | CSP, `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` |
| Errors | Logged to `storage/logs/error.log`; stack traces only in debug mode |
| Accountability | `role_audit` records role and status changes |

For production: enable HTTPS and the secure cookie flag, turn debug off, use a least-privilege database user and configure real mail delivery.

## Design decisions
| Decision | Reason | Trade-off |
|---|---|---|
| Custom MVC, no Composer | Transparent, dependency-free code | Framework features are maintained by hand |
| Query-string routing | Works without `.htaccess` or `mod_rewrite` | No pretty URLs |
| Server-rendered views | Simple delivery, little JavaScript | No REST API |
| Materials outside `public/` | Every download is authorized | Files pass through PHP |
| Status reload per request | Suspension takes effect immediately | One extra query per protected request |
| UTC database sessions | PHP and MySQL timestamps agree | Local display needs conversion |

## Installation
### Requirements
- PHP 8.2+ with `pdo_mysql`, `fileinfo`, Argon2 support, and `curl` for HTTP tests
- MySQL with InnoDB
- Apache (XAMPP works)
- `upload_max_filesize` and `post_max_size` in `php.ini` large enough for 10 MB uploads (for example `12M`)

### Steps (XAMPP on Windows)
1. Copy the project to `C:\xampp\htdocs\learning-management-system`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Create the database and import the schema from **Command Prompt** in the project folder:

   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS learning_management_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   C:\xampp\mysql\bin\mysql.exe -u root learning_management_system < database\schema.sql
   ```

4. Make sure `storage/logs/`, `storage/materials/` and `public/uploads/avatars/` are writable.
5. Open `http://localhost/learning-management-system/public/`.
6. Register your own account, then promote it to the first admin:

   ```sql
   UPDATE users
   SET role = 'admin', status = 'active', email_verified_at = UTC_TIMESTAMP()
   WHERE email = 'you@example.com';
   ```

Without SMTP, verification links can be copied from `storage/logs/mail.log`.

## Configuration
| File | Settings |
|---|---|
| `config/app.php` | Name, environment, debug, URL, timezone, mail sender, TTL |
| `config/database.php` | Host, port, database, username, password, charset |
| `config/security.php` | Session, cookie, CSRF, password algorithm, throttle limits |

Settings such as `APP_URL` can come from environment variables, with local defaults as fallback. Do not commit real credentials.

## Routes
All paths are used as `public/index.php?route=/path`. Every POST route requires a CSRF token.

| Access | Routes |
|---|---|
| Public | `GET /` · `GET, POST /login` · `GET, POST /register` · `GET /pending` · `GET /verify-notice` · `GET /verify-email` |
| Signed in | `POST /logout` · `POST /verify-email/resend` · `GET, POST /profile` · `POST /profile/avatar/remove` |
| Active user | `GET /dashboard` · `GET /courses` · `GET /courses/{id}` · `GET /lessons/{id}` · `GET /quizzes/{id}` · `POST /quizzes/{id}/submit` · `GET /quizzes/{id}/result/{attemptId}` · `GET /materials/{materialId}/download` |
| Student | `POST /courses/{id}/enroll` |
| Instructor or admin | `GET /enrollments` · `POST /enrollments/{id}/approve` · `POST /enrollments/{id}/reject` |

<details>
<summary><strong>Instructor routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/teach` |
| POST | `/teach/courses` |
| GET | `/teach/courses/{id}/edit` |
| POST | `/teach/courses/{id}` |
| POST | `/teach/courses/{id}/delete` |
| GET | `/teach/courses/{id}/lessons` |
| POST | `/teach/courses/{id}/publish` |
| POST | `/teach/courses/{id}/unpublish` |
| POST | `/teach/lessons` |
| POST | `/teach/courses/{courseId}/assistants` |
| POST | `/teach/courses/{courseId}/assistants/{assistantId}/remove` |
| GET, POST | `/teach/quizzes` |
| GET | `/teach/quizzes/{id}` |
| POST | `/teach/quizzes/{id}/questions` |
| POST | `/teach/quizzes/{id}/delete` |
| POST | `/teach/quizzes/{quizId}/questions/{questionId}/delete` |

</details>

<details>
<summary><strong>Teaching assistant routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/assistant` |
| POST | `/assistant/upload` |
| GET | `/assistant/materials/{id}/edit` |
| POST | `/assistant/materials/{id}` |
| POST | `/assistant/materials/{id}/delete` |

</details>

<details>
<summary><strong>Admin routes</strong></summary>

| Method | Route |
|---|---|
| GET | `/admin` |
| GET | `/admin/audit` |
| POST | `/admin/users/{id}/approve` |
| POST | `/admin/users/{id}/role` |
| POST | `/admin/users/{id}/status` |
| POST | `/admin/users/{id}/unlock` |
| POST | `/admin/users/{id}/name/approve` |
| POST | `/admin/users/{id}/name/reject` |
| POST | `/admin/courses/{id}/approve` |
| POST | `/admin/courses/{id}/reject` |
| GET, POST | `/admin/assistants` |
| POST | `/admin/assistants/{courseId}/{assistantId}/remove` |

</details>

## Testing
```bash
php tests/run.php        # model-level tests
php tests/http/run.php   # HTTP tests (Apache must be running)
```

| Layer | Assertions | Coverage |
|---|---:|---|
| Model | 224 | Hashing, validation, roles, throttling, role workflows, lessons and quizzes, security fixes, email verification |
| HTTP | 54 | Catalog, registration, CSRF, login, access control, enrollment, headers, rate limit, logout, 404 |
| **Total** | **278** | |

The model runner also performs 18 health checks first, not counted above. HTTP tests expect `http://localhost/learning-management-system/public`.

## Project structure
```bash
learning-management-system/
├── public/
│   ├── index.php          # Front controller
│   └── assets/            # css/app.css, js/app.js
├── src/
│   ├── Core/
│   ├── Controllers/
│   ├── Models/
│   ├── Middleware/
│   ├── Security/
│   └── Support/
├── views/
├── config/
├── database/schema.sql
├── storage/
│   ├── logs/
│   └── materials/
└── tests/
    ├── run.php
    └── http/run.php
```

## Limitations and roadmap
- [ ] Password reset
- [ ] Notifications for approval events
- [ ] Per-lesson completion tracking
- [ ] Discussion forum and Q&A
- [ ] Deadlines and calendar
- [ ] Certificates
- [ ] CSV import and grade export
- [ ] REST API
- [ ] Internationalization
- [ ] Dark mode (styles exist but are disabled)
- [ ] Multi-tenancy