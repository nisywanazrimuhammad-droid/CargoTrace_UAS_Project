# CargoTrace - Enterprise Shipment Visibility & Analytics Platform

[![PHP Version](https://img.shields.io/badge/PHP-8.3%2B-blue.svg)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-11%2F12%2F13-red.svg)](https://laravel.com/)
[![MySQL](https://img.shields.io/badge/MySQL-8%2B-orange.svg)](https://www.mysql.com/)
[![Tests](https://img.shields.io/badge/PHPUnit%20Tests-22%20Passed-brightgreen.svg)]()
[![License](https://img.shields.io/badge/License-MIT-green.svg)]()

> **University Final Project (UAS Web Programming 2)**  
> **Domain**: International Freight Shipment Visibility, Predictive Delay Tracking & Logistics Exception Management.

---

## 📌 1. Project Overview & Problem Statement

Global supply chain operations frequently suffer from fragmented tracking information, lack of customer visibility, uncoordinated exception handling, and delays that go undetected until arrival deadlines are breached.

**CargoTrace** is a web application and REST API engineered to provide real-time visibility, deterministic ETA delay calculations, chronological timeline tracking, exception lifecycle management, and spatial mapping for sea, air, and multimodal freight.

### Key Capabilities
- **Strict Shipment Lifecycle Validation**: Finite-state machine preventing invalid status jumps (`CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED`). Terminal status (`DELIVERED`) is strictly immutable.
- **Dynamic Group Scenarios & Delay Thresholds (Slide 23)**:
  - **Group A**: Southeast Asia &rarr; Europe (`12h` delay threshold, main incident: `CUSTOMS_HOLD`, primary KPI: *On-Time Delivery Rate*).
  - **Group B**: Asia &rarr; North America (`18h` delay threshold, main incident: `WEATHER_DELAY`, primary KPI: *Average Delay Duration*).
  - **Group C**: Southeast Asia &rarr; Australia (`24h` delay threshold, main incident: `DOCUMENTATION_ISSUE`, primary KPI: *Exception Resolution Time*).
  - Dynamic runtime scenario switcher for live evaluation.
- **Interactive Mapping**: Leaflet.js with OpenStreetMap markers, custom icons for Origin, Destination, waypoints, and animated voyage polylines.
- **External API Integration**: Open-Meteo Maritime Weather API and Nominatim Geocoding API via Laravel HTTP Client with timeout, retries, and fallback mechanisms.
- **Role-Based Access Control (RBAC)**: Secure authorization middleware across three personas: `Administrator`, `Logistics Operator`, and `Customer`.
- **In-App Notifications & Audit Logs**: Tamper-evident logging of actor, action, timestamp, and JSON delta payloads.

---

## 🏛️ 2. Architectural Design (Service Layer Pattern)

In compliance with Slide 15 guidelines, business logic is separated from HTTP controllers into a dedicated **Service Layer**:

```mermaid
flowchart TD
    Client["Browser / Postman API Client"]
    Routes["Laravel Routes (web.php & api.php)"]
    AuthMiddleware["RoleMiddleware & Sanctum Auth"]
    Controllers["Controllers (Shipment, Tracking, Exception, Dashboard)"]
    
    subgraph ServiceLayer["Service Layer Pattern (app/Services)"]
        ShipmentService["ShipmentService<br/>(FSM Lifecycle & CRUD)"]
        EtaService["EtaService<br/>(Deterministic Delays & Thresholds)"]
        TrackingService["TrackingService<br/>(Historical Timeline & GPS)"]
        ExceptionService["ExceptionService<br/>(Incidents & Resolutions)"]
        KpiService["KpiService<br/>(Operational Metrics & Group KPIs)"]
        ExternalApiService["ExternalApiService<br/>(Open-Meteo & Nominatim)"]
        AuditService["AuditService<br/>(Audit Trails & Logging)"]
    end

    subgraph Persistence["Persistence & Database Layer"]
        Eloquent["Eloquent ORM Models"]
        MySQL[("MySQL 8+ Database")]
    end

    Client --> Routes
    Routes --> AuthMiddleware
    AuthMiddleware --> Controllers
    Controllers --> ServiceLayer
    ServiceLayer --> Eloquent
    Eloquent --> MySQL
    ExternalApiService -.->|"HTTP Client (Timeout/Retry)"| ExternalWeatherAPI["Open-Meteo / Nominatim API"]
```

---

## 🗄️ 3. Database Schema & Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places/owns as customer"
    USERS ||--o{ TRACKING_EVENTS : "records as operator"
    USERS ||--o{ SHIPMENT_EXCEPTIONS : "reports / resolves"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "acts as"
    CARRIERS ||--o{ SHIPMENTS : "transports"
    LOCATIONS ||--o{ SHIPMENTS : "origin / destination / current"
    LOCATIONS ||--o{ TRACKING_EVENTS : "checkpoint location"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "chronological timeline"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "incidents"
    SHIPMENTS ||--o{ NOTIFICATIONS : "generates alerts"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, operator, customer"
        string phone
        string company_name
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        string email
        string phone
        boolean is_active
    }

    LOCATIONS {
        bigint id PK
        string code UK "UN/LOCODE"
        string name
        string city
        string country
        enum type "PORT, AIRPORT, WAREHOUSE, HUB"
        decimal latitude
        decimal longitude
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        bigint current_location_id FK
        string cargo_type
        decimal weight
        decimal volume
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival
        datetime actual_departure
        datetime actual_arrival
        enum current_status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        decimal delay_hours
        boolean is_delayed
        enum delay_severity "LOW, MEDIUM, HIGH"
        enum group_scenario "GROUP_A, GROUP_B, GROUP_C"
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight
        decimal volume
        string hs_code
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint user_id FK
        bigint location_id FK
        string event_type
        string status
        string location_name
        decimal latitude
        decimal longitude
        text description
        datetime occurred_at
        boolean is_exception
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint reported_by FK
        bigint resolved_by FK
        enum exception_type "CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
        text description
        text resolution_notes
        datetime reported_at
        datetime resolved_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        text message
        enum type
        boolean is_read
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
    }
```

---

## 🚦 4. Shipment Lifecycle & FSM Rules

Status progression strictly obeys linear state transitions (Slide 6):

$$\text{CREATED} \longrightarrow \text{BOOKED} \longrightarrow \text{PICKED\_UP} \longrightarrow \text{IN\_TRANSIT} \longrightarrow \text{DELIVERED}$$

### Business Rules:
1. **No Stage Skipping**: Attempting to transition from `CREATED` directly to `IN_TRANSIT` throws `InvalidStatusTransitionException` (HTTP 422).
2. **Terminal State**: Once a shipment reaches `DELIVERED`, it cannot transition backward or accept status modifications.
3. **Automated Event Generation**: Every valid transition automatically creates a historical milestone entry in `tracking_events` with actor details and timestamps.

---

## ⏱️ 5. ETA, Delays & Group Scenarios

The system calculates delay deterministically:
$$\text{Delay Hours} = \max\left(0, \frac{\text{Estimated Arrival} - \text{Expected Arrival}}{3600 \text{ seconds}}\right)$$

### Severity Rules:
- $\le 6 \text{ hours}$: `LOW`
- $> 6 \text{ and } \le 24 \text{ hours}$: `MEDIUM`
- $> 24 \text{ hours}$: `HIGH`

### Slide 23 Group Parameters:
| Group | Route | Delay Threshold | Primary Exception | Primary Evaluation KPI |
| :--- | :--- | :---: | :--- | :--- |
| **Group A** | Southeast Asia &rarr; Europe | **12 Hours** | `CUSTOMS_HOLD` | On-Time Delivery Rate (%) |
| **Group B** | Asia &rarr; North America | **18 Hours** | `WEATHER_DELAY` | Average Delay Duration (Hours) |
| **Group C** | Southeast Asia &rarr; Australia | **24 Hours** | `DOCUMENTATION_ISSUE` | Exception Resolution Time (Hours) |

---

## 🔑 6. User Roles & Credentials

Pre-seeded accounts for immediate UAS demonstration:

| Role | Email | Password | Access Scope |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password123` | Full administrative control, carriers, ports, audit logs, configuration. |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` | Create/edit shipments, advance lifecycle, add waypoints, resolve exceptions. |
| **Customer 1** | `customer@cargotrace.com` | `password123` | Inspect own shipments, view live map, route timeline, report issues. |
| **Customer 2** | `shipper@acme.com` | `password123` | View own shipments (`CT-2026-0002`, `CT-2026-0004`). |

*(Note: The login page includes one-click instant login buttons for effortless evaluator testing).*

---

## 🚀 7. Installation & Quickstart Guide

### Prerequisites
- PHP 8.3+ (Extensions: `pdo_mysql`, `sqlite3`, `curl`, `mbstring`, `openssl`)
- Composer 2+
- MySQL 8.0+

### Setup Instructions

```bash
# 1. Clone repository
git clone https://github.com/your-username/cargotrace.git
cd cargotrace

# 2. Install PHP dependencies
composer install

# 3. Environment configuration
copy .env.example .env
php artisan key:generate

# 4. Configure MySQL Database in .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=cargotrace_db
# DB_USERNAME=root
# DB_PASSWORD=

# 5. External API Configuration in .env
# WEATHER_PROVIDER=open-meteo
# WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
# WEATHER_TIMEOUT=5
# OPENWEATHER_API_KEY=
# GEOCODING_PROVIDER=nominatim
# GEOCODING_API_URL=https://nominatim.openstreetmap.org
# GEOCODING_USER_AGENT=CargoTrace-MaritimePlatform/1.0
# GEOCODING_TIMEOUT=5

# 6. Run Migrations & Seeders
php artisan migrate:fresh --seed

# 7. Start the Application Server
php artisan serve
```

Access the application in your browser at: **`http://localhost:8000`** (or `http://cargotrace.test` if running on Laragon).

### External API Environment Configuration (.env)
CargoTrace integrates Open-Meteo / OpenWeatherMap for operational maritime weather and OpenStreetMap Nominatim for geocoding services via Laravel HTTP Client with timeout, retries, and graceful fallback:

```env
# Maritime Weather Service
WEATHER_PROVIDER=open-meteo
WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
WEATHER_TIMEOUT=5
OPENWEATHER_API_KEY=

# Geocoding Service (OpenStreetMap Nominatim)
GEOCODING_PROVIDER=nominatim
GEOCODING_API_URL=https://nominatim.openstreetmap.org
GEOCODING_USER_AGENT=CargoTrace-MaritimePlatform/1.0
GEOCODING_TIMEOUT=5
```
> [!NOTE]
> Weather data is provided strictly as supplementary operational awareness for port and transit locations. It is never deterministic proof of automated delay predictions.

---

## 🧪 8. Automated Testing & Verification

CargoTrace includes a comprehensive automated test suite (PHPUnit) covering authentication, lifecycle transitions, role-based authorization, tracking timeline, and ETA algorithms:

```bash
php artisan test
```

### Test Evidence (22 Tests, 66 Assertions):
```text
  PASS  Tests\Unit\ExampleTest
  ✓ that true is true

  PASS  Tests\Unit\EtaServiceTest
  ✓ calculate delay hours returns zero when on time
  ✓ calculate delay hours when estimated exceeds expected
  ✓ determine delay severity
  ✓ get threshold by scenario

  PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response

  PASS  Tests\Feature\AuthenticationTest
  ✓ user can view login page
  ✓ user can authenticate via web
  ✓ user cannot authenticate with invalid password
  ✓ unauthenticated api request is rejected with 401
  ✓ api login returns sanctum token
  ✓ api registration creates customer account

  PASS  Tests\Feature\ShipmentLifecycleTest
  ✓ valid linear lifecycle transitions succeed
  ✓ skipping stages is rejected with 422
  ✓ delivered terminal status cannot transition backward

  PASS  Tests\Feature\ShipmentAuthorizationTest
  ✓ customer cannot view another customers shipment
  ✓ customer can view their own shipment
  ✓ customer cannot create shipments
  ✓ operator can create shipments
  ✓ only admin can delete shipments

  PASS  Tests\Feature\TrackingAndExceptionTest
  ✓ can add tracking event and retrieve timeline
  ✓ can report and resolve exception

  Tests:    22 passed (66 assertions)
  Duration: 2.22s
```

---

## 📡 9. REST API Endpoints & Postman Collection

Import `cargotrace_postman_collection.json` into Postman for ready-to-test endpoint execution.

### Authentication
- `POST /api/register` - Create customer account
- `POST /api/login` - Obtain Sanctum Bearer Token
- `POST /api/logout` - Revoke current token (`auth:sanctum`)
- `GET /api/user` - Get profile (`auth:sanctum`)

### Shipments & Lifecycle
- `GET /api/shipments` - List shipments (pagination, search, scenario filters)
- `POST /api/shipments` - Create shipment booking
- `GET /api/shipments/{id}` - Complete shipment detail with tracking & exceptions
- `PUT/PATCH /api/shipments/{id}` - Update shipment details
- `DELETE /api/shipments/{id}` - Delete shipment (Admin only)
- `POST /api/shipments/{id}/transition` - Execute FSM status transition

### Tracking & Timeline
- `GET /api/shipments/{id}/tracking` - Get chronological event timeline & current position
- `POST /api/shipments/{id}/tracking` - Add GPS waypoint or checkpoint

### Exceptions Management
- `GET /api/shipments/{id}/exceptions` - List shipment exceptions
- `POST /api/shipments/{id}/exceptions` - Report exception/incident
- `PATCH /api/exceptions/{id}` - Update status to `INVESTIGATING` or `RESOLVED`

### External Integrations & Analytics
- `GET /api/kpi?scenario=GROUP_A` - Operational KPI metrics
- `GET /api/weather?latitude=1.2644&longitude=103.8400` - Real-time maritime weather
- `GET /api/geocode?query=Rotterdam` - Coordinates geocoding lookup
- `GET /api/settings` & `POST /api/settings` - Read / switch evaluation scenario

---

## 👨‍💻 10. Code Ownership & Architectural Interview Readiness

For the UAS Code Ownership Interview:
1. **Why Service Layer Pattern?** Controllers only handle HTTP request parsing and response formatting. All business rules (validation of status transitions, delay formulas, audit creation, notification dispatch) are centralized in `app/Services`, enabling reusability across both Web and REST API interfaces.
2. **How does FSM prevent invalid transitions?** The `Shipment::ALLOWED_TRANSITIONS` lookup table dictates valid targets for every state. The `ShipmentService::transitionStatus` method validates this and throws `InvalidStatusTransitionException`, which renders HTTP 422 for APIs.
3. **How does the Leaflet.js map draw the route?** Blade passes the origin, destination, and all waypoints from `tracking_events` into JavaScript as coordinate arrays, drawing customized markers and a styled polyline dynamically with `map.fitBounds()`.
4. **External API Resilience**: Handled in `ExternalApiService` using Laravel `Http::timeout(5)->retry(2, 200)` with fallback values if network calls fail.

---

## 🗺️ 11. Geospatial Map Architecture & Tile Provider Attribution

CargoTrace implements an interactive, full-scope earth map powered by **Leaflet.js**, **Blade Templates**, **Tailwind CSS**, and **Vanilla JavaScript + Fetch API** without bulky frontend frameworks.

### Global Earth Scope & Navigation
- **Map Boundaries**: Full Earth coverage (`minZoom: 2`, `maxZoom: 18`, `worldCopyJump: true`).
- **Initial View**: Wide global perspective centered at `[20, 15]` with zoom `2`.
- **Auto-Focus (`fitBounds`)**: Automatically frames active intercontinental voyage corridors upon selecting a shipment.
- **Clean Interface**: Focused map UI without workbench clutter or distracting floating instructional boxes.
- **Layer Control**: Standard Leaflet `L.control.layers` allowing seamless switching between high-resolution Satellite and OpenStreetMap.

### Map Tile Layers & Attribution Compliance
In strict adherence to the terms of service of each tile provider, CargoTrace displays the official attributions:

1. **Esri World Imagery (Satellite Basemap)**:
   - **Endpoint**: `https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}`
   - **Attribution**: *Tiles © Esri — Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community*
2. **Esri World Boundaries and Places (Latin Alphabet Labels)**:
   - **Endpoint**: `https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}`
   - **Attribution**: *Labels © Esri*
   - **Purpose**: Combined with Esri World Imagery via `L.layerGroup` to ensure all countries, capital cities, and maritime waterways across the globe are labeled in clear English/Latin alphabet, preventing foreign non-Latin scripts.
3. **OpenStreetMap**:
   - **Endpoint**: `https://tile.openstreetmap.org/{z}/{x}/{y}.png`
   - **Attribution**: *© OpenStreetMap contributors* (Open Data Commons Open Database License - ODbL).
4. **Leaflet.js**:
   - Open-source JavaScript library for mobile-friendly interactive maps under the BSD 2-Clause License.

### Chronological Markers & Visual Distinction
- 🟢 **Origin**: Emerald Anchor with port UN/LOCODE, ETD, and location description.
- 🏁 **Destination**: Royal Indigo / Checkered Flag with ETA and terminal details.
- 🔵 **Normal Tracking Waypoints**: Blue coordinate markers with timestamp and status.
- 🔴 **Exception Waypoints**: Rose warning indicators highlighting operational incidents.
- 🚢 **Live Vessel Position**: Amber pulsing cargo vessel with carrier info and live GPS coordinates.
- 🛡️ **Server-Side Authorization**: Strict RBAC enforced on all JSON route endpoints. Customers accessing unauthorized shipment routes receive `HTTP 403 Forbidden`.

---

## 📄 License
This project is developed for educational purposes under the **MIT License**.
