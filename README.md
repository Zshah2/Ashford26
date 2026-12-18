<p align="center">
  <img src="./ashford-banner.svg" alt="Ashford University" width="100%">
</p>

<p align="center">
  <strong>Computer Science Senior Capstone — SUNY Old Westbury, 2026</strong>
</p>

# Ashford University | Academic Management System

**Computer Science Senior Capstone — SUNY Old Westbury, 2026**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square)
![AWS](https://img.shields.io/badge/AWS-EC2-232F3E?style=flat-square)
![Project](https://img.shields.io/badge/Project-Senior_Capstone-163B65?style=flat-square)

## Project Overview

Ashford University is a full-stack academic management system designed to simulate university operations through a centralized, secure, role-based web application.

The system integrates academic registration, faculty operations, administrative management, and institutional reporting.

## Key Features

| Portal | Functionality |
|---|---|
| Student | Course registration, transcripts, degree audits, academic advising |
| Faculty | Class rosters, attendance, grading, advising |
| Administrator | User management, academic programs, scheduling, access permissions |
| Statistics Staff | Read-only institutional statistics and academic reporting |

## Technical Highlights

- Role-based access control (RBAC).
- Relational database architecture and Third Normal Form (3NF).
- Automated prerequisite and registration validation.
- Course capacity, credit limit, and scheduling conflict enforcement.
- Undergraduate and graduate degree requirement management.
- Password hashing, session management, and account lockout.
- AWS EC2 deployment configuration.

## Technology Stack

| Category | Technologies |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP, PDO |
| Database | MySQL |
| Infrastructure | AWS EC2, Linux, Apache |
| Development | Git, GitHub, VS Code |

## My Contributions

**Team Leader & Backend Developer**

- Led project planning and team coordination.
- Developed backend functionality and academic business logic.
- Designed and maintained relational database structures.
- Implemented authentication and authorization controls.
- Conducted system testing, debugging, and deployment configuration.
- Contributed to technical documentation and system requirements.

## Installation

### Requirements

- PHP 8.1+ with PDO MySQL
- MySQL 8 or compatible MariaDB
- Apache or PHP-FPM

### Configuration

```bash
git clone https://github.com/Zshah2/Ashford26.git
cd Ashford26
cp .env.example .env
chmod 600 .env
```

Configure private database and mail credentials in `.env`.

The database schema is available in `database/schema.sql`. Review applicable migrations before initializing or updating an existing database.

Serve the project root using a supported web server. Use the installer only for a new, empty database and disable it after creating the initial administrator account.

Private credentials, user accounts, and academic database exports are intentionally excluded.

## Project Status

- Senior capstone development completed.
- AWS EC2 deployment configuration prepared.
- Public live demonstration currently unavailable.

---

**Developed as a Computer Science Senior Capstone Project at SUNY Old Westbury.**


## Project Showcase

Screenshots from the capstone user manual (December 2026). Account information and individual academic details have been hidden for public presentation. Statistics represent a captured demonstration dataset, not current live data.

### Public Website

![Ashford University public website](docs/screenshots/public-website.png)

<details>
<summary>View login screen</summary>

<img src="docs/screenshots/login.png" alt="Role-based login screen" width="340">

</details>

### Academic Portals

| Student Dashboard | Faculty Dashboard |
|---|---|
| [![Student dashboard](docs/screenshots/student.png)](docs/screenshots/student.png) | [![Faculty dashboard](docs/screenshots/faculty.png)](docs/screenshots/faculty.png) |

| Administrator Dashboard | Statistics Staff — Enrollment Analytics |
|---|---|
| [![Administrator dashboard](docs/screenshots/admin.png)](docs/screenshots/admin.png) | [![Enrollment analytics](docs/screenshots/statistics.png)](docs/screenshots/statistics.png) |

<details>
<summary>View course registration and academic management</summary>

### Course Registration

![Student course registration](docs/screenshots/registration.png)

### Academic Management

![Administrator course catalog](docs/screenshots/academic-management.png)

</details>
