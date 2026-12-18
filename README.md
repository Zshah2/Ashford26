
# Ashford University | Academic Management System

**Computer Science Capstone Project — SUNY Old Westbury, 2026**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white)
![AWS](https://img.shields.io/badge/AWS-EC2-232F3E?style=flat-square&logo=amazonaws&logoColor=white)
![Project](https://img.shields.io/badge/Project-Senior_Capstone-163B65?style=flat-square)

## Project Overview

Ashford University is a comprehensive full-stack academic management system designed to simulate the operations of a modern university.

The platform integrates student services, faculty operations, administrative management, academic scheduling, and institutional reporting into a centralized, role-based web application.

Developed as a senior Computer Science capstone project at SUNY Old Westbury, the system demonstrates practical applications of software engineering, relational database design, cybersecurity principles, and cloud infrastructure.

---

## Key Highlights

- Four dedicated role-based academic portals.
- Centralized university management system.
- Undergraduate and graduate academic management.
- Automated course registration and eligibility validation.
- Academic degree audits and transcript generation.
- Faculty attendance, grading, and advising workflows.
- Course scheduling and conflict validation.
- Relational database design and normalization.
- Role-based authentication and authorization.
- AWS EC2 deployment configuration.

---

## System Modules

### Student Portal

- View academic dashboards and student information.
- Browse departments, courses, and the master schedule.
- Register for and drop eligible courses.
- View grades, transcripts, and academic progress.
- Access degree audits and graduation requirements.
- Manage academic advising appointments.
- View registration holds and course prerequisites.

### Faculty Portal

- View assigned courses and teaching schedules.
- Access student rosters.
- Manage student attendance and grades.
- Review student academic information.
- Manage academic advising and appointments.
- Submit attendance and grade correction requests.

### Administrator Portal

- Manage university user accounts.
- Manage departments, courses, majors, and minors.
- Configure academic programs and degree requirements.
- Manage course sections and the master schedule.
- Configure prerequisites and registration periods.
- Manage student holds and enrollments.
- Review administrative requests and exceptions.
- Control authorized administrative operations.

### Statistics Staff Portal

- Access authorized institutional statistics.
- Analyze student enrollment trends.
- Review academic performance and grade summaries.
- View department-level reports.
- Analyze course enrollment and section utilization.
- Maintain read-only access to authorized information.

---

## Technology Stack

| Component | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP 8.1+ |
| Database | MySQL 8 |
| Database Connectivity | PHP PDO |
| Web Server | Apache |
| Cloud Infrastructure | AWS EC2 |
| Operating System | Linux |
| Version Control | Git and GitHub |
| Database Modeling | ERD, Relational Schema, 3NF |

---

## System Architecture

The application follows a centralized web application architecture with separate role-based modules connected to a shared relational database.

```text
                  Web Browser
                       |
              Apache Web Server
                       |
               PHP Application
                       |
    +----------+-------+-------+----------+
    |          |               |          |
 Student    Faculty          Admin    Statistics
 Portal     Portal           Portal      Portal
    |          |               |          |
    +----------+-------+-------+----------+
                       |
               Database Layer
                   (PDO)
                       |
                 MySQL Database
```

---

## Database Architecture

The relational database supports academic and administrative operations through structured entities and relationships.

Key database design principles include:

- Third Normal Form (3NF).
- Primary and foreign key relationships.
- Referential integrity.
- Academic record consistency.
- Structured course and program relationships.
- Database views and reusable queries.
- Separation of authentication and academic information.

The repository contains the database schema and applicable migrations without private academic records or user credentials.

---

## Security & Business Logic

The system incorporates application-level security controls and academic business rules.

### Security Controls

- Role-based access control (RBAC).
- Password hashing and authentication.
- Session-based access management.
- Account lockout mechanisms.
- Authorized administrative permissions.
- Read-only statistics staff access.
- Environment-based credential configuration.

### Academic Business Rules

- Course prerequisite validation.
- Registration and add/drop deadlines.
- Student credit limit enforcement.
- Course capacity validation.
- Schedule conflict prevention.
- Duplicate enrollment prevention.
- Academic hold restrictions.
- Undergraduate and graduate course eligibility.

---

## Repository Structure

```text
Ashford26/
|
|-- admin/          Administrator portal
|-- faculty/        Faculty portal
|-- student/        Student portal
|-- statstaff/      Statistics staff portal
|-- database/       Database schema and migrations
|-- assets/         Stylesheets, scripts and images
|-- config/         Application configuration
|-- includes/       Shared application components
|-- public/         Public-facing resources
|-- .env.example    Environment configuration template
|-- DEPLOY.txt      Deployment documentation
|-- README.md       Project documentation
```

---

## Installation & Configuration

### Requirements

- PHP 8.1 or later with PDO MySQL.
- MySQL 8 or a compatible MariaDB release.
- Apache or PHP-FPM behind a web server.
- Git.

### Clone the Repository

```bash
git clone https://github.com/Zshah2/Ashford26.git
cd Ashford26
```

### Environment Configuration

Create the local environment configuration:

```bash
cp .env.example .env
chmod 600 .env
```

Configure the database connection and mail settings using your own private credentials.

Never commit the `.env` file or private database credentials to GitHub.

### Database Setup

The database schema is available at:

```text
database/schema.sql
```

Review the schema and applicable migrations before initializing the database.

The repository intentionally excludes private academic records, user accounts, and database exports.

Back up existing databases before applying migrations. Only apply migrations required by the installed schema version.

### Local Server

Configure the web server to serve the application and restrict public access to configuration and database files.

Use the installer only for a new, empty database. Disable or remove the installer after creating the initial administrator account.

---

## Cloud Deployment

The application was prepared for deployment using AWS EC2 and a Linux-based web server environment.

Deployment considerations include:

- Apache web server configuration.
- PHP and MySQL integration.
- Environment-based application configuration.
- HTTPS and SSL configuration.
- Restricted database access.
- Secure credential management.

Additional deployment information is available in [DEPLOY.txt](DEPLOY.txt).

A publicly accessible live demonstration is not currently available.

---

## Engineering Experience

This project provided practical experience in:

- Full-stack software development.
- Software requirements engineering.
- Relational database architecture.
- Academic business logic implementation.
- Authentication and authorization.
- Software testing and debugging.
- Cloud deployment and infrastructure.
- Technical documentation.
- Team leadership and collaboration.

---

## Academic Project Information

| Category | Details |
|---|---|
| Institution | SUNY Old Westbury |
| Program | Computer Science |
| Project Type | Senior Capstone |
| Year | 2026 |
| Development | Collaborative Team Project |
| My Role | Team Leader & Backend Developer |

---

## Disclaimer

Ashford University is a demonstration academic management system developed for educational purposes. It is not affiliated with or operated by an actual university.

Private credentials and academic database records are intentionally excluded from this public repository.

---

**Designed and developed as a Computer Science Senior Capstone Project at SUNY Old Westbury.**
