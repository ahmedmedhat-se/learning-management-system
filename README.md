# Learning Management System
A lightweight **Learning Management System** built with **PHP 8.1+**, **MySQL**, and a custom **Model–View–Controller (MVC)** architecture. LMS provides a foundation for course discovery, student enrollment, lessons, quizzes, instructor workflows, and administrative access.

The project uses native PHP and PDO rather than a third-party application framework. Its backend is organized into framework primitives, application modules, middleware, security utilities, and database scripts.

> **Project status:** Core backend release. The frontend views are maintained separately from the backend implementation described here.
> Developed by: Ahmed Medhat Ramadan

---
## Contents
- [Features](#features)
- [Technology stack](#technology-stack)
- [Architecture overview](#architecture-overview)
- [Request lifecycle](#request-lifecycle)
- [Application modules](#application-modules)
- [Database design](#database-design)
- [Security](#security)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database installation and seeding](#database-installation-and-seeding)
- [Routes](#routes)
- [Testing](#testing)
- [Project structure](#project-structure)
- [Development notes](#development-notes)
- [License](#license)

---
## Features
### Learning and course access
- Browse the published course catalog.
- View course details, lessons, and associated quizzes.
- Register and authenticate user accounts.
- Enroll students in courses.
- Access an authenticated student dashboard.
- Submit quiz attempts and view results.

### Instructor workflows
- View courses owned by the authenticated instructor.
- Create courses in draft state.
- Publish owned courses.
- Add lessons to owned courses.
- Enforce ownership checks before instructor operations.

### Administration
- Restrict the administration area to users with the `admin` role.
- View user and course records through the administrative controller.

### Backend foundation
- Custom MVC application structure.
- PSR-4 autoloading for the `App\` namespace.
- Centralized configuration and database access.
- Request routing with path parameters and middleware.
- Validation, session handling, flash messages, and JSON responses.
- Installation, database seeding, and automated checks.

---
## Technology stack
| Component | Technology |
|---|---|
| Language | PHP 8.1+ |
| Programming style | Object-oriented PHP with strict types |
| Architecture | Custom MVC |
| Database | MySQL / MariaDB |
| Database access | PDO and prepared statements |
| Web server | Apache (XAMPP supported) |
| Autoloading | PSR-4 |
| Password hashing | Argon2id |
| Tests | Project test runner in `tests/run.php` |

No third-party PHP framework is required.

---
## Architecture overview
LMS is organized in layers. The public front controller receives HTTP requests, the core layer handles application infrastructure, middleware applies request-level controls, controllers coordinate application use cases, models access persistent data, and the database stores application records.

```mermaid
flowchart TB
    Client["Browser / HTTP Client"]
    Apache["Apache Web Server"]
    Public["public/index.php<br/>Front Controller"]
    App["Core App Bootstrap"]
    Router["Core Router"]
    Middleware["Middleware<br/>Authentication · CSRF"]
    Controllers["Controllers<br/>Auth · Courses · Lessons<br/>Quizzes · Teaching · Admin"]
    Models["Models<br/>User · Course · Lesson<br/>Enrollment · Quiz · Attempt"]
    Security["Security Services<br/>CSRF · Hash · Sanitizer"]
    Core["Core Services<br/>Request · Response · Session<br/>Validator · View · Database"]
    DB[("MySQL / MariaDB")]

    Client --> Apache --> Public --> App --> Router
    Router --> Middleware --> Controllers
    Controllers --> Models
    Controllers --> Security
    Controllers --> Core
    Models --> Core
    Core --> DB
```

### Layer responsibilities
| Layer | Responsibility |
|---|---|
| `public/` | Web entry point and HTTP request handoff |
| `src/Core/` | Application bootstrap, routing, requests, responses, sessions, validation, views, and database connection |
| `src/Controllers/` | Application workflows and request coordination |
| `src/Models/` | Database queries and persistence operations |
| `src/Middleware/` | Authentication and CSRF request checks |
| `src/Security/` | Password hashing, CSRF token handling, and input sanitization |
| `src/Support/` | Shared support utilities such as flash messages |
| `config/` | Environment-driven application, database, and security settings |
| `database/` | SQL schema and seed data |
| `bin/` | Installation entry point |
| `tests/` | Automated backend checks |
| `storage/logs/` | Application error logs |

---
## Request lifecycle
All application requests are routed through the front controller. The router matches the HTTP method and path, runs the middleware assigned to the route, and dispatches the matching controller action.

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Apache
    participant Front as public/index.php
    participant App as Core App
    participant Router
    participant MW as Middleware
    participant Controller
    participant Model
    participant DB as Database
    participant View

    User->>Apache: HTTP request
    Apache->>Front: Rewrite to front controller
    Front->>App: Bootstrap application
    App->>Router: Register and dispatch routes
    Router->>MW: Execute route middleware
    alt Middleware rejects request
        MW-->>User: Redirect or HTTP error
    else Request is allowed
        MW->>Controller: Dispatch action
        Controller->>Model: Execute application operation
        Model->>DB: PDO prepared query
        DB-->>Model: Result
        Model-->>Controller: Model data
        Controller->>View: Render response
        View-->>User: HTML response
    end
```

For JSON endpoints, the controller can use the response helper instead of rendering a view. Requests that do not match a registered route receive a 404 response.

---
## Application modules
### Core
The `src/Core/` directory contains the framework-level building blocks:

| Class | Responsibility |
|---|---|
| `App` | Loads configuration, sets the timezone, registers error and exception handlers, and starts the session |
| `Controller` | Provides shared view, redirect, back, and JSON helpers |
| `Database` | Provides the PDO database connection |
| `Model` | Base model with common database operations |
| `Request` | Exposes HTTP method, path, input, filtered input, and client IP |
| `Response` | Provides redirect and JSON response helpers |
| `Router` | Registers GET/POST routes, matches route parameters, and runs middleware |
| `Session` | Manages secure sessions and session data |
| `Validator` | Provides fluent input validation rules |
| `View` | Renders templates and layouts and escapes output |

### Controllers
Controllers coordinate application workflows:

- **`AuthController`** — login, registration, and logout.
- **`DashboardController`** — current user's enrollments and quiz attempts.
- **`CourseController`** — course catalog, course details, and enrollment.
- **`LessonController`** — lesson access.
- **`QuizController`** — quiz display, submission, scoring, and results.
- **`TeachController`** — instructor course and lesson operations.
- **`AdminController`** — administrator-only user and course views.

### Models
Models encapsulate data access:
- **`User`** — user lookup, account creation, and password hashing.
- **`Course`** — published courses, instructor relationships, course creation, and updates.
- **`Lesson`** — lessons associated with a course.
- **`Enrollment`** — enrollment checks, idempotent enrollment, and user enrollment listings.
- **`Quiz`** — course quizzes and quiz questions.
- **`Attempt`** — quiz attempt creation and user attempt history.

### Middleware and security services
- `AuthMiddleware` requires an authenticated session.
- `CsrfMiddleware` verifies tokens on state-changing HTTP methods.
- `Csrf` generates and verifies session-backed CSRF tokens.
- `Hash` wraps password hashing and verification.
- `Sanitizer` provides basic input normalization helpers.
- `Flash` stores one-time session messages.

---

## Database design
The schema uses InnoDB tables, `utf8mb4`, foreign-key relationships, and indexes for common lookup paths.

```mermaid
erDiagram
    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        timestamp created_at
    }

    COURSES {
        int id PK
        varchar title
        text description
        int instructor_id FK
        boolean published
        timestamp created_at
    }

    LESSONS {
        int id PK
        int course_id FK
        varchar title
        longtext content
        int position
        timestamp created_at
    }

    ENROLLMENTS {
        int id PK
        int user_id FK
        int course_id FK
        timestamp created_at
    }

    QUIZZES {
        int id PK
        int course_id FK
        varchar title
        text description
        timestamp created_at
    }

    QUIZ_QUESTIONS {
        int id PK
        int quiz_id FK
        text question
        varchar option_a
        varchar option_b
        varchar option_c
        varchar option_d
        char correct_option
    }

    QUIZ_ATTEMPTS {
        int id PK
        int quiz_id FK
        int user_id FK
        int score
        int total
        timestamp created_at
    }

    USERS ||--o{ COURSES : instructs
    USERS ||--o{ ENROLLMENTS : has
    COURSES ||--o{ ENROLLMENTS : receives
    COURSES ||--o{ LESSONS : contains
    COURSES ||--o{ QUIZZES : includes
    QUIZZES ||--o{ QUIZ_QUESTIONS : contains
    USERS ||--o{ QUIZ_ATTEMPTS : makes
    QUIZZES ||--o{ QUIZ_ATTEMPTS : receives
```

### Table overview
| Table | Purpose |
|---|---|
| `users` | Student, instructor, and administrator accounts |
| `courses` | Course information and publication state |
| `lessons` | Ordered lesson content within courses |
| `enrollments` | Student-to-course enrollment records |
| `quizzes` | Quizzes associated with courses |
| `quiz_questions` | Multiple-choice quiz questions and answer options |
| `quiz_attempts` | Submitted quiz scores and totals |

### Relationship and integrity rules
- Each course references an instructor in `users`.
- Lessons and quizzes belong to a course.
- Quiz questions belong to a quiz.
- Enrollments connect users and courses.
- A unique constraint on `(user_id, course_id)` prevents duplicate enrollments.
- Foreign keys use cascading deletes as defined by the schema.
- Indexes support published-course, course-content, quiz, and user-attempt lookups.

---
## Security
Security controls are applied across the request lifecycle, controllers, models, and configuration.

```mermaid
flowchart TD
    Request["Incoming HTTP Request"]
    Route["Route Matching"]
    Auth["Authentication Middleware"]
    CSRF["CSRF Middleware<br/>State-changing methods"]
    Validate["Input Validation"]
    Sanitize["Input Sanitization"]
    Query["PDO Prepared Statements"]
    Authorize["Role and Ownership Checks"]
    Escape["Escape Output<br/>View::escape()"]
    Response["HTTP Response"]
    Log["Error Log<br/>storage/logs/error.log"]

    Request --> Route --> Auth --> CSRF --> Validate --> Sanitize --> Query
    Query --> Authorize --> Escape --> Response
    Request -. "Unhandled error" .-> Log
```

| Security concern | Implementation |
|---|---|
| SQL injection | PDO prepared statements for SQL operations |
| Cross-site scripting (XSS) | Escape rendered output with `View::escape()` |
| Cross-site request forgery (CSRF) | Session-backed token, hidden form field, and middleware verification using `hash_equals()` |
| Password storage | Argon2id through `password_hash()` and `password_verify()` |
| Session fixation | Regenerate the session ID after authentication |
| Session cookie exposure | HTTP-only and SameSite cookie settings; secure flag configurable for HTTPS |
| Unauthorized access | Authentication middleware on protected routes |
| Privilege escalation | Admin role checks and instructor ownership checks |
| Information disclosure | Production debug mode disabled; errors logged rather than displayed |
| Database connection failure | Generic service-unavailable response |
| Clickjacking and MIME sniffing | `X-Frame-Options` and `X-Content-Type-Options` headers |
| Directory listing | Apache `Options -Indexes` |

**Deployment note:** The seeded administrator account is for local development only. Change its password or remove the account before exposing the application to other users. Use HTTPS in production and configure the session cookie's secure flag accordingly.

---
## Requirements
- PHP **8.1 or newer**.
- MySQL or MariaDB with InnoDB support.
- Apache with `mod_rewrite` enabled.
- PHP PDO and the relevant database driver (`pdo_mysql` for MySQL).
- PHP CLI for installation, seeding, and tests.
- XAMPP is suitable for local development on Windows.

---
## Installation
### 1. Place the project in XAMPP
Copy or clone the project into your XAMPP web directory:
```bash
C:\xampp\htdocs\learning-management-system
```

### 2. Start services
Open the XAMPP Control Panel and start:
- Apache
- MySQL

Ensure Apache's rewrite module is enabled.

### 3. Configure the database
Set the database connection values in the environment or in the project's configuration defaults. See [Configuration](#configuration).

### 4. Run the installer
From the project root, execute:

```bash
C:\xampp\php\php.exe bin\install.php
```

The installer reads `database/schema.sql` and creates the database tables using the configured database connection.

### 5. Seed the initial administrator
Run:
```bash
C:\xampp\php\php.exe database\seed.php
```

The seed script creates the initial administrator account if it does not already exist.

### 6. Open the application
Visit:
```bash
http://localhost/learning-management-system/public/
```

If you use a different project folder name, adjust the URL and Apache rewrite configuration to match it.

---
## Configuration
Configuration is separated by responsibility:
| File | Purpose |
|---|---|
| `config/app.php` | Application name, environment, debug mode, base URL, and timezone |
| `config/database.php` | Database driver, host, port, database name, username, password, charset, and collation |
| `config/security.php` | Session name and lifetime, cookie settings, CSRF token name, password algorithm/options, and login-attempt limits |

Environment variables should be used for deployment-specific values rather than committing production secrets.

Typical database environment variables:
```bash
DB_HOST=127.0.0.1
DB_PORT=
DB_NAME=learning_management_system
DB_USER=root
DB_PASS=
```

Use a dedicated database user with only the permissions required by the application in production. Do not commit real credentials to version control.

---
## Database installation and seeding
The database scripts are:
- `database/schema.sql` — creates the LMS tables, constraints, and indexes.
- `database/seed.php` — inserts the initial administrator when it does not already exist.
- `bin/install.php` — executes the schema using the configured database connection.

### Default local administrator
The seed configuration specified for this project is:
| Field | Value |
|---|---|
| Email | `admin@lms.test` |
| Password | `Password123!` |

This is a development credential, not a production password. Change it immediately before any shared or public deployment.

---
## Routes
The following routes are registered by the front controller.
| Method | Route | Access | Purpose |
|---|---|---|---|
| GET | `/` | Public | Home page |
| GET | `/login` | Public | Login form |
| POST | `/login` | Public + CSRF | Authenticate |
| GET | `/register` | Public | Registration form |
| POST | `/register` | Public + CSRF | Create an account |
| GET | `/courses` | Public | Published course catalog |
| GET | `/courses/{id}` | Public | Course details |
| GET | `/dashboard` | Authenticated | Student dashboard |
| GET | `/lessons/{id}` | Authenticated | Lesson details |
| GET | `/quizzes/{id}` | Authenticated | Quiz page |
| POST | `/quizzes/{id}/submit` | Authenticated + CSRF | Submit a quiz attempt |
| GET | `/quizzes/{id}/result/{attemptId}` | Authenticated | View an attempt result |
| POST | `/courses/{id}/enroll` | Authenticated + CSRF | Enroll in a course |
| GET | `/teach` | Authenticated | Instructor workspace |
| POST | `/teach/courses` | Authenticated + CSRF | Create a draft course |
| POST | `/teach/courses/{id}/publish` | Authenticated + CSRF | Publish an owned course |
| POST | `/teach/lessons` | Authenticated + CSRF | Create a lesson |
| GET | `/admin` | Authenticated; admin role | Administrative overview |
| POST | `/logout` | Authenticated + CSRF | End the session |

The route table describes the intended application endpoints. The actual route definitions and middleware assignments are maintained in `public/index.php`.

---
## Testing
Run the backend test suite from the project root:
```bash
php tests/run.php
```
The test runner boots the application and checks core behavior, including:
- Password hash and verification round-trip.
- Rejection of an incorrect password.
- Email validation.
- Required-field validation.

The test environment must have the PHP extensions required by the configured test setup. If the test suite uses SQLite, enable `pdo_sqlite` in the active CLI `php.ini`.

---
## Project structure
```bash
learning-management-system/
├── bin/
│   └── install.php
├── config/
│   ├── app.php
│   ├── database.php
│   └── security.php
├── database/
│   ├── schema.sql
│   └── seed.php
├── public/
│   ├── assets/
│   └── index.php
├── src/
│   ├── Core/
│   │   ├── App.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Router.php
│   │   ├── Session.php
│   │   ├── Validator.php
│   │   └── View.php
│   ├── Controllers/
│   │   ├── AdminController.php
│   │   ├── AuthController.php
│   │   ├── CourseController.php
│   │   ├── DashboardController.php
│   │   ├── LessonController.php
│   │   ├── QuizController.php
│   │   └── TeachController.php
│   ├── Models/
│   │   ├── Attempt.php
│   │   ├── Course.php
│   │   ├── Enrollment.php
│   │   ├── Lesson.php
│   │   ├── Quiz.php
│   │   └── User.php
│   ├── Middleware/
│   │   ├── AuthMiddleware.php
│   │   └── CsrfMiddleware.php
│   ├── Security/
│   │   ├── Csrf.php
│   │   ├── Hash.php
│   │   └── Sanitizer.php
│   └── Support/
│       └── Flash.php
├── tests/
│   └── run.php
├── views/
└── README.md/
```

---
## Development notes
- All PHP source files should declare `strict_types=1`.
- Keep application classes under the `App\` namespace and follow the PSR-4 mapping `App\` → `src/`.
- Keep database access inside models or dedicated data-access code; use PDO prepared statements.
- Validate request data before performing application operations.
- Escape all dynamic values at the output boundary.
- Apply CSRF protection to every state-changing route.
- Keep secrets and environment-specific settings outside version control.
- Ensure `storage/logs/` is writable by the PHP process and is not publicly exposed.

---
## License
No license has been selected for this project yet. Unless and until a license is added, all rights are reserved by the project owner @ahmedmedhat-se.