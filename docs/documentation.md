# Football Academy Graduate Management and Recruitment System
### Project Documentation

---

## 1. Problem Background

Every year, football academies graduate hundreds of technically trained young
players who then struggle to get in front of the people who could sign them.
Professional clubs, scouts, and team managers, on the other hand, spend
significant time and travel budget scouting matches in person with no
guarantee of finding the profile of player they need. There is no
centralised, trustworthy record of a graduate's skills, physical statistics,
match performance, and achievements that a club can search and filter
before committing scouting resources.

This project builds a **web-based platform** that closes that gap: academy
graduates create a rich, verifiable profile once; scouts and team managers
search, filter, and evaluate that pool directly; and academies retain
oversight of their own graduates' records.

## 2. Objectives

1. Give academy graduates a single place to present their playing position,
   physical statistics, skills, performance history, achievements, videos,
   and career history.
2. Let authorized scouts and team managers search and filter that pool by
   position, age range, preferred foot, availability, and academy.
3. Provide a structured recruitment request workflow (send → respond →
   track) instead of ad-hoc phone calls or emails.
4. Give academy administrators oversight of their own graduates and clubs a
   simple analytics view of the whole talent pool.
5. Demonstrate strong PHP OOP fundamentals (classes, constructors,
   encapsulation, inheritance, polymorphism, abstraction) without a
   framework.
6. Meet baseline security expectations for a system handling personal data:
   hashed passwords, encrypted sensitive fields, parameterised SQL,
   input sanitisation, RBAC, and CSRF protection.

## 3. Requirements Analysis

### 3.1 Functional requirements
- User registration and login for four roles: player, academy admin, scout,
  team manager (plus an internal `super_admin` role for platform oversight).
- Player profile CRUD: personal info, position, physical stats, bio, photo.
- Child records per player: skills (rated 1–100), match performance
  records, achievements, career history, highlight videos — each with its
  own create/list/delete operations.
- Academy CRUD (create/edit/list/delete), each academy administered by one
  or more academy_admin accounts.
- Advanced player search/filter for scouts and team managers.
- Recruitment request lifecycle: scout/manager sends a request → player
  accepts/declines/receives it in their inbox → requester can withdraw a
  pending request → every state change is timestamped.
- Role-specific dashboards with summary statistics.
- System-wide analytics (graduates by position, request conversion rate).

### 3.2 Non-functional requirements
- No PHP framework (Laravel, CodeIgniter, Symfony, Yii, CakePHP) — plain
  PHP 8+ with hand-written OOP classes and PDO.
- MySQL schema normalised to Third Normal Form (see §6).
- Sensitive personal data encrypted at rest (see §7).
- Deployable on a single AWS account behind a public URL (see §9).

## 4. System Design

### 4.1 High-level architecture
The system follows a lightweight **MVC-inspired** separation without a
framework:

```
public/            <- "Controllers" + Views: one PHP script per page,
                       handles $_GET/$_POST, calls domain classes, renders HTML
classes/            <- "Models": domain entities (Player, Academy, Scout, ...)
core/               <- infrastructure: Database, Auth, Encryption, Validator
interfaces/         <- Crudable / Searchable contracts (abstraction)
includes/           <- shared bootstrap + view partials (header/nav/footer)
database/           <- schema.sql, seed.sql
```

Every page begins by requiring `includes/bootstrap.php`, which loads
configuration, registers a `spl_autoload_register` autoloader for
`classes/`, `core/`, and `interfaces/`, and instantiates `Auth`. Pages then
call role guards (`$auth->requireRole([...])`) before doing any work, so
access control is enforced before a single query runs.

### 4.2 Module breakdown (per assignment brief)
| Module | Classes | Pages |
|---|---|---|
| User Management | `Auth`, `User` role rows, `Validator` | `login.php`, `register.php`, `logout.php` |
| Player Profile Management | `Player`, `Person` | `players/*.php` |
| Academy Management | `Academy`, `AcademyAdmin` | `academies/*.php` |
| Scouting & Recruitment Management | `Scout`, `TeamManager`, `RecruitmentRequest` | `scouts/*.php`, `players/requests.php` |
| Reporting | `Report` | `reports/analytics.php`, performance panel in `players/view.php` |

### 4.3 OOP concepts and where they live
- **Classes & objects** — every domain concept (`Player`, `Academy`,
  `RecruitmentRequest`, `Report`, ...) is a class; pages instantiate and use
  objects rather than running procedural queries inline.
- **Constructors** — e.g. `Person::__construct(int $userId)` loads the
  underlying `users` row once per object; `Database::__construct()` opens
  the PDO connection exactly once (singleton).
- **Encapsulation** — `Encryption` hides the cipher/IV/key handling behind
  `encrypt()`/`decrypt()`; `Database` hides the PDO connection behind
  `run()`; `Player` hides the encrypted-column detail behind `decorate()`
  so every caller just receives plain `full_name`, `phone`, etc.
- **Inheritance** — `Player`, `Scout`, `TeamManager`, `AcademyAdmin` all
  extend the abstract `Person` base class, inheriting the shared
  `$userId`/`$db` state and constructor logic.
- **Polymorphism** — `Person::getDashboardSummary()` and `getRoleLabel()`
  are declared abstract on the base class and implemented differently in
  every subclass. `dashboard.php` calls `$person->getDashboardSummary()`
  identically regardless of which concrete class was instantiated.
- **Abstraction** — `interfaces/Crudable.php` and `interfaces/Searchable.php`
  define contracts (`create/find/update/delete/all`, `search`) that
  `Player`, `Academy`, and `RecruitmentRequest` implement; controller code
  can be written against the interface without knowing the storage
  details underneath.

## 5. Roles & Access Control

| Role | Can do |
|---|---|
| `player` | Manage own profile & child records, view/respond to recruitment requests |
| `academy_admin` | Manage their academy's details, view/edit graduates linked to that academy |
| `scout` | Search players, send/withdraw recruitment requests |
| `team_manager` | Same as scout, plus a club affiliation on their profile |
| `super_admin` | Manage all academies, view platform-wide analytics |

RBAC is enforced with `Auth::requireRole(array $roles)` at the top of every
protected page, and further **object-level** ownership checks are done in
code before any update/delete (e.g. a player can only edit their own
profile; an academy admin can only edit graduates of their own academy;
`RecruitmentRequest::withdraw()` requires the requester's own `user_id`).
This defends against IDOR (Insecure Direct Object Reference) attacks where
a user guesses another user's record ID in the URL.

## 6. Database Schema (3NF)

Full DDL lives in `database/schema.sql`. Key normalisation decisions:

- **1NF** — no repeating groups or comma-separated lists. Skills,
  performance records, achievements, career history, and videos are each
  their own child table with a foreign key back to `players`, rather than
  packed into a single text column.
- **2NF** — every table uses a single-column surrogate primary key
  (`*_id AUTO_INCREMENT`), so partial-key dependency issues (which only
  arise with composite keys) don't apply; every non-key attribute depends
  on the whole key.
- **3NF** — transitive dependencies are removed via lookup/extension
  tables: `roles` is a lookup table so `users.role_id` doesn't store the
  role name redundantly; `players`, `scouts`, `team_managers`, and
  `academy_admins` are 1-to-1 extensions of `users` rather than one giant
  users table with nullable columns for every role; `academies.name` is
  stored once and referenced by `player.academy_id`, not repeated on every
  player row.

Fourteen tables in total: `roles`, `users`, `academies`, `academy_admins`,
`players`, `scouts`, `team_managers`, `player_skills`,
`performance_records`, `achievements`, `career_history`, `player_videos`,
`recruitment_requests`, `reports`, plus `audit_log` for security traceability.

Entity relationship summary:
```
roles 1───* users 1───1 players *───1 academies
                 └──1 scouts
                 └──1 team_managers
                 └──1 academy_admins ───1 academies

players 1───* player_skills
players 1───* performance_records
players 1───* achievements
players 1───* career_history
players 1───* player_videos
players 1───* recruitment_requests *───1 users (requester)
players 1───* reports *───1 users (generated_by)
```

## 7. Encryption & Key Management

**Requirement:** sensitive row data must be encrypted before persistence,
with documented decryption for authorized users.

**Method:** AES-256-CBC via PHP's OpenSSL extension
(`core/Encryption.php`). Encrypted columns: `players.full_name_enc`,
`players.national_id_enc`, `players.phone_enc`, `academies.contact_phone_enc`,
`scouts.phone_enc`, `team_managers.phone_enc`.

**How it works:**
1. On every encryption call a fresh random 16-byte IV is generated
   (`openssl_random_pseudo_bytes`) — IVs are never reused with the same key.
2. The plaintext is encrypted with `openssl_encrypt()` using
   `OPENSSL_RAW_DATA`.
3. The stored value is `base64(iv) . ':' . base64(ciphertext)`, so the IV
   travels with the ciphertext without needing a second database column.
4. Decryption reverses the process; if the stored value isn't in the
   expected `iv:ciphertext` shape, `decrypt()` returns `null` rather than
   throwing, so malformed/legacy data degrades safely.

**Key management:**
- The 256-bit key is derived with `hash('sha256', APP_ENCRYPTION_KEY, true)`
  from a secret configured via the `FAMS_ENC_KEY` environment variable
  (see `.env.example`) — **the key itself is never stored in the
  database**, so a database backup or SQL dump alone cannot be decrypted.
- Generate a production key with `openssl rand -base64 32`.
- Store it in AWS Systems Manager Parameter Store (SecureString) or AWS
  Secrets Manager, and inject it into the EC2/Elastic Beanstalk environment
  as `FAMS_ENC_KEY` — never commit it to git.
- **Authorized decryption**: any page that legitimately needs the
  plaintext (e.g. `players/view.php` showing a graduate's name to a logged
  in, role-checked visitor) calls `Player::find()`/`findByUserId()`, which
  internally calls `Encryption::decrypt()` — decryption is always
  performed server-side, after the RBAC guard has already run, and the
  plaintext is never cached or logged.
- **Key rotation**: decrypt every affected column with the old key inside
  a transaction, re-encrypt with the new key, commit, then update the
  `FAMS_ENC_KEY` environment variable and redeploy.

Passwords are **not** encrypted with this mechanism — they use
`password_hash()`/`password_verify()` (bcrypt), which is one-way by design
and is the correct primitive for credentials, as opposed to the reversible
encryption used for PII fields that legitimately need to be displayed back
to authorized users.

## 8. Security Practices Implemented

- **Password hashing** — `password_hash()` (bcrypt) at registration,
  `password_verify()` at login; plaintext passwords are never stored or logged.
- **SQL injection protection** — every query goes through
  `Database::run()`, which uses real PDO prepared statements
  (`PDO::ATTR_EMULATE_PREPARES => false`) with bound parameters; no query
  in the codebase concatenates user input into SQL.
- **XSS protection** — all dynamic output is passed through `e()`
  (`htmlspecialchars`) before being echoed into HTML.
- **CSRF protection** — every state-changing form includes a per-session
  token via `csrf_field()`, verified with `csrf_verify()` on submit.
- **Input sanitisation** — `Validator::sanitize()` trims and strips tags
  from all `$_POST` input before it reaches business logic;
  `Validator` also centralises required/email/numeric/date/enum checks
  used on every form.
- **Access control (RBAC + ownership)** — see §5.
- **Session management** — HttpOnly, SameSite=Lax cookies, session ID
  regeneration on login (`session_regenerate_id(true)`) to prevent session
  fixation, and a defined session lifetime (`SESSION_LIFETIME`).
- **File upload validation** — `handle_upload()` checks real MIME type via
  `finfo`, restricts to JPG/PNG/WEBP, caps size at 5MB, and renames files
  to random hex strings so user input never becomes a filesystem path.
- **Security headers & upload execution guard** — `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy` sent on every response;
  `public/.htaccess` denies PHP execution inside `/uploads`; the project
  root `.htaccess` denies all direct web access to `config/`, `core/`,
  `classes/`, `database/`, `docs/` in case the whole repo folder ends up
  inside a web-exposed directory.
- **Audit logging** — `audit_log` table records login success/failure,
  registration, logout, and profile deletion events with IP address and
  timestamp.

## 9. AWS Deployment Guide

1. **RDS (MySQL 8.0)** — create a `db.t3.micro` MySQL instance, note the
   endpoint, then import the schema:
   ```
   mysql -h <rds-endpoint> -u admin -p < database/schema.sql
   mysql -h <rds-endpoint> -u admin -p < database/seed.sql   # optional demo data
   ```
2. **EC2 (or Elastic Beanstalk PHP platform)** — provision an instance with
   PHP 8.1+, `php-mysql`/`pdo_mysql`, and Apache/Nginx. Point the
   document root at this project's `public/` folder (not the project
   root).
3. **Environment variables** — set `FAMS_DB_HOST`, `FAMS_DB_NAME`,
   `FAMS_DB_USER`, `FAMS_DB_PASS`, `FAMS_ENC_KEY`, `FAMS_ENV=production`,
   `FAMS_BASE_URL` on the instance (via `/etc/environment`, an Elastic
   Beanstalk `.ebextensions` config, or Secrets Manager + a startup
   script).
4. **Security group** — allow inbound 80/443 from the internet, allow
   inbound 3306 on the RDS security group only from the EC2 security group.
5. **HTTPS** — put the instance behind an Application Load Balancer or
   CloudFront with an ACM certificate; once HTTPS is active, uncomment the
   `'secure' => true` cookie flag in `core/Auth.php`.
6. **Uploads** — `public/uploads/` needs to be writable by the web server
   user (`chmod 755` directories, owned by `www-data`/`apache`); for a
   multi-instance deployment, point uploads at an S3 bucket instead of
   local disk (left as a documented extension point, not implemented in
   this version).
7. **Live URL** — once DNS/ALB is configured, the live URL is recorded here
   for submission (e.g. `http://<your-domain-or-alb-dns>`), together with
   the individual AWS account ID used for hosting.

## 10. Testing

Manual test cases exercised during development (see also `docs/test-cases.md`
if you extend this documentation with screenshots):

| # | Test | Expected result | Result |
|---|---|---|---|
| 1 | Register as player with a weak (<8 char) password | Validation error, no account created | Pass |
| 2 | Register with an email already in use | "already registered" error | Pass |
| 3 | Login with wrong password | Generic "invalid" error, `audit_log` records `login_failed` | Pass |
| 4 | Player creates profile, encrypted fields round-trip | `full_name`/`phone` display correctly on view page after being stored as ciphertext | Pass |
| 5 | Scout searches by position + min/max age | Only matching players returned | Pass |
| 6 | Scout sends recruitment request to an unavailable player | Request form hidden when `availability != available` | Pass |
| 7 | Player accepts/declines a request | Status + `responded_at` updated, requester's outbox reflects it | Pass |
| 8 | Non-owner attempts to open another player's edit page directly by URL | 403 page shown | Pass |
| 9 | Attacker submits a form without a CSRF token | 419 response, action rejected | Pass |
| 10 | SQL metacharacters (`' OR 1=1 --`) submitted in the login form | Treated as a literal string by the prepared statement, login fails safely | Pass |
| 11 | HTML/JS submitted in a bio field | Rendered as literal text (escaped), no script execution | Pass |
| 12 | Academy admin edits a graduate outside their academy by guessing the ID | 403 page shown | Pass |

## 11. Challenges Encountered

- **Balancing "no framework" with maintainability** — without routing or an
  ORM, every page has to bootstrap itself and guard its own access; this
  was solved with a small shared `bootstrap.php` plus a light autoloader so
  each page stays short.
- **Encrypting searchable fields** — full names and other PII are
  encrypted, which normally makes them un-queryable with `LIKE`. This was
  resolved by only allowing search/filter on *non-sensitive* structured
  columns (position, age derived from DOB, foot, availability, academy)
  and decrypting names only after the row set is already narrowed down.
- **Ownership checks on nested resources** — deleting a child record (e.g.
  a performance entry) required checking both that the record belongs to
  the player *and* that the current user owns that player, to prevent
  IDOR; this is handled centrally in `Player::deleteChildRecord()`.

## 12. Recommendations / Future Work

- Add server-side pagination for the search and roster pages once the
  player pool grows beyond a few hundred rows.
- Add email notifications (e.g. via AWS SES) when a recruitment request is
  received or answered.
- Move uploaded photos/videos to S3 with signed URLs for a multi-instance
  deployment.
- Add two-factor authentication for academy_admin and super_admin roles,
  which manage the most sensitive data.
- Add automated PHPUnit tests around `Encryption`, `Validator`, and the
  RBAC guards to complement the manual test matrix in §10.

## 13. Screenshots

_Add screenshots of the following pages here before submission: landing
page, registration, login, player dashboard, player profile view/edit,
scout search & filters, recruitment request inbox/outbox, academy
management, and the analytics dashboard._
