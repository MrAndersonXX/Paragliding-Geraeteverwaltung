# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Added
- Optional sign-in through the Idea Hub: with the FastCGI parameters `HUB_SSO=1`, `HUB_LOGIN` and `HUB_OPEN` the application uses the user the hub login is assigned to (user administration) and closes its own login. Without `HUB_SSO` nothing changes.
- Added an administrator page `/database.php` to view and edit the raw database records and objects.

### Changed
- Warmer colours: soft light ground with white tiles, a blue top bar and tinted figures on the overview, each with a muted dark variant.
- Redesigned the interface in the layout of the Idea Hub: slim top bar with an administration menu instead of the sidebar, neutral tiles, one accent colour, automatic dark mode and a calendar that scrolls sideways on phones. The stylesheet was rewritten and stays self-contained.
- Application data is now stored in MariaDB instead of JSON files; existing `storage/data/*.json` files are imported once on first start. Backups still export and import the same ZIP format.
- All Compose files now include a MariaDB service; `docker-compose.synology.yml` uses `/volume1/docker/glider-manager` and requires `DB_PASSWORD` and `DB_ROOT_PASSWORD`.
- Began a visual refinement of the application with a denser grid, lighter surfaces, compact controls and more precise spacing.
- The equipment image viewer now fills its frame and document links open in a new browser tab.
- Docker publishing now uses the pinned Ubuntu 24.04 GitHub Actions runner.
- Enlarged the equipment image viewer and streamlined document actions with filename links, an icon-only delete action and an upload dialog.
- Updated the Docker publishing workflow to Node-24-compatible GitHub Actions.
- Refined the application-wide visual design with consistent typography, spacing, control sizes, cards and responsive layouts.

### Added
- Added document upload, display, opening and deletion directly in the equipment details.
- Added automatic selection of the `Prüfprotokoll` category when starting an inspection from the equipment list.
- Added clickable sorting for equipment, equipment types, document categories and users.

### Changed
- The `Kaufbeleg` and `Prüfprotokoll` document categories can no longer be deleted.

## [0.8.2] - 2026-09-21

### Added
- Added a live password-requirements checklist for initial setup, registration, profile password changes, and administrator-managed user passwords.

### Changed
- New and changed passwords now require at least 12 characters, an uppercase letter, a lowercase letter, a number, a special character, and a matching confirmation.

## [0.8.1] - 2026-09-21

### Added
- Added a Synology development compose file for a separate live-synced dev environment on port 8383 with independent storage.
- Added a PowerShell sync script for updating `\\DS1\docker\glider-manager_dev` without mirroring data folders.

### Changed
- Documented the split between GHCR-only production deployment and live-synced Synology development deployment.

## [0.8.0] - 2026-09-21

### Added
- Added an initial setup wizard for empty installations. It creates the first active administrator only after SMTP settings pass a required connection test and stores language, country, timezone and date-format defaults.

### Changed
- Synology/Dockhand deployment now pulls GHCR images and persists mutable data in a visible `./data` folder, so the NAS project directory only needs `docker-compose.yml` and `data`.
### Added
- Vollständige Zweisprachigkeit (Deutsch/Englisch): alle Oberflächentexte, Meldungen, E-Mails und Konsolenausgaben stammen aus `lang/de.json` bzw. `lang/en.json`, je Sprache eine eigene Datei für die Bearbeitung durch Muttersprachler.
- Sprachumschalter in der Seitenleiste und auf Anmelde-/Registrierungsseite; die Wahl wird pro Benutzer gespeichert und für E-Mails an diesen Benutzer verwendet.
- Einstellbare Standardsprache (oder automatisch per Browsersprache) in den Einstellungen.
- `scripts/translations.php` zum Prüfen der Sprachdateien sowie zum CSV-Export/-Import einzelner Sprachen.

### Changed
- Gerätestatus und Emoji-Kategorien werden übersetzt angezeigt statt als interne englische Werte.
- Datums- und Zahlenformate folgen der gewählten Sprache.

## [0.7.0] - 2026-09-20

### Changed
- Synology Compose baut App- und Nginx-Images direkt aus dem GitHub-Repository auf dem Branch `main`; GHCR wird für den Synology-Deployment-Weg nicht mehr benötigt.
- README um den Remote-Git-Build, die erforderlichen Build-Voraussetzungen und den lokalen Fallback für ältere Container-Manager-Versionen ergänzt.

## [0.6.0] - 2026-09-20

### Added
- Added a GitHub Actions workflow (`.github/workflows/docker-publish.yml`) that builds and publishes the app and nginx images to the GitHub Container Registry on every push to `main`.
- `docker-compose.synology.yml` now pulls those pre-built images instead of building locally, so a Synology Container Manager project needs only that single file - no repository checkout, local build, or manual folder setup.

### Changed
- Renamed the previous local-build Synology compose file to `docker-compose.synology.build.yml`, kept as a fallback for environments without access to ghcr.io.

## [0.5.0] - 2026-09-20

### Added
- Added an admin-only Import/Export page for the full data set (equipment, users, settings, categories, equipment types, documents, inspection history and equipment images) as a single ZIP archive, including an automatic safety backup before every restore.
- Added `docker-compose.synology.yml` with dedicated app and nginx images for Synology DS920+ Container Manager: the application code is baked into both images at build time, and the only persistent data lives in a Docker-managed named volume that is created and permissioned automatically, without manual DSM ACL changes.

## [0.4.0] - 2026-09-20

### Added
- Added a permanent administrator audit log for business and technical changes, including the modifying user, timestamp, filters, and field-level change details.
- Added self-registration with SMTP email verification, administrator approval, and role assignment.
- Added account lifecycle controls for self-deactivation, administrator reactivation, and permanent deletion of deactivated accounts.

### Changed
- Deactivating an account archives its assigned equipment; permanently deleted accounts leave archived equipment, history, and documents unassigned.
- Access to equipment, inspection, and calendar pages now requires an active account status; pending or deactivated accounts are redirected to the login page with an explanatory message.

- Simplified inspection planning to use the purchase date, actual inspection date, and next planned inspection date.
- The inspection interval can be changed permanently when recording an actual inspection.
- Removed the separate inspection-start date from the active workflow.

## [0.3.1] - 2026-09-19

### Added
- Added equipment-type usage counts and edit/delete actions.
- Prevented deletion of equipment types still assigned to devices.

## [0.3.0] - 2026-09-19

### Changed
- Unified equipment category and equipment type into one extensible `Gerätetyp` list.
- Added equipment-type management for extending the dropdown without code changes.
- Added live filtering and clickable column sorting to the equipment list.

## [0.2.9] - 2026-09-19

### Fixed
- Unicode emoji codepoints are now converted to real UTF-8 emoji characters before rendering.
- The user form is hidden by default and opens through `Neuer Benutzer` or `Edit`.

## [0.2.8] - 2026-09-19

### Changed
- Replaced the emoji name dropdown with a visual, categorized emoji grid.
- Emoji names are now available as hover tooltips while selection is made by appearance.

## [0.2.7] - 2026-09-19

### Changed
- Replaced the fixed emoji list with the official current Unicode emoji catalog.
- Emoji selection is grouped by Unicode group and subgroup and refreshed during image builds.

## [0.2.6] - 2026-09-19

### Changed
- Reduced Docker Compose to the required PHP-FPM and Nginx services.
- Removed unused MariaDB, Redis, database mounts and custom network configuration from the MVP deployment.

## [0.2.5] - 2026-09-19

### Changed
- Replaced the top navigation with a shared responsive sidebar.
- Ensured all pages show the complete navigation, including Benutzer.

## [0.2.4] - 2026-09-19

### Added
- Added user management with first name, last name, email address and WhatsApp-style emoticon selection.
- Equipment can be assigned to users through a dropdown.
- Equipment list now shows the assigned emoticon, equipment type, manufacturer and equipment name in the first columns.
- Added a CLI reminder command that sends due-inspection emails to the assigned user's email address.

## [0.2.3] - 2026-09-19

### Added
- Added a per-device "Prüfung eintragen" action that stores the last inspection date.
- Next inspection dates are calculated automatically from the last inspection and interval in days.

## [0.2.2] - 2026-09-19

### Fixed
- PHP-FPM now uses the required non-root `www-data` pool workers instead of an invalid root pool configuration.
- Ignored generated MariaDB and Redis runtime files from the repository.

## [0.2.1] - 2026-09-19

### Changed
- Docker Compose now uses project-relative volume paths and relies on Docker's native multi-architecture image selection for Apple Silicon and Synology.
- Added macOS Docker Desktop setup instructions.

## [0.2.0] - 2026-09-19

### Changed
- `.env` is no longer required at runtime; application, SMTP and calendar settings are entered in the web interface and stored persistently.
- Split the dashboard, equipment, document categories, settings and calendar areas into separate pages.
- Docker Compose now uses fixed defaults and no longer depends on Compose environment interpolation.

## [0.1.9] - 2026-09-19

### Fixed
- PHP-FPM workers now run as root for the private Synology bind-mount deployment, avoiding DSM ACL mismatches with the `www-data` UID.
- Added a startup write test for the persistent JSON storage.

## [0.1.8] - 2026-09-19

### Fixed
- Storage startup permissions now grant recursive read/write access for the mounted Synology data directory.
- Added a no-cache rebuild and host permission repair procedure for existing deployments.

## [0.1.7] - 2026-09-19

### Changed
- Changed the published web port from `8080` to `8282`.

## [0.1.6] - 2026-09-19

### Fixed
- The PHP container now creates and prepares the mounted `storage` directories with write permissions at startup.
- Documented the required container recreation step after deployment updates.

## [0.1.5] - 2026-09-19

### Added
- Added `mysql/` and `redis/` volume source directories with `.gitkeep` files.
- Documented all absolute host volume directories required by Docker Compose.

## [0.1.4] - 2026-09-19

### Fixed
- PHP-FPM now preserves Docker environment variables for `getenv()` during web requests.

## [0.1.3] - 2026-09-19

### Fixed
- Removed the Laravel-only `env()` call from the standalone PHP configuration.
- Composer dependencies are installed during the PHP image build.
- Added `.gitkeep` files so empty deployment directories are preserved during copying.
- Removed the obsolete duplicate `.docker` configuration tree.

## [0.1.2] - 2026-09-19

### Changed
- All Docker Compose bind mounts now use absolute paths below `/volume1/docker/glider-tracker` for Synology compatibility.

## [0.1.1] - 2026-09-19

### Fixed
- Docker Compose now uses visible `docker/` paths instead of hidden `.docker/` paths.
- Synology File Station deployments no longer fail because the `.docker` directory was omitted during copying.

## [0.1.0] - 2026-09-19

### Added
- Initial project structure for the Glider Equipment Tracker
- Docker Compose setup for Synology DiskStation 920+
- PHP-FPM app container with Nginx reverse-proxy setup
- MariaDB persistence layer with initialization SQL
- Redis service preparation for caching and queue usage
- Basic CRUD-oriented project structure for equipment tracking
- Email configuration template for SMTP and from-address handling
- iCal / shared calendar configuration placeholders
- Device categories for wings, rescue devices, harnesses, helmets and generic equipment
- Document category support and upload-ready architecture
- Reminder and inspection interval model for periodic checks
- README with deployment and operational guidance
- Version file and changelog

### Changed
- Planned as a minimal but production-oriented foundation for a Synology Docker deployment

### Fixed
- N/A

## [Unreleased]

### Planned
- Full equipment CRUD interface
- User login and role management
- Mail template engine for checklist reminders
- Calendar event synchronization and parsing
- Inspection history and overdue analytics
- Document upload management and category creation UI
- CSV/PDF export and reporting
