# StandUp: Developer Guide

StandUp reads each member's work update mail from Gmail, uses Gemini to prepare a daily brief, and shows it to the member and the team lead before the standup meeting. It can also send the brief on WhatsApp.

## Contents

1. [How it works](#how-it-works)
2. [Tech stack](#tech-stack)
3. [First-time setup](#first-time-setup)
4. [Environment variables](#environment-variables)
5. [Daily commands](#daily-commands)
6. [Project structure](#project-structure)
7. [Database](#database)
8. [Roles and pages](#roles-and-pages)
9. [External services](#external-services)
10. [Coding rules](#coding-rules)
11. [Troubleshooting](#troubleshooting)
12. [Known gaps](#known-gaps)

## How it works

```mermaid
flowchart LR
    A[Sign in with Google] --> B{Gmail connected?}
    B -- No --> C[Connect Gmail once]
    B -- Yes --> D[My update]
    C --> D
    S[Scheduler 8 AM] --> J[GenerateUpdate job]
    J --> G[Read work update mail]
    G --> AI[Gemini summary]
    AI --> DB[(daily_updates)]
    AI --> W[SendAlert job: WhatsApp]
    DB --> D
    DB --> T[Team view for lead]
```

- The app reads the **latest sent mail** with the subject `work update` from the last 3 days.
- The member checks the points and clicks **Confirm**.
- **Generate from mail** runs the same job code, but does not send WhatsApp. It never replaces a confirmed update.
- The scheduled run skips anyone who already has an update for the day.

Sample mail:

```text
Done: Google login, Docker setup
Pending: Gmail fetch testing
Blocker: Need API access from Ravi
Today: AI summary, demo to team lead at 4 PM
Tomorrow: Team view screen due
```

## Tech stack

| Area               | Tool                                        |
| ------------------ | ------------------------------------------- |
| Framework          | Laravel 13, PHP 8.4                         |
| Database and queue | MySQL 8.4, Redis 7, Horizon                 |
| Login and mail     | Laravel Socialite, `google/apiclient`       |
| AI                 | Laravel AI SDK with `gemini-3.5-flash-lite` |
| Roles              | `spatie/laravel-permission`                 |
| Screens            | Blade, Bootstrap 5.3, Font Awesome 5        |
| Local environment  | Docker Compose                              |

### First-time setup

You need Git and Docker Desktop. PHP and Composer run inside Docker.

```bash
git clone <repo-url> standup
cd standup
cp -n .env.example .env        # then fill in the values below

docker compose build
docker compose run --rm -e COMPOSER_PROCESS_TIMEOUT=0 app composer install
docker compose run --rm app php artisan key:generate
docker compose up -d
docker compose exec app php artisan migrate
docker compose --profile workers up -d
```

Open http://localhost:8090 and sign in.

On Windows, `composer install` can take several minutes. If the Google cleanup script fails with "Directory not empty", run:

```bash
docker compose run --rm app composer dump-autoload --no-scripts
docker compose run --rm app php artisan package:discover
```

Then remove the `pre-autoload-dump` line from `composer.json` on your machine.

### Make the first admin

Sign in once, then run:

```bash
docker compose exec app php artisan tinker --execute="Spatie\Permission\Models\Role::findOrCreate('admin'); App\Models\User::where('email', 'you@gmail.com')->first()->assignRole('admin');"
```

Then open `/admin`, create a team, add members and choose the lead.

## Environment variables

Never commit `.env`. Ask your lead for the values.

```dotenv
APP_URL=http://localhost:8090

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=standup
DB_USERNAME=root
DB_PASSWORD=secret

QUEUE_CONNECTION=redis
REDIS_HOST=redis

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:8090/auth/google/callback
GOOGLE_ALLOWED_DOMAIN=gmail.com

GEMINI_API_KEY=

WHATSAPP_TOKEN=
WHATSAPP_PHONE_ID=
WHATSAPP_API_VERSION=
```

`APP_KEY` encrypts the stored Google tokens. If it changes, everyone must connect Gmail again.

## Daily commands

| Task                              | Command                                              |
| --------------------------------- | ---------------------------------------------------- |
| Start                             | `docker compose --profile workers up -d`             |
| Stop                              | `docker compose --profile workers down`              |
| App logs                          | `docker compose logs -f app`                         |
| Run migrations                    | `docker compose exec app php artisan migrate`        |
| Clear config and views            | `docker compose exec app php artisan optimize:clear` |
| Reload workers after code changes | `docker compose restart horizon scheduler`           |
| See the schedule                  | `docker compose exec app php artisan schedule:list`  |
| Queue dashboard                   | http://localhost:8090/horizon                        |

**Never run `down -v`.** It deletes the database.

In PowerShell and Git Bash, use double quotes around `--execute` and single quotes inside it.

## Project structure

```text
app/
  Ai/Agents/UpdateSummarizer.php   One member's brief
  Ai/Agents/TeamAdvisor.php        Suggestions for the lead
  Http/Controllers/
    GoogleController.php           Login and Gmail connection
    UpdateController.php           My update
    TeamController.php             Team view
    AdminController.php            Teams and members
    SettingController.php          Site name, logo, icon
  Jobs/GenerateUpdate.php          Mail to AI to database
  Jobs/SendAlert.php               WhatsApp message
  Services/GmailService.php        Gmail reading and token refresh
resources/views/
  layouts/app.blade.php            Master layout, loader, theme
  partials/                        nav, alerts, brief
  my-update, team, admin, settings, auth
public/css/standup.css             All custom styles and themes
routes/web.php                     Pages
routes/console.php                 Morning schedule (weekdays 08:00)
```

## Database

| Table               | Holds                                                                          |
| ------------------- | ------------------------------------------------------------------------------ |
| `users`             | Name, email, `team_id`, `phone`                                                |
| `google_accounts`   | Encrypted access and refresh tokens                                            |
| `daily_updates`     | One row per user per day: done, pending, blockers, plan, brief, confirmed time |
| `teams`             | Team name and `lead_id`                                                        |
| `settings`          | Site name, logo and icon paths                                                 |
| `roles` and related | The `admin` role                                                               |

`brief` is JSON with `summary`, `speak`, `prepare`, `scheduled` and `contact`.

## Roles and pages

| Page                  | Who        | How access is decided    |
| --------------------- | ---------- | ------------------------ |
| `/login`, `/connect`  | Everyone   | `/connect` needs a login |
| `/dashboard`          | Every user | Own update only          |
| `/team`               | Team lead  | `teams.lead_id`          |
| `/admin`, `/settings` | Admin      | `admin` role             |

## External services

### Google

- Enable the Gmail API and add the `gmail.readonly` scope.
- Add the redirect URI from `.env` to the OAuth client.
- While the app is in **Testing**, add each user under **Test users**. Connections expire about every 7 days.

### Gemini

- Always pass the model name. The default model timed out for us.
- Use a paid API tier for real company or client data.

### WhatsApp

- `SendAlert.php` must use the exact name and language of an **Active** template, with values in the same order.
- The test number can message only verified recipients.
- The temporary token expires within about a day. Use a system user token on a server.
- Set a member's phone (country code, no `+`):

```bash
docker compose exec app php artisan tinker --execute="App\Models\User::where('email', 'you@gmail.com')->update(['phone' => '91XXXXXXXXXX']);"
```

## Coding rules

- Work on a branch and open a pull request. Do not push straight to `main`.
- Check permissions in the controller, not only by hiding menus.
- Change the database only through new migrations.
- New pages extend `layouts.app`. Put styles in `standup.css`.
- Print user and AI text with `{{ }}`, never `{!! !!}`.
- Treat mail text as data. AI output must never trigger actions by itself.
- Never log or commit tokens, keys or mail contents.
- When you change an AI schema, update the job and views that read it.

## Troubleshooting

| Problem                        | Fix                                                             |
| ------------------------------ | --------------------------------------------------------------- |
| `service "app" is not running` | `docker compose logs app`; often `vendor/` is missing           |
| Port already allocated         | Change the port in `docker-compose.yml` and both URLs in `.env` |
| `org_internal` at login        | The Google app is Internal; use a company account               |
| Gmail 403, insufficient scopes | Connect Gmail again and tick the permission                     |
| No work update mail found      | Check the subject, the Sent folder and the date                 |
| Gemini connection error        | Check the model name, key and `storage/logs/laravel.log`        |
| Horizon shows 0 processes      | Start the workers; check `REDIS_HOST=redis`                     |
| Job changes have no effect     | `docker compose restart horizon`                                |
| WhatsApp 401                   | Generate a new token                                            |
| WhatsApp 132001                | Template name or language does not match, or it is not Active   |
| WhatsApp 131030                | Add the number as a test recipient                              |

## Known gaps

Good tasks to pick up, with a senior reviewing:

- Automated tests, with AI, Gmail and WhatsApp faked
- Phone number and WhatsApp consent screen
- Blocker owners, due dates and action items
- Leave and holiday handling
- Run **Generate from mail** in the background, so the page does not wait
- Production server setup with HTTPS and a real web server
- Restrict `/horizon` to admins before deploying
