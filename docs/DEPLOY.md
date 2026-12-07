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
GitHub führt geplante Läufe bei Last verspätet oder gar nicht aus (beobachtet: 2 Läufe in 10 Stunden). Dann werden amtliche Wetterwarnungen und GDACS „veraltet“. Zwei Maßnahmen:
1. Der Workflow „FreshRadar Datenabruf“ läuft alle 15 Minuten und holt nur fällige Quellen.
2. Ein externer Zeitdienst (z. B. cron-job.org, kostenlos) ruft alle 10 Minuten `https://checkall.at/cron/run` auf (Methode GET, **kein Header, kein Token**). Die Nutzungsbedingungen solcher Dienste verbieten Zugangsdaten in Adresse, Header und Antwort; deshalb ist der Aufruf harmlos gebaut: nur fällige Quellen, höchstens ein echter Lauf je 4 Minuten für alle Aufrufer, Begrenzung je Absender, Antwort nur als Zählung, keine Cookies. Er startet fällige Quellen nur innerhalb von 20 Sekunden (`freshradar.cron.budget_seconds`; Zeitdienste brechen nach ca. 30 Sekunden ab, eine begonnene Quelle läuft trotzdem zu Ende), der Rest folgt beim nächsten Aufruf, danach wird neu berechnet. Optional kann mit `FRESHRADAR_CRON_TOKEN` ein Header-Token verlangt werden – für externe Zeitdienste nicht empfohlen.
Frische-Kontrolle: `https://checkall.at/status` (200 = frisch, 503 = Verzug).

## E-Mail (Zugangsanfragen, Passwort zurücksetzen, Einladungen)
In der `.env` des Servers (nie im Code):
```
MAIL_MAILER=smtp
MAIL_HOST=<SMTP-Server des Postfachs laut Hoster>
MAIL_PORT=587
MAIL_USERNAME=<Postfach-Benutzer>
MAIL_PASSWORD=<Postfach-Passwort>
MAIL_FROM_ADDRESS=<Absenderadresse auf checkall.at>
MAIL_FROM_NAME="CHECKALL Intelligence"
FRESHRADAR_REQUEST_MAIL=<Postfach, das neue Anfragen erhält>
```
Danach `php artisan config:cache`. Ohne Mail-Einstellungen werden Anfragen trotzdem gespeichert und im Admin unter „Zugangsanfragen“ angezeigt (Hinweis „Postfach nicht eingerichtet“).

## Ablauf Zugang
1. Besucher sendet das Formular auf der Startseite (Name, Unternehmen, E-Mail, Interesse, Einwilligung). Spamschutz: Köderfeld, Zeit-Token, 5 Anfragen je Stunde.
2. Die Anfrage wird gespeichert; das Postfach bekommt eine Benachrichtigung (Antworten gehen an den Anfragenden), der Anfragende eine Eingangsbestätigung.
3. Admin → „Zugangsanfragen“ → Freischalten (Rolle wählen) oder Ablehnen (ohne E-Mail, interne Notiz).
4. Freischalten legt das Konto an und sendet eine Einladung mit Link (3 Tage gültig). Die Person legt ihr Passwort selbst fest; der Administrator sieht oder vergibt nie ein Passwort. Geht die Mail nicht, zeigt das Admin den Link zur persönlichen Weitergabe.
5. Passwort vergessen: Link auf der Anmeldeseite (60 Minuten gültig). Passwort ändern: Konto → Passwort ändern.
