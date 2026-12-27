# E-Learning platform

[![CI](https://github.com/Adamelbouchiri/laravel-elearning-platform/actions/workflows/ci.yml/badge.svg)](https://github.com/Adamelbouchiri/laravel-elearning-platform/actions/workflows/ci.yml)

A website for small online classes. Coaches prepare courses, students follow them one lesson at a time, and paid classes open after a payment with Stripe.

It is made for bootcamps and small schools: one admin, a few coaches, and students who often learn on a phone.

Built with Laravel 13, Blade, Tailwind CSS 4, Alpine.js, Stripe Checkout and Pest.

![The student dashboard opens with the next lesson](docs/screenshots/dashboard.png)

## Screenshots

| Dashboard | Course | Find a class |
| --- | --- | --- |
| ![Dashboard on a phone](docs/screenshots/dashboard-phone.png) | ![Course with finished, open and locked lessons on a phone](docs/screenshots/course-phone.png) | ![List of classes on a phone](docs/screenshots/calendar-phone.png) |

**Coach: a class with its students and their progress**

![Class page of a coach](docs/screenshots/coach-class.png)

**Coach: the course editor**

![Course editor with lessons and the final project](docs/screenshots/coach-course.png)

**Admin: approvals, registrations, seats and payments at a glance**

![Overview page of the admin](docs/screenshots/admin-overview.png)

**A certificate for every completed course, ready to print**

![Certificate](docs/screenshots/certificate.png)

**Start page, with a small lesson to try**

![Start page](docs/screenshots/home.png)

## What each role can do

**Student**

- Continue with the next lesson straight from the dashboard
- Find a class in the calendar, join a free one or pay for a paid one
- Watch videos, look at images and read PDFs, in the order the coach chose
- Finish the lessons, and the final project if there is one, to complete a course
- Collect a book on the desk for every completed course, and print its certificate

**Coach**

- Create free or paid classes with a price and a number of seats
- Add courses and lessons, edit them and change their order
- See the students of a class, their progress and their project answers
- Add students to free classes, and plan master classes

**Admin**

- See registrations per week, how full the classes are and the latest payments
- Approve new registrations
- Search users and change a student into a coach, or back
- Plan master classes

## How a payment works

A class opens only when Stripe itself confirms the payment. The page the student sees after paying shows the status and changes nothing.

```mermaid
sequenceDiagram
    actor Student
    participant App
    participant Stripe

    Student->>App: Pay for a class
    App->>App: Lock the class and reserve a seat
    App->>Stripe: Create a checkout with the price from the database
    App-->>Student: Send to the Stripe page
    Student->>Stripe: Pay
    Stripe-->>Student: Back to the status page (waiting)
    Stripe->>App: Signed webhook: paid
    App->>App: Check signature, amount and currency
    App->>App: Open the class for the student
    Note over App: The same webhook twice changes nothing
    Stripe->>App: Signed webhook: expired or failed
    App->>App: Give the seat back
```

The code is in [`CheckoutService`](app/Services/CheckoutService.php) and [`EnrollmentService`](app/Services/EnrollmentService.php).

## Setup

You need PHP 8.4 with the SQLite extension, Composer, and Node.js 22.

```bash
git clone https://github.com/Adamelbouchiri/laravel-elearning-platform.git
cd laravel-elearning-platform

composer install
npm ci
npm run build

cp .env.example .env
php artisan key:generate
php artisan migrate        # answer "yes" to create the SQLite file
php artisan db:seed --class=DemoSeeder

php artisan serve
```

Open <http://localhost:8000>. Emails are not sent in this setup. They are written to `storage/logs/laravel.log`, and so is the link to set a password.

To upload large lesson files, set `upload_max_filesize` and `post_max_size` in `php.ini` higher than `LESSON_MAX_UPLOAD_KB` in `.env` (35 MB).

For a real installation, skip the demo. Set `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` and run `php artisan db:seed` to create the first admin.

### Demo accounts

All of them use the password `password`. The demo refuses to run in production.

| Email | Role | What you see |
| --- | --- | --- |
| `admin@demo.test` | Admin | Two people waiting for approval |
| `tomas@demo.test` | Coach | A free and a paid class with students |
| `imani@demo.test` | Coach | A second coach, who cannot open the classes of Tomas |
| `mateo@demo.test` | Student | In the middle of a course, and in a paid class |
| `lea@demo.test` | Student | One completed course |
| `freya@demo.test` | Student | No class yet |

If you made your own admin first, the demo keeps it and does not add `admin@demo.test`.

### Test the payments

1. Create a Stripe account and copy the **test** secret key into `STRIPE_SECRET` in `.env`.
2. Install the [Stripe CLI](https://docs.stripe.com/stripe-cli) and run:

   ```bash
   stripe login
   stripe listen --forward-to localhost:8000/stripe/webhook
   ```

3. Copy the `whsec_…` secret it prints into `STRIPE_WEBHOOK_SECRET`, and restart `php artisan serve`.
4. Log in as `freya@demo.test`, choose a paid class and pay with the card `4242 4242 4242 4242`, any future date and any CVC.

The status page changes from "Waiting for Stripe" to "You are in" when the webhook arrives. `stripe trigger` is not enough to test this: it sends payments for checkouts this app never created, and the app ignores them.

## Tests

```bash
vendor/bin/pest
vendor/bin/pint --test
```

The tests use an in-memory database and a fake Stripe, so they need no account and no network. Run `npm run build` once before them. [`JourneyTest`](tests/Feature/JourneyTest.php) follows one student from the registration to the completed course. GitHub Actions runs the style check, the build and the tests on every push.

## What I improved

This started as my final project. Later I went back, looked for what was wrong, and rebuilt it.

| First version | Now |
| --- | --- |
| A paid class could be opened without paying, by sending the form of the success page | Only a signed Stripe webhook opens a paid class |
| The price was fixed in the code | Each class has its own price and currency, always read on the server |
| Students could enrol someone else, and open any lesson by changing the ID in the URL | Policies check the class, the payment and the lesson before |
| Coaches could manage the classes of every coach | Coaches see and edit only their own |
| Two people could get the last seat | A transaction with a row lock, and a count that cannot go below zero |
| Lesson files were public | Private files behind an authorised route that supports video seeking |
| The next lesson was `id + 1` | Lessons have a position, and coaches can change the order |
| New users got a password by email | They get a signed link that expires and works once |
| Only the tests of the starter kit | Tests for each of these problems, and one for the whole journey |
| Validation and rules inside large controllers | Form Requests, policies, enums and two services |
| A different look on each page | One layout and a small design system, for phones and keyboards too |

## What is still missing

- **Refunds are manual.** If a payment arrives after the seat was given back or the account was deleted, the app writes a critical log entry and someone has to refund it in Stripe.
- **Classes cannot be edited, and classes, courses and lessons cannot be deleted.**
- **The final project is one question with one exact answer.** A coach can read the answers but not grade them.
- **Emails are sent during the request.** A queue would make approving faster.
- **The calendar library comes from a CDN,** so the calendars need that connection.
- **Tested with SQLite only.** Run the migrations and tests on MySQL or PostgreSQL before using one of them.
