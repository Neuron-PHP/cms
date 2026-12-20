## 0.8.125

## 0.8.124 2026-12-20

## 0.8.123 2026-12-17

## 0.8.122 2026-12-17

## 0.8.121 2026-12-16

## 0.8.120 2026-12-10

## 0.8.119 2026-12-09

## 0.8.118 2026-11-22

## 0.8.117 2026-11-08

## 0.8.116 2026-11-05

## 0.8.115 2026-11-01

## 0.8.114 2026-11-01

## 0.8.113 2026-11-01

## 0.8.112 2026-11-01

## 0.8.111 2026-10-31

## 0.8.110 2026-10-31

## 0.8.109 2026-10-28

## 0.8.108 2026-10-21

## 0.8.107 2026-10-21

## 0.8.106 2026-10-20

* Added `Neuron\Cms\Jobs\WorkerBootstrap` so `jobs:work` and `jobs:schedule`
  boot the CMS (container, database, events, views). Set
  `queue.bootstrap: Neuron\Cms\Jobs\WorkerBootstrap` in `neuron.yaml`; the
  example config ships with it.
* Email can be queued: set `email.queue` to a queue name (or call
  `Sender::onQueue()`) and `Sender::send()` dispatches a `SendEmailJob`
  instead of sending inside the request. Templates are rendered before
  queuing; delivery failures surface as failed jobs and fall back to inline
  sending if dispatch itself fails. All existing mail call sites are covered.
* `Database\ConnectionFactory` delegates to
  `Neuron\Data\Database\ConnectionFactory`; `DATABASE_URL` now overrides the
  configured database as the example config has long claimed.
* `neuron.yaml.example` documents `queue.schedule_lock`, `queue.restart_file`
  and the `redis` driver; `schedule.yaml` recommends `queue:` for slow jobs.

## 0.8.105 2026-10-19

## 0.8.104.1

## 0.8.103 2026-10-04

## 0.8.102 2026-09-16

## 0.8.101 2026-09-16

## 0.8.100 2026-09-16

## 0.8.97 2026-09-15

## 0.8.96 2026-09-15

## 0.8.95 2026-09-14

## 0.8.94 2026-09-11

## 0.8.93 2026-09-11

## 0.8.92 2026-09-10

## 0.8.91 2026-09-05

## 0.8.90 2026-09-05

## 0.8.89 2026-09-04

## 0.8.88 2026-09-04
* Added image folder organization.


## 0.8.87 2026-08-23
* Added scheduled payment report.

## 0.8.86 2026-08-23
* Added events for payments.

## 0.8.85 2026-08-04
## 0.8.84 2026-08-04
* Blog tags are now lazy loaded.

## 0.8.83 2026-07-23
* Added nth occurrence support for recurring events.

## 0.8.82 2026-07-22
* Added event duplication.
* Added one off cancellation for recurring events.

## 0.8.81 2026-07-14
* Added email test command.
* Updated the dashboard with the contacts link.

## 0.8.80 2026-07-10
* Added toggle for author and page count.

## 0.8.79 2026-07-07
* Dynamic cart button display.
* Added toggle for the page created/updated at display.

## 0.8.78 2026-06-28

* Added more cart links and navigation.

## 0.8.77 2026-06-23
## 0.8.76 2026-06-23

* Added payments ui components.

## 0.8.75 2026-06-22
## 0.8.74 2026-06-22

* Added multi select fields to forms.

## 0.8.73 2026-06-19
## 0.8.72 2026-06-19

* Added repeating events.

## 0.8.71 2026-06-18
## 0.8.70 2026-06-18

* Added external links to events.

## 0.8.69 2026-06-17

## 0.8.68 2026-06-12
## 0.8.67 2026-06-12
## 0.8.66 2026-06-12
## 0.8.65 2026-06-12
* Added image-only mode to featured event shortcodes.

## 0.8.64 2026-06-09
## 0.8.63 2026-06-09
* Added event registration and related forms.

## 0.8.62 2026-06-05
## 0.8.61 2026-06-05
* Added featured events.
* Added the featured event widget.
* Added configurable contact forms.

## 0.8.60 2026-06-04
## 0.8.59 2026-06-04
* Added schedule scaffolding.


## 0.8.58 2026-06-04
## 0.8.57 2026-06-04
* Added incremental view upgrades.

## 0.8.56 2026-06-04
* Added jobs list to the admin dashboard.

## 0.8.55 2026-06-03
## 0.8.54 2026-06-03
## 0.8.53 2026-06-03
## 0.8.52 2026-06-03
## 0.8.51 2026-06-03
* Fixed an issue with cloudinary uploads.

## 0.8.50 2026-06-03
* Added media-picker to the page editor.

## 0.8.49 2026-06-03
* Fixed the page view button in the page manager.

## 0.8.48 2026-06-02
## 0.8.47 2026-06-02
## 0.8.46 2026-06-02

## 0.8.45 2026-05-30

* Fixed warnings in admin index.
* Fixed tests.

## 0.8.44 2026-01-18

## 0.8.43 2026-01-15
* Centralized flash keys.

## 0.8.42 2026-01-15
* Adds cms:user:reset-passwordLe command to reset a user's password from the CLI.

## 0.8.41 2026-01-14
* Fix for site name in error pages.

## 0.8.40 2026-01-13

## 0.8.39 2026-01-12
## 0.8.38 2026-01-12
## 0.8.37 2026-01-12
* Added url rewriting through routing.yaml

## 0.8.36 2026-01-11
* Removed support for routes.yaml.

## 0.8.35 2026-01-07
* Enhancements for secrets.
* Bug fixes from automated regression test.

## 0.8.34 2026-01-05
* Bug fixes from automated regression test.

## 0.8.33 2026-01-02
## 0.8.32 2026-01-02
## 0.8.31 2026-01-02
## 0.8.30 2026-01-02
## 0.8.29 2026-01-02
## 0.8.28 2026-01-01
## 0.8.27 2026-01-01
## 0.8.26 2026-01-01
## 0.8.25 2025-12-31
## 0.8.24 2025-12-30
* Architectural improvements.

## 0.8.23 2025-12-27
## 0.8.22 2025-12-27
## 0.8.21 2025-12-27
## 0.8.20 2025-12-27
## 0.8.19 2025-12-27
## 0.8.18 2025-12-27
## 0.8.17 2025-12-27
## 0.8.16 2025-12-26
## 0.8.15 2025-12-26
## 0.8.14 2025-12-26
## 0.8.13 2025-12-26
* Auth exception handling improvements.

## 0.8.12 2025-12-26

* Added media management.
* Added page management.
* Lots of refactoring.
* Added more tests.

## 0.8.11 2025-12-25

* Fixed the installer.
* Updated all remaining queries to use the orm component.

## 0.8.10 2025-12-22

* Added current_user_identifier helper function.
* Database compatability improvements.
* Added calendar functionality to cms.

## 0.8.9 2025-12-19

* **Slug generation now uses system abstractions** - All content service classes refactored to use `IRandom` interface
* Refactored 6 service classes: Post/Creator, Post/Updater, Category/Creator, Category/Updater, Page/Creator, Tag/Creator
* Services support dependency injection with optional `IRandom` parameter for testability
* Maintains full backward compatibility - existing code works without changes
* **Security services now use system abstractions** - PasswordResetter and EmailVerifier refactored to use `IRandom` interface
* Secure token generation now uses abstraction instead of direct random_bytes() calls
* Services support dependency injection with optional `IRandom` parameter for testability

## 0.8.8 2025-11-16

* Refactored requests to use the new dto component powered format.
* Security improvements.

## 0.8.7 2025-11-14

* Refactored all controllers to support the new method signature.

## 0.8.6 2025-11-13

* Cleanup and minor fixes.

## 0.8.5 2025-11-12
## 0.8.4 2025-11-12
## 0.8.3 2025-11-12

* Large refactoring.
* Updated to use the new ORM component.
* Added user timezone support.
* Renamed config.yaml to neuron.yaml
* Added member registration and portal.
* Added bootswatch theme support.

## 0.8.2 2025-11-11

* Added `queue:install` command for installing the job queue system.
* Added email system with PHPMailer integration.
* Added EmailService class.
* Added email helper functions: `sendEmail()`, `sendEmailTemplate()`, and `email()`.
* Added `mail:generate` command for scaffolding email templates.
* Enhanced installer to create `resources/views/emails/` directory.
* Added test mode for development (logs emails instead of sending).
* Enhanced installer to create complete application directory structure.
* Removed deprecated storage/migrations directory (now using db/migrate).
* MigrationManager and all migration CLI commands now in `neuron-php/mvc` package.

## 0.8.1 2025-11-10

* Added the maintenance mode command.
* Added the authentication layer.
* Added database migrations.

* Cleaned up blog controller.
* Updated components.

## 0.2.3 2025-11-04
## 0.2.2 2025-08-21

* Now requires the cli component.

## 0.2.1 2025-08-14

* Fixed constructors.

## 0.2.0 2025-08-14

* Upgraded to mvc 0.7

## 0.1.4 2025-08-11
## 0.1.3 2025-08-11

* Renamed boot function.
* Updated mvc component.
* Updated blog controller tests.

## 0.1.2 2025-08-10
## 0.1.1 2025-08-10
## 0.1.0 2025-08-10
