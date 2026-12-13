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

## Familienkontakte

Am Kontakt zeigt **Kinder** die bereits beim Kind erfassten Elternzuordnungen
auch bei getrennten Haushalten. Dort kann die Zuordnung wieder gelöst werden;
neue Zuordnungen werden weiterhin beim Kind unter **Eltern / Erziehungsberechtigte**
angelegt.

Unter **Partner / Partnerin** lassen sich volljährige Kontakte mit hinterlegtem
Geburtsdatum beidseitig verknüpfen und von beiden Seiten wieder lösen.
Persönliche Beziehung, Haushalt und Vertrag bleiben unabhängig; Kontaktdaten
werden nicht vom Partner übernommen.

Die Mitgliedschaften zeigen die weiteren Personen im selben Vertrag.
**Verträge als Vertragsinhaber** zeigt Verträge auch ohne eigene Mitgliedschaft.
Diese Ansichten erzeugen weder persönliche Beziehungen noch Mitgliedschaften
oder Zahlungsberechtigungen. Die Pflege bleibt durch `manage members` geschützt.

## Konfiguration

Admins erreichen unter **Konfiguration → Mitgliedsarten & Beiträge** die bestehende
Mitgliedsartenpflege. Die URL `/admin/membership-types` bleibt unverändert.
Hier werden die vorhandenen Kategorien, Jahresbeiträge, Umsatzsteuer und
Aktivierung gepflegt; es gibt keine zweite Datenhaltung oder neue Preisvorgaben.
Das bestehende Recht `manage prices` ist der Admin-Rolle zugeordnet und schützt
sowohl den Zugriff als auch die Anlage und Bearbeitung. Verwaltung, Nutzer und
Gast erhalten keinen Konfigurationszugriff.

Stimmrecht und Elternvertretung sind nicht enthalten. Familienbeiträge werden
weder automatisch summiert noch aus den Mitgliedsarten abgeleitet.

## Kontaktübersicht

Unter **Kontakte** lassen sich Vertragszuordnung, Benutzerrollen des verknüpften
Kontos und das Alter in vollendeten Jahren kombinieren. „Mit Vertrag“ bedeutet
mindestens eine Mitgliedschaft oder einen selbst gehaltenen Vertrag, unabhängig
von Laufzeit oder Austritt. „Alter größer als 18“ zeigt Kontakte ab dem
19. Geburtstag. Der auswählbare Vergleich „Alter kleiner als 18“ zeigt nur
Kontakte vor dem 18. Geburtstag. Ohne Geburtsdatum gibt es in beiden Richtungen
keine Alterszuordnung. Operator und nichtnegative ganze Jahreszahl werden beim
Anwenden geprüft; die E-Mail-Spalte lässt sich über die Spaltenauswahl ausblenden.

Die Spaltenauswahl bietet zusätzlich Vertrag vorhanden, Benutzerrollen, Alter,
frühesten Eintritt sowie Eltern/Kinder vorhanden. Diese Zusatzspalten sind zunächst
ausgeblendet. Eltern und Kinder beruhen ausschließlich auf ausdrücklichen
Verknüpfungen, nicht auf gemeinsamem Haushalt. Archivierte Mitgliedschaften,
Verträge und verknüpfte Kontakte werden entsprechend ihren bestehenden
Soft-Delete-Scopes berücksichtigt; der vorhandene Kontakt-Papierkorbfilter bleibt
unverändert. Die Einsicht bleibt auf die berechtigte Mitgliederverwaltung begrenzt.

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

## Sichere Mitglieder-Umstrukturierung

Für [Issue #3](https://github.com/blackbyte9/psv_orga/issues/3) hat der Nutzer
bestätigt: Bisher gab es **nur Testdaten, keine echten Mitgliederdaten**.
Das belegt weder den aktuellen Tabellenstand noch die bereits ausgeführten
Migrationen und ist keine Freigabe, Testdaten zu löschen. Hier wurden keine
produktiven Datenbanken verbunden oder Migrationen produktiv ausgeführt.

Die Migration `2026_12_11_000100_restructure_members_into_contacts_and_contracts`
prüft **vor ihrem ersten Schreibzugriff**:

- Die erwartete alte Mitgliedertabelle muss vorhanden sein; neue Zieltabellen
  oder die neue Kategorie-Spalte dürfen noch nicht existieren. Ein erkennbar
  gemischter/teilmigrierter Stand führt zum Abbruch, nicht zu Reparaturversuchen.
- Sobald `members` eine Zeile enthält, auch ausschließlich soft-gelöschte
  Mitglieder, bricht sie mit einer erklärenden Exception ab. Die alten Zeilen,
  Mitgliedsarten und das Schema bleiben durch diese Migration unverändert.
- Nur die leere Alttabelle wird durch das neue Schema ersetzt. Eine frische
  Installation und ein Upgrade ohne Altmitglieder bleiben möglich.

**Warum kein automatischer Import?** Das Altschema speichert Personenfelder,
Mitgliedsnummer, Mitgliedsart, Eintritt/Austritt, WLSB-ID, Notizen und Zeitstempel,
aber keine Vertragsnummer, keinen Vertragsinhaber, keine Familienzuordnung und
keine Erziehungsberechtigung. Gleiche Adresse oder E-Mail beweist weder dieselbe
Person noch einen gemeinsamen Vertrag. Auch Alter und Name einer alten
Mitgliedsart belegen keine neue Beitragskategorie. Ein Vertrag pro Altzeile,
ein volljähriger Vertragsinhaber für ein Kind oder eine Familienzusammenführung
wären erfundene fachliche Entscheidungen.

### Vorgehen je Datenbankstand

Vor einem ausdrücklich freigegebenen Upgrade muss ein berechtigter Betreiber
den tatsächlichen Stand **read-only** feststellen und dokumentieren:
`php artisan migrate:status --no-interaction`, vorhandene Tabellen/Spalten sowie
die gesamte Anzahl alter `members` (ohne Soft-Delete-Filter). Diese Prüfung
allein ist kein Upgrade und wurde hier nicht auf dem Live-System ausgeführt.

| Festgestellter Stand | Sicheres Vorgehen |
| --- | --- |
| Neue Datenbank oder erwartetes Altschema ohne Mitglieder | Nach Sicherung und Freigabe regulär migrieren; keine Altmitglieder zuzuordnen. Vorhandene Mitgliedsarten bleiben erhalten. Ihre bisher nicht vorhandene Kategorie erhält technisch `active_adult`; dies ist **keine fachliche Klassifizierung** und muss vor Verwendung geprüft werden. |
| Umstrukturierung ausstehend und alte Mitglieder vorhanden | Upgrade stoppt. Bestand vollständig sichern; Zuordnungen fachlich freigeben lassen und einen gesonderten, getesteten Import umsetzen. Bis dahin kein Schemawechsel und keine Löschung. |
| Umstrukturierung laut Migrationstabelle bereits angewendet, neues Schema konsistent | Reguläres `migrate` überspringt diese Migration. Die historische Änderung stellt keine Daten wieder her und verändert das bereits neue Schema nicht. Keine Migrationszeile löschen und kein erneutes Ausführen erzwingen. |
| Migrationstabelle und tatsächliches Schema widersprechen sich oder ein früherer Versuch ist teilweise ausgeführt | Nicht weiter migrieren. Sicherung und Fehlerstand erhalten, Ursache prüfen und einen passenden Wiederherstellungs-/Reparaturweg separat freigeben. Die Vorprüfung ist keine vollständige Schema-Integritätsprüfung. |
| Frühere Umstrukturierung hat bereits Zeilen gelöscht | Nur eine vorhandene Sicherung bzw. ein vollständiger Export kann sie zurückbringen. Ohne solche Quelle keine Wiederherstellung möglich; laut Nutzer sind keine echten Altmitgliederdaten betroffen. |

Ein späterer Import benötigt eine explizite Zuordnung
`alte Mitglieds-ID -> Kontakt-ID -> Vertrags-ID -> neue Mitglieds-ID`.
Für jede Altzeile sind Vertragsinhaber, Einzel-/Familienvertrag,
Vertragsnummer/-laufzeit, Mitgliedsart/Kategorie und gegebenenfalls
Erziehungsberechtigte verbindlich festzulegen. Unbekannte Angaben dürfen
nicht durch erfundene Werte ersetzt werden. Personen nicht allein über E-Mail
deduplizieren. Mitgliedsnummern, Eintritt/Austritt, WLSB-ID, Notizen, alle
Zeitstempel und Archivierungsstatus erhalten; alte Mitgliedsarten mit abgleichen.
Import zunächst auf einer isolierten synthetischen Testdatenbank entwickeln;
Zeilenzahlen, Feldwerte, Fremdschlüssel und jede Zuordnung vergleichen.
Ein solcher fachlich freigegebener Import ist **nicht Bestandteil dieser
Schutzmigration**. Auch für das bewusste Verwerfen von Testbeständen ist eine
separate Freigabe nötig; hierfür gibt es keinen Force-/Lösch-Override.

### Sicherung, Abbruch und Wiederherstellung

Diese Schritte sind eine Betriebsanleitung, **kein automatisches Deployment**:

1. Vor dem Upgrade Schreibzugriffe einschließlich Hintergrundjobs und
   paralleler Deployments stoppen. Einen konsistenten vollständigen
   Datenbank-Export mit Schema, Daten, Fremdschlüsseln und `migrations` erstellen
   (MySQL: Hosting-Export oder geeigneter konsistenter Dump; SQLite: Backup-API
   oder vollständig geschlossene Datenbank, nicht nur eine offene Datei im
   WAL-Modus kopieren). Passende Anwendungsversion und gesicherte Konfiguration
   zuordnen. Sicherungen zugriffsgeschützt und nicht im Webroot/Git aufbewahren.
2. Lesbarkeit und Wiederherstellbarkeit vorab in einer getrennten, autorisierten
   Umgebung prüfen; lokal ausschließlich synthetische Daten verwenden.
   Schema, Zeilenzahlen einschließlich archivierter Zeilen und Beziehungen
   abgleichen. Eine ungeprüfte Exportdatei allein ist kein Wiederherstellungsnachweis.
3. Erst danach mit gesonderter Freigabe migrieren. Der vorhandene Strato-Hook
   entpackt zuerst den Release und ruft dann `migrate --force` vor den Seedern auf.
   Die Schutz-Exception propagiert auch mit `--force` und wird im Hook als
   HTTP 500 statt `ready` gemeldet; nachfolgende Seeder laufen dann nicht.
   `--graceful` nicht verwenden. Frühere Migrationen desselben Laufs können
   bereits ausgeführt sein; nur diese Umstrukturierung garantiert beim
   Vorprüfungsabbruch keine eigenen Änderungen.
4. Bei Abbruch Schreibsperre beibehalten, Fehler und Migrationsstatus prüfen;
   nicht durch `migrate:fresh`, manuelles Leeren oder Löschen von
   Migrationszeilen umgehen. Ein fehlgeschlagener Hook rollt weder ausgepackten
   Code noch frühere Migrationen zurück. Gegebenenfalls die passende vorherige
   Anwendungsversion wieder bereitstellen, nicht altes Schema mit neuem Code
   öffentlich weiterbetreiben.
5. Für eine notwendige Wiederherstellung unter Schreibsperre die geprüfte
   vollständige Vorher-Sicherung in eine separate Zieldatenbank einspielen,
   zusammen mit der dazugehörigen Anwendungsversion prüfen und erst nach
   Freigabe umschalten. Seit der Sicherung erfolgte Schreibzugriffe müssten
   separat abgeglichen werden. `migrate:rollback` ist kein Restore: `down()`
   dieser Umstrukturierung verweigert bewusst das Löschen des neuen Modells,
   da keine verlustfreie Rückabbildung existiert. Spätere Migrationen können
   bei einem umfassenden Rollback davor schon rückgängig gemacht worden sein.

MySQL-DDL ist nicht als Ganzes transaktional. Ein technischer Fehler **nach**
erfolgreicher Vorprüfung kann einen Teilstand hinterlassen; dann sichern,
untersuchen und gegebenenfalls den geprüften Vorher-Stand wiederherstellen,
nicht blind wiederholen. Die Schutzprüfung setzt gestoppte Schreibzugriffe
voraus und ersetzt keine Datenbanksicherung.

`php artisan test --compact --filter=RestructureMembersMigrationTest` prüft
auf jeweils isoliertem SQLite im Arbeitsspeicher echte historische
Migrationsschemata mit synthetischen Erwachsenen, Kind und archiviertem Mitglied,
geteilter E-Mail/Adresse, unbekannten Feldern und alten Mitgliedsarten.
Auch ausschließlich archivierte Bestände, erkennbare Teilschemata, leeres
Upgrade, Neuinstallation, wiederholtes Migrieren und der verweigerte
Rückbau werden abgedeckt. Bei Abbruch werden Schema und sämtliche Tabellenzeilen
mit dem Vorher-Stand verglichen. Das ist kein Nachweis eines MySQL-Upgrades
oder einer bereits erfolgten produktiven Sicherung/Wiederherstellung.
