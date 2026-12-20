# bubmap/activity-audit

An audit trail for curated Eloquent models, built on top of
`spatie/laravel-activitylog`.

Every change to a model that uses `HasAuditLog` writes one row naming who made
the change, which record it touched and which fields moved. The package serves
that trail as JSON and leaves the grid, the presenters and the Vue components
to the host application.

## Installation

Register the package in the host `composer.json` and install it:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/GavinLi312/bubmap-activity-audit.git" }
    ],
    "require": {
        "bubmap/activity-audit": "^0.2.0"
    }
}
```

```bash
composer update bubmap/activity-audit
php artisan vendor:publish --tag=activity-audit-config
php artisan vendor:publish --tag=activity-audit-migrations
php artisan migrate
```

The package also requires `spatie/laravel-activitylog` and
`spatie/laravel-query-builder` in the host application.

## Configuration

`config/audit.php` holds:

| Key | Purpose |
| --- | --- |
| `middleware` / `path` / `name_prefix` | Where the JSON endpoints are mounted and who may reach them. Defaults to `['web', 'auth']`, `admin/api`, `admin.api.`. |
| `subjects` | Curated models keyed by a stable alias. Empty by default. |
| `per_page.default` / `per_page.max` | Page size of the grid and of a record's timeline. |
| `permissions.view_any` / `permissions.view` | The permissions the endpoints are gated on. |

Each subject entry names its model, the translation key its label reads by and
the page the record is curated on (null when it has no page of its own):

```php
'subjects' => [
    'post' => [
        'model' => App\Models\Post::class,
        'label' => 'post.header.title',
        'edit_route' => 'admin.posts.edit',
    ],
],
```

The alias is what the facets and the URLs speak, so renaming a class keeps the
history written under its old name.

## Logging a model

Add the `HasAuditLog` trait to every curated model:

```php
use Bubmap\ActivityAudit\Concerns\HasAuditLog;

class Post extends Model
{
    use HasAuditLog;
}
```

The trait logs the model's fillable attributes, minus credentials
(`password`, `remember_token`), and only when one of them changed.

A child record that is curated inside another record's page uses
`AuditsParentRecord` and implements `auditParent()`, so its rows land on the
parent's timeline:

```php
use Bubmap\ActivityAudit\Concerns\AuditsParentRecord;

class PostImage extends Model
{
    use AuditParentRecord;

    public function auditParent(): ?Model
    {
        return $this->auditParentOf('post_type', 'post_id') ?? $this->post;
    }
}
```

## Extending the activity model

The host extends `Bubmap\ActivityAudit\Models\Activity` to add whatever
its own grid needs (presenters, columns) and points the activitylog config at
it:

```php
// config/activitylog.php
'activity_model' => App\Models\Activity::class,
```

```php
namespace App\Models;

use Bubmap\ActivityAudit\Models\Activity as AuditActivity;

class Activity extends AuditActivity
{
    // host presenters
}
```

The package resolves the model through `config('activitylog.activity_model')`
and falls back to its own `Activity` when none is configured; the policy is
bound to whichever model resolves.

## Endpoints

The package registers two routes under the configured prefix:

| Route | Name | Purpose |
| --- | --- | --- |
| `GET admin/api/audit-log` | `admin.api.audit-log.index` | The trail, filterable by event, subject alias and causer. |
| `GET admin/api/audit-log/subject/{subject}/{id}` | `admin.api.audit-log.subject` | One record's timeline, addressed by subject alias. |

Both endpoints authorize against the configured permissions:
`view-any-activity` for the grid and `view-activity` for a record's timeline.
The timeline also asks the record's own policy, so holding the trail
permission is not enough to read a record the account may not view.

## Publishing tags

| Tag | Contents |
| --- | --- |
| `activity-audit-config` | `config/audit.php` |
| `activity-audit-migrations` | The `activity_log` table migration |

## Testing

The suite runs on `orchestra/testbench` with the `orchestra/workbench`
fixture application, so no host application is needed:

```bash
composer test
```

- `testbench.yaml` boots the package's service providers together with the
  `activitylog` and query-builder providers, and loads the package migration and
  the fixture migrations against an in-memory SQLite database.
- `tests/TestCase.php` points `activitylog.activity_model` at the package
  `Activity` and registers two fixture subjects (`post`, `post_image`).
- `workbench/` is a small host application used by the tests: the `Post`,
  `PostImage` (curated under its parent through `AuditsParentRecord`),
  `Account` and extended `AuditEntry` models, their factories and migrations,
  a `PostPolicy`, an edit route and the translations the subject labels read.

Only run this suite from the package root: the relative `migrations` paths in
`testbench.yaml` are resolved from the working directory.
