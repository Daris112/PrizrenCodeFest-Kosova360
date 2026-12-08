# POLICE CONNECT – Kosovo | Competition Presentation Pack

**Status of this pack:** prepared from the repository review and its existing documentation on 8 November 2026. Treat all demo records below as synthetic examples. The application is a competition prototype, is not deployed, and is not approved for operational police use.

**Core message:** **POLICE CONNECT – One Platform. Every Community. A Safer Kosovo.**

**Presentation placeholders:** Team: `[Team name / member names]` · Competition: `[Competition name]` · Contact: `[Approved team contact]`

## Evidence and claim boundaries

Reviewed sources include `README.md`, `INTEGRATION_REPORT.md`, `DEPLOYMENT.md`, routes, controllers, policies, requests, models, migrations, Blade templates, translations, JavaScript, and the existing PHPUnit result cache. No live demo session, visual browser review, security assessment, or fresh test run was performed for this pack. The integration report records **52 tests passed, 360 assertions**, a frontend build pass, and a focused authorization test pass. Its tests used SQLite in memory; it explicitly says MySQL staging, visual/accessibility checks, load testing, and independent security review remain outstanding. Do not describe these historical results as a new verification in this phase.

| Status | Verified implementation and evidence | Presentation boundary |
| --- | --- | --- |
| Implemented; automated coverage recorded in the integration report | Police report form; authenticated and anonymous submissions; hashed anonymous tracking secret; private attachments behind authorized downloads; owner/staff access rules; assigned police queues; status history; internal notes; database notifications; throttling. | Prototype workflow only. Not an official police channel or emergency response service. Staff provisioning is manual/trusted-operator work; no complete role administration UI. |
| Implemented; automated coverage recorded | My Community authenticated reporting, municipality/locality/category selection, map coordinates, private photos, municipal queues and status changes, approved public summaries, announcements, scoped reference-data screens. Police and community records share `police_reports` with a type discriminator and separate authorization paths. | Private by default. Only separately approved public summaries are listed. Real municipal operations and institutional routing are not connected or authorized. |
| Implemented; automated coverage recorded | Together Kosovo activity/campaign discovery and approval, registration/capacity/cancellation, opt-in volunteer profiles, organizer attendance verification/audit records, verified hours/certificates, project proposals/review/support/public progress. | Certificates document prototype-verified participation, not professional qualification. Public support does not mean municipal approval, funding, permits, or implementation. |
| Implemented; automated coverage recorded | Smart Kosovo Leaflet map and JSON data route; municipality/category/search filters; approved/public data from app records; map omits raw report coordinates. | OpenStreetMap tiles are requested by the visitor's browser. The endpoint is combined and unpaginated. Do not claim live feeds from government systems or external road databases. |
| Implemented; selected coverage recorded | Registration/login/logout, citizen default role, server-side role and resource checks, private local file storage, validation, session regeneration, rate limits, EN/SQ/SR translation files, database notifications/preferences, responsive styles/components. | No password reset, email verification, profile/password management, unified admin dashboard, role-management UI, general audit log, production email/SMS, or broadcasting. The repository documents selected tests, not full browser, accessibility, penetration, MySQL staging, or load certification. |
| Needs further verification | Local project environment is configured for MySQL and private local storage. A prior readiness report records all 13 migrations applied locally. Integration report records SQLite-only tests. | Do not equate local state with staging or production readiness. No real accounts, database records, migration state, or current database health were inspected for this pack. |
| Partial / demo-only | Homepage and navigation introduce the systems. Homepage announcements, impact numbers, and map preview are explicitly demonstration content; the preview map is a schematic illustration, not a live data layer. Some secondary destinations are honest preview pages. | Do not use homepage sample numbers as real outcomes. Capture the Smart Kosovo page for a live map screenshot, not the homepage illustration. |
| Future work | Institutional authorization/integration; staging and production operations; security/privacy review; role administration; password recovery/email verification; general administration; bounded map queries/scale; deeper accessibility and browser checks; approved notification channels. | Label all as future possibilities, not committed partnerships or delivered features. |

## Strongest features to emphasize

1. Four related civic workflows presented through a consistent service platform.
2. A shared police/community report model with an explicit report type and separate authorization/work queues.
3. Useful privacy controls in the implemented flows: anonymous lookup requires both reference and a hashed secret; attachments are stored privately; report owners and authorized staff have scoped access; public community summaries require approval; map output uses public-approved content and does not return raw coordinates.
4. A complete volunteer participation loop from approved opportunity to registration, verified attendance, hours, and participation certificate.
5. Municipality-scoped review, project proposals, public progress, and approval controls.
6. English, Albanian, and Serbian localization structure, plus an interactive Leaflet/OpenStreetMap map.
7. Existing automated feature coverage with explicit limits; describe the 52/360 result as the integration report's recorded result.

## Limitations to acknowledge plainly

- This is a competition prototype; it is not deployed, not an emergency channel, and has no documented institutional approval or partnership.
- Institutions, staff, routing, response times, and public-service integrations are not operationally connected. Routing rules in the app do not establish real institutional responsibility.
- No general admin console, safe role-management interface, password recovery, email verification, or full account management.
- In-app notifications are synchronous database notifications. Official report-response email is queued when a real mailer is configured; the current log mailer sends no email. SMS, broadcasting, and production operations are not configured.
- Independent privacy/legal review, security assessment, MySQL staging authorization checks, visual/keyboard/screen-reader review, and realistic load/performance tests are outstanding.
- Smart Kosovo map data comes from approved/public app records. Its combined endpoint is currently unpaginated, and the browser contacts OpenStreetMap for tiles.
- Homepage impact/statistics and map preview sections use clearly labeled demo content; they are not measured results.

## Slide outline (15 slides)

Use 16:9, deep navy `#12304a`, white, quiet blue accents, neutral grey, and green for community participation. Use the existing in-app wordmark/component as the brand mark; do not invent a government seal or institutional logo. Keep each slide to one message, large type, one meaningful visual, and no more than 3–5 short points. Capture real screenshots from the running application after the browser/privacy checks in the final checklist. No screenshot has been included in this pack.

### 1 — POLICE CONNECT – Kosovo

**One Platform. Every Community. A Safer Kosovo.** A citizen-centered prototype connecting police services, local issues, volunteering, and public community information. Team: `[Team]` · Competition: `[Competition]`.

**Visual:** existing app wordmark over navy; subtle four-system line icons. Avoid official insignia. **Speaker:** “We are presenting a working prototype and a proposed way to bring four related community services into one place.”

### 2 — A fragmented experience

People may have to search across different channels to raise a police concern, report a local issue, find a volunteer activity, or locate approved public information. Progress and responsibility can be hard to follow when those experiences are disconnected. This is the problem POLICE CONNECT is designed to explore; we are not claiming every institution has the same current process.

**Visual:** four separate entry points leading to a confused citizen, clearly labeled “problem we aim to address.”

### 3 — One platform, four services

One account gives a citizen a consistent starting point for **Police Services**, **My Community**, **Together Kosovo**, and **Smart Kosovo**. Each has a distinct purpose; reporting, participation, and public discovery connect through shared application infrastructure.

**Visual:** four colored cards around one citizen/account icon. Caption: “A prototype concept—not an institutional network.”

### 4 — Police Services

Submit a police-related report; choose an account-linked or anonymous flow; attach permitted files; follow status using an account or anonymous reference plus secret. Authorized staff views support queues, status updates, and internal notes.

**Visual:** real capture of the report form and, separately, tracking/timeline. Use a synthetic record only. Footer: “Competition prototype. Not an official police or emergency-response service.”

### 5 — My Community

Choose a municipality and locality; describe an issue and select its location; add a private photo; follow the report. Municipal staff tools support assignment, status changes, notes, and separate approval of a public summary.

**Visual:** real location-selection form and a public issue detail showing only approved summary data. Explain that public reporting is opt-in through review, not automatic disclosure.

### 6 — Together Kosovo

Discover approved activities and campaigns; register; organizers record and verify attendance; verified participation can count toward hours and certificates. Citizens can propose community projects; authorized reviewers can update proposal status and public progress.

**Visual:** real approved activity plus registration control; if showing attendance, use a synthetic organizer record. State that participation certificates are not professional qualifications.

### 7 — Smart Kosovo

Explore approved public app information on an interactive map: approved community issues, published activities/projects, and visible announcements as available in the current dataset. Filter by municipality/category and search.

**Visual:** real Smart Kosovo page with a synthetic or reviewed public record and filters. The homepage’s schematic map is an illustration. The map uses Leaflet and OpenStreetMap tiles; app records supply the markers. It is not an official live feed.

### 8 — Shared foundations

One Laravel application and account system; module-specific server-side permissions; shared report and update tables; municipality reference data; private file storage; database notifications; a map data route.

**Visual:** architecture diagram in the next section. Explain that “shared” means one app/database architecture with separate type and permission checks, not unrestricted cross-institution access.

### 9 — A report’s path

1. Citizen registers/logs in where required (anonymous police reporting is also available).
2. Chooses Police Services or My Community and submits validated information.
3. The app stores it in the relevant report type and starts its status history.
4. An authorized role reviews it within the prototype’s workflow.
5. Status changes can create an in-app database notification; approved public summaries are separate.

Institutional routing, responsibility, and real response depend on future authorization and operating arrangements. The app does not promise investigation or a response time.

### 10 — Technology in the codebase

- **PHP 8.3 + Laravel 13:** routes, validation, authentication, policies, services, and database access.
- **Blade + Tailwind CSS 4 + Vite 8:** server-rendered pages and compiled interface styles/assets.
- **JavaScript + Leaflet 1.9 + OpenStreetMap tiles:** interactive map and form interactions.
- **MySQL locally; SQLite in-memory for the reported test run:** relational persistence and isolated automated tests.

No Alpine.js or Chart.js dependency was found. Do not list them. Mention map tiles need internet access in a live demo.

### 11 — Privacy and access controls

Implemented: login/session protections and throttles; role/resource checks; private local uploads with authorized download routes; municipality-scoped community staff access; internal notes excluded from citizen views; separately approved public summaries; anonymous tracking secret hashed and paired with a reference; public map omits raw report coordinates.

**Caveat:** these are implemented controls, not an independent security certification. Real data needs institutional, legal/privacy, operational, and security approval first.

### 12 — Potential social value

The intended value is a clearer citizen starting point, more visible approved local issues, easier discovery of volunteer opportunities, and a way to follow proposal progress. These are potential benefits to evaluate with communities and institutions—not measured impact claims.

**Visual:** citizen → review → visible approved progress; no numeric counters.

### 13 — What comes next

Subject to stakeholder approval: safe role/account administration; password reset and email verification; authorized integrations; bounded and load-tested map data; approved notification channels; accessibility/browser review; independent privacy and security work; staged institutional pilots.

Label every item “future work.” No partnership or rollout is implied.

### 14 — Why bring these systems together?

Four connected civic journeys; consistent access and interaction; shared reporting foundation with distinct permissions; participation as well as reporting; geographic discovery of approved information; English, Albanian, and Serbian language support.

**Visual:** four modules flowing into one platform, with privacy boundaries visible. Closing point: the differentiator is the combination and the deliberate separation of private work from public summaries.

### 15 — Thank you

**POLICE CONNECT – Kosovo** · **One Platform. Every Community. A Safer Kosovo.** · “Thank you.” · `[Team and approved contact]`.

**Visual:** same identity as slide 1; no fabricated endorsement, partner marks, or contact details.

## Technical architecture diagram (current implementation)

```mermaid
flowchart LR
    C[Citizen / anonymous visitor]
    P[Police staff / police admin]
    M[Municipal staff / municipal admin]
    O[Volunteer organizer / super admin]
    B[Blade pages + CSS + JavaScript]
    L[Laravel 13 web application<br/>routes, controllers, requests, services]
    A[Authentication + server-side role/policy checks]
    PS[Police Services]
    MC[My Community]
    TK[Together Kosovo]
    SK[Smart Kosovo page + JSON data route]
    DB[(Configured relational database<br/>local environment: MySQL<br/>reported tests: SQLite memory)]
    FS[(Laravel private local file storage)]
    N[Laravel database notifications<br/>plus queued report-response email when configured; no SMS/broadcast]
    MAP[Visitor browser → Leaflet → OpenStreetMap tiles]

    C --> B
    P --> B
    M --> B
    O --> B
    B --> L
    L --> A
    A --> PS
    A --> MC
    A --> TK
    A --> SK
    PS --> DB
    MC --> DB
    TK --> DB
    SK --> DB
    PS --> FS
    MC --> FS
    TK --> FS
    PS --> N
    MC --> N
    TK --> N
    B --> MAP
```

The report modules share the `police_reports` table, attachments, and update history; `report_type` plus policies/queries separate police and community records. Smart Kosovo JSON is a web route, not a separate API service. The app sends no raw report coordinates in its public map response. Map tiles are a browser-side third-party dependency.

## Live demonstration plan (6 minutes; synthetic data only)

**Before doors open:** use an isolated demo/staging copy and accounts created specifically for the event. Do not create privileged accounts in the shared local database. Confirm with the project owner that the exact account provisioning and demo data are isolated and safe. Keep credentials in a password manager/off-screen; use fictional names and `.test` addresses. Ensure screenshots contain no real records, browser autofill, personal email, debug toolbar, or secrets. Verify the app is actually in the target environment and the demo accounts work. If any route, role, map, or tile fails during rehearsal, use the backup capture and name it as a screenshot walkthrough.

| Time | Action | Spoken cue |
| --- | --- | --- |
| 0:00–0:35 | Homepage; point to four systems. | “This prototype gives citizens one starting point for four related community journeys.” |
| 0:35–1:40 | Citizen account; open Police Services; use a prepared draft/synthetic flow. Show anonymous option and tracking page without submitting sensitive content. | “A submission receives a reference; anonymous tracking also requires a secret. This is not an official police channel.” |
| 1:40–2:35 | My Community form with fictional municipality/locality, map point and photo; show report list/timeline or pre-seeded demo record. | “Community submissions are private by default. Any public summary is a separate approved version.” |
| 2:35–3:35 | Together Kosovo approved activity; show registration interface; open campaign/project progress. | “The prototype carries participation from signup through organizer-verified attendance. Project support is not municipal approval.” |
| 3:35–4:25 | Smart Kosovo; filter to a municipality/category and open an approved synthetic item. | “These map markers come from public-approved records in this app, not a government feed.” |
| 4:25–5:25 | Sign out; use a separately provisioned synthetic municipal or police account (avoid role changes live); show only its authorized queue and one status workflow. | “The application separates police and municipality permissions. The accounts and workflow are demonstration-only; no institution is connected.” |
| 5:25–6:00 | Return home/title; closing statement. | “Our next step is validation with communities and authorized institutions, alongside the security, privacy, and operational work required before real use.” |

**Backup walkthrough:** save 6–8 genuine screenshots captured from the rehearsed app: home, police form, anonymous tracking explanation with secrets hidden, community form, issue timeline, approved activity, project progress, filtered Smart Kosovo map, and scoped staff queue. Store an offline PDF copy and a short recorded walkthrough on the presentation laptop. Clearly label it “recorded prototype walkthrough.” Do not fabricate interface states or use real people’s records.

## Fictional demonstration dataset

Synthetic and illustrative only. These examples are content to stage in an isolated demo database after manual review; they have not been inserted into the project database. The locations and identities are invented labels. Do not present counts, statuses, or dates as official statistics.

| ID | Type | Fictional example | Initial/demo state | Public display |
| --- | --- | --- | --- | --- |
| DEMO-P-001 | Police Services | “Demo: repeated late-night noise near Example Park.” Reporter: Citizen Demo, `citizen.demo@example.test`. | Submitted; synthetic account-linked sample. Do not use realistic allegation details. | Private; never publish on Smart Kosovo. |
| DEMO-P-002 | Police Services | “Demo: suspicious message reported for awareness.” | Anonymous-flow walkthrough only; use a disposable reference and secret generated in isolated demo. | Private; show only the limited tracking result. |
| DEMO-C-001 | Community issue | “Demo streetlight out near Sample Lane.” Municipality/locality: “Demo Municipality / Sample Quarter.” Photo: a staged, non-identifying image. | Received → municipal review, synthetic progression. | Only a separately approved generic summary and approximate demo location. |
| DEMO-C-002 | Community issue | “Demo: damaged pavement by Sample Square.” | Assigned to synthetic municipal role; no real department/official name. | Approved public summary with no exact coordinates or photo. |
| DEMO-C-003 | Community issue | “Demo: litter around Sample Stream.” | Under review; synthetic. | Private until summary approval. |
| DEMO-V-001 | Volunteer activity | “Demo community garden clean-up.” Organizer: `organizer.demo@example.test`; safe, supervised non-hazardous activity. | Published in demo only; capped sample registrations. | Public within isolated demo. |
| DEMO-V-002 | Campaign | “Demo: Neighbourhood Green Weekend.” | Approved/published by synthetic demo admin. | Public within isolated demo. |
| DEMO-T-001 | Community project | “Demo: add benches to Sample Square.” | Under review → approved → in progress, with synthetic public progress update. | Public only in approved synthetic state. |
| DEMO-M-001 | Map announcement | “Demo: community clean-up meeting point.” | Published synthetic announcement. | Public on the demo map/list only. |

Use reserved `.test` email domains; do not use real phone numbers, real evidence, actual citizen reports, precise homes, or realistic private police content. If reporting records in the app cannot be safely isolated from the shared local MySQL environment, present the dataset as slides only and do not load it.

## Speaking scripts

### Short version (about 3 minutes)

Good [morning/afternoon]. We are presenting POLICE CONNECT – Kosovo, a competition prototype built around one idea: **one platform, every community, a safer Kosovo**.

People may need different channels to raise a police concern, report a local infrastructure problem, find a volunteer activity, or learn what is happening in their community. We are not saying every institution has the same problem. We are asking whether a clearer, connected digital starting point could make these journeys easier to understand.

POLICE CONNECT brings together four systems. Police Services lets a person submit a report and follow its status, including an anonymous option with a reference and a separate secret. My Community supports municipality-based issue reports, private photos, location selection, and a review workflow. A public issue summary is separate and requires approval. Together Kosovo connects approved volunteer activities to registration and organizer-verified attendance, and gives communities a way to propose projects and show public progress. Smart Kosovo presents approved public app information on a filtered map.

These services share an application and reporting foundation, while server-side permissions separate the records and staff workflows. The interface is built with Laravel, PHP, Blade, Tailwind, JavaScript, and Leaflet. The map uses OpenStreetMap tiles. The existing integration report records 52 automated tests passing with 360 assertions. That is useful evidence, but it is not a current end-to-end rehearsal, security certification, or production approval.

We want to be clear about the boundary: this is not an official Kosovo Police system or emergency service. There is no documented institutional partnership or live integration. The local prototype uses private file storage and role checks, but independent security and privacy reviews, MySQL staging checks, operational ownership, and institutional authorization are still needed before real data could be used.

Our contribution is a working demonstration of how reporting, participation, and public discovery could fit together while keeping private reports separate from approved public information. We hope to validate that idea with communities and authorized institutions. Thank you.

### Standard version (about 5 minutes)

Good [morning/afternoon]. We are [team name], and this is POLICE CONNECT – Kosovo: **one platform, every community, a safer Kosovo**.

The starting point is a familiar kind of friction. Someone may want to raise a police concern, tell a municipality about a damaged streetlight, find a way to volunteer, or see approved information about their area. Those journeys can live in different places and may be difficult to follow. We present this as a problem worth solving, not as a claim that every Kosovo institution currently works the same way.

Our proposal is one digital starting point with four connected systems. Police Services supports report submission, private attachments, account-linked tracking, and an anonymous route where the submitter tracks with both a reference and a secret. Authorized staff workflows include queues, status changes, and internal notes. This is a prototype process; it is not an official police channel and it cannot promise a response or investigation.

My Community focuses on local issues. A signed-in citizen chooses a municipality and locality, describes the issue, can select a map point, and can attach a private photo. The report is private by default. If an issue is to appear publicly, staff prepare and approve a separate summary and approximate location. The app’s police and community reports share a database model, but a report type and separate policy checks keep those workflows distinct.

Together Kosovo adds participation. People can discover approved volunteer activities and campaigns and register. Organizers record attendance; verified participation can contribute to hours and certificates. Those certificates are participation records, not professional qualifications. Residents can also submit a community project proposal. Review status and approved public progress can make the process easier to follow, while support from other users does not mean funding or municipal approval.

Smart Kosovo is the public discovery layer. It uses Leaflet for the map interface and OpenStreetMap for map tiles. Its data route combines public-approved records from this application: community issues, activities, projects, and announcements as available. It does not connect to an official government feed, and it does not expose raw report coordinates. The homepage’s small schematic map is only an illustration; we will show the actual Smart Kosovo page in the live demonstration.

Technically, the prototype is a Laravel 13 and PHP application with Blade-rendered pages, Tailwind CSS, JavaScript, and a relational database. In-app notifications are stored in the database. Report-response email is implemented with a database queue, but the current log mailer is not a delivery service; no real email has been delivered or verified. SMS is not configured. A prior integration report records 52 passing automated tests and 360 assertions on an in-memory SQLite database, plus a successful frontend build. These results provide a baseline, not proof of production readiness. There has not been a browser accessibility review, load test, independent penetration test, or MySQL staging authorization review in that report.

Privacy is part of the design. Private uploads are stored on Laravel’s private local disk and downloaded through authorized routes. Citizens see their own account-linked reports; anonymous tracking requires the secret as well as the reference. Municipal staff scope is tied to their municipality. Public summaries are separately approved. These are meaningful controls in the code, but they still need independent review and proper operational safeguards.

We have not documented institutional approval or partnerships, and none should be inferred from this presentation. Before any real citizen or police data is used, the project needs formal authorization, legal and privacy review, secure staging and production infrastructure, trusted role administration, a retention and incident process, and independent security assessment. The next step is to validate the journeys with communities and authorized stakeholders using fictional records.

POLICE CONNECT demonstrates how public reporting, community participation, and approved local information could share a clear starting point without treating every record as public. That is the idea we invite you to evaluate. Thank you.

### Detailed version (about 8 minutes)

Good [morning/afternoon]. We are [team name], and we are presenting POLICE CONNECT – Kosovo. Our central message is **one platform, every community, a safer Kosovo**.

We began with a simple question: when a person wants to raise a police-related concern, report a local issue, volunteer, or find information about their area, should they have to understand several disconnected digital journeys before they can act? These needs are different, and the responsible institutions are different too. Our premise is not that every institution has identical gaps. It is that citizens could benefit from a clearer starting point that helps them choose the right kind of journey and understand what happens next.

POLICE CONNECT is a prototype exploring that idea. It brings four systems together under one platform experience. Let me walk through them.

First, Police Services. The application has a report form, permitted private attachments, an account-linked route, and an anonymous option. An anonymous submitter receives a reference and a separate tracking secret; the secret is stored as a hash and both values are required to retrieve a limited status timeline. For signed-in users, the app applies ownership checks. Staff screens provide queues, status updates, and internal notes, with police role checks on server-side actions. That is a prototype workflow, not an operational police service. It does not guarantee a response, investigation, monitoring, or response time, and it is never a replacement for emergency services.

Second, My Community. A citizen signs in, selects a municipality and locality, describes an issue, chooses a location on the map, and may attach a photo. This starts as a private report. Authorized municipal roles can review it, assign it, update its status, and keep internal notes. If a public listing is appropriate, staff approve a separate public title, description, and approximate location. That separation matters: a private submission is not automatically published, and public map entries should not reveal exact submitted coordinates or photos.

The interesting architectural point is that police reports and community reports use a shared report table, attachments, and update history. A report-type field identifies each workflow, and queries and policies keep the staff queues distinct. Shared infrastructure can reduce duplication, but it must not mean every role can browse every report. The implementation includes those checks, and the remaining MySQL staging and independent security work is important evidence we still need.

Third, Together Kosovo. The public directory presents approved activities and campaigns. A person can register, and the application checks activity capacity. An organizer records attendance; verified attendance can build verified participation hours and issue a participation certificate. Organizers can also publish progress updates. Community members can submit project proposals, support proposals, and follow approved public progress. Again, we make a careful distinction: a certificate records participation in this prototype; a project’s support count does not constitute funding, a permit, municipal approval, or a promise to deliver. Activities must stay within safe, appropriately supervised participation and cannot recruit volunteers to do hazardous or professionally regulated repair work.

Fourth, Smart Kosovo. This is the geographic discovery experience. The app uses Leaflet and OpenStreetMap tiles. Its own data route can return app records that meet public visibility rules: approved community summaries, published activities, public project information, and visible announcements. Visitors can filter and search. It is not a real-time feed from government systems or a comprehensive official map. The homepage contains a schematic map illustration; the interactive Smart Kosovo page is the actual map experience. The current combined data endpoint is not paginated, so performance under large volumes still needs work.

Why bring these systems together? The user starts from a consistent interface and account, and the four services cover reporting, local participation, and public discovery. Municipality information and the relational database support the workflows. A common architecture also creates clear privacy boundaries: private reports and attachments are handled differently from their approved public summaries. The application supports English, Albanian, and Serbian translations, which is a foundation for more inclusive access, although every page and interaction still needs broader language and accessibility review.

The technology stack reflects what is in the codebase: PHP and Laravel for application routing and server-side behavior; Blade for page rendering; Tailwind CSS and Vite for the interface and frontend build; JavaScript for interactive controls; Leaflet for the map; OpenStreetMap for map tiles; and MySQL in the local configured environment. The integration report’s automated run used SQLite in memory. In-app notifications are stored synchronously in the database, and official report responses can enqueue a privacy-limited email when a real mailer and worker are configured. The current local log mailer does not send messages; SMS and real-time broadcasting are not configured. We are not listing Chart.js or Alpine.js because those dependencies were not found.

We have useful evidence, but we want to state its limits accurately. The integration report records 52 passing automated tests with 360 assertions and a successful asset build. The tests cover important flows such as report privacy, role scopes, public map visibility, activity registration, and localization. Those results were recorded for an isolated SQLite test run. They do not establish that production MySQL behavior has been verified, that every permission combination is secure, that the app works at load, or that the interface has passed a full keyboard, screen-reader, and mobile review. We have not performed an independent penetration test or privacy assessment.

The application is not deployed and has no documented institutional partnership or approval. The local project is not an authorized police system. It has no complete role administration interface or general administration dashboard. Before any real citizen or police data is used, we would need written institutional authorization, legal and privacy review, decisions on data location and retention, trusted operational ownership, isolated staging and production systems, backups and incident response, and an independent security assessment. We would also need institutional integrations to be agreed and built; they are not part of the current prototype.

Our demonstration today therefore uses only fictional accounts and records. We will show a report flow, a private community issue, an approved volunteer activity, the public map, and a role-scoped staff view. If the live app or map tiles are unavailable, we have an offline screenshot walkthrough captured from the actual application. The screenshots will be labeled and contain no real personal or confidential data.

We see POLICE CONNECT as a serious prototype with practical workflows and a clear next step: validate the user journeys with communities and authorized institutions, then close the security, privacy, accessibility, scaling, and operational gaps before any pilot. The larger value is the possibility of connecting these four journeys while keeping each institution’s responsibilities and private records properly bounded.

One platform. Every community. A safer Kosovo. Thank you.

## Judges’ questions and concise answers

### Project concept

1. **What problem does POLICE CONNECT solve?** — It explores a single digital starting point for police-related reports, local community issues, volunteering, and approved public information. We frame fragmentation as a problem to investigate, not a quantified national finding.
2. **Why is it necessary?** — The four journeys are related from a citizen’s point of view. A prototype can test whether a consistent entry point and clearer status information are useful. Need should be validated with residents and responsible institutions.
3. **Who are the main users?** — Citizens and community participants; police and municipal staff in separate role-scoped workflows; and volunteer organizers. Actual institutional use is not established.
4. **What makes it different?** — It combines reporting, participation, and public geographic discovery while using one app and shared report foundation with explicit workflow and access separation.
5. **Is this an official Kosovo Police service?** — No. It is a competition prototype, not deployed or authorized for operational police use and not an emergency-response channel.

### Technical architecture

6. **Why Laravel?** — The project uses Laravel for routing, request validation, authentication, authorization policies, database models, and server-rendered pages. It fits the PHP codebase and gives the prototype a conventional maintainable structure.
7. **Why MySQL?** — The local configured application uses MySQL. The prior automated test run used in-memory SQLite for isolation. MySQL staging behavior still needs verification.
8. **How do the four systems communicate?** — They are modules in one Laravel application. They use the relational database and common user/account layer. Police and community reporting share tables with a report type and separate authorization paths.
9. **Why centralize reports?** — Shared references, attachments, and status history reduce duplicated mechanics and let users follow familiar patterns. Separate type checks, policies, and queues are essential to prevent cross-workflow access.
10. **How does the map get its data?** — A Laravel web JSON route selects records already stored in this application and applies public/approval visibility rules. Leaflet displays them; OpenStreetMap provides map tiles. It is not an external institutional feed.
11. **What is the frontend?** — Blade, Tailwind CSS 4, Vite 8, and JavaScript; Leaflet 1.9 handles maps. The app is server rendered with interactive enhancements.
12. **Can it scale to all Kosovo?** — Not demonstrated. Reference data includes Kosovo municipalities, but scale, hosting, database performance, operations, and institutional participation need staged testing. The map endpoint also needs pagination/bounds before large volumes.

### Security and privacy

13. **How do you protect police-related information?** — Role/resource checks, private file storage, authorized attachment downloads, internal-note visibility rules, validation, rate limits, and anonymous tracking with a hashed secret are implemented. They still need independent review and production hardening.
14. **Can citizens see another citizen’s reports?** — Account-linked report queries and policy checks scope access to the owner. Anonymous records require both the reference and secret for limited status tracking. We still require complete role/action testing on isolated MySQL staging.
15. **How are institutional permissions separated?** — Police queues accept police roles and police report types; municipal permissions are tied to municipality and community report type; server-side policies and guards protect actions. There is no complete admin UI for provisioning those roles.
16. **How are uploads protected?** — Police/community evidence is stored on Laravel’s private local disk and served via authorized controller routes. The storage folder must not be exposed through the public web root.
17. **What happens after unauthorized access is attempted?** — The relevant controller/policy rejects the action, generally with an HTTP 403 or a not-found response for hidden records. Full production monitoring and a formal incident response process are not yet configured.
18. **Is there audit logging?** — There are audit records for volunteer attendance verification and status histories for reports/projects. There is no general platform-wide audit log for every privileged action.
19. **Is anonymous reporting fully anonymous?** — The app does not link anonymous reports to a user account, and the tracking secret is hashed. This does not establish anonymity from hosting/network logs or a complete privacy guarantee; that needs review.

### Practical implementation

20. **How would institutions use it?** — Only after authorization, agreed responsibilities, provisioning, staff training, integration design, operational ownership, and privacy/security approval. Today the staff screens are prototype workflows.
21. **How would municipalities participate?** — The code supports municipality-scoped roles, reference data, review queues, assignments, and announcements. Real municipal onboarding and operating agreements are future work.
22. **What happens after submission?** — A validated record is stored, a status-history item is created, and an in-app database notification may be written for account-linked users. Review and any action depend on an authorized operational process not connected here.
23. **Who reviews reports?** — The prototype provides role-scoped police and municipal staff queues and assignment rules. It does not designate or connect actual reviewers.
24. **How is it maintained?** — A future operator would need a private source repository, release/rollback process, secure infrastructure, database/file backups, monitoring, patching, and named service ownership. These production arrangements are not set up here.
25. **Can it guarantee response times or resolution?** — No. There is no service-level agreement or institutional operating connection.

### Future development

26. **Can official systems be integrated?** — Technically possible through agreed interfaces, but no official integration exists. Data sharing, authentication, legal authority, and institutional approval must come first.
27. **What are the biggest challenges?** — Trust and authorization; clear responsibility and routing; protecting sensitive reports; accessibility and multilingual completeness; sustainable operations; and achieving enough institutional participation to make the workflows useful.
28. **What would you build next?** — First, validate user journeys and permissions in isolated staging with fictional data; then address account/role administration, password recovery, map bounds/pagination, accessibility, operational security, and approved integrations.
29. **Do you have impact numbers?** — No verified real-world impact figures. Homepage statistics and announcements are explicitly demo content. We would define measures with stakeholders and collect them only after an authorized pilot.
30. **Do volunteer certificates qualify someone for skilled work?** — No. They document app-verified participation only; they are not a professional qualification, license, or safety certification.

## One-page project summary

**Project:** POLICE CONNECT – Kosovo  
**Slogan:** One Platform. Every Community. A Safer Kosovo.

**Overview:** A competition prototype for a citizen-centered digital platform linking four distinct journeys: police-related reporting, municipal community issues, volunteering/community projects, and discovery of approved public information. It aims to make those journeys easier to find and follow through one consistent interface.

**Problem:** People may need different channels to raise a safety concern, tell a municipality about a local issue, join a volunteer activity, or find information about their area. The project proposes a unified entry point; this is a design hypothesis, not a measured claim about every institution.

**Solution and systems:** Police Services supports account-linked and anonymous report submission and tracking, private attachments, and staff status workflows. My Community supports municipality/locality-based private reporting, location selection, municipal review, and separately approved public summaries. Together Kosovo supports activities, campaigns, registration, verified attendance, participation records, project proposals, review, and public progress. Smart Kosovo displays approved app information on a searchable/filterable Leaflet map.

**Target users:** Citizens, community participants, authorized police staff, municipal staff, and volunteer organizers—subject to future institutional authorization and operational agreements.

**Technology:** PHP 8.3, Laravel 13, Blade, Tailwind CSS 4, Vite 8, JavaScript, Leaflet 1.9, OpenStreetMap tiles, and a relational database. The local configured app uses MySQL; the recorded automated suite used SQLite in memory. Notifications are currently stored in the database.

**Differentiators:** Four related systems under one user experience; common report infrastructure with distinct type and permissions; private-by-default reporting and approved public summaries; a volunteer lifecycle from registration to verified participation; geographic discovery; English, Albanian, and Serbian translation files.

**Potential social impact:** A clearer starting point for citizen communication, better visibility of approved local issues, easier volunteer discovery, and more visible project progress. These are potential benefits to validate, not measured outcomes.

**Current status:** Implemented prototype; integration report records 52 passing tests (360 assertions) and a successful frontend build. No official partnership/approval, production deployment, independent security/privacy review, full browser/accessibility review, load test, or MySQL staging validation is documented. Not an emergency service or approved operational police system.

**Future opportunities:** Institutional authorization and integrations; safe role/account administration; account recovery/email verification; accessibility and language completeness; map pagination and load testing; approved email/SMS if required; operational ownership, backup, monitoring, incident response, and independent security/privacy assessment.

## Competition checklist

- [ ] Confirm isolated demo/staging host, application version, and database; do not use the shared local MySQL account for demo provisioning.
- [ ] Provision fictional citizen and authorized demo staff accounts through a trusted operator; rehearse each role and direct URL.
- [ ] Load only reviewed synthetic data; avoid real personal information, evidence, addresses, or police details.
- [ ] Confirm the four areas load and every shown interaction works in the presentation environment.
- [ ] Confirm database and migrations on isolated demo environment; do not run migrations against shared/local/production DB during presentation setup.
- [ ] Test map tiles and filters online; prepare offline backup captures if OpenStreetMap/network is unavailable.
- [ ] Capture genuine screenshots from the actual app after privacy review; hide secrets, user emails, browser autofill, debug/error details.
- [ ] Keep an offline screenshot PDF and recorded walkthrough, labeled as a recording.
- [ ] Complete the 12–15 slides; insert team, competition, and approved contact details.
- [ ] Prepare 3-, 5-, and 8-minute scripts; rehearse timing and handoffs.
- [ ] Rehearse the 5–7-minute live flow; do not change roles or submit real/sensitive reports on stage.
- [ ] Keep the architecture diagram and judges’ answers available for Q&A.
- [ ] State clearly that the app is not official, not emergency response, and has no documented institutional approval/partnership.
- [ ] Avoid demo homepage numbers as factual impact statistics; explain that homepage sample content is illustrative.
- [ ] Verify no confidential information, real personal data, API keys, `.env`, session cookies, or demo credentials appear on screen.
- [ ] Enter team details and approved contact information; do not invent contact details.
- [ ] Confirm presentation timing, screen aspect ratio, font rendering, audio, chargers, and offline copy.
- [ ] Before making real data or operational claims, obtain institutional, legal/privacy, security, and operational approval.

## PowerPoint and screenshot note

This workspace did not have a PowerPoint-generation library or a screenshot capture from a running browser available during preparation. Accordingly, no `.pptx` or fabricated screenshots are included. The 15-slide outline above is ready to transfer into PowerPoint, Google Slides, or Gamma. Use the capture notes on slides 4–7 and 11 to insert genuine, privacy-reviewed screenshots from the rehearsed application.
