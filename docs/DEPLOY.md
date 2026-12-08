# Deploy auf World4You (ohne Cron)

Eigene Zugangsdaten nur für dieses Projekt, nichts von der Transportbörse mitverwenden.

## GitHub-Secrets (Repo → Settings → Secrets and variables → Actions → Environment `production`)
| Name | Inhalt |
|---|---|
| `SSH_HOST` | Servername laut World4You |
| `SSH_PORT` | SSH-Port (meist 22) |
| `SSH_USER` | SSH-Benutzer |
| `SSH_PRIVATE_KEY` | Privater Schlüssel (nur für dieses Projekt) |
| `SSH_KNOWN_HOSTS` | Ausgabe von `ssh-keyscan -p <Port> <Host>` |
| `DEPLOY_PATH` | `/home/.sites/919/site8354525/web/checkall-intelligence` (muss **in** `web/` liegen: open_basedir erlaubt PHP nur `web/` und `tmp/`) |

## Auf dem Server einmalig
- `.env` im Projektordner anlegen (aus `.env.example`), mit `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, Datenbankdaten. Die `.env` wird nie vom Deploy überschrieben.
- Der Deploy kopiert `deploy/root.htaccess` nach `web/.htaccess`; sie leitet alle Aufrufe intern an `checkall-intelligence/public` weiter.
- PHP für die Domain auf 8.3 oder 8.4.

## Geplante Jobs
Kein Cron beim Hosting → GitHub-Actions-Workflow mit `schedule:` ruft per SSH `php artisan <befehl>` auf (folgt mit den ersten Collectors).

## API-Zugänge Dritter
Werden im Admin unter **Datenquellen → Zugang eintragen** hinterlegt (verschlüsselt mit `APP_KEY`, nur schreibend). `APP_KEY` darf nach dem ersten Eintragen nicht mehr geändert werden, sonst müssen die Zugänge neu eingetragen werden.

## Zuverlässiger Datenabruf (zusätzlich zu GitHub Actions)
GitHub führt geplante Läufe bei Last verspätet oder gar nicht aus (beobachtet: 2 Läufe in 10 Stunden). Deshalb ruft ein kostenloser externer Zeitdienst (cron-job.org) drei Adressen auf. Die Nutzungsbedingungen solcher Dienste verbieten Zugangsdaten in Adresse, Header und Antwort – darum sind die Aufrufe **ohne Token**, Methode GET, **ohne Header**, und harmlos gebaut: Es passiert nur, was ohnehin fällig ist; höchstens ein echter Start je 4 Minuten; Begrenzung je Absender; Antwort nur als Status; keine Cookies.

| Job | Adresse | Zeitplan | Wirkung |
|---|---|---|---|
| Datenabruf | `https://checkall.at/cron/run` | alle 10 Minuten | startet im Hintergrund `freshradar:collect` (nur fällige Quellen, je Quelle ein eigener Prozess) und danach die Berechnung |
| KI | `https://checkall.at/cron/ki` | alle 10 Minuten, nur 06:00–08:59 Uhr | startet `freshradar:ki`: nur fällige Läufe (Mindestabstand), Tagesbudget 2 € bleibt Obergrenze; ohne KI-Zugang passiert nichts |
| Sicherung | `https://checkall.at/cron/backup` | einmal täglich, z. B. 02:30 Uhr | startet `freshradar:backup`, höchstens alle 20 Stunden |

Antworten: `gestartet` (Hintergrundprozess läuft), `ok` (im Aufruf erledigt, wenn der Hoster Hintergrundprozesse nicht erlaubt), `wait`/`busy` (gerade gelaufen), `aktuell`, `kein-zugang`, `nicht-moeglich`. Hintergrundprozesse schreiben ihr Protokoll nach `storage/logs/cron-spawn-<name>.log`. Läuft nichts im Hintergrund (Hoster sperrt `proc_open` oder das PHP-Programm `FRESHRADAR_PHP_CLI`, Standard `/usr/bin/php85`), arbeitet `/cron/run` innerhalb von 20 Sekunden im Aufruf (`freshradar.cron.budget_seconds`), `/cron/ki` höchstens einen Lauf, `/cron/backup` meldet `nicht-moeglich` (dann nur über GitHub).
Der GitHub-Zeitplan bleibt als zweiter Weg bestehen; Sperren verhindern doppelte Läufe.
Frische-Kontrolle: `https://checkall.at/status` (200 = frisch, 503 = Verzug).

## E-Mail (Zugangsanfragen, Passwort zurücksetzen, Einladungen)
Die Zugangsdaten des Postfachs stehen **nie im Code und nie im Chat**, sondern als **GitHub-Secrets** (Repository → Settings → Environments → `production` → Environment secrets, oder Settings → Secrets and variables → Actions). Der Deploy schreibt sie bei jedem Lauf über die Standardeingabe in die `.env` des Servers (`php artisan freshradar:env-set`, nur diese Namen sind erlaubt, nichts wird ausgegeben):

| Secret | Pflicht | Inhalt |
|---|---|---|
| `MAIL_HOST` | ja | SMTP-Server laut Postfach-Einstellungen beim Hoster |
| `MAIL_USERNAME` | ja | Benutzername des Postfachs (meist die volle Adresse) |
| `MAIL_PASSWORD` | ja | Passwort des Postfachs |
| `MAIL_FROM_ADDRESS` | ja | Absender aller Mails: `noreply@checkall.at` (ebenso `MAIL_USERNAME`/`MAIL_PASSWORD` dieses Postfachs) |
| `FRESHRADAR_REQUEST_MAIL` | ja | Postfach, das neue Anfragen erhält: `office@checkall.at` (wird dem Kunden nicht gezeigt) |
| `FRESHRADAR_CONTACT_MAIL` | empfohlen | Kontaktadresse für Rückfragen: `office@checkall.at`. Antworten auf jede Mail der Plattform gehen dorthin (Reply-To), im Mailfuß steht „Fragen? … office@…“. Gleiche Adresse wie im Impressum. Ohne Angabe gilt das Anfrage-Postfach |
| `MAIL_PORT` | nein | Standard 587 |
| `MAIL_SCHEME` | nein | leer = STARTTLS (Port 587); `smtps` für Port 465 |
| `MAIL_FROM_NAME` | nein | Standard „CHECKALL Intelligence“ |

Danach Actions → **Deploy → Run workflow** (oder der nächste Push). Prüfung: Admin → Zugangsanfragen → **Testmail senden**. Ohne Mail-Secrets werden Anfragen trotzdem gespeichert und im Admin angezeigt („Postfach nicht eingerichtet“); Einladungen zeigen dann den Link zur persönlichen Weitergabe. Damit Mails nicht im Spam landen, beim Hoster SPF (und wenn angeboten DKIM) für checkall.at aktivieren und eine Testmail an eine fremde Adresse (z. B. Gmail) senden.

## Ablauf Zugang
1. Besucher sendet das Formular auf der Startseite (Name, Unternehmen, E-Mail, Interesse, Einwilligung). Spamschutz: Köderfeld, Zeit-Token, 5 Anfragen je Stunde.
2. Die Anfrage wird gespeichert; das Postfach bekommt eine Benachrichtigung (Antworten gehen an den Anfragenden), der Anfragende eine Eingangsbestätigung.
3. Admin → „Zugangsanfragen“ → Freischalten (Rolle wählen) oder Ablehnen (ohne E-Mail, interne Notiz).
4. Freischalten legt das Konto an und sendet eine Einladung mit Link (3 Tage gültig); „Einladung erneut senden“ erzeugt bei Bedarf einen neuen Link. Die Person legt ihr Passwort selbst fest; der Administrator sieht oder vergibt nie ein Passwort. Geht die Mail nicht, zeigt das Admin den Link zur persönlichen Weitergabe.
5. Passwort vergessen: Link auf der Anmeldeseite (60 Minuten gültig). Passwort ändern: Konto → Passwort ändern.
