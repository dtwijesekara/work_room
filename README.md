# Workroom

**AI Projects and Services Freelancing Platform**  
PUSL2019 – Information Management and Retrieval | Coursework C1

Workroom is a coursework web application for publishing AI-related projects, comparing freelancer proposals and managing assignments, simulated payments, reviews and complaints. It uses a relational database and a rule-based skill-matching procedure; it does not use a trained AI model or process real payments.

## Features
- Public project, freelancer and service catalogue pages with search.
- Client workspace: publish projects, compare proposals, find matching freelancers and accept a proposal.
- Freelancer workspace: maintain skills, submit proposals and track assignments.
- Assignment lifecycle: simulated payment records, completion, reviews and complaints.
- Administrator: account status, complaint handling and catalogue maintenance.
- Manager: platform statistics and reports. Support Agent: read-only complaints.

## Technology stack
HTML, CSS, JavaScript (hash-based navigation); PHP with PDO and sessions; MySQL 8 or MariaDB 10.6+ (intended compatibility); Apache/XAMPP for local development. No frontend framework or external AI API is required.

## Repository structure
```text
frontend/                 HTML, CSS and JavaScript
backend/api/index.php     JSON API routes
backend/config/           Connection code and example configuration
database/                Main SQL, authentication migration, staff provisioning
tests/                   SQL integrity queries and isolated UI tests
API_CONTRACT.md            API documentation
TESTING.md                 Verification status and live test checklist
TEAM_ALLOCATION.md         Proposed group responsibilities
CHANGES.md                 Revision notes
```

## Local installation (Windows / XAMPP)
1. Clone or extract the repository into `C:\xampp\htdocs\workroom_revised`.
2. Start Apache and MySQL in XAMPP. Back up any existing database. **The main SQL script drops and recreates `ai_freelance_platform`. Do not import over data you need.**
3. In phpMyAdmin, import `database/ai_freelance_platform.sql`, then `database/migrations/001_auth_accounts.sql`. Check both for errors.
4. From the project root, copy the example configuration:
   ```bat
   copy backend\config\config.example.php backend\config\config.php
   ```
   Edit the local file for your database credentials and port. Keep it private. The default root/empty-password fallback is for local XAMPP only. Debug defaults to false.
5. Visit `http://localhost/workroom_revised/backend/api/index.php?route=health` and confirm `success: true`.
6. Visit `http://localhost/workroom_revised/frontend/` using Apache, not file://. Register a new client and freelancer. Seeded profiles do not automatically have passwords. Check that registration creates an `auth_account` row.
7. To provision an existing seeded staff account, run from the project root:
   ```bat
   C:\xampp\php\php.exe database\provision_staff.php nadeesha.p@aifreelance.lk
   ```
   Enter a new local demonstration password of at least 12 characters, followed by Enter. Input may be visible. Repeat for `menaka.s@aifreelance.lk` to create a manager login. Do not commit passwords.

## Verification
See [TESTING.md](TESTING.md) for the actual verification record and pending live cases. Syntax checks and isolated UI tests with mocked API responses are not evidence of live database integration. A previously reported local registration/login issue (empty `auth_account`) remains unresolved unless the group has verified a fix. Run the full workflow on XAMPP before submission.

## Scope and limitations
Payment recording is simulated. Matching ranks active freelancers by skill overlap, availability of a service rate, average rating and name. The project does not include messaging, file delivery, semantic search, real payment processing or production deployment. Transaction locking protects intended procedure paths; privileged direct SQL writes may bypass workflow assumptions.

## Contributors
See [TEAM_ALLOCATION.md](TEAM_ALLOCATION.md) for proposed responsibilities. Replace these with verified member names and actual contributions in the submitted report. Follow the university's AI-use and attribution requirements.

## Academic use
Coursework repository. No open-source licence has been selected. Do not publish private credentials, personal information or unapproved coursework material.
