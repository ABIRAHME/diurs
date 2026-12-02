# DIU Research Society --- Developer Guide

## 1. Project Overview

This project is a modern rebuild of the **Daffodil International
University Research Society (DIURS)** website.

The new website should preserve the important public information and
identity of the existing DIURS site while replacing the Google Sites
experience with a modern, fast, responsive, maintainable web
application.

### Core requirements

-   Preserve the existing DIURS homepage content.
-   Add a modern UI with smooth, purposeful animations.
-   Use a DIU-inspired blue/green visual system.
-   Keep the navbar and footer consistent across every public page.
-   Make every component responsive on mobile, tablet, laptop, and
    desktop.
-   Add a dynamic Partners section.
-   Allow administrators to upload partner logos from the dashboard.
-   Automatically display newly uploaded partner logos without editing
    frontend code.
-   Build a full admin dashboard architecture that can later manage
    events, gallery, team members, notices, pages, media, and settings.
-   Use **native PHP**, not Laravel.
-   Use MySQL with PDO.
-   Use Tailwind CSS and Flowbite where useful.
-   Keep frontend JavaScript lightweight.

------------------------------------------------------------------------

# 2. Technology Stack

## Backend

Use:

-   PHP 8.2+ or current stable PHP version available on hosting
-   MySQL / MariaDB
-   PDO
-   Native PHP routing or a small custom router
-   PHP sessions for authentication
-   PHP password hashing using `password_hash()`
-   PHP CSRF tokens
-   PHP server-side validation

### Important

**Do not use Laravel.**

Do not introduce Laravel-style architecture unnecessarily.

The project should remain understandable to a developer who knows:

``` text
PHP
MySQL
HTML
CSS
JavaScript
```

------------------------------------------------------------------------

## Frontend

Recommended:

-   HTML5
-   Tailwind CSS
-   Flowbite
-   JavaScript
-   Alpine.js where lightweight reactive behavior is helpful
-   GSAP only for animations that genuinely need it
-   Swiper.js only for actual sliders/carousels
-   Lucide Icons or another consistent SVG icon library

Do not load large libraries simply because they are popular.

------------------------------------------------------------------------

# 3. Architecture Philosophy

The project should be **modular native PHP**, not a collection of giant
PHP files.

Use:

``` text
Routes
  ↓
Controllers
  ↓
Services / Repositories
  ↓
PDO
  ↓
MySQL
```

For a smaller installation, controllers may directly call
repositories/models, but keep database queries out of HTML templates.

------------------------------------------------------------------------

# 4. Recommended Folder Structure

``` text
diurs/
│
├── app/
│   ├── Controllers/
│   │   ├── Public/
│   │   │   ├── HomeController.php
│   │   │   ├── AboutController.php
│   │   │   ├── EventController.php
│   │   │   ├── GalleryController.php
│   │   │   ├── TeamController.php
│   │   │   └── ContactController.php
│   │   │
│   │   └── Admin/
│   │       ├── DashboardController.php
│   │       ├── PartnerController.php
│   │       ├── EventController.php
│   │       ├── GalleryController.php
│   │       ├── TeamController.php
│   │       ├── NoticeController.php
│   │       ├── PageController.php
│   │       └── SettingsController.php
│   │
│   ├── Models/
│   │   ├── Partner.php
│   │   ├── Event.php
│   │   ├── Gallery.php
│   │   ├── TeamMember.php
│   │   ├── Notice.php
│   │   └── Setting.php
│   │
│   ├── Services/
│   │   ├── UploadService.php
│   │   ├── ImageService.php
│   │   └── AuthService.php
│   │
│   ├── Helpers/
│   │   ├── auth.php
│   │   ├── csrf.php
│   │   ├── url.php
│   │   └── formatting.php
│   │
│   └── Middleware/
│       ├── AuthMiddleware.php
│       └── AdminMiddleware.php
│
├── config/
│   ├── app.php
│   ├── database.php
│   └── constants.php
│
├── database/
│   ├── migrations/
│   └── seeders/
│
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/
│   │   └── icons/
│   └── uploads/
│
├── routes/
│   ├── web.php
│   └── admin.php
│
├── views/
│   ├── layouts/
│   │   ├── public.php
│   │   └── admin.php
│   │
│   ├── components/
│   │   ├── navbar.php
│   │   ├── footer.php
│   │   ├── hero.php
│   │   ├── section-heading.php
│   │   ├── partner-marquee.php
│   │   ├── event-card.php
│   │   ├── gallery-card.php
│   │   ├── team-card.php
│   │   └── button.php
│   │
│   ├── public/
│   │   ├── home.php
│   │   ├── about.php
│   │   ├── events.php
│   │   ├── event-details.php
│   │   ├── gallery.php
│   │   ├── team.php
│   │   ├── contact.php
│   │   └── join.php
│   │
│   └── admin/
│       ├── dashboard.php
│       ├── partners/
│       ├── events/
│       ├── gallery/
│       ├── team/
│       ├── notices/
│       ├── pages/
│       └── settings/
│
├── storage/
│   ├── logs/
│   └── cache/
│
├── .env
├── .env.example
├── composer.json
└── README.md
```

------------------------------------------------------------------------

# 5. Routing

Use a lightweight custom router.

Example:

``` text
GET  /                    → HomeController@index
GET  /about               → AboutController@index
GET  /events              → EventController@index
GET  /events/{slug}       → EventController@show
GET  /gallery             → GalleryController@index
GET  /team                → TeamController@index
GET  /contact             → ContactController@index

GET  /admin               → DashboardController@index
GET  /admin/partners      → PartnerController@index
GET  /admin/partners/add  → PartnerController@create
POST /admin/partners      → PartnerController@store
GET  /admin/partners/edit/{id}
POST /admin/partners/update/{id}
POST /admin/partners/delete/{id}
```

Use Apache `.htaccess` or Nginx rewrite rules so requests are routed
through:

``` text
/public/index.php
```

------------------------------------------------------------------------

# 6. Database Connection

Use one centralized PDO connection.

Example concept:

``` php
$pdo = new PDO(
    $dsn,
    $username,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
```

Never create a new database connection inside every page.

Use prepared statements for every query containing user-controlled
values.

------------------------------------------------------------------------

# 7. Environment Configuration

Use `.env` or a simple environment configuration approach.

Example:

``` text
APP_ENV=production
APP_URL=https://example.com

DB_HOST=localhost
DB_NAME=diurs
DB_USER=database_user
DB_PASS=database_password

UPLOAD_MAX_MB=5
```

Never commit real credentials.

Commit:

``` text
.env.example
```

Do not commit:

``` text
.env
```

------------------------------------------------------------------------

# 8. Public Website Pages

## Home

The homepage should contain:

1.  Navbar
2.  Hero
3.  DIURS introduction
4.  Most Prioritized Objectives
5.  Upcoming Event
6.  Research/Impact section
7.  Partners
8.  Gallery
9.  Join DIURS CTA
10. Contact
11. Footer

Existing DIURS content should be retained.

------------------------------------------------------------------------

## About

Include:

-   Who We Are
-   Establishment
-   Mission
-   Vision
-   Research culture
-   Student-teacher collaboration
-   Workshops
-   Seminars
-   Research activities

------------------------------------------------------------------------

## Events

Features:

-   upcoming events
-   past events
-   event details
-   registration links
-   date/time
-   venue
-   organizer
-   event images

------------------------------------------------------------------------

## Gallery

Features:

-   albums
-   images
-   lightbox
-   lazy loading
-   responsive grid

------------------------------------------------------------------------

## Team

Features:

-   advising panel
-   executive committee
-   members
-   designation
-   profile image
-   social links

------------------------------------------------------------------------

## Contact

Include:

-   email
-   address
-   social media
-   contact form
-   map if appropriate

------------------------------------------------------------------------

## Join

Create a dedicated CTA/form page for people interested in joining DIURS.

------------------------------------------------------------------------

# 9. Global Navbar

The navbar must exist as one reusable component.

Example:

``` php
<?php include VIEW_PATH . '/components/navbar.php'; ?>
```

Do not copy/paste the navbar into every page.

The navbar should support:

-   desktop navigation
-   mobile navigation
-   active route
-   sticky behavior
-   Join DIURS CTA

------------------------------------------------------------------------

# 10. Global Footer

The footer must also be a reusable component.

It should contain:

-   DIURS description
-   quick links
-   research links
-   contact
-   social links
-   copyright
-   privacy/terms if needed

The footer should use database settings for information that
administrators may change.

------------------------------------------------------------------------

# 11. Dynamic Partners System

This is a core requirement.

The homepage must **never hard-code partner logos**.

The flow should be:

``` text
Admin Dashboard
      ↓
Upload Partner Logo
      ↓
Validate Image
      ↓
Store Image
      ↓
Insert Database Record
      ↓
Homepage Queries Active Partners
      ↓
Partner Component Renders Logos
```

If another partner logo is uploaded later, it automatically appears on
the website.

------------------------------------------------------------------------

# 12. Partners Database

Use:

``` text
partners
--------------------------------
id
name
slug
logo_path
website_url
description
is_active
sort_order
created_at
updated_at
```

Optional:

``` text
logo_alt
category
```

------------------------------------------------------------------------

# 13. Partner Upload

Accept:

``` text
PNG
JPG
JPEG
WEBP
SVG only with safe SVG sanitization
```

Maximum:

``` text
2–5 MB
```

Validate:

-   extension
-   MIME type
-   file size
-   image dimensions
-   upload error

Never trust:

``` php
$_FILES['file']['name']
```

Use a generated filename.

Example:

``` text
partner_672d8a9f.webp
```

------------------------------------------------------------------------

# 14. Partner Marquee

The public homepage should load active partners:

``` sql
SELECT *
FROM partners
WHERE is_active = 1
ORDER BY sort_order ASC, id DESC
```

The frontend then renders the logo sequence.

For seamless movement, duplicate the sequence:

``` text
Track A:
Logo 1 | Logo 2 | Logo 3 | Logo 4

Track B:
Logo 1 | Logo 2 | Logo 3 | Logo 4
```

Move the track using CSS animation or a lightweight JavaScript solution.

### Hover behavior

When the user hovers over the partner area:

``` text
animation-play-state: paused;
```

The logos remain in one horizontal line.

If a logo has a website:

``` html
<a href="..." target="_blank" rel="noopener">
```

------------------------------------------------------------------------

# 15. Partner Admin CRUD

Admin must be able to:

-   add
-   edit
-   replace logo
-   activate/deactivate
-   reorder
-   delete
-   add website URL

Suggested routes:

``` text
GET  /admin/partners
GET  /admin/partners/create
POST /admin/partners/store
GET  /admin/partners/edit/{id}
POST /admin/partners/update/{id}
POST /admin/partners/delete/{id}
POST /admin/partners/toggle/{id}
POST /admin/partners/reorder
```

------------------------------------------------------------------------

# 16. Admin Dashboard

Create a separate admin layout:

``` text
/views/layouts/admin.php
```

Structure:

``` text
Sidebar
    Dashboard
    Partners
    Events
    Gallery
    Team
    Notices
    Pages
    Media
    Contacts
    Settings

Topbar
    Admin name
    Notifications
    Logout

Main Content
```

------------------------------------------------------------------------

# 17. Dashboard Modules

## Dashboard

Show:

``` text
Active Partners
Upcoming Events
Gallery Images
Team Members
Unread Messages
Published Notices
```

## Partners

CRUD management.

## Events

CRUD management.

## Gallery

Album and image management.

## Team

Team member management.

## Notices

Create/update/publish notices.

## Pages

Manage editable page content where appropriate.

## Media

Central media library.

## Settings

Manage:

-   logo
-   email
-   phone
-   address
-   social links
-   footer text
-   SEO defaults

------------------------------------------------------------------------

# 18. Authentication

Use native PHP sessions.

Login flow:

``` text
GET /admin/login
      ↓
POST /admin/login
      ↓
Validate credentials
      ↓
password_verify()
      ↓
Create secure session
      ↓
Redirect /admin
```

Use:

``` php
password_hash($password, PASSWORD_DEFAULT);
```

and:

``` php
password_verify($password, $hash);
```

After login:

``` php
session_regenerate_id(true);
```

------------------------------------------------------------------------

# 19. Authorization

Use roles.

Example:

``` text
super_admin
content_admin
event_manager
gallery_manager
```

Create helper functions such as:

``` php
requireAdmin();

can('partners.create');

can('events.update');
```

Never rely only on hiding dashboard buttons.

Every protected action must be authorized on the server.

------------------------------------------------------------------------

# 20. CSRF Protection

Every state-changing form must contain a CSRF token.

Example:

``` php
<input
    type="hidden"
    name="csrf_token"
    value="<?= csrf_token(); ?>"
>
```

Validate the token before:

-   creating
-   editing
-   deleting
-   toggling
-   uploading
-   changing settings

------------------------------------------------------------------------

# 21. XSS Protection

Escape normal output:

``` php
<?= e($title); ?>
```

Create a helper:

``` php
function e($value)
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES,
        'UTF-8'
    );
}
```

Only allow HTML where it is intentionally sanitized.

------------------------------------------------------------------------

# 22. File Upload Security

Uploaded files should be:

1.  validated
2.  renamed
3.  stored in controlled directories
4.  served with safe content types

Do not allow arbitrary PHP files to be uploaded.

Do not store user uploads in a directory where PHP execution is
possible.

For Apache, disable PHP execution in upload directories.

------------------------------------------------------------------------

# 23. Image Processing

After upload:

``` text
Upload
↓
Validate
↓
Read image
↓
Resize if necessary
↓
Convert to WebP/AVIF where appropriate
↓
Save
↓
Store path in database
```

Use an image library such as:

-   GD
-   Imagick

if available on the server.

------------------------------------------------------------------------

# 24. Database Schema

Core tables:

``` text
admins
partners
events
event_registrations
gallery_albums
gallery_images
team_members
notices
pages
contacts
settings
media
activity_logs
```

### Events

``` text
id
title
slug
short_description
description
cover_image
event_date
start_time
end_time
venue
registration_url
status
is_featured
created_at
updated_at
```

### Team

``` text
id
name
designation
department
student_id
photo
bio
social_links
category
sort_order
is_active
created_at
updated_at
```

### Gallery

``` text
id
album_id
title
image_path
caption
sort_order
is_active
created_at
updated_at
```

### Notices

``` text
id
title
slug
content
published_at
is_published
is_featured
created_at
updated_at
```

### Settings

``` text
id
setting_key
setting_value
updated_at
```

------------------------------------------------------------------------

# 25. Reusable PHP Components

Use components for:

``` text
navbar
footer
hero
section heading
event card
gallery card
team card
partner logo
button
alert
modal
pagination
```

Components should receive data.

Bad:

``` php
event-card.php
```

contains one hard-coded event.

Good:

``` php
render('components/event-card', [
    'event' => $event
]);
```

------------------------------------------------------------------------

# 26. Simple View Rendering

Create a helper such as:

``` php
function view($name, $data = [])
{
    extract($data);

    require VIEW_PATH . '/' . $name . '.php';
}
```

Then:

``` php
view('public/home', [
    'partners' => $partners,
    'upcomingEvent' => $upcomingEvent
]);
```

------------------------------------------------------------------------

# 27. API / AJAX Strategy

Do not create an API for everything.

Use normal PHP requests when:

-   loading pages
-   submitting standard forms
-   CRUD operations that do not need live updates

Use AJAX/fetch only where it improves UX.

Good uses:

-   partner reorder
-   delete confirmation
-   live search
-   dashboard filters
-   image upload preview
-   notification count

------------------------------------------------------------------------

# 28. JavaScript Architecture

Avoid one giant:

``` text
app.js
```

Instead:

``` text
public/assets/js/
    app.js
    navbar.js
    marquee.js
    gallery.js
    dashboard.js
    forms.js
```

Keep scripts page-specific when possible.

------------------------------------------------------------------------

# 29. Tailwind CSS

Use Tailwind for:

-   spacing
-   layout
-   responsive behavior
-   typography
-   color
-   hover/focus states
-   component styling

Create reusable design tokens instead of repeating arbitrary values
everywhere.

Do not generate hundreds of unique utility combinations for the same
component.

------------------------------------------------------------------------

# 30. Flowbite

Flowbite may be used for:

-   dropdowns
-   modals
-   drawers
-   alerts
-   pagination
-   dashboard navigation
-   form elements

Do not force Flowbite into every component.

Custom components should be used when the DIURS design requires a unique
experience.

------------------------------------------------------------------------

# 31. Animation

Use animation intentionally.

Recommended:

``` text
Hero reveal
Section fade-up
Card hover
Button microinteraction
Navbar scroll transition
Partner marquee
Gallery hover
Mobile menu
```

Recommended timing:

``` text
150–200ms  fast
250–350ms  normal
500–800ms  slow
```

Use CSS for simple animation.

Use GSAP only for complex sequences.

------------------------------------------------------------------------

# 32. Performance

Target:

``` text
Lighthouse Performance: 90+
Accessibility: 90+
Best Practices: 90+
SEO: 90+
```

Use:

-   lazy loading
-   WebP/AVIF
-   responsive images
-   compressed CSS
-   minified production JS
-   browser caching
-   server-side caching where useful
-   optimized SQL queries

Avoid loading animation libraries globally if only one page uses them.

------------------------------------------------------------------------

# 33. SEO

Every page needs:

``` text
title
description
canonical
Open Graph
social preview
```

Generate:

``` text
/sitemap.xml
/robots.txt
```

Structured data can include:

``` text
Organization
Event
WebSite
BreadcrumbList
```

------------------------------------------------------------------------

# 34. Accessibility

Support:

-   keyboard navigation
-   focus states
-   semantic HTML
-   descriptive alt text
-   sufficient contrast
-   accessible forms
-   reduced motion
-   screen readers

Use:

``` css
@media (prefers-reduced-motion: reduce)
```

to disable unnecessary motion.

------------------------------------------------------------------------

# 35. Responsive Requirements

Test:

``` text
320px
375px
390px
430px
768px
1024px
1280px
1440px
1920px
```

Every component must be designed mobile-first.

Do not simply shrink desktop components.

------------------------------------------------------------------------

# 36. Deployment

The application should work on normal PHP hosting.

Typical deployment:

``` text
Upload project
↓
Create MySQL database
↓
Configure environment
↓
Import schema
↓
Configure document root to /public
↓
Set writable storage directories
↓
Enable HTTPS
↓
Test admin
↓
Test uploads
↓
Test public pages
```

For Apache shared hosting, the `/public` directory should ideally be the
document root.

If the hosting environment does not allow changing the document root,
use a carefully configured public entry point and protect application
directories with `.htaccess`.

------------------------------------------------------------------------

# 37. Cron Jobs

Cron is optional.

Possible future jobs:

``` text
cleanup old temporary files
generate sitemap
send scheduled notifications
remove expired event data
create backups
```

Do not introduce cron jobs until there is a real requirement.

------------------------------------------------------------------------

# 38. Backup Strategy

Back up:

``` text
MySQL database
uploaded media
configuration
```

At minimum:

-   daily database backup
-   regular media backup
-   off-server backup for production

Do not rely on the hosting provider's backup alone.

------------------------------------------------------------------------

# 39. Logging

Create:

``` text
storage/logs/
```

Log:

-   authentication failures
-   admin actions
-   upload errors
-   database errors
-   unexpected exceptions

Never log:

-   passwords
-   session secrets
-   API secrets
-   full authentication tokens

------------------------------------------------------------------------

# 40. Error Handling

Production should not expose PHP errors to visitors.

Development:

``` text
display_errors = On
```

Production:

``` text
display_errors = Off
log_errors = On
```

Create friendly:

``` text
404
403
419
500
```

pages.

------------------------------------------------------------------------

# 41. Git

Recommended:

``` text
main
develop
feature/*
fix/*
```

Commit examples:

``` text
feat: add partner management
feat: add event details
feat: add admin authentication
fix: mobile navbar overflow
perf: optimize gallery images
refactor: extract partner component
```

Never commit:

``` text
.env
passwords
API keys
private credentials
database dumps
```

------------------------------------------------------------------------

# 42. Development Phases

## Phase 1 --- Foundation

-   native PHP structure
-   routing
-   PDO connection
-   environment configuration
-   Tailwind
-   Flowbite
-   reusable view system
-   global navbar
-   global footer

## Phase 2 --- Public Website

-   homepage
-   about
-   events
-   event details
-   gallery
-   team
-   contact
-   join

## Phase 3 --- Database

-   migrations/schema
-   seed data
-   partner database
-   events database
-   gallery database
-   team database
-   settings

## Phase 4 --- Admin

-   authentication
-   dashboard
-   partners CRUD
-   events CRUD
-   gallery CRUD
-   team CRUD
-   notices
-   settings
-   media

## Phase 5 --- Animation

-   hero animation
-   scroll reveal
-   partner marquee
-   gallery interactions
-   mobile menu
-   microinteractions

## Phase 6 --- Production

-   security audit
-   performance
-   SEO
-   accessibility
-   browser testing
-   deployment
-   backups

------------------------------------------------------------------------

# 43. Important Rule

The website should NOT be built as:

``` text
home.php
about.php
events.php
...
```

with duplicated HTML and SQL everywhere.

Instead:

``` text
Route
 ↓
Controller
 ↓
Model/Repository
 ↓
View
 ↓
Reusable Components
```

This keeps the native PHP project maintainable without requiring
Laravel.

------------------------------------------------------------------------

# 44. Definition of Done

The project is complete when:

-   native PHP is used
-   Laravel is not required
-   MySQL/PDO works
-   public pages are responsive
-   navbar/footer are reusable
-   DIURS homepage content is preserved
-   partner logos are database-driven
-   new uploaded partners automatically appear
-   partner marquee loops smoothly
-   hover pauses the marquee
-   reduced-motion users get a static alternative
-   dashboard authentication works
-   partner CRUD works
-   image uploads are secure
-   events/gallery/team are manageable
-   SEO is implemented
-   accessibility is tested
-   performance is optimized
-   production deployment is documented
