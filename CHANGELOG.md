# Changlog

## 0.0.6

- added changelog file
- updated appinfo/info.xml to allow NC26 apps
- use camelCase variants of AppName, UserId and WebRoot

## 0.0.19

- security: validate collection names, storage, credentials and fingerprints
- security: run vdirsyncer without a shell (no command injection)
- security: escape values written to the generated vdirsyncer config
- security: only the owner may delete configs/pairs or create pairs
- security: repair step removes stored configs with unsafe values
- supported Nextcloud versions: 24 to 36 (appinfo/info.xml)
- compatibility: PHP >= 7.4 declared; controller attributes added next to the annotations (NC 30+ deprecates annotations); `configure(): void` / `execute(): int` on commands (Symfony Console 7 in NC 35); `fetchAllAssociative` used where available
- removed the doganoo/di-services dependency (its laminas/htmlpurifier requirements capped PHP at 8.3); URL check, HTTP status and ids are now native

## 0.0.20

- accessibility (WCAG 2.2 AA): fully keyboard operable UI (real buttons, visible `:focus-visible`, `<dialog>` confirmations with focus return, Ctrl+Enter submits)
- accessibility: visible labels, required fields, errors shown at the affected field, live-region status messages
- accessibility: two-level error messages (what happened, what you can do, collapsible technical details); error responses carry a stable `code`
- accessibility: semantic table headers, sections and decorative icons hidden from screen readers
- accessibility: personal settings for font size, reduced animations and high contrast (stored in the browser)
- security: table rows, pairs and options are built without HTML string concatenation (no XSS via collection/user names)
