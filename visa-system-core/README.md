# Visa & Education Management System: Laravel overlay (work in progress)

This is NOT a full application. It is the tested/verified core layer to copy over a fresh Laravel 11 project.

## Install
```bash
composer create-project laravel/laravel visa-system && cd visa-system
# copy this overlay's app/, database/, tests/ into the project (merge; do not delete Laravel's own files)
# .env: set DB_*, ADMIN_EMAIL, ADMIN_PASSWORD (first super admin is created from these)
php artisan migrate --seed
php artisan test
```
Register the listener if auto-discovery is off: `Event::listen(RequirementPublished::class, NotifyStaffOfRequirementChange::class);`
Create the notifications table is already included in the migrations (do not run `notifications:table` again).

## Status
| Part | State |
|---|---|
| Migrations (5 files, ~45 tables) | Written, PHP syntax-checked. NOT yet run against a database |
| Models, relations, row-level `visibleTo` scopes | Written, syntax-checked, not run |
| Policies (Client, Case, Document, Assessment, Requirement) | Written, syntax-checked, not run |
| `RuleEvaluator` | **Executed: 11/11 unit tests pass** (PHP 8.3 via WASM) |
| `DiffService` | **Executed: 4/4 unit tests pass** |
| `PublishService` (draft, review, four-eyes, publish, archive) | Written, syntax-checked, needs DB tests |
| `InputBuilder`, student/visit assessors, rule snapshots | Written, syntax-checked, needs DB tests |
| Seeders (roles, permissions, doc types, visa categories, admin from env) | Written, syntax-checked |
| Routes, controllers, Form Requests, Blade/Livewire views, auth pages | **Not started** |
| Document upload/download controller, dashboards, reports, portals | **Not started** |
| AI provider layer, source monitor job | **Not started** |
| Feature/isolation tests | **Not started** |
