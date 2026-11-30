# Pantau Api — Proposal

**STACK 2026 · GDGoC ITB · Case 2: Stronger Communities and Everyday Services**

| | |
|---|---|
| **Project title** | Pantau Api — Community-Based Forest Fire Reporting and Mitigation |
| **Team name** | Ctrl Alt Delete |
| **Selected case** | Case 2: Stronger Communities and Everyday Services |
| **Team leader** | Farel Yamotaro Hia |
| **Members** | Raymond Ganda Pasaoran Simarmata · Gideon Finsus Siburian |
| **Demonstration area** | Bengkalis Regency, Riau Province, Indonesia |
| **Proposal version** | 1.0 — Semifinal Phase |

---

## 1. Project and Team Identity

### 1.1 Project title

**Pantau Api** — Community-Based Forest Fire Reporting and Mitigation.

"Pantau Api" is Indonesian for *watch the fire*. The name was chosen deliberately: the people who first see a small fire are villagers, and they speak Indonesian, not the language of satellite dashboards.

### 1.2 Team and roles

| Member | Role | Primary responsibility |
|---|---|---|
| Farel Yamotaro Hia | Team leader, backend | Database design, PHP/PDO API layer, Haversine nearest-post logic, deployment |
| Raymond Ganda Pasaoran Simarmata | Frontend and UI/UX | Design system, public reporting flow, coordinator console, accessibility |
| Gideon Finsus Siburian | Data and validation | Synthetic dataset, test scenarios, user testing protocol, documentation |

Roles describe primary ownership, not exclusive work. All members contribute to review and testing.

### 1.3 One-sentence summary

Pantau Api turns an informal fire sighting into a structured, trackable record — photo, coordinates, severity, status — and links it to the equipment stock at the nearest community post, so a village fire-care group can verify and respond instead of losing the report in a chat group.

---

## 2. Problem and User Analysis

### 2.1 Problem context

Indonesia's official hotspot monitoring relies primarily on satellite detection. Satellite systems depend on orbital passes and are constrained by cloud cover and smoke — the two conditions most likely to be present during exactly the event being monitored [1][2]. This means a small, early fire can go undetected in official data while it is plainly visible to someone standing nearby.

That ground-level observation does reach people today, but informally: through neighbourhood chat groups, phone calls, and word of mouth. These channels carry the information but not its structure. A message saying "there is smoke behind the oil palm block" has no coordinates, no photo attached in a durable place, no owner, and no status. When a second person asks "has anyone checked it?", the answer is not recorded anywhere.

The consequence is not that nobody knows. It is that **nobody can prove what is known, who is handling it, or whether it has been handled.** Responders may arrive late, or twice, or not at all.

### 2.2 Target users

| User | Context | What they need |
|---|---|---|
| **Residents** of fire-prone villages | Sees smoke or fire while working or travelling. Often on a mid-range Android phone, on a weak mobile connection. No account, no training. | A way to report in under a minute, without registering, that produces something more durable than a chat message. |
| **Volunteers** of the village fire-care group (*kelompok tani peduli api*) | Responds to fires, often unpaid, coordinating via phone. | To know which reports are real, where they are, and what equipment is actually available. |
| **Coordinators** at community posts (*posko*) | Manages a small equipment inventory and makes the call on whether to dispatch. | One place to verify a sighting, set its status, and record what was sent — with a record that survives after the fire is out. |

### 2.3 Supporting evidence

**Evidence we have:**

- **Satellite limitations are documented.** Official Indonesian hotspot monitoring (SiPongi) and NASA FIRMS both describe satellite-based active-fire detection, which is subject to overpass timing and atmospheric obstruction [1][2]. This is the gap ground reports fill.
- **The workflow gap is structural, not anecdotal.** Chat groups have no fields for coordinates, no persistent photo storage, no status field, and no link to inventory. This is a property of the medium, observable without field research.
- **Equipment stock is tracked manually.** Community posts maintain equipment informally; there is no shared record of what has been dispatched to which fire.

**Evidence we do not yet have, stated plainly:**

We have **not** yet measured how village reports currently travel, how long verification takes in practice, or how often the same fire is reported twice. Our assumption that reports move mainly through chat groups and calls is an **unmeasured estimate**, based on the authors' familiarity with the region. Section 6.2 defines how we will test it. We are not presenting this assumption as a finding.

### 2.4 Existing alternatives

| Alternative | What it does well | Where it falls short for this problem |
|---|---|---|
| **SiPongi / NASA FIRMS** (satellite hotspots) | National coverage, no human effort, authoritative | Shows heat, not ground conditions. Limited by overpass timing, cloud and smoke. No ground photo, no verification status, no community ownership. |
| **Chat groups** (WhatsApp etc.) | Zero friction, already adopted, trusted socially | No location structure, no durable photo record, no status, no inventory link, no accountability. Reports are lost as the conversation scrolls. |
| **Emergency calls** (112 etc.) | Reaches formal responders | Designed for immediate emergency, not for small fires that need village-level verification; no tracking of small incidents. |
| **Paper logbooks at posts** | Simple, offline | Not shared, not searchable, not linked to a map, does not reach the reporter. |

The gap is specific: **there is no shared record that carries ground information with a location structure and a verification status, tied to the stock that would respond to it.** Pantau Api is built to be that record — not to replace satellite monitoring, which it complements.

---

## 3. Proposed Solution

### 3.1 Value offered

Pantau Api converts an unstructured sighting into a **structured, trackable record** and connects that record to the resources that can act on it.

Three concrete changes:

1. **A report becomes an object, not a message.** It has an ID, coordinates, a photo, a severity, a status, and a timestamp. It can be found, filtered and counted.
2. **Response has a state machine.** A coordinator moves a report through `pending → verified → handled → resolved` (or `false`). Neighbours see the same status, so "has anyone checked it?" has an answer.
3. **Dispatch is recorded against real stock.** The nearest post is computed by great-circle distance, and dispatching deducts from that post's inventory with a transaction, so the record and the shelf agree.

### 3.2 Scope

**In scope (this version):**

- One demonstration area (Bengkalis, Riau) and three community posts.
- Anonymous public reporting: photo, location, severity, optional description.
- Shared live map of reports and posts.
- Coordinator authentication, verification, and status management.
- Equipment inventory per post, nearest-post selection, dispatch recording.
- A responsive interface designed for low-end phones and weak connections.

**Explicitly out of scope (and why):**

| Excluded | Reason |
|---|---|
| Native mobile app | A responsive web page needs no install and no store approval — critical for a tool used a few times a year by non-technical users. |
| AI fire detection from photos | Status handling is rule-based and the core need is transport and tracking, not classification. Adding a model would raise the failure surface without addressing the real gap. An AI agent is not required by the theme. |
| Real satellite/hotspot integration | Would duplicate existing national systems rather than complement them. |
| Automated SMS/WhatsApp dispatch | Requires paid gateways and provider approval; does not change the core coordination gap. |
| Multi-village tenancy | One village and three posts is the honest achievable scope. Multi-tenancy is a deployment concern, not a prototype one. |

### 3.3 Main user journey

```
RESIDENT                          SYSTEM                        COORDINATOR
   |                                 |                                |
   | opens page (no account)         |                                |
   | taps map to set location  ----->| coordinates filled             |
   | adds photo + severity           |                                |
   | submits                   ----->| validates, stores photo        |
   |                                 | computes nearest post          |
   |                                 |   (Haversine)                  |
   | sees confirmation         <-----| report ID + nearest post       |
   |                                 |                                |
   | (marker appears on shared map)  |------------------------------> | reviews report
   |                                 |                                | sets status: verified
   | sees status change        <-----| status updated                 |
   |                                 |                                | checks post stock
   |                                 |                                | dispatches equipment
   |                                 |<------------------------------ | stock deducted
   |                                 |   dispatch logged              |
```

**Step by step:**

1. A resident opens the page. No registration. The shared map loads with existing reports and posts.
2. They set the fire's location by tapping the map (coordinates fill automatically), using GPS, or typing them.
3. They choose severity from four illustrated options, optionally add a description and a photo.
4. On submit the server validates input, stores the photo with a random filename, computes the nearest post using the Haversine formula, and stores the report.
5. The resident sees a confirmation with their report ID and the nearest post with its distance. The marker appears on the public map.
6. A coordinator signs in, opens the report, and reviews the evidence: photo, coordinates, distance to each post.
7. The coordinator sets a status. The public map updates, so residents can follow progress.
8. The coordinator dispatches equipment from the nearest post. Within a database transaction the system locks the row, verifies stock, deducts the quantity, and writes a dispatch record.

### 3.4 Distinguishing features

| Feature | Why it differs |
|---|---|
| **Zero-account reporting** | Every alternative that requires sign-up loses a share of reports at the door. Village residents will not create accounts to report a fire. |
| **Nearest-post computation on the server** | The distance is computed once and stored, so it is consistent for every viewer and does not depend on the client having a working map. |
| **Status as a visible contract** | The status is shown to the public, not held internally. It makes the community's response auditable. |
| **Inventory coupled to the report** | Dispatch deducts real stock in a transaction. The report and the equipment record cannot drift apart. |
| **Deliberately lightweight** | No JavaScript framework, no CSS framework, no webfonts, no icon fonts. The entire interface is served from one HTML document plus one stylesheet, and the design system is hand-written. This is a requirement derived from the users' connectivity, not an aesthetic choice. |
| **Designed for outdoor reading** | Large tap targets, high-contrast text, plain language, and a mobile card layout instead of a wide table. |

---

## 4. Technical Design

### 4.1 Core features

| # | Feature | Status |
|---|---|---|
| 1 | Anonymous fire report submission with photo, location, severity | Implemented |
| 2 | Shared public map with status-coloured markers and community posts | Implemented |
| 3 | Automatic nearest-post selection (Haversine) | Implemented |
| 4 | Coordinator authentication with bcrypt and CSRF protection | Implemented |
| 5 | Report status management (5 states) with immediate public reflection | Implemented |
| 6 | Equipment inventory per post with low-stock indication | Implemented |
| 7 | Equipment dispatch with transactional stock deduction and log | Implemented |
| 8 | Responsive interface for low-bandwidth devices | Implemented |
| 9 | Offline/PWA support | Not implemented — planned, see §5.4 |
| 10 | Field validation with real villages and mock data | Not completed — see §6 |

### 4.2 Architecture

A server-rendered PHP application with progressive JavaScript enhancement. Three layers:

```
┌──────────────────────────────────────────────────────────────┐
│ PRESENTATION                                                 │
│  Hand-written CSS design system · Leaflet + OpenStreetMap    │
│  Component library (includes/ui/) — pages compose, never     │
│  hand-write layout markup                                    │
├──────────────────────────────────────────────────────────────┤
│ APPLICATION                                                  │
│  PHP 8 · PDO prepared statements · JSON API (api/)           │
│  Session auth · CSRF tokens · upload validation              │
├──────────────────────────────────────────────────────────────┤
│ DATA                                                         │
│  MySQL 8 · InnoDB · utf8mb4 · 5 tables · foreign keys        │
└──────────────────────────────────────────────────────────────┘
```

**Why server-rendered rather than a single-page application:** the primary constraint is weak rural connectivity. A server-rendered page delivers usable content in one request and needs no build step to deploy. The page shell, styles, form and map container are all delivered as HTML; JavaScript fills in live data.

**Honest limitation:** the live report list, the summary counters and the map markers are populated by JavaScript after load. If JavaScript fails entirely, the page still renders and the map container and form are present, but the report list shows its loading state rather than data. A no-JavaScript fallback (server-rendered report list) is a known gap, listed in §5.4 as a candidate Final Day task alongside the offline queue. We are not claiming full progressive enhancement today.

### 4.3 Data model

Five tables with foreign-key relationships:

```
coordinators ──┐
               │
community_posts ──┬── equipment
       │          │
       │          └── dispatched_equipment
       │                    │
       └── fire_reports ─────┘
```

**Key fields:**

| Table | Purpose | Notable fields |
|---|---|---|
| `coordinators` | Login accounts | `password` (bcrypt hash), `full_name` |
| `community_posts` | Equipment stations | `latitude`, `longitude` as `DECIMAL(10,7)` |
| `equipment` | Stock per post | `quantity`, FK to post with cascade delete |
| `fire_reports` | Submitted sightings | `severity` and `status` as `ENUM`, `distance_km`, `nearest_post_id` |
| `dispatched_equipment` | Dispatch log | FK to report, post, equipment and coordinator |

**Status enum:** `pending`, `verified`, `handled`, `resolved`, `false`.
**Severity enum:** `low`, `medium`, `high`, `critical`.

Coordinates use `DECIMAL(10,7)` rather than `FLOAT` so stored positions do not drift.

### 4.4 Technologies and rationale

| Component | Choice | Why |
|---|---|---|
| Backend | PHP 8 | Ubiquitous on cheap shared hosting, which is what village-level deployments would realistically use. No exotic runtime. |
| Database | MySQL 8 / InnoDB | Standard, transactional (needed for stock deduction), and available on the same hosting. |
| Data access | PDO with prepared statements | Parameterised queries throughout; prevents SQL injection structurally rather than by convention. |
| Frontend CSS | Hand-written layered design system | A CDN framework would leave the interface unstyled when the connection drops — unacceptable given the target users. The system is split into layers and served as one cached response. |
| Maps | Leaflet 1.9.4 + OpenStreetMap | No API key, no billing, no vendor lock-in. Tiles load progressively; markers and popups still work if they fail. |
| Distance | Haversine formula (server-side) | Great-circle distance is sufficient at village scale and requires no external service. |
| Auth | PHP sessions + bcrypt | Standard, well understood, no custom cryptography. |
| Fonts and icons | System font stack, inline SVG | Zero network requests for typography or iconography. |

No proprietary or paid service is required to run the application.

### 4.5 Data sources

| Data | Source | Nature |
|---|---|---|
| Community post locations | Entered by the team | Representative of Bengkalis villages |
| Coordinator accounts | Seeded | Demonstration accounts |
| Fire reports | **Synthetic** | Generated for demonstration |
| Equipment inventory | **Synthetic** | Plausible post inventories |
| Map tiles | OpenStreetMap | Live, third-party, attributed |

**All operational data currently in the system is synthetic.** No real villager, report, or fire is represented. This must be stated during any demonstration.

### 4.6 Security and data handling

| Concern | Handling |
|---|---|
| SQL injection | PDO prepared statements with bound parameters; `ATTR_EMULATE_PREPARES` disabled |
| Cross-site scripting | All output escaped through a single `e()` helper |
| Password storage | bcrypt via `password_hash()` / `password_verify()` |
| Session security | `httponly`, `samesite=Strict`, strict mode, ID regenerated on login |
| CSRF | Per-session token verified on login and all state-changing endpoints |
| File upload | Extension whitelist, MIME sniffing **and** `getimagesize()` verification, 5 MB cap, randomised filename |
| Authorisation | Status updates and dispatch require an active coordinator session |
| Stock integrity | Transaction with `SELECT … FOR UPDATE` to prevent concurrent over-dispatch |

**Data minimisation:** residents do not create accounts, and no email, address or identity document is collected. Name is required so a coordinator can address the reporter; phone is optional and is not returned by the public JSON endpoint, so it reaches only signed-in coordinators.

---

## 5. Development Plan

### 5.1 Milestones

| Milestone | Planned | Status |
|---|---|---|
| Problem definition, case selection, abstract | Week 1 | Complete |
| Database schema, report form, public map | Week 2 | Complete |
| Coordinator verification, equipment records | Week 3 | Complete |
| Design system and responsive interface | Week 4 | Complete |
| One-command database setup and startup | Week 4 | Complete |
| Field validation with volunteers | Week 5 | Not started |
| Final Day: improvements from validation | Final Day | Planned |

### 5.2 Current progress

**Working end to end, demonstrated on synthetic data:**

- A resident submits a report without an account; the server stores the photo, computes the nearest post, and returns a confirmation with the report ID and distance.
- The report appears on the shared public map and in the recent-reports list.
- A coordinator signs in, opens the report, and changes its status; the public map reflects the new status.
- The coordinator dispatches equipment; stock is deducted (verified: 10 → 9) and a dispatch record appears.
- Unauthenticated requests to state-changing endpoints are rejected.

**Verified during development:**

| Check | Result |
|---|---|
| All pages return HTTP 200 | Pass |
| Coordinator login issues a redirect to the dashboard | Pass |
| Status update persists and is visible publicly | Pass |
| Equipment dispatch deducts stock correctly | Pass |
| Unauthenticated status update | Rejected (401) |
| Unauthenticated dashboard access | Redirected (302) |
| Nearest post computed for a test coordinate | 0.356 km to Posko Teluk Meranti — matches hand calculation |

**Not yet done:** field validation with real users, load testing under poor connectivity, and the two-way comparison against current practice described in §6.2.

### 5.3 Member contributions to date

| Member | Contribution |
|---|---|
| Farel | Schema design, all API endpoints, Haversine implementation, authentication, billing of the dispatch transaction, database installer |
| Raymond | Design system (layer structure, tokens, components), public reporting flow, coordinator console, accessibility and responsive behaviour |
| Gideon | Synthetic dataset, test scenarios, verification runs recorded in §5.2, documentation |

### 5.4 Planned Final Day tasks

Three substantive, self-contained tasks:

1. **Validation-driven refinement.** Apply the findings from the §6.2 test — specifically the labels and wording that proved ambiguous — and re-test the adjusted flow with the same participants.
2. **Offline-tolerant reporting.** Cache the reporting form and queue a submission when the connection drops, sending it when connectivity returns. This directly addresses the connectivity risk identified in §6.4.
3. **Verification audit trail.** Record which coordinator changed a status and when, so the response history is reconstructible. Requires one new column, an append-only log table, and a timeline view on the report detail page.

If time allows after these, a server-rendered report list (the no-JavaScript fallback noted in §4.2) is the next candidate.

---

## 6. Validation and Impact

### 6.1 Validation approach

Because the system is new, validation focuses on two questions:

1. **Usability:** can a first-time resident complete a report, unaided, in under two minutes?
2. **Workflow value:** can a coordinator verify a report and record a dispatch within one screen, faster than the current chat-based practice?

### 6.2 Validation plan

**Participants:** 5–8 people in two groups — 3–5 people briefed to act as residents (no prior exposure to the app), and 2–3 acting as coordinators.

**Protocol — resident task:** Given the scenario "you see smoke about 300 metres from the road", complete a report with a photo and severity, unaided. One member observes and records: time to completion, where they hesitate, whether the location step caused confusion, and whether a submission error occurred.

**Protocol — coordinator task:** Given a newly submitted pending report, verify it and dispatch two items from the nearest post. Record: time from opening the report to dispatch recorded, and any moment where the required action was unclear.

**Comparison:** The same coordinator tasks are also performed using a simulated chat-group workflow (a text thread with a photo and a location typed as prose). We record whether the coordinators could state, from the chat thread alone, the current status of the report and the remaining stock. This gives a small but honest before/after signal without claiming a population-level result.

**Metrics:**

| Metric | How measured | Target |
|---|---|---|
| Time to submit a report | Stopwatch, task start to confirmation | Under 2 minutes |
| Task completion rate | Reports successfully submitted / attempts | 100% by second attempt |
| Time to verify and dispatch | Stopwatch, report opened to dispatch recorded | Under 3 minutes |
| Status visibility | Coordinator can state a report's status from the record | Yes, by all participants |
| Comprehension of severity labels | Correct severity chosen for the given scenario | All participants |

The 2- and 3-minute targets are **design targets, not results.** They will be reported as pass/fail against measured times, including failures.

### 6.3 Expected benefit

| Beneficiary | Expected benefit |
|---|---|
| Residents | A sighting produces a durable record with a confirmation, instead of a message that scrolls away. |
| Coordinators | Verification and dispatch happen in one place, with the nearest post already identified and stock already visible. |
| Community post | Equipment records stay consistent with what was actually dispatched. |
| Village as a whole | The community's response becomes visible and auditable, which supports accountability to residents. |

**What we will not claim:** we will not claim reduced response time in the field, reduced burned area, or adoption rates. Those require operational deployment over time and are outside the scope of this phase.

### 6.4 Risks and mitigations

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| **Weak rural connectivity** breaks the page or the map | High | High | No framework, webfont or icon-font requests; one stylesheet; system fonts; the page shell and form render without JavaScript, though the live report list does not (see §4.2); offline queue planned for Final Day |
| **Residents report false or duplicate fires** | Medium | Medium | A `false` status exists and is visible; duplicate detection by proximity is a candidate for a later version and is **not** implemented |
| **Coordinators do not adopt a new tool** | Medium | High | The coordinator flow is deliberately shorter than the chat flow it replaces; adoption is exactly what §6.2 tests |
| **Low-literacy users struggle with labels** | Medium | Medium | Plain-language copy, severity shown with colour and examples ("Smoke only", "Spreading"); §6.2 tests comprehension directly |
| **Photo upload fails on slow connections** | Medium | Medium | Photo is optional; upload errors are surfaced in plain language with a next step |
| **Synthetic data is mistaken for real data** | Low | High | Labelled here and in the README; stated aloud in every demonstration |
| **Scope creep beyond three posts** | Medium | Medium | Scope is fixed for this phase; multi-village support is a deployment concern, not a prototype one |

### 6.5 Privacy

- Residents are not required to create an account; no email or identity document is collected.
- Name is required only so a coordinator can address the reporter; phone is **optional** and is not returned by the public JSON endpoint (§4.6).
- This was verified after implementation: the public endpoint previously used `SELECT r.*`, which included the phone column. It now lists columns explicitly, and the field is absent from the response.
- Uploaded photos are validated as images and stored with randomised filenames, preventing executable uploads.
- Passwords are stored only as bcrypt hashes.
- All demonstration data is synthetic; no real individual's information is used.
- No analytics or third-party tracking scripts are present. The only external request is OpenStreetMap map tiles.

### 6.6 Sustainability

- **No running cost per village.** No API keys, no paid map service, no cloud dependency; it runs on ordinary shared hosting.
- **No vendor lock-in.** Standard PHP and MySQL; data is portable with `mysqldump`.
- **Small maintenance surface.** No build step, no npm tree, no framework upgrade treadmill.
- **Extensible by design.** The component library and centralised copy layer mean a new screen, or an Indonesian-language interface, does not require rewriting existing pages.

---

## 7. References and Declaration

### 7.1 Third-party resources

| Resource | Use | Licence / attribution |
|---|---|---|
| Leaflet 1.9.4 | Map rendering | BSD-2-Clause |
| OpenStreetMap contributors | Map tiles | ODbL — attributed on every map |
| PHP 8, MySQL 8 | Runtime and database | PHP Licence, GPLv2 |
| Logo artwork | "Pantau Api" shield-and-camera mark | Created for this project |
| Hero and feature illustrations | Inline SVG | Created for this project |

No starter template, existing application, or previous competition entry forms part of this work. The implementation is the team's own.

### 7.2 Material AI assistance

Disclosed in accordance with the handbook (Technology and AI Usage, items 4 and 6):

| Tool | Role | Human responsibility |
|---|---|---|
| AI coding assistant (Claude) | Drafting and refactoring frontend code, reviewing the design system, and drafting this proposal's structure | All code was reviewed, executed and tested by the team; all factual claims, measurements and scope decisions were verified by the team |
| Google Gemini | Logo artwork generation | The logo concept and final selection made by the team; cropped and integrated by the team |

No AI tool was used to generate research findings, test results, or user evidence. No AI-generated content is presented as a measured result. The team understands and can explain all submitted code, and accepts responsibility for correcting it.

### 7.3 Declaration of originality

> We declare that Pantau Api is an original project created by team **Ctrl Alt Delete** for STACK 2026, that it has not been submitted to any other competition, and that it is not a renamed or repackaged version of an existing project. Third-party libraries and resources are used under their stated licences and are attributed above. Material AI assistance is disclosed above. All data shown in the current prototype is synthetic. All stated progress is accurate, and planned features are identified as planned.

| | |
|---|---|
| Farel Yamotaro Hia (leader) | _______________________ |
| Raymond Ganda Pasaoran Simarmata | _______________________ |
| Gideon Finsus Siburian | _______________________ |

*The signed Declaration of Originality is attached as an appendix, per s.id/DeclarationOfOriginalitySTACK2026.*

---

### References

[1] Ministry of Environment and Forestry of Indonesia. *SiPongi — Karhutla Monitoring System.*

[2] NASA FIRMS. *Fire Information for Resource Management System* — documentation on satellite active-fire detection.
