# DIURS account setup

1. For a new install, create or select the `diurs` MySQL database and import [`sql/schema.sql`](sql/schema.sql), followed by the feature SQL files below. For an existing install, apply the needed updates: [`sql/password_reset.sql`](sql/password_reset.sql) for password reset support, [`sql/student_auth.sql`](sql/student_auth.sql) for separate student accounts, [`sql/contact_messages.sql`](sql/contact_messages.sql) for the contact form inbox, [`sql/dynamic_forms.sql`](sql/dynamic_forms.sql) for the form builder, [`sql/notices.sql`](sql/notices.sql) for admin-created homepage notices, and [`sql/events.sql`](sql/events.sql) for event and success story publishing. Import `dynamic_forms.sql` before `notices.sql` because notices can reference published forms.
2. Copy `.env.example` to `.env`; set the database connection, public `APP_URL`, and SMTP details. Keep `.env` out of version control.
3. Install the PHP mail dependency with `composer install --no-dev --classmap-authoritative`.
4. Build the local Tailwind and Flowbite CSS after installing the JavaScript dependencies: `npm install`, then `npm run build:css`. If using Deno, run `deno install --node-modules-dir=auto` followed by `deno run -A --node-modules-dir=auto npm:tailwindcss@3.4.19 -i ./resources/css/admin.css -o ./public/assets/css/admin.css --minify`.
5. Create the first account with `php bin/create-super-admin.php` from the project directory. This command only works while there is no super admin, and it marks that initial account’s email verified.
6. Open `/login` for administrators or `/student/login` for students. Public administrator registrations always receive the `member` role; elevated roles are reserved for trusted setup.

The SMTP sender must be authorized by the configured mail service. Verification links expire after 24 hours and are single use. Use HTTPS in production so session cookies receive the `Secure` flag.
