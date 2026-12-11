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
