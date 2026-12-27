# Refactor, secure and redesign this e-learning platform

You are working on a Laravel 11 + Blade + Tailwind + Alpine app: a learning platform with three roles (admin, coach, student). It was my graduation project. I want to turn it into a clean, secure, well-tested portfolio project that I can explain in an interview.

## How to work

- Work in the phases below, in order. **Stop at the end of each phase**, summarise what changed and why, and wait for my "next".
- Start with Phase 0 and change nothing until I approve your plan.
- Work on a branch called `refactor`. Make small commits with clear messages. Never push or merge; I do that.
- Run the tests before every commit. Never delete or weaken a test to make it pass.
- Keep Blade, Tailwind and Alpine. Don't add React, Livewire or an admin package. Ask before adding any dependency.
- Don't invent features that aren't listed here. If you find another bug, tell me instead of silently widening the work.
- For each security fix: first write a test that shows the problem, then fix it. Explain the attack to me in two or three simple sentences.
- Never put real keys or passwords in the code. Never run destructive commands on a database that isn't the local or test one.

## Phase 0: Understand and plan

1. Read the routes, controllers, models, middleware, migrations and views.
2. Run the app and the current tests. Tell me what passes and what fails.
3. Give me a short map of the features per role, a list of every problem you find, and your plan for each phase.

## Phase 1: Upgrade Laravel

1. Check that my PHP is 8.3 or newer. If it isn't, stop and tell me.
2. Upgrade **one version at a time: 11 to 12, then 12 to 13**. Follow the official upgrade guide for each step and run the tests after each one.
3. If Laravel Boost is installed, use its docs search and its `/upgrade-laravel-v13` guide for the second step.
4. Update Breeze, Pest, Stripe and the frontend packages to compatible versions. Move Tailwind 3 to 4 in its own commit.
5. Finish with `composer audit` and `npm audit`, and explain anything left.

## Phase 2: Security and correct behaviour

These problems are confirmed in the code:

1. **Paid classes can be joined for free.** `userController@joinClass` sets `isPaid = true` for premium classes without checking Stripe, and the success page leads there.
   - Enrol a student in a paid class only from a Stripe webhook with a verified signature.
   - The success page only shows the status. It must never give access.
   - Handling the same webhook twice must not enrol or charge twice.
   - The price is fixed at 4500 in the code. Store price and currency on the class, in the smallest unit, and always read them on the server.
   - Reserve the seat when checkout starts and release it if the session expires or is cancelled.
2. **A student can enrol someone else.** `joinClass` trusts `user_id` from the form. Use the signed-in user.
3. **Any student can open any lesson or course by changing the ID in the URL.** Use policies: the student must be enrolled, have paid if the class is paid, and have finished the previous lesson.
4. **Coaches can manage every class.** A coach may only see and edit their own classes, courses, lessons and projects. Set `coach_id` on the server, never from the form.
5. **Seats can be oversold.** Use a transaction with a row lock.
6. **Lesson files are public** in `public/lessons-files`. Store them on a private disk, serve them through an authorised route that supports video seeking, take the extension from the real file type, and set a size limit. Remove the sample files from the repo.
7. **The next lesson is found with `lesson_id + 1`**, which breaks as soon as lessons aren't created in order. Add a `position` column per course.
8. **Approval emails a password in plain text.** Send a signed, expiring "set your password" link instead.
9. `role` and `isApproved` can be mass-assigned. Remove them from `$fillable`.
10. The seeder contains a fixed admin password. Read it from `.env`.
11. Any signed-in user can create a master class. Limit it to coaches and admins, and validate the dates.
12. Check that unapproved users can't reach any protected page.
13. Courses with no lessons crash the course page (`$lessons[0]`). Handle empty states.

## Phase 3: Clean code

- Move the repeated enrolment code into one service or action class, used by coaches, free enrolment and the Stripe webhook.
- Form Requests for validation, policies for permissions, enums for roles and payment status.
- Consistent names: `UserController` instead of `userController`, and singular PascalCase models. Rename tables only with new migrations.
- Replace the string dates on master classes with real datetime columns.
- Fix N+1 queries, add missing indexes and unique constraints (for example one enrolment per student and class), and paginate long lists.
- Delete empty methods, commented code and unused files. Format with Pint.
- Add factories and a demo seeder with one admin, two coaches, several students, and free and paid classes. Use invented names only.

## Phase 4: Redesign

Use the `frontend-design` skill for this whole phase.

**Before coding**, show me two different visual directions. For each one: the idea in one sentence, colours, two fonts, and how the student dashboard would look. I choose one.

- **People:** students following a bootcamp, coaches preparing lessons, one admin. Students often use a phone.
- **Feeling:** calm, focused and encouraging, like a good study space. The content is the hero, not the decoration.
- **Avoid:** purple gradients, glass effects, big blobs, a card around everything, emoji as icons, fake statistics and fake testimonials.
- Build a small design system first: colours, type, spacing, and Blade components for buttons, inputs, badges, tables, empty states, alerts, modals and progress. Then use it on every page.
- One shared layout for all pages. Several views have their own full HTML page today.

Pages, in this order:
1. **Student:** dashboard with "continue where you stopped", my classes, course page with clear progress and locked lessons, lesson page (video, image, PDF), calendar, payment result, profile
2. **Coach:** my classes, class page with students and seats, course and lesson editor with reordering, project answers
3. **Admin:** pending approvals first, then all users with search and role changes
4. **Public:** landing page, login, register, waiting for approval, emails

Every page needs loading, empty and error states, works at 360px wide, can be used with the keyboard with visible focus, has labels on every field, and has readable contrast (WCAG AA). Respect reduced motion.

Take screenshots at mobile and desktop sizes, review them critically yourself, and fix what looks weak before showing me.

## Phase 5: Tests, README and finish

- Pest tests for every item in Phase 2, plus one full journey: register, get approved, pay, finish the lessons, pass the project. Fake Stripe in tests.
- A GitHub Actions workflow that runs Pint, the tests and the frontend build on every push.
- A new README: what it does, who it's for, screenshots, features per role, a simple diagram of the payment flow, setup steps, demo accounts, how to test Stripe webhooks locally, and a short "What I improved" section comparing the first version with this one.
- A final list of what's still missing or could be better.

Start with Phase 0 now.
