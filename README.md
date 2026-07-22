# Football Academy Graduate Management & Recruitment System

A framework-free PHP (OOP) + MySQL web application connecting football
academy graduates with scouts and team managers for recruitment.

Full write-up (problem background, objectives, design, 3NF schema,
encryption/key management, security controls, testing, AWS deployment,
challenges, recommendations) is in **[docs/documentation.md](docs/documentation.md)**.

## Requirements
- PHP 8.1+ with `pdo_mysql`, `openssl`, `fileinfo` extensions enabled
- MySQL 8.0+ (or MariaDB 10.5+)
- A local web server: PHP's built-in server is enough for development

## Project structure
```
config/     app configuration (DB, encryption key, session)
core/       Database (PDO singleton), Auth, Encryption, Validator
classes/    domain models: Person (abstract), Player, Scout, TeamManager,
            AcademyAdmin, Academy, RecruitmentRequest, Report
interfaces/ Crudable, Searchable contracts
includes/   bootstrap.php, shared header/nav/footer, helper functions
database/   schema.sql (3NF DDL), seed.sql (demo data)
public/     the actual web root — point your server here
docs/       full project documentation
```

## Local setup (VS Code)

1. **Open the folder** `football-academy-system` in VS Code.

2. **Create the database:**
   ```bash
   mysql -u root -p -e "CREATE DATABASE football_academy_system"
   mysql -u root -p football_academy_system < database/schema.sql
   ```
   Optionally load demo data (after generating a real bcrypt hash — see
   `database/generate_seed_hash.php` and the note inside `seed.sql`):
   ```bash
   mysql -u root -p football_academy_system < database/seed.sql
   ```

3. **Configure environment variables.** Copy `.env.example` to `.env` for
   your own reference and export the same variables in your shell (plain
   PHP does not auto-load `.env` files — either export them, set them in
   your OS, or add a two-line loader to `config/config.php` if you install
   a dotenv package). At minimum set:
   ```bash
   export FAMS_DB_HOST=127.0.0.1
   export FAMS_DB_NAME=football_academy_system
   export FAMS_DB_USER=root
   export FAMS_DB_PASS=yourpassword
   export FAMS_ENC_KEY=$(openssl rand -base64 32)
   ```

4. **Run the built-in PHP server from the `public/` folder:**
   ```bash
   cd public
   php -S localhost:8000
   ```
   Visit `http://localhost:8000`.

5. **Recommended VS Code extensions:** PHP Intelephense, MySQL (by
   cweijan or similar), and the built-in PHP debugger (Xdebug) if you want
   to step through requests.

## Demo accounts
If you loaded `seed.sql`, the demo password for every account is
`Passw0rd!` — **but regenerate a real bcrypt hash first** with:
```bash
php database/generate_seed_hash.php
```
and paste the output into `seed.sql` in place of the placeholder hashes,
since bcrypt hashes are salted per-install and the ones committed here are
illustrative only.

| Username | Role |
|---|---|
| admin | super_admin |
| academy1 | academy_admin |
| scout1 | scout |
| manager1 | team_manager |
| player1 | player |

## Deploying to AWS
See **§9 AWS Deployment Guide** in `docs/documentation.md` for the full
RDS + EC2/Elastic Beanstalk walkthrough, security group setup, and HTTPS
notes.

## Security notes
See **§7 Encryption & Key Management** and **§8 Security Practices** in
`docs/documentation.md`. In short: passwords are bcrypt-hashed, sensitive
PII columns are AES-256-CBC encrypted with a key kept outside the database,
all queries are parameterised, all output is escaped, and every
state-changing form is CSRF-protected.
