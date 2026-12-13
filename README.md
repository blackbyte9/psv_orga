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

## Pull-Request-Prüfungen

`.github/workflows/pull-request.yml` läuft bei neuen, erneut geöffneten und
aktualisierten Pull Requests (auch aus Forks) unabhängig vom Deployment.
Drei eigenständige Checks prüfen **PHP tests**, **Pint format** und
**Frontend build** mit PHP 8.4 und Node 22 (mindestens 22.12).
Fehlschläge bleiben fehlgeschlagene Checks; die Jobs sind nicht voneinander
abhängig. Nur ein neuer Lauf desselben PRs bricht einen älteren Prüflauf ab.

Die folgenden Kommandos entsprechen den CI-Schritten. In einer frischen,
isolierten Arbeitskopie ohne produktive Konfiguration ausführen:

```bash
composer install --no-interaction --prefer-dist --no-progress
# Nur bei fehlender lokaler .env; CI kopiert in eine frische Arbeitskopie:
cp .env.example .env
php artisan key:generate --no-interaction
composer test
php vendor/bin/pint --test
npm ci --ignore-scripts
npm run build
```

Unter PowerShell statt `cp` bei Bedarf `Copy-Item` und statt `npm` `npm.cmd`
verwenden. Eine bestehende lokale `.env` oder ihren Schlüssel nicht überschreiben.
Für bereits eingerichtete Arbeitskopien reichen die drei Prüfkommandos
`composer test`, `php vendor/bin/pint --test` und `npm run build`;
bei geänderten Lockfiles vorher die entsprechenden Installationskommandos ausführen.

Composer und npm installieren aus `composer.lock` bzw. `package-lock.json`,
ohne Dependency-Updates. Pint prüft den gesamten PHP-Bestand mit `--test`
und verändert keine Dateien (kein `--dirty`, das in einem frischen CI-Checkout
nichts prüfen würde). Formatfehler lokal gezielt mit
`php vendor/bin/pint pfad/zur/datei.php` beheben und anschließend erneut prüfen.

Die Testkonfiguration aus `phpunit.xml` verwendet SQLite im Arbeitsspeicher
sowie Array-/Sync-Treiber; Setup-Tests verwenden ausschließlich temporäre
synthetische Datenbanken. Die CI ruft weder `composer setup` noch ein
produktives Seeding oder Migrationen außerhalb der Tests auf.
Sie benötigt keine Secrets, kein Strato-Environment und keinen DB-Server.
Das GitHub-Token hat nur `contents: read`; Checkout speichert keine Credentials.
Bei externen Beiträgen kann GitHub vor dem ersten Lauf eine Freigabe verlangen.

`.github/workflows/deploy.yml` bleibt separat: nur Push auf `main` oder
manuelle Auslösung, niemals ein PR-Ereignis. Der Deployment-Job benötigt
weiterhin den erfolgreichen `test`-Job und läuft nur auf `main`.
Die PR-Checks ersetzen dieses Test-Gate nicht und ändern den Branchschutz nicht.
Ein lokal geprüfter Branch ist noch kein erfolgreicher GitHub-CI-Lauf
und keine Änderung am Live-System.
