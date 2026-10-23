# Glider Equipment Tracker

Öffentliches GitHub-Projekt: [MrAndersonXX/Paragliding-Geraeteverwaltung](https://github.com/MrAndersonXX/Paragliding-Geraeteverwaltung)

Ein Docker-basierter Web-Server für die Verwaltung und Überwachung von Gleitschirm-, Rettungsgerät-, Gurtzeug-, Helm- und Zubehör-Ausrüstung. Die Anwendung unterstützt:

- Geräteverwaltung mit Hersteller, Typ, Größe, Seriennummer, Anschaffungsdatum und Status
- Individuelle Prüfungsintervalle je Gerät
- Erfassung von Hersteller-Nachprüfungen mit Gültigkeitsdauer
- Ausmusterung von Geräten
- Dokumente mit frei konfigurierbaren Kategorien
- Mail-Benachrichtigungen bei bevorstehenden oder überfälligen Prüfungen
- Jahreskalender mit Prüfungs- und Geräteereignissen
- Kalendertermine für alle erfassten Gerätedaten und die Prüfungshistorie
- Gerätealter im Kalender-Mouseover ab dem Folgejahr der Anschaffung
- Archivierte Geräte mit weiterhin sichtbarer Historie
- Vertikaler Zeitstrahl in der Geräteansicht
- Import/Export aller Daten, Einstellungen, Benutzer, Bilder und angehängten Dateien als ein ZIP-Archiv
- Synology-/Dockhand-kompatibles Docker-Setup: Images werden aus GitHub Container Registry gezogen, auf dem NAS bleiben nur `docker-compose.yml` und der Ordner `data`

Version: 0.8.2

## Überblick

Die Anwendung ist bewusst leichtgewichtig aufgebaut und für Synology DSM 7.x optimiert. Sie läuft als Docker-Stack mit:

- PHP-FPM App-Container
- Nginx Web-Container
- MariaDB-Container
- Redis-Container

## Layout-Prüfung

Jede Änderung an sichtbaren Inhalten, Formularen, Tabellen oder Navigation muss vor dem Merge in Desktop- und Mobilansicht geprüft werden. Dabei müssen insbesondere diese Regeln eingehalten werden:

- Gleichartige Eingabefelder haben dieselbe Höhe und bleiben innerhalb ihres Containers.
- Feldüberschriften stehen direkt und mit einheitlichem Abstand über ihrem Feld.
- Texte, Hinweis-Symbole und Bedienelemente dürfen weder überlappen noch horizontal über den Viewport hinausragen.
- Mehrspaltige Raster wechseln auf kleinen Bildschirmen in eine lesbare einspaltige Darstellung.
- Die Oberfläche verwendet kompakte Controls, feine 1px-Trennlinien und zurückhaltende Rundungen; Schatten bleiben echten Dialogen und Overlays vorbehalten.
- Gleichartige Arbeitsbereiche verwenden ein gemeinsames Raster für Abstände, Typografie und Bedienflächen.

## Funktionsumfang

### Geräteverwaltung

Für jedes Gerät können erfasst werden:

- Name / eindeutige Kennzeichnung
- Kategorie (Gleitschirm, Rettungsgerät, Gurtzeug, Helm, Sonstiges)
- Hersteller
- Gerätetyp
- Größe
- Seriennummer
- Anschaffungsdatum
- Benutzerzuordnung
- Letzte tatsächliche Prüfung
- Nächste geplante Prüfung
- Prüfungsintervall in Monaten
- Maximal zulässige Betriebsdauer für Rettungsgeräte
- Status (aktiv, in Prüfung, ausgemustert, defekt)

### Benutzer und Rechte

- Bei einer leeren Neuinstallation startet die Anwendung mit einem Einrichtungs-Wizard. Der Wizard ist nur erreichbar, solange noch kein Benutzer existiert.
- Der Wizard fragt den ersten Administrator, SMTP-Mailversand sowie Sprache, Land, Zeitzone und Datumsformat ab. Die Einrichtung wird erst abgeschlossen, wenn der SMTP-Verbindungstest erfolgreich ist.
- Der erste Administrator wird nach erfolgreicher Einrichtung direkt als aktives Administratorkonto angelegt.
- Neue Benutzer können sich selbst mit Vorname, Nachname, E-Mail-Adresse und Passwort registrieren. Ihre E-Mail-Adresse wird mit einem sechsstelligen, 15 Minuten gültigen Bestätigungscode verifiziert.
- Neue und geänderte Passwörter müssen mindestens 12 Zeichen sowie jeweils einen Großbuchstaben, Kleinbuchstaben, eine Zahl und ein Sonderzeichen enthalten. Die Anforderungsliste zeigt während der Eingabe live den Erfüllungsstatus; das Passwort muss zur Bestätigung zweimal identisch eingegeben werden.
- Nach erfolgreicher E-Mail-Bestätigung erhalten alle aktiven Administratoren eine Benachrichtigung. Ein Administrator gibt das Konto anschließend als Benutzer oder Administrator frei.
- Vor der Freigabe ist keine Anmeldung möglich; unbestätigte, wartende und deaktivierte Konten können keine Fach- oder Benutzerdaten einsehen oder ändern.
- Administratoren haben Zugriff auf alle Bereiche und Geräte.
- Normale Benutzer sehen und bearbeiten nur ihre eigenen Geräte und können neue Geräte nur sich selbst zuweisen.
- Benutzer können ihr eigenes Profil mit Passwortbestätigung deaktivieren. Dabei werden alle zugeordneten Geräte archiviert. Administratoren können deaktivierte Konten reaktivieren; die Geräte bleiben dann archiviert und dem Konto zugeordnet.
- Administratoren können deaktivierte Konten endgültig löschen. Deren archivierte Geräte, Prüfungshistorie und Dokumente bleiben erhalten, werden aber keinem Benutzer mehr zugeordnet. Das letzte aktive Administratorkonto kann nicht deaktiviert, herabgestuft oder gelöscht werden.
- Der Loginstatus wird per HttpOnly-Cookie vier Wochen gespeichert und bei jedem Öffnen der Anwendung verlängert.
- Administratoren können im Änderungsprotokoll alle fachlichen und technischen Änderungen nach Zeit, Benutzer, Bereich, Aktion und Ereignisart filtern.
- Das Änderungsprotokoll wird dauerhaft geführt und enthält unter anderem Geräte, Prüfungen, Dokumente, Benutzer, Kategorien, Typen, Einstellungen sowie erfolgreiche An- und Abmeldungen.
- Kennwörter, Passwort-Hashes, Remember-Token und SMTP-Benutzernamen werden im Änderungsprotokoll nicht gespeichert oder angezeigt.

### Prüfungslogik

- Das Anschaffungsdatum ist für jedes Gerät verpflichtend.
- Das Prüfungsintervall wird je Gerät individuell definiert.
- Ohne tatsächliche Prüfung wird die nächste geplante Prüfung aus Anschaffungsdatum und Intervall berechnet.
- Nach einer tatsächlichen Prüfung wird der nächste Termin aus dem tatsächlichen Prüfdatum und dem aktuellen Intervall berechnet.
- Beim Eintragen einer Prüfung kann das Intervall für alle zukünftigen Prüfungen dauerhaft geändert werden.
- Sowohl regelmäßige Prüfungen als auch Herstellernachprüfungen können erfasst werden.
- Wenn für ein Rettungsgerät keine Herstellernachprüfung vorliegt, wird die maximale Betriebsdauer als Ausmusterungs-Horizon berücksichtigt.
- Geräte können manuell als ausgemustert markiert werden.

### Dokumente

- Dokumente können als PDF oder andere zulässige Dateien hochgeladen werden.
- Kategorien sind frei anlegbar, z. B. Kaufbeleg, Prüfprotokoll, Herstellerinfo, Wartung, Nachprüfung, Sonstiges.
- Dokumente können direkt in der Geräteansicht hochgeladen, geöffnet und gelöscht werden.
- Kaufbeleg und Prüfprotokoll sind feste Kategorien und können nicht gelöscht werden.
- Beim Start einer Prüfung aus der Geräteliste wird Prüfprotokoll automatisch vorausgewählt.

### Tabellen

- Die Geräte-, Gerätetyp-, Dokumentkategorien- und Benutzerlisten können durch Klick auf die Spaltentitel sortiert werden.

### Import/Export

- Unter `Import / Export` können Administratoren den gesamten Datenbestand (Geräte, Benutzer, Einstellungen, Dokumentkategorien, Gerätetypen, Dokumente, Prüfhistorie und Gerätebilder) als ZIP-Archiv exportieren.
- Beim Import wird das hochgeladene Archiv geprüft und der gesamte Datenbestand ersetzt; zuvor wird automatisch eine Sicherheitskopie des bisherigen Stands unter `storage/app/backups/` angelegt.
- Nach einem Import ist eine erneute Anmeldung erforderlich, da sich die Benutzerdaten geändert haben können.

### Benachrichtigungen

- E-Mail-Benachrichtigungen erfolgen über SMTP.
- Für jedes Gerät können Benachrichtigungsintervalle individuell aktiviert werden.
- Beispiel-Intervalle:
  - 30 Tage vor Fälligkeit
  - 14 Tage vor Fälligkeit
  - 7 Tage vor Fälligkeit
  - bei Überfälligkeit
  - bei Ausmusterung

### Kalender

- Die Kalenderansicht zeigt zwölf Monatszeilen mit Tagesraster.
- Anschaffung, tatsächliche Prüfungen, nächste geplante Prüfungen, Herstellerprüfungen und Ausmusterungen werden direkt aus den Gerätedaten dargestellt.
- Gespeicherte Prüfungen werden dauerhaft in der JSON-Prüfungshistorie geführt und im Kalender sowie im Zeitstrahl angezeigt.
- Bei Terminen ab dem Folgejahr der Anschaffung wird das Gerätealter zum konkreten Termin im Mouseover erklärt.
- Nach der Archivierung werden spätere aktuelle Termine ausgeblendet; vergangene Termine und die Prüfungshistorie bleiben sichtbar.

### Zeitstrahl

- Die Geräteansicht zeigt alle gültigen Datumsangaben in einem vertikalen Zeitstrahl.
- Der jüngste Eintrag steht oben, der älteste unten.
- Die Prüfungshistorie wird in `storage/data/equipment.json` je Gerät gespeichert.

### Sprachen (Deutsch / Englisch)

- Alle Oberflächentexte, Meldungen und E-Mails liegen in je einer Datei pro Sprache: `lang/de.json` (Referenz) und `lang/en.json`. Platzhalter wie `{name}` werden zur Laufzeit ersetzt und müssen in jeder Übersetzung erhalten bleiben.
- Die Sprache wird über `DE | EN` in der Seitenleiste bzw. auf der Anmeldeseite umgeschaltet. Angemeldete Benutzer behalten ihre Wahl im Profil; E-Mails (z. B. Prüfungserinnerungen) gehen in der Sprache des Empfängers raus.
- Ohne eigene Wahl gilt die Standardsprache aus den Einstellungen, sonst die Browsersprache, sonst Deutsch. Fehlt ein Text in einer Sprache, wird der deutsche Text angezeigt.
- Selbst angelegte Stammdaten (Gerätetypen, Dokumentkategorien, Gerätenamen) werden nicht übersetzt. Die Typen `Rettungsgerät`, `Gurtzeug` und `Frontcontainer` werden von der Zuordnungsprüfung namentlich erkannt und sollten daher nicht umbenannt werden.
- Werkzeug für Übersetzer:
  - `php scripts/translations.php check` meldet fehlende Schlüssel und abweichende Platzhalter.
  - `php scripts/translations.php export en > en.csv` exportiert eine Sprache als CSV (Schlüssel, deutscher Referenztext, Übersetzung) zur Bearbeitung durch Muttersprachler.
  - `php scripts/translations.php import en en.csv` übernimmt die bearbeitete CSV wieder nach `lang/en.json`.
- Eine weitere Sprache wird ergänzt, indem `lang/<code>.json` angelegt und der Code in `Glider\I18n::LANGUAGES` eingetragen wird.

## Verzeichnisstruktur

```text
.
├── .github/
│   └── workflows/
│       └── docker-publish.yml
├── docker/
│   ├── nginx/
│   │   ├── Dockerfile
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       ├── entrypoint.sh
│       └── php.ini
├── .env.example
├── .gitignore
├── CHANGELOG.md
├── VERSION
├── composer.json
├── docker-compose.yml
├── docker-compose.synology.yml
├── docker-compose.synology.build.yml
├── README.md
├── config/
│   └── app.php
├── database/
│   ├── init.sql
│   └── migrations/
│       └── .gitkeep
├── mysql/
│   └── .gitkeep
├── lang/
│   ├── de.json
│   └── en.json
├── public/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── backup.php
│   └── assets/
│       └── styles.css
├── scripts/
│   ├── checks.php
│   └── translations.php
├── src/
│   ├── Auth.php
│   ├── Config.php
│   ├── BackupManager.php
│   ├── I18n.php
│   ├── helpers.php
│   └── NotificationService.php
├── redis/
│   └── .gitkeep
└── storage/
│   ├── .gitkeep
│   ├── app/
│   │   ├── .gitkeep
│   │   └── backups/
│   │       └── .gitkeep
│   └── data/
│       └── .gitkeep
```

## Voraussetzungen

- macOS 13 oder neuer mit Apple Silicon (M1/M2/M3/M4) und Docker Desktop
- Synology DiskStation DSM 7.x
- Docker und Docker Compose aktiv
- Systempfad für das Dockhand-/Compose-Projekt, z. B. `/volume1/docker/glider-manager`
- Domain mit DNS und SSL-Zertifikat
- Mailserver oder SMTP-Endpunkt

## Ersteinrichtung

Nach dem ersten Start einer leeren Installation öffnet die Anwendung automatisch den Einrichtungs-Wizard unter `/setup.php`. Dieser Wizard ist nur verfügbar, solange noch kein Benutzerkonto existiert.

Der Wizard legt den ersten Administrator an und speichert die Mindestkonfiguration:

- Administrator: Vorname, Nachname, E-Mail-Adresse und Passwort
- SMTP: Host, Port, Benutzername, Passwort, Verschlüsselung, Absenderadresse und Absendername
- Ländereinstellungen: Sprache, Land, Zeitzone und Datumsformat

Die Einrichtung kann nur abgeschlossen werden, wenn der SMTP-Verbindungstest erfolgreich ist. Danach wird der Wizard deaktiviert, und die Anmeldung erfolgt mit dem neu angelegten Administratorkonto. Weitere Benutzer registrieren sich anschließend über den normalen Registrierungsprozess mit Bestätigungscode und Administratorfreigabe.

## macOS-Installation (Apple Silicon)

Docker Desktop für Apple Silicon installieren und anschließend im Terminal im Projektordner ausführen:

```bash
cd "/Users/DEIN-BENUTZER/Paragliding Geräteverwaltung"
docker compose build --no-cache app
docker compose up -d --force-recreate
docker compose ps
```

Die Compose-Datei verwendet projekt-relative Volumes. Docker Desktop wählt auf Apple Silicon automatisch ARM64; auf der Synology wird automatisch die passende x86_64-Variante verwendet. Deshalb ist keine Plattformangabe und keine `.env`-Datei erforderlich.

Die Anwendung ist unter [http://localhost:8282](http://localhost:8282) erreichbar. Logs und ein Schreibtest:

```bash
docker compose logs -f app
docker compose exec app sh -lc 'touch /var/www/html/storage/data/.test && rm /var/www/html/storage/data/.test'
```

Die Emoticon-Auswahl wird beim App-Image-Build aus der offiziellen aktuellen Unicode-Datei geladen und nach Unicode-Haupt- und Untergruppen kategorisiert. Nach einem neuen Unicode-Release das App-Image mit `--no-cache` neu bauen.

Der Compose-Stack besteht aus PHP-FPM, Nginx und MariaDB. Die Anwendungsdaten (Geräte, Benutzer, Einstellungen, Kategorien, Protokoll) liegen in der Datenbank (Tabellen `data_records` und `data_objects`); Uploads, Bilder und Sicherungen bleiben unter `storage`. Zugangsdaten kommen aus `DB_PASSWORD` und `DB_ROOT_PASSWORD` (Entwicklung: Standard `glider`). Beim ersten Start werden vorhandene `storage/data/*.json` einmalig in die Datenbank übernommen und bleiben als Kopie liegen. Administratoren können die Rohdaten unter `/database.php` einsehen und bearbeiten.

Zum Beenden:

```bash
docker compose down
```

## Synology-Deployment mit Dockhand (empfohlen)

Für die Synology liegt `docker-compose.synology.yml` bereit. Sie zieht die fertigen App- und Nginx-Images aus GitHub Container Registry; auf dem NAS wird nichts mehr gebaut und es muss kein Quellcode mehr übertragen werden. Im Projektordner bleiben nur die aktive `docker-compose.yml` und der Ordner `data`.

Diese Umgebung ist die Produktion. Sie läuft auf Port `8282`, verwendet ausschließlich GHCR-Images mit dem Tag `latest` und bindet nur den Datenordner ein. Codeänderungen werden dort erst wirksam, nachdem GitHub Actions neue Images veröffentlicht hat und der Stack auf der Synology aktualisiert wurde.

Empfohlener NAS-Pfad:

```text
\\DS1\docker\glider-manager\
├── docker-compose.yml
└── data\
```

Die Compose-Datei mountet `./data` in den Container nach `/var/www/html/storage`. Die Anwendung legt darunter automatisch ihre bestehende interne Struktur an:

```text
data\
├── data\
│   ├── equipment.json
│   ├── users.json
│   ├── settings.json
│   ├── uploads\
│   └── images\
└── app\
    └── backups\
```

Der doppelte Pfad `data\data` ist beabsichtigt: der erste Ordner ist der sichtbare NAS-Datenordner, der zweite Ordner ist die interne Datenstruktur der Anwendung. Dadurch bleiben alle veränderbaren Daten außerhalb der Container, während Anwendungscode, PHP-Abhängigkeiten, Nginx-Konfiguration und feste Ressourcen vollständig in den Images liegen.

Wenn die GHCR-Packages öffentlich sind, ist kein Login nötig. Sind sie privat, muss Dockhand beziehungsweise Docker auf der Synology bei `ghcr.io` mit einem GitHub-Token angemeldet sein, das `read:packages` besitzt.

### Vorgehen in der Container-Manager-Oberfläche (DSM 7.2)

1. **Projektordner vorbereiten.** Auf dem NAS einen Ordner anlegen, z. B. `/volume1/docker/glider-manager`, und darin den Unterordner `data` erstellen.
2. **Nur die Compose-Datei bereitstellen.** `docker-compose.synology.yml` aus dem Repository herunterladen und als `/volume1/docker/glider-manager/docker-compose.yml` speichern. Dockhand und Container Manager erwarten üblicherweise genau diesen Dateinamen.
3. **Container Manager öffnen** → Reiter **Projekt** → **Erstellen**.
4. **Allgemein:** Projektname vergeben (z. B. `glider-manager`) und als Pfad den Ordner aus Schritt 1 auswählen. Der Assistent erkennt die `docker-compose.yml` automatisch und zeigt die beiden Dienste `app` und `nginx` mit GHCR-Images.
5. **Web Portal** (falls angezeigt) überspringen oder später über den DSM-Reverse-Proxy einrichten.
6. **Zusammenfassung** prüfen und auf **Fertig** klicken. Container Manager beziehungsweise Dockhand zieht die Images aus GHCR und startet anschließend die Container.
7. **Ergebnis kontrollieren:**
   - Reiter **Container**: `glider-manager-app-1` und `glider-manager-nginx-1` müssen im Status „Wird ausgeführt“ sein.
   - Im NAS-Ordner `data` müssen Unterordner wie `data` und `app/backups` entstehen.
8. **Zugriff:** direkt über `http://<synology-ip>:8282`, oder in der DSM-Systemsteuerung unter **Anmeldeportal** → **Erweitert** → **Reverse-Proxy** einen Eintrag auf `localhost:8282` anlegen und eine eigene Domain/SSL-Zertifikat davorschalten.
9. **Aktualisieren nach Änderungen auf `main`:** in Dockhand beziehungsweise Container Manager ein Update ausführen. Dabei werden neue Images gepullt und die Container neu erstellt; der Ordner `data` bleibt erhalten.

Alternativ funktioniert das gesamte Vorgehen auch ohne grafische Oberfläche vollständig per SSH:

```bash
mkdir -p /volume1/docker/glider-manager/data
curl -fL https://raw.githubusercontent.com/MrAndersonXX/Paragliding-Geraeteverwaltung/main/docker-compose.synology.yml \
  -o /volume1/docker/glider-manager/docker-compose.yml
cd /volume1/docker/glider-manager
docker compose up -d
```

Updates auf der Konsole:

```bash
cd /volume1/docker/glider-manager
docker compose pull
docker compose up -d --remove-orphans
```

## Synology-Entwicklung mit Live-Sync

Für Entwicklung und Tests gibt es eine getrennte Umgebung unter:

```text
\\DS1\docker\glider-manager_dev
```

Diese Umgebung nutzt `docker-compose.synology.dev.yml`, läuft auf Port `8383` und bindet den Anwendungscode live ein. Normale Änderungen an `public`, `src` und `config` werden nach dem Dateisync ohne Stack-Neustart sichtbar. Die Dev-Daten liegen im eigenen Ordner `storage` unterhalb von `glider-manager_dev` und sind vollständig von den Produktionsdaten unter `glider-manager\data` getrennt.

Die Dev-Umgebung wird mit dem Sync-Skript aktualisiert:

```powershell
.\scripts\sync-dev.ps1
```

Das Skript synchronisiert die Code- und Konfigurationsdateien nach `\\DS1\docker\glider-manager_dev`, erstellt den Ordner `storage` bei Bedarf und kopiert `docker-compose.synology.dev.yml` dort als `compose.yaml`. Es spiegelt den Storage-Ordner nicht und kopiert keine Produktionsdaten.

Erster Start der Dev-Umgebung auf der Synology:

```bash
cd /volume1/docker/glider-manager_dev
docker compose up -d
```

Danach ist die Dev-Anwendung unter `http://<synology-ip>:8383` erreichbar. Da Dev leer startet, erscheint dort der Einrichtungs-Wizard separat von der Produktion.

Nicht jede Änderung ist live sichtbar: Änderungen an Dockerfiles, PHP-Erweiterungen, Composer-Abhängigkeiten oder Nginx-Konfiguration benötigen weiterhin einen neuen Image-Build beziehungsweise einen Container-Neustart.

Ein Schreibtest prüft, ob der NAS-Datenordner korrekt eingebunden und beschreibbar ist:

```bash
docker compose exec app sh -lc 'touch /var/www/html/storage/data/.manual-write-test && rm /var/www/html/storage/data/.manual-write-test'
```

Datensicherung und -wiederherstellung laufen über die Weboberfläche unter `Import / Export` (nur für Administratoren) und erzeugen bzw. lesen ein ZIP-Archiv mit allen Geräten, Benutzern, Einstellungen, Kategorien, Gerätetypen, Dokumenten und Gerätebildern. Für ein manuelles Rohdaten-Backup des NAS-Datenordners genügt z. B.:

```bash
cd /volume1/docker/glider-manager
tar czf glider-data-backup.tar.gz data
```

Nach erfolgreicher Umstellung können alte Quellcode-Ordner auf dem NAS entfernt werden. Im Projektordner müssen nur `docker-compose.yml` und `data` bleiben. Nicht mehr benötigt werden dort zum Beispiel `public`, `src`, `config`, `docker`, `.git`, `.github`, `database`, `scripts`, `vendor`, `README.md`, `CHANGELOG.md`, `composer.json`, `VERSION` und alte lokale Build-Dateien. Alte Docker-Volumes erst löschen, wenn sicher ist, dass die Anwendung vollständig aus `./data` liest und schreibt.



## Synology-Deployment (klassisches lokales Build-Setup, Legacy/Fallback)

Dieser Weg ist nur noch als Fallback gedacht, wenn GHCR auf der Synology nicht erreichbar ist oder die Images nicht aus der Registry gezogen werden können. Für den normalen Betrieb mit Dockhand ist die oben beschriebene Variante mit `docker-compose.yml` und `data` ausreichend.

1. Ordner erstellen:

```bash
mkdir -p /volume1/docker/glider-tracker
cd /volume1/docker/glider-tracker
```

2. Das GitHub-Projekt ohne Git direkt als Archiv in diesen Ordner laden. Die Compose-Datei verwendet projekt-relative Mounts, daher funktioniert der Stack unabhängig vom konkreten Synology-Pfad:

```bash
curl -fL https://codeload.github.com/MrAndersonXX/Paragliding-Geraeteverwaltung/tar.gz/refs/heads/main -o /tmp/glider-tracker.tar.gz
tar -xzf /tmp/glider-tracker.tar.gz --strip-components=1 -C /volume1/docker/glider-tracker
rm -f /tmp/glider-tracker.tar.gz
```

Die Compose-Datei baut das PHP-Image anschließend aus dem lokal entpackten Projekt. Die `.gitkeep`-Dateien sorgen dafür, dass ansonsten leere Verzeichnisse beim Archiv erhalten bleiben.

Gerätetypen werden unter `Gerätetypen` verwaltet. Dort können neue Werte angelegt werden; sie erscheinen anschließend automatisch im Gerätetyp-Dropdown.

Wenn das GitHub-Repository privat ist, liefert GitHub ohne Anmeldung `404 Not Found`. Dann auf der DiskStation einen GitHub-Token mit Leserechten für das Repository verwenden:

```bash
read -s GITHUB_TOKEN
curl -fL -H "Authorization: Bearer ${GITHUB_TOKEN}" \
  https://codeload.github.com/MrAndersonXX/Paragliding-Geraeteverwaltung/tar.gz/refs/heads/main \
  -o /tmp/glider-tracker.tar.gz
unset GITHUB_TOKEN
tar -xzf /tmp/glider-tracker.tar.gz --strip-components=1 -C /volume1/docker/glider-tracker
rm -f /tmp/glider-tracker.tar.gz
```

Alternativ das Repository in GitHub im Browser öffnen, über `Code` und `Download ZIP` herunterladen und das ZIP per File Station nach `/volume1/docker/glider-tracker` übertragen.

3. Eine `.env`-Datei ist nicht erforderlich. App-Name, Zeitzone, SMTP-Zugang und Kalenderzugang werden nach dem Start direkt unter `Einstellungen` beziehungsweise `Kalender` im Tool eingegeben und persistent gespeichert.

Alternativ kann das Projekt auf einem Rechner mit TAR-Unterstützung als Archiv übertragen werden:

```bash
tar --exclude='.DS_Store' -czf glider-equipment-tracker.tar.gz .
```

Fälligkeitsmails werden über den zugeordneten Benutzer versendet. Für einen täglichen Versand kann im Synology-Aufgabenplaner dieses Kommando ausgeführt werden:

```bash
cd /volume1/docker/glider-tracker
docker compose exec -T app php scripts/send-reminders.php
```

Ein Gerät muss dafür einem Benutzer zugeordnet sein und die Benachrichtigung bei Überfälligkeit aktiviert haben.

Das Archiv auf der DiskStation nach `/volume1/docker/glider-tracker` entpacken. Vor dem Start müssen mindestens diese Dateien vorhanden sein:

```text
/volume1/docker/glider-tracker/docker-compose.yml
/volume1/docker/glider-tracker/docker/php/Dockerfile
/volume1/docker/glider-tracker/docker/nginx/default.conf
/volume1/docker/glider-tracker/config/app.php
/volume1/docker/glider-tracker/database/init.sql
/volume1/docker/glider-tracker/public/index.php
```

Die folgenden Ordner werden als projekt-relative Docker-Volume-Quellen verwendet und sind deshalb ebenfalls Bestandteil des Projektpakets:

```text
/volume1/docker/glider-tracker/public
/volume1/docker/glider-tracker/src
/volume1/docker/glider-tracker/config
/volume1/docker/glider-tracker/storage
```

Die Ordner `storage`, `public`, `src` und `config` werden als relative Mounts aus dem Projektordner verwendet.

4. Container starten:

```bash
docker compose down
docker compose build --no-cache app
docker compose up -d --force-recreate
```

Der PHP-Container bereitet den gemounteten Ordner `/volume1/docker/glider-tracker/storage` beim Start automatisch für den Webprozess vor. Dadurch können `storage/data/equipment.json`, `document_categories.json` und `settings.json` angelegt und geändert werden.

Falls die Synology-ACL den Zugriff des Docker-Daemons blockiert, müssen die Berechtigungen des gemeinsamen Ordners `docker/glider-tracker` in DSM für den verwendeten Docker-Benutzer beziehungsweise die Docker-Gruppe auf Lesen und Schreiben gesetzt werden.

Vor dem Start kann der Dockerfile-Pfad geprüft werden:

```bash
test -f docker/php/Dockerfile && echo "Dockerfile vorhanden"
test -f docker/nginx/default.conf && echo "Nginx-Konfiguration vorhanden"
```

Falls du eine ältere Projektkopie verwendest, muss der versteckte Ordner `.docker` entweder vollständig mitkopiert werden oder durch den sichtbaren Ordner `docker` aus der aktuellen Projektversion ersetzt werden.

Bei bereits vorhandenen Containern ist ein Neustart allein nicht ausreichend, wenn das Image noch den alten Entrypoint enthält. In diesem Fall `docker compose down` und anschließend `docker compose up -d --build --force-recreate` ausführen.

Falls die JSON-Dateien bereits mit falschen Synology-Rechten angelegt wurden, einmalig auf der DiskStation ausführen:

```bash
cd /volume1/docker/glider-tracker
chmod -R a+rwX storage
docker compose down
docker compose build --no-cache app
docker compose up -d --force-recreate
```

Danach werden die persistenten Dateien unter `storage/data/` von PHP-FPM beschreibbar angelegt.

Den Schreibtest und den tatsächlich verwendeten Container-Benutzer kannst du anschließend prüfen:

```bash
docker compose logs app
docker compose exec app id
docker compose exec app sh -lc 'touch /var/www/html/storage/data/.manual-write-test && rm /var/www/html/storage/data/.manual-write-test'
```

Der erwartete Benutzer ist `uid=0(root)`. Schlägt der manuelle Schreibtest trotz `uid=0` fehl, blockiert die DSM-ACL den Shared Folder. In diesem Fall im DSM für den Shared Folder `docker` beziehungsweise den Unterordner `glider-tracker` dem Docker-Dienst Lesen und Schreiben erlauben und den obigen Start wiederholen.

Der PHP-FPM-Master startet als Container-Root, die PHP-FPM-Worker laufen mit dem vorgesehenen Benutzer `www-data`. Der Entrypoint bereitet den gemounteten Storage vor und testet den Schreibzugriff vor dem Start. Für eine öffentlich zugängliche Installation sollte zusätzlich ein eigener DSM-Shared-Folder ohne restriktive ACL eingerichtet werden.

5. Logs prüfen:

```bash
docker compose logs -f
```

6. Webzugriff:

- über den internen Reverse Proxy auf die Domain oder direkt über das Synology-Portal
- Beispiel: `https://tracker.example.com`
- Für einen direkten Zugriff ohne Reverse Proxy: `http://<synology-ip>:8282`

## Konfiguration der Mailfunktion

Die Mail-Konfiguration wird in der `.env` hinterlegt. Beispiel:

```env
MAIL_MAILER=smtp
MAIL_HOST=mail.example.com
MAIL_PORT=587
MAIL_USERNAME=benutzer
MAIL_PASSWORD=passwort
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=tracker@example.com
MAIL_FROM_NAME="Glider Equipment Tracker"
```

Die E-Mail-Tests sollten über die Anwendung selbst erfolgen. Die App erwartet ein funktionierendes SMTP-Setup auf dem Mailserver.

## Standard-Datenmodell

Die Datenbank enthält typischerweise Tabellen wie:

- `equipment`
- `equipment_documents`
- `document_categories`
- `inspection_intervals`
- `inspection_history`
- `notifications`
- `users`

Ein komplettes Schema liegt in `database/init.sql` vor.

## Beispiel-Benachrichtigungslogik

Das System prüft regelmäßig:

- Geräte mit nächster Prüfung innerhalb eines konfigurierten Zeitfensters
- Überfällige Prüfungen
- Geräte mit Ablauf der maximalen Betriebsdauer
- Ausgemusterte Geräte

## Betriebshinweise für Synology

- Lokale Docker-Volumes sollten auf `/volume1/docker/glider-tracker/...` liegen.
- Für Reverse Proxy und SSL ist der interne Synology Reverse Proxy geeignet.
- In DSM können die Container mit einem eigenen Docker-Netzwerk gearbeitet werden.
- Die persistenten Daten der MariaDB liegen im Volume unter `/volume1/docker/glider-tracker/mysql`.

## Sicherheitsmaßnahmen

- `.env` niemals in Git committen.
- Zugangsdaten nur per Docker-Umgebungsvariablen oder `docker secret` verwalten.
- Mail- und Kalender-Zugangsdaten nicht im Frontend sichtbar machen.
- Für Produktivbetrieb eine eigene non-root-Umgebung und ein Backup-Plan ergänzen.
- Die Konfigurationsdatei verwendet `getenv()` mit projektinternem Fallback und benötigt keine Laravel-Funktion `env()`.
- Alle in Compose verwendeten Host-Volume-Ordner sind im Projekt enthalten, damit der Ordnertransfer auf die Synology vollständig bleibt.

## Roadmap

- Version 0.1.0: Grundgerüst, Docker-Setup, Geräteübersicht, Mail-Konfiguration, Kalender-Integration, Dokumentenkategorien
- Version 0.2.0: vollständiger CRUD-Bereich für Geräte und Prüfungen
- Version 0.3.0: Benutzerrollen, Rechteverwaltung und Audit-Logs
- Version 0.4.0: CSV-Export, PDF-Dokumentation und Erinnerungs-Reports
- Version 1.0.0: produktionsreife Freigabe für operative Nutzung

## Lizenz

Dieses Projekt dient als generische Grundlage für einen internen Betrieb. Die Nutzung ist frei, sofern die Dokumentation und die Sicherheitsprinzipien eingehalten werden.
