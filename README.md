# TIKETIN

Online ticket booking and management: CodeIgniter 4, MySQL 8.4, Bootstrap 5, Docker Compose.
Built to `../PRD_Aplikasi_TIKETIN_v2_revisi.docx`.

## Run it

Needs Docker Desktop. On Windows, keeping this folder inside the WSL filesystem is much faster than `C:\`.

```bash
cp .env.example .env            # set both database passwords
cp src/env src/.env             # use the same database password (twice: default and tests)
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php spark migrate
docker compose exec app php spark db:seed DatabaseSeeder
```

| What | Where |
|---|---|
| Application | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |
| E-mail inbox (Mailpit) | http://localhost:8025 |

Demo accounts, password `password123`: `admin@`, `organizer@`, `officer@` and `customer@tiketin.test`.

## Try the whole flow

1. As **customer**, open *Tech Seminar 2027*, choose VIP × 2 (total Rp505.000) and book.
2. Continue to payment and press **Simulate: pay**. E-tickets appear under *My Tickets* and in Mailpit.
3. As **officer**, open *Check-in*, then scan the QR code or paste the token. A second scan is rejected.
4. As **admin**, open *Payments* (manual confirmation, refund), *Reports* and *Users*.

## Referral codes

Each customer has a code on the Profile page. Another customer who enters it at checkout gets 10% off the
tickets (at most Rp50.000), once per account. Change it with `tiketin.referralPercent` and
`tiketin.referralMaxDiscount`. On an existing database run `php spark migrate` once.
To update a server, see `DEPLOY_VPS.md`.

## Payments

With `payment.serverKey` empty, a built-in simulator stands in for the gateway. It is switched off in
production unless `tiketin.allowSimulator = true`.

To use Midtrans sandbox, put your server key in `src/.env` and set the notification URL in the Midtrans
dashboard to `https://<public-address>/webhooks/payment` (use ngrok or Cloudflare Tunnel during development).

## Tests

```bash
docker compose exec app vendor/bin/phpunit
```

If the database volume existed before `docker/mysql/init.sql` was added, create `tiketin_test` yourself.

## Layout

```
compose.yaml, docker/     app, scheduler (booking:expire), db, phpmyadmin, mailpit
src/app/Controllers/      HTTP layer
src/app/Services/         booking, payment and refund, ticket and check-in, reports
src/app/Database/         migration (14 tables) and seeders
src/app/Config/Routes.php all endpoints
src/tests/integration/    PHPUnit tests
```

## Differences from the PRD

* Only customers book tickets; there is no approval step before an event is published.
* `bookings` also stores the contact name, e-mail and phone entered at checkout.
* The settings page is read-only; values come from `.env`.
* The interface is in English.

## Not done yet

* Hosting with a domain and HTTPS (PRD section 12), and backups.
* A live test against Midtrans: it needs your sandbox key.
* Load testing with k6 or JMeter, and user acceptance testing.

On a production server, do not run `DatabaseSeeder`. Run `php spark tiketin:admin` to create the first Super Admin.
