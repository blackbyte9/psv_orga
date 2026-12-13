# PSV Orga

Laravel-/Filament-Anwendung zur Mitgliederverwaltung.

## Branch-first-Workflow

Alle Features und Änderungen werden in separaten Arbeitsbranches entwickelt.
Keine direkten Implementierungscommits auf `main`: Die Integration erfolgt
ausschließlich über Pull Requests. `main` bleibt die Quelle für das Live-Deployment.

```bash
git switch main
git pull --ff-only
git switch -c feature/meine-aenderung
```

In einer bereits isolierten Copilot-Arbeitsumgebung den vorhandenen Arbeitsbranch
verwenden. Änderungen dort entwickeln und testen; einen PR erst auf ausdrücklichen
Auftrag eröffnen. Merge und Deployment sind keine Bestandteile des lokalen Setups.

Der Nutzer reviewt und mergt Pull Requests selbst. Agenten dürfen Pull Requests
nicht mergen. Dies ist eine verbindliche Workflow-Regel, keine zusätzliche
technische Required-Approval-Regel: Der PR-Autor kann seinen eigenen PR auf
GitHub nicht formal genehmigen. Der bestehende `main`-Schutz bleibt unverändert.

GitHub schützt `main` mit PR-Pflicht, auch für Administratoren, und verbietet
Force-Pushes sowie Branchlöschung. Zusätzliche Review-Anforderungen und konkrete
CI-Pflichtprüfungen werden separat ergänzt; bestehende Regeln nicht abschwächen.
Die Laravel- und Agent-Anweisungen stehen in `AGENTS.md` und `CLAUDE.md`.
Auch bei manueller Workflow-Auslösung darf nur `main` deployed werden; der
Deployment-Job überspringt andere Branches.

## Voraussetzungen

| Werkzeug | Zielversion / Hinweise |
| --- | --- |
| PHP | **8.4.x**, wie im bestehenden Deployment-Workflow; die Composer-Lockdatei setzt PHP >= 8.4 voraus |
| Composer | **2.x** |
| Node.js | **22.x ab 22.12**, wie im Deployment-Workflow; Vite 8 benötigt mindestens 22.12 in dieser Linie |
| npm | Mit Node.js installiert; `package-lock.json` verwenden |
| SQLite | Über PHP `pdo_sqlite` und `sqlite3`; kein separater DB-Server |

PHP-Erweiterungen: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`,
`iconv`, `intl`, `mbstring`, `openssl`, `PDO`, `pdo_sqlite`, `session`, `SimpleXML`,
`sqlite3`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`.
Die genaue Plattformkompatibilität prüft `composer check-platform-reqs`.

```bash
php -v
php -m
composer -V
node --version
npm --version
```

Der bestehende GitHub-Workflow nutzt PHP 8.4 und Node 22 für Tests bzw. Release-Build.
Die PHP-Version auf Strato muss vor einem Deployment separat bestätigt werden;
die Workflow-Konfiguration ist kein Nachweis der tatsächlich aktiven Hosting-Version.
Für lokale Entwicklung sind weder Strato-Zugang noch produktive Daten nötig.

## Lokales Setup

Im Arbeitsbranch ausführen, mit einer neuen, unveränderten lokalen `.env`:

```bash
composer setup
```

Das installiert die PHP-Abhängigkeiten aus `composer.lock`, kopiert `.env.example`
nur bei fehlender `.env`, erstellt bei Bedarf den Anwendungsschlüssel und die
lokale SQLite-Datei `database/demo.sqlite`, migriert sie, richtet Demo-Daten ein
und baut die Assets mit `npm ci --ignore-scripts` und `npm run build`.
Das Setup überschreibt keine bestehende `.env` und keinen vorhandenen `APP_KEY`.

Unter Windows PowerShell bei gesperrtem `npm.ps1` für direkte npm-Aufrufe
`npm.cmd` verwenden. Composer führt seine npm-Skripte über die Windows-Shell aus.

Die lokale Konfiguration muss `APP_ENV=local`, `DB_CONNECTION=sqlite` und
`DB_DATABASE=database/demo.sqlite` verwenden. `DB_URL` darf nicht gesetzt sein.
Vorhandene Konfigurationscaches vorher mit `php artisan config:clear` entfernen.
Keine produktive `.env`, Datenbankkopie oder Zugangsdaten verwenden.

## Wiederholbares Demo-Setup

```bash
php artisan demo:setup
```

Nur für die eigene lokale Demo-Datei erlaubt. Vor Migrationen und vor dem Seeding
werden Environment, tatsächliche Verbindung, Dateipfad und vorhandene Daten
geprüft. Andere Datenbanken, SQLite-Dateien außerhalb dieses Pfads, DB-URLs und
nicht zum Demo-Datensatz gehörende Mitgliederdaten werden abgewiesen.
Es gibt kein `migrate:fresh`, kein Löschen bestehender Datensätze und keinen
Production-Override.

Der Datensatz enthält die Rollen Admin/Verwaltung/Nutzer/Gast, alle sechs
Mitgliedsarten, einen Admin sowie eine Einzelmitgliedschaft und einen
Familienvertrag mit erwachsenem Mitglied, Kind und Haushalts-/Erziehungsberechtigung.
Alle Kontakte sind ausdrücklich synthetisch und verwenden `.invalid`-Adressen.
Kontakt-Benutzerkonten entstehen über das bestehende Modellverhalten.

Der Befehl gibt die Admin-E-Mail und ein **neu generiertes Passwort** aus.
Bei Wiederholung bleiben Datensätze eindeutig; nur das Demo-Admin-Passwort wird
erneuert. Das Passwort ausschließlich lokal verwahren. Es steht weder im
Repository noch in `.env.example`; `.env` und SQLite-Dateien sind Git-ignoriert.
Die produktiven Seeder und das Deployment werden nicht aufgerufen.

## Start und Admin-Anmeldung

Nach dem Asset-Build:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

`http://127.0.0.1:8000/admin/login` öffnen und mit den zuletzt ausgegebenen
Demo-Admin-Zugangsdaten anmelden. Unter `/admin` stehen Kontakte, Verträge,
Mitgliedsarten und Benutzerverwaltung bereit. Zum Arbeiten mit automatischer
Asset-Aktualisierung in einem zweiten Terminal `npm run dev` starten.
Der lokale Mailer schreibt nur ins Log; keine echten Empfänger konfigurieren.

## Tests

```bash
composer test
composer check-platform-reqs
```

Die fachlichen Tests verwenden SQLite im Arbeitsspeicher. Die Setup-Tests
verwenden eigene temporäre SQLite-Dateien und prüfen frische Installation,
Wiederholbarkeit, Admin-Zugang und die Ablehnung unsicherer Ziele.
Sie berühren weder die lokale Demo-Datei noch Produktionsdaten.
Das gezielte Setup-Testkommando lautet `php artisan test --filter=LocalDemoSetupTest`.

Vor einem PR PHP-Formatierung mit `php vendor/bin/pint --dirty` prüfen bzw. anwenden
und die Assets mit `npm run build` bauen. Issue #1 bleibt bis zur Integration offen;
ein lokal fertiggestellter Branch ist noch keine Änderung am Live-System.
