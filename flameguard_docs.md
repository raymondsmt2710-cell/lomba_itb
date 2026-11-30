# FlameGuard: Community-Based Forest Fire Reporting and Mitigation Platform

## Technical Documentation v1.0

> **Team Ctrl Alt Delete** — STACK 2026  
> Farel Yamotaro Hia (Leader), Raymond Ganda Pasaoran Simarmata, Gideon Finsus Siburian  
> **Case 2:** Stronger Communities and Everyday Services

---

## Table of Contents

1. [Website Infrastructure Overview](#1-website-infrastructure-overview)
   - 1.1 [Architecture Summary](#11-architecture-summary)
   - 1.2 [Technology Stack](#12-technology-stack)
   - 1.3 [Directory Structure](#13-directory-structure)
   - 1.4 [Database Schema](#14-database-schema)
   - 1.5 [API Endpoints](#15-api-endpoints)
   - 1.6 [Haversine Distance Logic](#16-haversine-distance-logic)
   - 1.7 [Security Measures](#17-security-measures)
2. [Complete User Workflow](#2-complete-user-workflow)
   - 2.1 [Public Flow — Resident Reporting](#21-public-flow--resident-reporting)
   - 2.2 [Coordinator Flow — Verification & Response](#22-coordinator-flow--verification--response)
   - 2.3 [Equipment Dispatch Flow](#23-equipment-dispatch-flow)
   - 2.4 [Status Lifecycle](#24-status-lifecycle)
3. [Step-by-Step Demonstration Guide](#3-step-by-step-demonstration-guide)
   - 3.1 [Environment Setup](#31-environment-setup)
   - 3.2 [Database Initialization](#32-database-initialization)
   - 3.3 [Starting the Application](#33-starting-the-application)
   - 3.4 [Demo Scenario Walkthrough](#34-demo-scenario-walkthrough)
4. [Production Deployment Instructions](#4-production-deployment-instructions)
   - 4.1 [Server Requirements](#41-server-requirements)
   - 4.2 [Apache Deployment](#42-apache-deployment)
   - 4.3 [Nginx Deployment](#43-nginx-deployment)
   - 4.4 [Database Production Setup](#44-database-production-setup)
   - 4.5 [SSL/HTTPS Configuration](#45-sslhttps-configuration)
   - 4.6 [Environment Variables](#46-environment-variables)
   - 4.7 [Post-Deployment Checklist](#47-post-deployment-checklist)

---

## 1. Website Infrastructure Overview

### 1.1 Architecture Summary

FlameGuard follows a traditional server-rendered PHP architecture with progressive JavaScript enhancements for the interactive map. The application separates concerns into three layers:

```
┌────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                   │
│  Tailwind CSS  ·  Leaflet.js + OpenStreetMap  ·  HTML  │
│           (public/index.php, coordinator/*)              │
├────────────────────────────────────────────────────────┤
│                    APPLICATION LAYER                    │
│  PHP 8.x  ·  PDO Prepared Statements  ·  REST API     │
│           (api/, includes/, config/)                    │
├────────────────────────────────────────────────────────┤
│                      DATA LAYER                        │
│  MySQL 5.7+ / MariaDB 10.3+  ·  InnoDB Engine         │
│           (database/schema.sql)                         │
└────────────────────────────────────────────────────────┘
```

**Key Design Decisions:**

- **No JavaScript framework** — vanilla JS keeps the bundle lightweight for rural connectivity.
- **No user accounts for reporters** — residents submit without registration to minimize friction.
- **Server-side Haversine** — nearest-post calculation runs on submit, not in the browser.
- **PDO prepared statements exclusively** — all database queries are parameterized to prevent SQL injection.

### 1.2 Technology Stack

| Component        | Technology                        | Purpose                                       |
|------------------|-----------------------------------|-----------------------------------------------|
| **Backend**      | PHP 8.0+                          | Server-side logic, routing, authentication    |
| **Database**     | MySQL 5.7+ / MariaDB 10.3+       | Persistent storage with InnoDB engine          |
| **DB Access**    | PDO with prepared statements      | Secure, parameterized database queries         |
| **Frontend CSS** | Tailwind CSS (CDN)                | Responsive, utility-first styling              |
| **Maps**         | Leaflet.js 1.9.4 + OpenStreetMap  | Interactive maps with no API key required       |
| **Distance**     | Haversine formula (PHP)           | Great-circle distance for nearest-post lookup  |
| **Auth**         | PHP sessions + bcrypt             | Coordinator login with secure password hashing |

### 1.3 Directory Structure

```
flameguard/
├── .htaccess                    # Root rewrite rules (Apache)
├── router.php                   # PHP built-in server router (dev only)
├── README.md                    # Project readme
├── flameguard_docs.md           # This documentation file
│
├── config/
│   ├── app.php                  # Application constants (upload limits, map defaults)
│   └── database.php             # PDO connection factory (singleton)
│
├── includes/
│   ├── helpers.php              # Shared utilities (escaping, time, file upload)
│   ├── auth.php                 # Session management, login/logout, CSRF tokens
│   ├── haversine.php            # Haversine formula + nearest-post finder
│   ├── ui.php                   # UI bootstrap — requires every module below
│   └── ui/
│       ├── copy.php             # Every human-facing string (tone lives here)
│       ├── icons.php            # Inline SVG icon set (no icon font)
│       ├── illustrations.php    # Hero landscape + feature scenes
│       ├── logo.php             # Camera-lens flame mark (4 colour variants)
│       ├── shell.php            # Head, navigation, footer, page header
│       ├── components.php       # Card, alert, empty state, table, badges, stats
│       ├── fields.php           # Form field builders
│       └── map.php              # Leaflet bootstrap + map legend
│
├── api/
│   ├── submit_report.php        # POST — submit fire report (public)
│   ├── get_reports.php          # GET  — fetch all reports + posts as JSON
│   ├── get_equipment.php        # GET  — fetch equipment for a post
│   ├── update_status.php        # POST — change report status (auth required)
│   └── dispatch_equipment.php   # POST — dispatch equipment (auth required)
│
├── public/
│   ├── .htaccess                # Public directory rewrite rules
│   ├── index.php                # Main public page (map + report form)
│   ├── js/
│   │   └── app.js               # Map logic, form handling, GPS, auto-refresh
│   ├── css/
│   │   ├── flameguard.php       # Concatenates + caches the layer files
│   │   ├── MANIFEST.css         # Documents the cascade order
│   │   └── layers/
│   │       ├── 01-tokens.css            # Colour, type, space, radius, shadow
│   │       ├── 02-base.css              # Reset and element defaults
│   │       ├── 03-layout.css            # Container, grid, stack, split
│   │       ├── 04-typography.css        # Type scale helpers
│   │       ├── 05a-components-core.css  # Buttons, cards, badges, forms, nav
│   │       ├── 05b-components-extras.css# Icons, alerts, empty states, headers
│   │       ├── 06a-patterns-core.css    # Hero, map, tiles, equipment, login
│   │       ├── 06b-patterns-extras.css  # Auth back link, refinements
│   │       └── 07-utilities.css         # Helpers and print
│   └── uploads/                 # Uploaded report photos (created at runtime)
│
├── coordinator/
│   ├── login.php                # Coordinator login form
│   ├── logout.php               # Session destruction
│   ├── dashboard.php            # Reports overview, stats, map, equipment stock
│   └── report.php               # Single report detail + status update + dispatch
│
└── database/
    ├── schema.sql               # Full DDL for all 5 tables
    ├── seed.sql                 # Synthetic demo data (3 posts, 7 reports)
    └── generate_hash.php        # CLI tool to generate bcrypt password hashes
```

**Frontend architecture — two rules:**

1. **Pages compose, they do not build.** A page calls `fgCard()`, `fgTable()`,
   `fgEmptyState()`, `fgField()` — it never hand-writes a card or a form row.
   Adding a page means composing existing parts, so the theme applies for free.
2. **Wording is code, and it lives in one place.** Every user-facing string sits
   in `includes/ui/copy.php`. Change the tone there and it changes everywhere;
   swap the values for Indonesian later without touching a single template.

**Why the CSS is split and served by PHP:** the layer files stay separate so the
design system is readable, but `public/css/flameguard.php` concatenates them into
one cached response. A chain of `@import` statements would add blocking
round-trips, which contradicts the abstract's stated constraint of weak rural
connectivity.

**The logo — “the lens is the flame”.** A camera lens is a ring with an aperture
inside; a flame is a ring of light with a bright core. The mark draws one shape
that reads as both, so it says *photo* and *fire* in a single silhouette. It is
inline SVG with four colour variants driven by CSS custom properties:

| Variant | Use |
|---|---|
| `auto` | Default — follows `--logo-*` variables (paper navbar) |
| `light` | White barrel, ember flame — dark backgrounds |
| `dark` | Ink barrel — light backgrounds |
| `mono` | Single ink flame glyph — favicons, print, one-colour contexts |

`fgBrandMark()` wraps it in the sized `.brand-mark` container; `fgLogo()` returns
the bare SVG. `public/favicon.svg` is the same mark at 64×64 with more padding
so it survives 16px browser tabs.

### 1.4 Database Schema

The database consists of **5 tables** with foreign key relationships:

```
┌─────────────────┐     ┌──────────────────┐     ┌───────────────┐
│  coordinators    │     │ community_posts   │     │  equipment    │
│─────────────────│     │──────────────────│     │───────────────│
│ id (PK)         │     │ id (PK)          │◄────│ id (PK)       │
│ username        │     │ name             │     │ post_id (FK)  │
│ password (hash) │     │ latitude         │     │ item_name     │
│ full_name       │     │ longitude        │     │ quantity      │
│ email           │     │ address          │     └───────────────┘
│ created_at      │     │ created_at       │
└─────────────────┘     └──────────────────┘
        │                       │       │
        │                       │       │
        ▼                       ▼       │
┌──────────────────────┐  ┌─────────────────────────┐
│   fire_reports       │  │  dispatched_equipment    │
│──────────────────────│  │─────────────────────────│
│ id (PK)              │  │ id (PK)                 │
│ reporter_name        │◄─│ report_id (FK)          │
│ reporter_phone       │  │ post_id (FK)            │
│ latitude             │  │ equipment_id (FK)       │
│ longitude            │  │ quantity_sent           │
│ severity (enum)      │  │ dispatched_at           │
│ description          │  │ dispatched_by (FK)      │
│ photo_path           │  └─────────────────────────┘
│ status (enum)        │
│ nearest_post_id (FK) │
│ distance_km          │
│ created_at           │
│ updated_at           │
└──────────────────────┘
```

**Table Details:**

| Table                   | Records (seed) | Purpose                                              |
|-------------------------|:--------------:|-------------------------------------------------------|
| `coordinators`          |       3        | Login accounts for coordinators/admins                 |
| `community_posts`       |       3        | Fire-care equipment stations with GPS coordinates      |
| `equipment`             |      18        | Equipment inventory per post (6 items × 3 posts)       |
| `fire_reports`          |       7        | Submitted fire sightings with status tracking          |
| `dispatched_equipment`  |       6        | Log of equipment sent from posts to report locations   |

**Key Enums:**

- **Severity:** `low`, `medium`, `high`, `critical`
- **Status:** `pending`, `verified`, `handled`, `resolved`, `false`

### 1.5 API Endpoints

| Method | Endpoint                       | Auth?  | Description                              |
|--------|--------------------------------|--------|------------------------------------------|
| `POST` | `/api/submit_report.php`       | No     | Submit a new fire report (multipart form) |
| `GET`  | `/api/get_reports.php`         | No     | Get all reports + community posts (JSON)  |
| `GET`  | `/api/get_equipment.php?post_id=N` | No | Get equipment for a specific post         |
| `POST` | `/api/update_status.php`       | Yes    | Update report status (JSON body)          |
| `POST` | `/api/dispatch_equipment.php`  | Yes    | Dispatch equipment to a report (JSON body)|

**Submit Report — Request (multipart/form-data):**

| Field           | Type   | Required | Description                        |
|-----------------|--------|----------|------------------------------------|
| `reporter_name` | string | Yes      | Name of the person reporting       |
| `reporter_phone`| string | No       | Contact phone number               |
| `latitude`      | float  | Yes      | Report location latitude (-90–90)  |
| `longitude`     | float  | Yes      | Report location longitude (-180–180)|
| `severity`      | string | Yes      | `low`, `medium`, `high`, `critical`|
| `description`   | string | No       | Free-text description              |
| `photo`         | file   | No       | JPG/PNG/WebP, max 5 MB             |

**Submit Report — Response (201):**
```json
{
  "success": true,
  "report_id": 8,
  "message": "Fire report submitted successfully.",
  "nearest_post": {
    "name": "Posko Desa Teluk Meranti",
    "distance_km": 1.234
  }
}
```

**Update Status — Request (JSON):**
```json
{
  "report_id": 1,
  "status": "verified"
}
```

**Dispatch Equipment — Request (JSON):**
```json
{
  "report_id": 1,
  "equipment_id": 3,
  "quantity": 5
}
```

### 1.6 Haversine Distance Logic

The Haversine formula calculates the great-circle distance between two GPS coordinates on Earth's surface. It is used in `includes/haversine.php` to find the nearest community post when a report is submitted.

**Formula:**

```
a = sin²(Δlat/2) + cos(lat₁) · cos(lat₂) · sin²(Δlon/2)
c = 2 · atan2(√a, √(1−a))
d = R · c
```

Where:
- `R` = 6,371 km (Earth's mean radius)
- `Δlat` and `Δlon` are coordinate differences in radians

**Implementation (PHP):**

```php
function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadiusKm = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadiusKm * $c;
}
```

**How Nearest Post Selection Works:**

1. When a report is submitted via `/api/submit_report.php`, the server calls `findNearestPost()`.
2. This function fetches all community posts from the database.
3. It iterates over each post, computing the Haversine distance to the report's coordinates.
4. The post with the smallest distance is selected.
5. Both the `nearest_post_id` and `distance_km` are stored in the `fire_reports` row.
6. The coordinator's report detail page shows all posts ranked by distance, with the nearest one highlighted.

### 1.7 Security Measures

| Measure                        | Implementation                                                 |
|--------------------------------|----------------------------------------------------------------|
| **SQL Injection Prevention**   | All queries use PDO prepared statements with bound parameters   |
| **XSS Prevention**             | All user output escaped via `htmlspecialchars()` helper `e()`   |
| **Password Hashing**           | bcrypt via `password_hash()` / `password_verify()`              |
| **Session Security**           | `httponly`, `samesite=Strict`, `use_strict_mode`, ID regeneration|
| **File Upload Validation**     | Extension whitelist, `finfo` MIME + `getimagesize()` check, 5 MB limit, random filename |
| **CSRF Protection**            | Token generation and verification (`X-CSRF-Token` / form token) on coordinator login and state-changing APIs |
| **Auth-gated APIs**            | Status update and equipment dispatch require active session      |
| **Transaction Safety**         | Equipment dispatch uses `BEGIN`/`COMMIT`/`ROLLBACK` with `FOR UPDATE` |

---

## 2. Complete User Workflow

### 2.1 Public Flow — Resident Reporting

A resident who spots fire or smoke accesses the FlameGuard public page and follows this flow:

```
┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
│  Open Public  │───▶│  View Map    │───▶│  Fill Report  │───▶│  Submission  │
│  Page (/)     │    │  & Existing  │    │  Form         │    │  Confirmed   │
│               │    │  Reports     │    │               │    │              │
└──────────────┘    └──────────────┘    └──────────────┘    └──────────────┘
```

**Step-by-step:**

1. **Open the public page** — The resident opens FlameGuard in a mobile or desktop browser. No registration is required.

2. **View the live map** — The interactive Leaflet.js map loads automatically with:
   - 🔴🟠🟣🟢⚪ Fire report markers (colour-coded by status)
   - 🔵 Community post markers (blue squares)
   - Stats bar showing total, pending, active, and resolved counts

3. **Set location** — The resident sets the fire's coordinates by:
   - **Clicking the map** directly (coordinates auto-fill), or
   - **Pressing "Use My GPS"** to get browser geolocation, or
   - **Typing coordinates** manually

4. **Fill report details:**
   - **Name** (required) — reporter's name
   - **Phone** (optional) — for follow-up contact
   - **Severity** — select Low / Medium / High / Critical via visual cards
   - **Description** (optional) — free-text field for details
   - **Photo** (optional) — drag-and-drop or click to upload (max 5 MB)

5. **Submit** — Clicking "Submit Fire Report" sends a `POST` to `/api/submit_report.php`.

6. **Confirmation** — On success, the resident sees:
   - Confirmation message with report ID
   - The nearest community post name and distance in km
   - The map and table refresh automatically

**Auto-refresh:** The public map and table refresh every 30 seconds to show newly submitted or updated reports.

### 2.2 Coordinator Flow — Verification & Response

Coordinators are local fire-care group leaders who verify and manage reports.

```
┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
│  Login at     │───▶│  Dashboard   │───▶│  Open Report │───▶│  Update      │
│  /coordinator │    │  Overview    │    │  Detail      │    │  Status      │
│  /login.php   │    │              │    │              │    │              │
└──────────────┘    └──────────────┘    └──────────────┘    └──────────────┘
```

**Step-by-step:**

1. **Login** — Navigate to `/coordinator/login.php` and enter credentials.

2. **Dashboard** — After login, the coordinator sees:
   - **Stats cards** — clickable filters: All, Pending, Verified, Handled, Resolved, False
   - **Overview map** — all reports and posts plotted
   - **Reports table** — sortable list with View buttons
   - **Equipment inventory** — current stock per community post

3. **Review a report** — Click "View" on any report to open the detail page:
   - Full report information (reporter, coordinates, severity, description, photo)
   - Location map with the report marker, nearest post, and a dashed line between them
   - All community posts listed with their distance from the report

4. **Update status** — Click the appropriate status button:
   - **Pending** → waiting for review
   - **Verified** → confirmed as a real fire
   - **Handled** → response actions in progress
   - **Resolved** → fire extinguished
   - **False Report** → not a real fire

5. **Dispatch equipment** — (described below in §2.3)

### 2.3 Equipment Dispatch Flow

When a coordinator verifies a fire report, they can dispatch equipment from the nearest community post:

```
┌──────────────┐    ┌──────────────┐    ┌──────────────┐    ┌──────────────┐
│  Open Report │───▶│  Select Item │───▶│  Set Quantity │───▶│  Confirm     │
│  Detail      │    │  from Stock  │    │  & Dispatch   │    │  Dispatch    │
└──────────────┘    └──────────────┘    └──────────────┘    └──────────────┘
                                                                    │
                                                                    ▼
                                                           ┌──────────────┐
                                                           │  Stock       │
                                                           │  Deducted    │
                                                           │  + Log Entry │
                                                           └──────────────┘
```

**Step-by-step:**

1. On the report detail page, the **Dispatch Equipment** panel shows items from the nearest post.
2. Select an equipment item from the dropdown (shows current stock level).
3. Enter the quantity to send.
4. Click "Dispatch" and confirm.
5. The system (within a database transaction):
   - Checks sufficient stock (with `SELECT ... FOR UPDATE` lock)
   - Deducts the quantity from the `equipment` table
   - Inserts a row in `dispatched_equipment` with coordinator ID and timestamp
6. The dispatch log at the bottom of the page updates to show the new entry.

### 2.4 Status Lifecycle

```
        ┌──────────┐
        │          │
 Submit │ PENDING  │◄──────────────────────────────┐
   ───▶ │          │                                │
        └────┬─────┘                                │
             │                                      │
     ┌───────┼───────────────┐                      │
     ▼       ▼               ▼                      │
┌─────────┐ ┌─────────┐  ┌───────┐          (can revert
│VERIFIED │ │  FALSE   │  │(back  │           any status
│         │ │  REPORT  │  │ to    │           to any other)
└────┬────┘ └─────────┘  │pending)│
     │                    └───────┘
     ▼
┌─────────┐
│ HANDLED │
└────┬────┘
     │
     ▼
┌──────────┐
│ RESOLVED │
└──────────┘
```

**Typical progression:** Pending → Verified → Handled → Resolved  
**Short-circuit:** Pending → False Report (if not a real fire)  
**Flexibility:** Coordinators can set any status at any time (no enforced order).

---

## 3. Step-by-Step Demonstration Guide

### 3.1 Environment Setup

**Prerequisites:**

| Software    | Minimum Version | Check Command          |
|-------------|-----------------|------------------------|
| PHP         | 8.0             | `php -v`               |
| MySQL       | 5.7 (or MariaDB 10.3) | `mysql --version` |
| PHP PDO     | (bundled)       | `php -m \| grep pdo`   |
| PHP MySQLi  | (bundled)       | `php -m \| grep mysql` |

**Clone the repository:**

```bash
git clone <repository-url> flameguard
cd flameguard
```

**Ensure the uploads directory exists and is writable:**

```bash
mkdir -p public/uploads
chmod 755 public/uploads
```

### 3.2 Database Initialization

The installer handles everything: it creates the database, applies the schema,
loads the demo data, and verifies the result.

```bash
php database/install.php
```

Useful flags:

| Command | What it does |
|---|---|
| `php database/install.php` | Create + migrate + seed (safe to re-run) |
| `php database/install.php --fresh` | Drop everything and rebuild from scratch |
| `php database/install.php --schema` | Tables only, no demo data |
| `php database/install.php --check` | Report status, change nothing |

The installer reads `config/database.php`, so it always targets the same
database the application uses — there is no second source of truth. If it
cannot connect, it prints the exact host/port/user it tried plus what to check.

**Manual alternative** (if you prefer raw SQL):

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p flameguard < database/seed.sql
```

**Step 3 — Verify the data was loaded:**

```bash
mysql -u root -p flameguard -e "
  SELECT 'coordinators' AS tbl, COUNT(*) AS row_count FROM coordinators
  UNION SELECT 'community_posts', COUNT(*) FROM community_posts
  UNION SELECT 'equipment', COUNT(*) FROM equipment
  UNION SELECT 'fire_reports', COUNT(*) FROM fire_reports
  UNION SELECT 'dispatched_equipment', COUNT(*) FROM dispatched_equipment;
"
```

Expected output:

```
+----------------------+-----------+
| tbl                  | row_count |
+----------------------+-----------+
| coordinators         |         3 |
| community_posts      |         3 |
| equipment            |        18 |
| fire_reports         |         7 |
| dispatched_equipment |         6 |
+----------------------+-----------+
```

**Step 4 — Configure database credentials:**

Edit `config/database.php` or set environment variables:

```bash
export DB_HOST=localhost
export DB_PORT=3306
export DB_NAME=flameguard
export DB_USER=root
export DB_PASS=yourpassword
```

### 3.3 Starting the Application

**One command (recommended):**

| Platform | Command |
|---|---|
| Windows | double-click `start.bat` |
| Linux / macOS | `./start.sh` |

These start MySQL if needed, run the database installer, and launch the PHP
server. If your MySQL lives somewhere unusual, edit the `MYSQL_BIN` and
`MYSQL_DATA` variables at the top of `start.bat`.

**Manual start:**

```bash
php -S localhost:8080 router.php
```

**Open in browser:** [http://localhost:8080](http://localhost:8080)

> **Note:** The built-in server is for development/demos only. For production, use Apache or Nginx (see Section 4).

### 3.4 Demo Scenario Walkthrough

This walkthrough demonstrates the complete FlameGuard workflow using the synthetic demo data.

---

#### Scenario 1: View Existing Reports on the Public Map

1. Open [http://localhost:8080](http://localhost:8080) in your browser.
2. Observe the **stats bar** showing 7 total reports with various statuses.
3. The **map** displays colour-coded fire markers around the Bengkalis, Riau area and three blue post markers.
4. Click on any red/orange marker to see the report popup with reporter name, severity, and description.
5. Scroll down to the **Recent Reports** table for a tabular overview. Click any row to fly to that location on the map.

---

#### Scenario 2: Submit a New Fire Report

1. Scroll to the **"Submit Fire Report"** section.
2. Enter:
   - **Name:** `Pak Darmawan`
   - **Phone:** `081234000111`
   - **Location:** Click on the map near Teluk Meranti (around 1.345, 102.570), or press "Use My GPS"
   - **Severity:** Click "High"
   - **Description:** `Api terlihat di perkebunan sawit dekat sungai. Asap hitam tebal.`
   - **Photo:** (optionally upload a test image)
3. Click **"🔥 Submit Fire Report"**.
4. See the green confirmation:
   ```
   ✅ Fire report submitted successfully. (Report #8)
   📍 Nearest post: Posko Desa Teluk Meranti (0.356 km)
   ```
5. The map and table refresh automatically to show the new report.

---

#### Scenario 3: Coordinator Login & Dashboard

1. Click **"Coordinator Login"** in the top navigation bar.
2. Enter credentials:
   - **Username:** `coordinator1`
   - **Password:** `flameguard123`
3. You are redirected to the **Dashboard**.
4. Observe:
   - **Stats cards:** Click "Pending" to filter reports.
   - **Map:** All reports with clickable popups linking to detail pages.
   - **Community Posts:** Equipment inventory showing current stock levels (items below 3 are highlighted in red).

---

#### Scenario 4: Verify a Report & Dispatch Equipment

1. On the dashboard, find the new pending report from Pak Darmawan. Click **"👁️ View"**.
2. On the report detail page:
   - Review the report description and photo.
   - See the **map** with a red marker (report) and blue marker (nearest post) connected by a dashed line.
   - See the **All Community Posts** panel showing distances from each post.
3. **Update status:** Click **"✅ Verified"**. Confirm in the dialog. The page reloads with the new status.
4. **Dispatch equipment:**
   - Select "Pompa Air Portable (stock: 3)" from the dropdown.
   - Set quantity to 1.
   - Click **"🚚 Dispatch"** and confirm.
5. See the **Dispatched Equipment Log** update with the new entry.
6. Navigate back to the **Dashboard** — the equipment stock for Teluk Meranti now shows 2 Pompa Air.

---

#### Scenario 5: Mark a Report as Resolved

1. Return to the report detail page.
2. Click **"🛠️ Handled"** to indicate response is in progress.
3. After the simulated response, click **"🎉 Resolved"** to close the report.
4. The public map will now show this marker in green.

---

#### Demo URLs

| Page                     | URL                                               |
|--------------------------|---------------------------------------------------|
| Public Map & Report Form | `http://localhost:8080/`                          |
| Coordinator Login        | `http://localhost:8080/coordinator/login.php`     |
| Coordinator Dashboard    | `http://localhost:8080/coordinator/dashboard.php` |

#### Demo Credentials

| Username       | Password        | Name           |
|----------------|-----------------|----------------|
| `coordinator1` | `flameguard123` | Budi Santoso   |
| `coordinator2` | `flameguard123` | Siti Rahayu    |
| `admin`        | `flameguard123` | Admin Utama    |

#### Demo Data — Community Posts

| Post Name                  | Coordinates           | Location                     |
|----------------------------|-----------------------|------------------------------|
| Posko Desa Teluk Meranti   | 1.3425, 102.5680      | Bengkalis, Riau              |
| Posko Desa Sungai Pakning  | 1.3780, 102.1370      | Bengkalis, Riau              |
| Posko Desa Duri             | 1.6150, 101.4330      | Bengkalis, Riau              |

---

## 4. Production Deployment Instructions

### 4.1 Server Requirements

| Requirement         | Specification                                        |
|---------------------|------------------------------------------------------|
| **OS**              | Ubuntu 22.04+ / Debian 12+ / CentOS 9+              |
| **Web Server**      | Apache 2.4+ with `mod_rewrite`, or Nginx 1.18+      |
| **PHP**             | 8.0 or higher                                        |
| **PHP Extensions**  | `pdo`, `pdo_mysql`, `mbstring`, `gd` or `imagick`, `fileinfo` |
| **Database**        | MySQL 8.0+ or MariaDB 10.5+                         |
| **Storage**         | Minimum 1 GB for application + uploads               |
| **SSL Certificate** | Let's Encrypt (free) or commercial CA                |

### 4.2 Apache Deployment

**Install dependencies (Ubuntu/Debian):**

```bash
sudo apt update
sudo apt install -y apache2 php8.2 php8.2-mysql php8.2-mbstring php8.2-gd \
     libapache2-mod-php8.2 mysql-server
sudo a2enmod rewrite
```

**Virtual host configuration:**

Create `/etc/apache2/sites-available/flameguard.conf`:

```apache
<VirtualHost *:80>
    ServerName flameguard.example.com
    DocumentRoot /var/www/flameguard/public

    <Directory /var/www/flameguard/public>
        AllowOverride All
        Require all granted
    </Directory>

    # Alias for API and coordinator routes
    Alias /api /var/www/flameguard/api
    <Directory /var/www/flameguard/api>
        AllowOverride None
        Require all granted
    </Directory>

    Alias /coordinator /var/www/flameguard/coordinator
    <Directory /var/www/flameguard/coordinator>
        AllowOverride None
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/flameguard_error.log
    CustomLog ${APACHE_LOG_DIR}/flameguard_access.log combined
</VirtualHost>
```

**Enable and restart:**

```bash
sudo a2ensite flameguard.conf
sudo a2dissite 000-default.conf
sudo systemctl restart apache2
```

### 4.3 Nginx Deployment

Create `/etc/nginx/sites-available/flameguard`:

```nginx
server {
    listen 80;
    server_name flameguard.example.com;
    root /var/www/flameguard/public;
    index index.php;

    client_max_body_size 6M;

    # Static files
    location ~* \.(js|css|png|jpg|jpeg|webp|gif|ico|svg)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    # API routes
    location /api/ {
        alias /var/www/flameguard/api/;
        location ~ \.php$ {
            fastcgi_pass unix:/run/php/php8.2-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            include fastcgi_params;
        }
    }

    # Coordinator routes
    location /coordinator/ {
        alias /var/www/flameguard/coordinator/;
        location ~ \.php$ {
            fastcgi_pass unix:/run/php/php8.2-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            include fastcgi_params;
        }
    }

    # Uploaded files
    location /uploads/ {
        alias /var/www/flameguard/public/uploads/;
    }

    # Main PHP handler
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

**Enable and restart:**

```bash
sudo ln -s /etc/nginx/sites-available/flameguard /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### 4.4 Database Production Setup

**Create a dedicated database user (do not use root):**

```sql
CREATE DATABASE flameguard
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER 'flameguard_app'@'localhost'
  IDENTIFIED BY 'STRONG_RANDOM_PASSWORD_HERE';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON flameguard.*
  TO 'flameguard_app'@'localhost';

FLUSH PRIVILEGES;
```

**Import schema and seed data:**

```bash
mysql -u flameguard_app -p flameguard < database/schema.sql
mysql -u flameguard_app -p flameguard < database/seed.sql
```

**Generate fresh password hashes for production coordinators:**

```bash
php database/generate_hash.php 'YourSecurePassword'
# Output: $2y$10$...
```

Then update the `coordinators` table with the new hashes:

```sql
UPDATE coordinators SET password = '$2y$10$...' WHERE username = 'coordinator1';
```

### 4.5 SSL/HTTPS Configuration

**Using Let's Encrypt (Certbot):**

```bash
sudo apt install certbot python3-certbot-apache  # or python3-certbot-nginx
sudo certbot --apache -d flameguard.example.com   # or --nginx
```

Certbot automatically configures HTTPS and sets up auto-renewal.

**After enabling HTTPS, add secure headers to your PHP config:**

In `config/app.php`, update `APP_URL`:

```php
define('APP_URL', 'https://flameguard.example.com');
```

### 4.6 Environment Variables

Set these in your server environment (e.g., `/etc/environment`, `.env`, or Apache/Nginx config):

| Variable   | Example Value        | Description                          |
|------------|----------------------|--------------------------------------|
| `DB_HOST`  | `localhost`          | Database server hostname              |
| `DB_PORT`  | `3306`               | Database server port                  |
| `DB_NAME`  | `flameguard`         | Database name                         |
| `DB_USER`  | `flameguard_app`     | Database user (not root)             |
| `DB_PASS`  | `(strong password)`  | Database password                     |
| `APP_URL`  | `https://flameguard.example.com` | Base URL for the app      |

**Apache environment variables** (in virtual host):

```apache
SetEnv DB_HOST localhost
SetEnv DB_NAME flameguard
SetEnv DB_USER flameguard_app
SetEnv DB_PASS your_secure_password
```

**Nginx environment variables** (in location block):

```nginx
fastcgi_param DB_HOST localhost;
fastcgi_param DB_NAME flameguard;
fastcgi_param DB_USER flameguard_app;
fastcgi_param DB_PASS your_secure_password;
```

### 4.7 Post-Deployment Checklist

- [ ] **Database** — Schema imported, seed data loaded (or cleared for production)
- [ ] **Credentials** — Default passwords changed, bcrypt hashes regenerated
- [ ] **File permissions** — `public/uploads/` writable by web server (`www-data`)
- [ ] **HTTPS** — SSL certificate installed, HTTP redirects to HTTPS
- [ ] **PHP settings** — `display_errors = Off`, `log_errors = On`, `upload_max_filesize = 6M`
- [ ] **Firewall** — Only ports 80/443 exposed; MySQL port 3306 blocked from public
- [ ] **Backups** — Automated MySQL backups configured (daily `mysqldump`)
- [ ] **Monitoring** — Error log monitoring set up (`/var/log/apache2/flameguard_error.log`)
- [ ] **Uploads cleanup** — Optional cron to remove orphaned upload files
- [ ] **Session storage** — Default file-based sessions are fine for single-server setups

```bash
# Set correct ownership
sudo chown -R www-data:www-data /var/www/flameguard/public/uploads
sudo chmod 755 /var/www/flameguard/public/uploads

# Verify PHP settings
php -i | grep -E "display_errors|upload_max_filesize|post_max_size"
```

---

*FlameGuard v1.0 — Built for STACK 2026, Case 2: Stronger Communities and Everyday Services*
