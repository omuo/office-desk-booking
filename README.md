# Reserva de puestos — office desk booking

**English** · [Español](README.es.md)

A web app for booking desks in an office: people look at the floor plan, pick a free desk and book it by the hour. Built for offices with shared desks ("hot desking") as well as fixed desks reserved for specific job profiles.

Built with **Laravel 13**, **PHP 8.4**, **Tailwind CSS 4** and **MariaDB**, and ready to deploy with **Docker**. The interface is available in **English** and **Spanish**, with a language switcher (more languages are welcome).

> 🤖 **Built with AI.** This app's code, tests and documentation were written with the help of [Claude](https://claude.ai) by Anthropic, under the direction and review of its author. As with any project, review the code before using it in your organization.

> **Status:** in real use in an office. Suggestions, bug reports and contributions are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md).

---

## Contents

- [Screenshots](#screenshots)
- [Languages](#languages)
- [Features](#features)
- [Architecture](#architecture)
- [Run it locally](#run-it-locally)
- [Deploy on a server (Docker)](#deploy-on-a-server-docker)
- [Use your own floor plan](#use-your-own-floor-plan)
- [Configuration](#configuration)
- [Scheduled tasks](#scheduled-tasks)
- [Tests](#tests)
- [Project structure](#project-structure)
- [Glossary (Spanish terms in the code)](#glossary-spanish-terms-in-the-code)
- [Built with AI](#built-with-ai)
- [Contributing](#contributing)
- [Security](#security)
- [License](#license)

## Screenshots

> All screenshots use sample data and a demo floor plan.

**Floor plan: pick a date, a time slot and a free desk**

![Floor plan with free, booked and fixed desks](docs/screenshots/en/1-plan.png)

<table>
<tr>
<td width="50%"><b>On a phone: list view</b><br><img src="docs/screenshots/en/2-mobile-list.png" alt="Desk list on a phone"></td>
<td width="50%"><b>On a phone: my bookings</b><br><img src="docs/screenshots/en/3-mobile-bookings.png" alt="My bookings on a phone"></td>
</tr>
</table>

**Administration: floor plan and desks**

![Floor plan editor](docs/screenshots/en/4-admin-plan.png)

**Administration: job profiles and their fixed desks**

![Profile editor](docs/screenshots/en/5-admin-profile.png)

## Languages

The interface is translated with Laravel's JSON files. The Spanish text in the code is the key, and each language has its own file:

- `lang/en.json`: texts in the views, controllers and emails.
- `lang/js/en.json`: the few texts used by the JavaScript.

Each person can switch language with the **ES / EN** switcher (the choice is saved in their account, and emails are sent in that language). Without a choice, the browser language is used. To add a language, copy both files (for example to `lang/fr.json` and `lang/js/fr.json`), translate the values and add the code to `SetLocale::SUPPORTED` in `app/Http/Middleware/SetLocale.php` and to the switcher in `resources/views/partials/lang.blade.php`.

## Features

**For people booking a desk**

- Interactive SVG floor plan showing each desk's status: free, taken, being booked, yours, or unavailable.
- Hourly time slots within office hours, with a configurable maximum booking horizon.
- A short hold while the booking is confirmed, so two people can't grab the same desk at once.
- Recurring bookings (e.g. every Tuesday and Thursday).
- "My bookings": view and cancel your own bookings. Emails include an `.ics` file to add them to your calendar.
- **QR check-in**: every desk has a label with a QR code. If nobody checks in within the grace period, the booking is released automatically.
- Installable on phones as a PWA. On a phone held upright the plan is rotated to fit the screen.

**For administrators**

- Users, departments and profiles. Email addresses are optional: users without one simply get no emails.
- **Two kinds of desk**:
  - *Pradera* ("meadow"): open desks anyone can book.
  - *Fijo* ("fixed"): only people with a given profile can book them. If nobody from that profile has booked it by the evening before (22:00 by default), it is released and anyone can take it once the open desks are full.
- Floor plan editor: upload an SVG background, drag desks into place, or import them from a CSV file.
- Printable labels with each desk's QR code.
- Calendar of closed days (holidays, shutdowns).
- Business rules editable from the admin panel, no code changes needed: office hours, booking horizon, check-in grace period, fixed-desk release time, data retention…
- **Tamper-evident audit log** (each record is chained to the previous one), with a daily CSV export and automatic verification.

**Security**

- Two-factor authentication with an authenticator app (TOTP) and recovery codes.
- Email alert when someone signs in from a new browser.
- Lockout after repeated failed logins and mandatory change of temporary passwords.
- Uploaded SVG files are sanitized before being stored.

## Architecture

```
Browser ──► Caddy (https) ──► nginx ──► PHP-FPM (Laravel)
                                        ├─ queue worker (emails)
                                        ├─ scheduler (every-minute jobs)
                                        └─ MariaDB
```

Sessions, cache and queue live in the database, so you can run several app containers without further changes.

## Run it locally

You need **PHP 8.4**, **Composer**, **Node.js 22** and **MariaDB** or MySQL. If you'd rather not install anything, use Docker (next section).

```bash
git clone https://github.com/omuo/office-desk-booking.git reservas
cd reservas
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your database settings (`DB_CONNECTION=mariadb`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and set `APP_LOCALE=es`. Then:

```bash
php artisan migrate --seed      # tables, sample data and the sample floor plan
npm install
npm run build
php artisan serve
```

Open <http://localhost:8000>. The `--seed` step prints the password of the `admin` user. The sample departments, profiles and users are made up and only meant for testing.

For front-end work with hot reload, run `npm run dev` in another terminal.

## Deploy on a server (Docker)

The full step-by-step guide (in Spanish) is in [docker/README.md](docker/README.md). In short, on a Debian server with Docker:

```bash
git clone https://github.com/omuo/office-desk-booking.git /opt/reservas
cd /opt/reservas
docker/instalar.sh desks.example.com      # or the public IP if you have no domain yet
docker compose exec app php artisan reservas:admin admin --email=admin@example.com
```

`instalar.sh` creates `.env` with random passwords, builds the images, starts everything and loads the sample floor plan. Caddy obtains and renews the Let's Encrypt certificate on its own.

| Task | Command |
|---|---|
| Update to the latest version | `docker/actualizar.sh` |
| Backup | `docker/copia.sh` |
| Logs | `docker compose logs -f app queue scheduler caddy` |

## Use your own floor plan

The app ships with a **sample floor plan** (24 desks) in `database/data/plano/`. To use your own:

1. **From the admin panel**: Administración → Plano. Upload an SVG background and drag the desks into place, or import a CSV.
2. **From the command line**:

   ```bash
   php artisan plan:import --svg=path/plan.svg --csv=path/desks.csv
   ```

**CSV format** (`;` or `,` separated). Coordinates use the same units as the SVG `viewBox`. `x` and `y` are the desk's top-left corner, `w` and `h` its width and height:

```csv
codigo;x;y;w;h;tipo;perfil
1A;150;123;30;38;pradera;
1B;150;166.5;30;38;fijo;PRO-BBDD
```

`codigo` (code), `x`, `y`, `w` and `h` are required. `tipo` (`pradera` or `fijo`) and `perfil` (department code + profile code, e.g. `PRO-BBDD`) are optional.

**The SVG background** is a plain drawing of the room (walls, doors, signs). Don't draw the desks: the app draws them on top. Entrance and exit signs can be wrapped in `<g class="badge-g" ...>` so they are repositioned when the plan rotates on phones. See the sample SVG for an example.

## Configuration

Most settings are changed from **Administración → Parámetros**. Defaults live in [`config/reservas.php`](config/reservas.php):

| Setting | Default | Meaning |
|---|---|---|
| `horario_inicio` / `horario_fin` | 7 / 15 | Bookable hours |
| `antelacion_meses` | 3 | How many months ahead people can book |
| `prereserva_minutos` | 3 | Hold time while a booking is confirmed |
| `checkin_minutos` | 60 | Check-in grace period |
| `liberacion_fijos_hora` | 22:00 | Time on the previous evening when unbooked fixed desks are released |
| `correo_admin` | reservas@example.com | Address that gets a copy of notifications |
| `retencion_reservas_meses` | 6 | Months old bookings are kept |
| `retencion_auditoria_meses` | 12 | Months the audit log is kept |
| `dias_laborables` | Mon–Fri | Days that can be booked |

Everything else (database, mail, domain) goes in `.env`. **Never commit your `.env` file.**

## Scheduled tasks

They run on their own with Docker. Without Docker, add this to the server's crontab:

```
* * * * * cd /path/to/reservas && php artisan schedule:run >> /dev/null 2>&1
```

Every minute, no-show bookings and expired holds are released. Every five minutes, fixed desks are checked. Every night the audit log is exported, verified and pruned.

## Tests

```bash
php artisan test
```

Tests use a MariaDB or MySQL database (the one configured in `.env`). They cover bookings, check-in, open and fixed desks, recurrences, login and 2FA, administration, the floor plan and auditing. If you change something, add or update the matching test.

## Project structure

| Folder | Contents |
|---|---|
| `app/Services` | Business logic: bookings, availability, check-in, 2FA, floor plan, audit |
| `app/Http/Controllers` | Web and admin controllers |
| `app/Console/Commands` | `artisan` commands (`plan:import`, `reservas:admin`, `audit:*`, `desks:release-fixed`) |
| `resources/views` | Blade views |
| `resources/js` | Interactive plan, plan editor, QR scanner |
| `database/migrations` | Database schema |
| `database/data/plano` | Sample floor plan (SVG and CSV) |
| `docker/` | Docker deployment: scripts, nginx, PHP and Caddy |
| `tests/Feature` | Tests |

## Glossary (Spanish terms in the code)

| Spanish | English |
|---|---|
| puesto | desk |
| plano | floor plan |
| reserva / pre-reserva | booking / hold |
| pradera | open (shared) desks |
| fijo | fixed desk (reserved for a profile) |
| perfil | profile (job role) |
| departamento | department |
| franja | time slot |
| auditoría | audit log |
| parámetros | settings |

## Built with AI

This project was developed with [Claude](https://claude.ai), an AI assistant by Anthropic. The author decided what to build, tested every feature and validated the result; the AI wrote most of the code, tests and documentation. AI-assisted contributions are welcome, as long as whoever submits them has reviewed them and understands what they propose.

## Contributing

All help is welcome: bug reports, ideas, translations, documentation or code. Read [CONTRIBUTING.md](CONTRIBUTING.md) and follow the [Code of Conduct](CODE_OF_CONDUCT.md).

Some ideas you could help with:

- Translating the interface into more languages (see [Languages](#languages)).
- Better mobile design and accessibility.
- Support for several floors or offices.
- Sign-in with a company directory (LDAP, Entra ID, Google).

## Security

If you find a security issue, **please don't open a public issue**. Follow [SECURITY.md](SECURITY.md).

## License

[Apache 2.0 with the *Commons Clause* condition](LICENSE).

In practice:

- ✅ You can use it for free, including at your company, to book desks in your own office.
- ✅ You can modify it, adapt it and share your changes, keeping the license notice.
- ❌ You can't sell it, or charge third parties for installing, hosting, maintaining or offering it as a service.

Because of that last condition this is not an "open source" license in the strict (OSI) sense, even though the code is public and can be modified. This summary is for guidance only; the text in [LICENSE](LICENSE) is what applies.
