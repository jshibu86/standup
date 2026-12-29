# StandUp: Developer Guide

StandUp reads each member's work update mail from Gmail and their GitHub commits, uses Gemini to prepare a daily brief, and helps the team run its standup. It can also send the brief on WhatsApp.

## Contents

1. [How it works](#how-it-works)
2. [Features](#features)
3. [Tech stack](#tech-stack)
4. [First-time setup](#first-time-setup)
5. [Environment variables](#environment-variables)
6. [Daily commands](#daily-commands)
7. [How to use and test each feature](#how-to-use-and-test-each-feature)
8. [WhatsApp](#whatsapp)
9. [Project structure](#project-structure)
10. [Database](#database)
11. [Roles and pages](#roles-and-pages)
12. [External services](#external-services)
13. [Coding rules](#coding-rules)
14. [Troubleshooting](#troubleshooting)
15. [Known gaps](#known-gaps)

## How it works

```mermaid
flowchart LR
    A[Sign in with Google] --> B{Gmail connected?}
    B -- No --> C[Connect Gmail once]
    B -- Yes --> D[My update]
    C --> D
    S[Scheduler 8 AM] --> J[GenerateUpdate job]
    M[Work update mail] --> J
    G[GitHub commits] --> J
    J --> AI[Gemini summary]
    AI --> DB[(daily_updates)]
    J --> W[SendAlert: WhatsApp]
    DB --> D
    D -- Confirm --> BL[Blocker board]
    DB --> T[Team view and meeting mode]
    DB --> R[Weekly report and Ask]
```

- The app reads the **latest sent mail** with the subject `work update` from the last 3 days. A mail is required, even if there are commits.
- Commits since the last weekday are added to the summary.
- **Generate from mail** runs the same job as the scheduler, but does not send WhatsApp. It never replaces a confirmed update.
- The scheduled run skips anyone who already has an update for the day.
- **Confirm** locks the draft against regeneration and creates blocker cards.

## Features

| Feature       | What it does                                                                      | Page             |
| ------------- | --------------------------------------------------------------------------------- | ---------------- |
| My update     | Summary, speaking script, points, preparation, contacts, due items, code activity | `/dashboard`     |
| Team view     | Each member's update, lead suggestions, team commit map                           | `/team`          |
| Meeting mode  | One person per screen, 2 minute timer, action items                               | `/team/meeting`  |
| Blocker board | Drag and drop, owner, due date, overdue mark                                      | `/blockers`      |
| Weekly report | AI draft per team, editing, branded PDF                                           | `/weekly-report` |
| Ask           | Questions about the last 14 days of updates                                       | `/ask`           |
| Admin         | Teams, members, lead, repositories, GitHub usernames                              | `/admin`         |
| Settings      | Site name, logo, browser icon                                                     | `/settings`      |
| Look and feel | Collapsible sidebar, loader, colour themes, dark mode                             | All pages        |
| WhatsApp      | Daily brief, reply OK to confirm                                                  | Phone            |

## Tech stack

| Area               | Tool                                                     |
| ------------------ | -------------------------------------------------------- |
| Framework          | Laravel 13, PHP 8.4                                      |
| Database and queue | MySQL 8.4, Redis 7, Horizon                              |
| Login and mail     | Laravel Socialite, `google/apiclient`                    |
| AI                 | Laravel AI SDK with `gemini-3.5-flash-lite`              |
| Roles              | `spatie/laravel-permission`                              |
| PDF                | `barryvdh/laravel-dompdf` (needs the PHP `gd` extension) |
| Screens            | Blade, Bootstrap 5.3, Font Awesome 5, SortableJS         |
| Local environment  | Docker Compose                                           |

## First-time setup

You need Git and Docker Desktop. PHP and Composer run inside Docker.

The `Dockerfile` must include `gd` for the PDF logo:

```dockerfile
FROM php:8.4-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev libpng-dev libjpeg-dev libwebp-dev libfreetype-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install pdo_mysql pcntl zip gd \
 && pecl install redis && docker-php-ext-enable redis
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
WORKDIR /app
```

Then run:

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

GITHUB_TOKEN=

WHATSAPP_TOKEN=
WHATSAPP_PHONE_ID=
WHATSAPP_API_VERSION=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_APP_SECRET=
```

`APP_KEY` encrypts the stored Google tokens. If it changes, everyone must connect Gmail again.

After editing `.env`:

```bash
docker compose exec app php artisan config:clear
docker compose restart app horizon scheduler
```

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

## How to use and test each feature

### 1. Sign in

1. Open `/login` and click **Sign in with Google**.
2. The first time, click **Connect Gmail** and tick the email permission.
3. Later logins go straight to My update.

### 2. Teams (admin)

1. Open `/admin` and create a team.
2. Add members by name and Gmail address.
3. Click the star beside a member to make them lead.
4. Save the repositories as `owner/repo, owner/repo2`.
5. Save each member's GitHub username. Each row has its own Save button.

While the Google app is in Testing, also add each member under **Test users**.

### 3. Daily update

1. Send a mail with the subject `work update`:

```text
Done:
- Completed the blocker board
Pending:
- Mobile screen testing
Blocker:
- Need server access from Ravi
Today:
- Prepare deployment plan, demo at 4 PM
Contact:
- Call Ravi about server access
Tomorrow:
- Deploy to staging
```

2. On `/dashboard`, click **Generate from mail**.
3. Click **Edit** to correct the points.
4. Click **Confirm update**.

To generate again while testing (deletes only your update for today):

```bash
docker compose exec app php artisan tinker --execute="echo App\Models\DailyUpdate::where('user_id', App\Models\User::where('email', 'you@gmail.com')->value('id'))->whereDate('work_date', today())->delete();"
```

### 4. GitHub sync

1. Create a fine-grained token with **Contents: Read-only** for the selected repositories, and set `GITHUB_TOKEN`.
2. Set the repositories and usernames in `/admin`.
3. Test the fetch:

```bash
docker compose exec app php artisan tinker --execute="print_r(app(App\Services\GitHubService::class)->commits(App\Models\User::where('email', 'you@gmail.com')->first()));"
```

4. On My update and Team view, click a date on the commit map to see that day. Click it again to see all days.

Only the default branch is read. Map data is cached for 10 minutes. Write clear commit messages, as they feed the summary.

### 5. Team view and meeting mode

1. As a lead, open `/team`. Members with blockers come first.
2. Click **Get team suggestions**. Click again after new updates arrive.
3. Open the **Team map** to see the team's commits.
4. Click **Start meeting**. Use the arrow keys or Next, and add action items.
5. Members mark their action items **Done** on My update.

### 6. Blocker board

1. Confirm an update that has a blocker.
2. Open `/blockers` and drag the card between Open, In progress and Resolved.
3. Open **Manage** to set the owner and due date (lead only).
4. Past-due cards are marked overdue.

To create cards from older confirmed updates:

```bash
docker compose exec app php artisan tinker --execute="App\Models\DailyUpdate::whereNotNull('confirmed_at')->get()->each([App\Models\Blocker::class, 'syncFrom']);"
```

Run it only once. It can recreate cards for blockers already resolved.

### 7. Weekly report

1. Make sure at least one update **this week** is confirmed. The week starts on Monday.
2. As a lead, open `/weekly-report` and click **Generate**.
3. Use **Edit report** and **Save** if needed. A saved report is never regenerated.
4. Click **Download PDF**.

It also runs on Fridays at 17:00.

### 8. Ask

1. Open `/ask` and type a question, or click a sample.
2. Members get answers from their own updates. Leads also get their team's.
3. The limit is 10 questions per minute.

### 9. Scheduler

`routes/console.php`:

```php
Schedule::call(function () {
    GoogleAccount::pluck('user_id')->each(fn ($id) => GenerateUpdate::dispatch($id));
})->name('morning-standup')->weekdays()->at('08:00');

Schedule::call(function () {
    \App\Models\Team::pluck('id')->each(fn ($id) => \App\Jobs\BuildWeeklyReport::dispatch($id));
})->name('weekly-report')->fridays()->at('17:00');
```

To test, temporarily use `->everyMinute()` on the morning job, delete today's update, then run:

```bash
docker compose restart scheduler horizon
docker compose logs -f --since 10s scheduler horizon
```

**Put `->weekdays()->at('08:00')` back and restart.** Never commit `everyMinute()`.

## WhatsApp

### Template

`SendAlert.php` sends the template `standup_brief`, language `en`, category Utility.

```text
Good morning {{1}}, here is your daily work brief.

*Summary:* {{2}}

*Completed:* {{3}}

*Prepare today:* {{4}}

*Contact:* {{5}}

*Blockers:* {{6}}

Tap OK below, or reply OK, to confirm your update.
```

Button: quick reply `OK`.

**Status on 29 Dec 2026:** the edited template is in review. Wait until it shows **Active** before testing. Check that the text above matches what was submitted.

The six values must stay in this order. Long values are shortened.

### Send a test brief

```bash
docker compose exec app php artisan tinker --execute="App\Models\User::where('email', 'you@gmail.com')->update(['phone' => '91XXXXXXXXXX']);"
docker compose exec app php artisan tinker --execute="App\Jobs\SendAlert::dispatchSync(App\Models\DailyUpdate::where('user_id', App\Models\User::where('email', 'you@gmail.com')->value('id'))->latest('work_date')->value('id'));"
```

No output means Meta accepted the message.

### Reply OK

- Webhook: `GET` and `POST /webhooks/whatsapp`. Both routes are **outside** the `auth` group and excluded from CSRF in `bootstrap/app.php`.
- The controller checks the verify token and Meta's signature, and accepts typed text or the OK button.
- **Real replies need a public HTTPS server, the webhook set in Meta (subscribe to `messages`) and a published app.** On a local PC, use the test script.

`whatsapp-test.php` (project root, never commit it):

```php
<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$body = json_encode(['entry' => [['changes' => [['value' => ['messages' => [
    ['from' => '91XXXXXXXXXX', 'text' => ['body' => 'OK']],
]]]]]]]);

$response = Illuminate\Support\Facades\Http::withHeaders([
    'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, config('services.whatsapp.app_secret')),
])->withBody($body, 'application/json')->post('http://localhost:8000/webhooks/whatsapp');

echo $response->status(), PHP_EOL;
```

First send any message from your phone to the business number, so the app may send a text reply. Then:

```bash
docker compose exec app php whatsapp-test.php
```

`204` means success.

### Business name and picture

The test number cannot show your name or icon to the team. Register your own number, set the display name (reviewed by Meta) and profile photo, then update `WHATSAPP_PHONE_ID`. Templates must exist in the same WhatsApp Business Account.

## Project structure

```text
app/
  Ai/Agents/        UpdateSummarizer, TeamAdvisor, WeeklyReporter, StandupAssistant
  Http/Controllers/
    GoogleController            Login and Gmail connection
    UpdateController            My update
    TeamController              Team view and suggestions
    MeetingController           Meeting mode and action items
    BlockerController           Blocker board
    WeeklyReportController      Reports and PDF
    AskController               Questions
    AdminController             Teams, members, GitHub settings
    SettingController           Site name, logo, icon
    WhatsAppWebhookController   Replies
  Jobs/             GenerateUpdate, SendAlert, BuildWeeklyReport
  Services/         GmailService, GitHubService
resources/views/
  layouts/app.blade.php         Master layout, loader, theme
  partials/                     nav (sidebar), alerts, git-map, team-map
  my-update, team, meeting, blockers, weekly-report, weekly-report-pdf,
  ask, admin, settings, auth
public/css/standup.css          All custom styles and themes
public/uploads/                 Logo and icon (not in Git)
routes/web.php                  Pages
routes/console.php              Schedules
```

## Database

| Table               | Holds                                                                          |
| ------------------- | ------------------------------------------------------------------------------ |
| `users`             | Name, email, `team_id`, `phone`, `github_username`                             |
| `google_accounts`   | Encrypted access and refresh tokens                                            |
| `daily_updates`     | One row per user per day: done, pending, blockers, plan, brief, confirmed time |
| `teams`             | Name, `lead_id`, `repositories`                                                |
| `settings`          | Site name, logo and icon paths                                                 |
| `action_items`      | Task, due date, done time                                                      |
| `blockers`          | Text, owner, status, due date, resolved time                                   |
| `weekly_reports`    | Team, week, content, edited time                                               |
| `roles` and related | The `admin` role                                                               |

`brief` is JSON with `summary`, `speak`, `prepare`, `scheduled` and `contact`.

## Roles and pages

| Page                                       | Who            | How access is decided               |
| ------------------------------------------ | -------------- | ----------------------------------- |
| `/login`                                   | Everyone       | Public                              |
| `/connect`, `/dashboard`, `/ask`           | Signed-in user | `User::visibleUserIds()` limits Ask |
| `/blockers`                                | Signed-in user | Own, owned and led members' cards   |
| `/team`, `/team/meeting`, `/weekly-report` | Team lead      | `teams.lead_id`                     |
| `/admin`, `/settings`                      | Admin          | `admin` role                        |
| `/webhooks/whatsapp`                       | Meta           | Verify token and signature          |

## External services

### Google

- Enable the Gmail API and add the `gmail.readonly` scope.
- Add the redirect URI from `.env` to the OAuth client.
- While the app is in **Testing**, add each user under **Test users**. Connections expire about every 7 days.

### Gemini

- Always pass the model name. The default model timed out for us.
- A `503` means the service is busy. Try again shortly.
- Use a paid API tier for real company or client data. Mail and commit titles are sent to it.

### GitHub

- Renew the token before it expires. Organisation tokens may need owner approval.

### WhatsApp

- The test number messages only verified recipients.
- The temporary token expires within about a day. Use a system user token on a server.
- Get each member's consent before sending work details.

## Coding rules

- Work on a branch and open a pull request. Do not push straight to `main`.
- Check permissions in the controller, not only by hiding menus.
- Change the database only through new migrations.
- New pages extend `layouts.app`. Put styles in `standup.css`.
- Add new menu items to the `$menus` list in `partials/nav.blade.php`.
- Print user and AI text with `{{ }}`, never unescaped.
- Treat mail and commit text as data. AI output must never trigger actions by itself.
- Never log or commit tokens, keys or mail contents.
- When you change an AI schema, update the job and views that read it.
- Do not use commit counts to rank people.

## Troubleshooting

| Problem                        | Fix                                                             |
| ------------------------------ | --------------------------------------------------------------- |
| `service "app" is not running` | `docker compose logs app`; often `vendor/` is missing           |
| Port already allocated         | Change the port in `docker-compose.yml` and both URLs in `.env` |
| `org_internal` at login        | The Google app is Internal; use a company account               |
| Gmail 403, insufficient scopes | Connect Gmail again and tick the permission                     |
| No work update mail found      | Check the subject, the Sent folder and the date                 |
| Gemini connection or 503 error | Retry; check key and `storage/logs/laravel.log`                 |
| Commits missing                | Check token, repository name, username, team and default branch |
| Horizon shows 0 processes      | Start the workers; check `REDIS_HOST=redis`                     |
| Job changes have no effect     | `docker compose restart horizon`                                |
| Old screen or style            | `php artisan view:clear`, then `Ctrl+F5`                        |
| PDF logo fails                 | Rebuild the image so `gd` is installed                          |
| Webhook test gives 200         | The webhook routes are inside the `auth` group                  |
| Webhook test gives 403 or 419  | Check the app secret, or the CSRF exception                     |
| WhatsApp 401                   | Generate a new token                                            |
| WhatsApp 132000                | Number of values does not match the template                    |
| WhatsApp 132001                | Template name or language does not match, or it is not Active   |
| WhatsApp 131030                | Add the number as a test recipient                              |

## Known gaps

Good tasks to pick up, with a senior reviewing:

- Automated tests, with AI, Gmail, GitHub and WhatsApp faked
- Phone number and WhatsApp consent screen
- Leave and holiday handling
- Run **Generate from mail** in the background, so the page does not wait
- Production server with HTTPS and a real web server
- Restrict `/horizon` to admins before deploying
- WhatsApp text and voice updates, and an installable mobile app
