# 🏨 NivaasBook — Containerized PHP & MySQL Hotel Booking System

A full-stack hotel booking web application containerized with **Docker** and **Docker Compose** (`PHP 8.2-Apache` + `MySQL 8.0`), featuring automated database schema initialization and a **GitHub Actions CI** build-verification pipeline.

## 🛠️ DevOps & Tech Stack
- **Containerization & Orchestration:** Docker (`php:8.2-apache`), Docker Compose
- **Database Automation:** MySQL 8.0 with auto-seeded `database-setup.sql` via `docker-entrypoint-initdb.d`
- **CI/CD:** GitHub Actions (Automated multi-container build & HTTP availability check)
- **Application Stack:** PHP, MySQL, HTML, CSS, JavaScript

## ⚡ Quick Start (Run with Docker)
```bash
git clone https://github.com/Ranjanakc6/NivaasBook-hotel-booking-system.git
cd NivaasBook-hotel-booking-system
docker compose up -d --build
```
- **Web Application:** `http://localhost:8081`

## 🔄 CI/CD Verification
On every push to `main`, GitHub Actions automatically builds the PHP-Apache image, spins up the MySQL 8.0 container, initializes the database tables, and verifies HTTP `200` availability.
