# File structure

The tree below is the repository as committed. `database/bhromon.sqlite`,
`config.php`, `public/uploads/tours/*` and `public/sitemap.xml` are generated and
ignored by git, so they do not appear here.

```
bhromon-bd-capstone/
├── .htaccess                     Apache only: refuse src/ database/ tests/, serve public/
├── .gitignore                    config.php, the SQLite file, uploads, the sitemap
├── .dockerignore                 what never goes into the image
├── Dockerfile                    PHP 8.3 + Apache, document root public/
├── docker-compose.yml            one service for the site, one for the command line
├── LICENSE                       MIT
├── README.md                     start here
├── PROGRESS.md                   the build log: phases, commands, bugs, decisions
├── DATABASE.md                   the schema, table by table
├── config.example.php            committed template for config.php
│
├── docker/                       container-only glue (never web-reachable)
│   ├── entrypoint.sh             writes config.php, seeds, optional admin, then Apache
│   └── make-config.php           config.example.php + BHROMON_* → config.php
│
├── bin/                          command-line only (each one 404s under a browser)
│   ├── init-db.php               create / --fresh the SQLite file from schema + seed
│   ├── create-admin.php          the first administrator, or --promote an account
│   └── build-sitemap.php         public/sitemap.xml for one --base URL
│
├── database/
│   ├── schema.sql                21 statements: 8 tables, 12 indexes
│   └── seed.sql                  14 statements: 8 divisions, 11 sample tours, 22 images
│
├── public/                       ← the document root; nothing else is web-reachable
│   ├── .htaccess                 Apache: headers, /tour/<slug> rewrite, 404 page
│   ├── index.php                 home page (also answers unknown paths with the 404 page)
│   ├── tours.php                 list, filters, sort, pagination
│   ├── tour.php                  detail page, gallery, quote, booking form
│   ├── booking.php               booking POST endpoint (the sign-in wall lives here)
│   ├── about.php  contact.php
│   ├── register.php  login.php  logout.php
│   ├── account.php  my-bookings.php  wishlist.php
│   ├── 404.php                   the custom 404
│   ├── robots.txt                crawler rules (mirrored in src/Seo.php)
│   ├── api/
│   │   ├── search.php            JSON tour list for the AJAX search
│   │   ├── booking-quote.php     JSON price for the guest count
│   │   └── wishlist.php          JSON heart toggle
│   ├── admin/
│   │   ├── index.php             dashboard
│   │   ├── tours.php             list, publish/unpublish, delete
│   │   ├── tour-edit.php         create/edit, image, gallery
│   │   ├── bookings.php          confirm / cancel
│   │   └── messages.php          read / unread / archive
│   ├── assets/
│   │   ├── css/app.css           design tokens, dark theme, components, print (548 lines)
│   │   ├── js/app.js             theme, reveal, search, quote, gallery, heart (518 lines)
│   │   ├── img/div/*.svg         eight division illustrations (placeholders, labelled)
│   │   ├── img/tours/*.svg       eleven tour illustrations (placeholders, labelled)
│   │   ├── img/favicon.svg       the favicon
│   │   └── vendor/               Bootstrap 5.3.3, jQuery 3.7.1, Bootstrap Icons 1.11.3
│   │                             with licences and a provenance README (1.7 MB)
│   └── uploads/                  uploaded tour images (contents ignored by git)
│       ├── .htaccess             refuses to execute anything in this directory
│       └── .gitkeep
│
├── src/                          the application — never web-reachable
│   ├── bootstrap.php             the only entry into src/: config, error policy,
│   │                             session, security headers, database, requires
│   ├── helpers.php               e() url() asset() image_url() money() nice_date()
│   │                             plural() flash() partial() render_page()
│   │                             render_admin_page() + the text↔JSON pairs
│   ├── Database.php              one PDO handle; splitStatements(); runSqlFile()
│   ├── Validator.php             rule strings, collect all errors, validated()
│   ├── Csrf.php                  token, field(), check(), checkRequest(), rotate()
│   ├── Auth.php                  attempt/register/logout/requireLogin/requireAdmin
│   ├── Security.php              response headers, CSP nonce, HSTS over HTTPS only
│   ├── Upload.php                inspect() + store() + remove()
│   ├── Seo.php                   robots rules and the sitemap
│   ├── Pricing.php               quote(), money(), guest parsing, duration buckets
│   ├── TourRepository.php        search, lookups, gallery, admin writes
│   ├── BookingRepository.php     create, lists, counts, cancelByOwner, setStatus
│   ├── BookingFlow.php           validate + re-price + store; stash/resume after sign-in
│   ├── WishlistRepository.php    toggle, ids, count, tours
│   ├── UserRepository.php        accounts and the login_attempts rows
│   ├── ContactRepository.php     contact messages
│   └── partials/                 views: escape and print, nothing else
│       ├── header.php            <html>, <head>, skip link, nav bar, flash messages
│       ├── nav.php               primary navigation (account links only when signed in)
│       ├── footer.php            footer, scripts
│       ├── tour-card.php         one card, used on five pages
│       ├── tour-grid.php         the grid + pagination + result count
│       ├── filters.php           the search/filter form
│       ├── pages/                home tours tour about contact booking login register
│       │                         account my-bookings wishlist 403 404
│       └── admin/
│           ├── sidebar.php
│           └── pages/            dashboard tours tour-edit bookings messages
│
├── tests/
│   ├── run.php                   the unit/behaviour suite (30 groups, 415 assertions)
│   ├── smoke.sh                  real HTTP against php -S (159 checks)
│   ├── a11y-check.php            structural checks on rendered HTML
│   ├── cleanup-smoke.php         deletes exactly what smoke.sh created
│   └── fixtures/
│       ├── sample.png            97-byte real PNG for the upload tests
│       └── sample.jpg            693-byte real JPEG
│
├── docs/
│   ├── installation.md  architecture.md  features.md
│   ├── file-structure.md  testing.md  security.md  decisions.md
│   ├── docker.md                 the container: compose, volumes, what is untested
│   └── mysql-migration.md        the same schema on MySQL: DDL, the five code changes
│
└── screenshots/
    └── README.md                 why there are none, and how to take them
```

## Conventions

* **One route, one file.** `public/my-bookings.php` is `/my-bookings.php`; there is
  no router table to keep in sync.
* **A partial never queries.** If a view needs data, the route passes it.
* **A repository never redirects.** If something is refused, it returns
  `['ok' => false, 'error' => '…']` and the route decides what the visitor sees.
* **Naming.** Classes are `UpperCamelCase` in one file each, methods
  `lowerCamelCase`, database columns `snake_case`, and the two agree where they meet.
* **Indentation** is tabs in PHP (the project was written to a WordPress-style
  standard), two spaces in CSS and JavaScript.
* **No file in `public/` contains a class**, and no class file contains HTML.
