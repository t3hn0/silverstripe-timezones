# [SilverStripe Time zones FormField module](https://github.com/spekulatius/silverstripe-timezones)

This fork maintains the module for Silverstripe 6. The Composer package name and
PHP namespaces remain unchanged.

Provides a reusable model and data of the time zones worldwide. In addition a
dropdown field for a time zones selection is included.

### Requirements

* PHP 8.3 or later within PHP 8.x
* Silverstripe Framework 6.x

### Installation

After the changes have been pushed to this fork's `2` branch, run the following
commands in your project directory:

```
composer config repositories.timezones vcs https://github.com/t3hn0/silverstripe-timezones.git
composer require spekulatius/silverstripe-timezones:2.x-dev
./vendor/bin/sake db:build
```

The data is automatically populated during the database build. The task only adds
time zones when its table is empty; subsequent runs refresh titles if the first
record's title no longer matches its configured format.

You can also run the population task explicitly:

```sh
./vendor/bin/sake tasks:PopulateTimeZonesTask
```

To disable automatic population, add the following to your application configuration:

```yaml
Spekulatius\TimeZones\Task\PopulateTimeZonesTask:
  run_during_dev_build: false
```

The migration also supports `--direction=down`, which deletes all module time zone
records. Database field values storing time zone identifiers are not updated by
this operation.

### Provided Data

The provided data comes from PHPs built-in function [`timezone_identifiers_list()`](http://php.net/DateTimeZone.listIdentifiers).
Before the data gets saved in the db it will be prepared so its ready to be
used.

### Dropdown Field

If you want to use the dropdown field you can simply add a timezone to your db
fields:

```
<?php
use Spekulatius\TimeZones\Model\FieldType\TimeZone;
use Spekulatius\TimeZones\Forms\TimeZoneField;

class MyPage extends Page
{
    private static $db = [
        'UserTimeZone' => TimeZone::class
    ];
}
```

The database field automatically scaffolds a `TimeZoneField` in the CMS. You can
also create the dropdown directly with `TimeZoneField::create('UserTimeZone')`.

### Format of time zone

You can change the default format of the time zone in the dropdown menu by
creating a file `app/_config/timezone.yml` and adding e.g.

```
SilverStripe\Core\Injector\Injector:
  Spekulatius\TimeZones\Model\TimeZoneData:
    properties:
      format: '%Name (%Region)'
```

You can use 'Name', 'Region' and 'Identifier' in the string and it will be
replaced proper.

### Tests

Install development dependencies with `composer install`. Configure a dedicated
MySQL or MariaDB test server through Silverstripe's `SS_DATABASE_*` environment
variables, then run:

```sh
composer test
composer lint
```

The database user must be allowed to create and drop databases. `SapphireTest`
creates temporary test databases. Use a separate test server for local runs.
The tests cover population, repeated runs, title rebuilding, deletion, automatic
population configuration, title formatting, dropdown options and field scaffolding.

When using dependencies from a separate test project, set `TIMEZONES_TEST_AUTOLOAD`
to that project's absolute `vendor/autoload.php` path and run PHPUnit from that
project, passing this module's `phpunit.xml.dist` via `-c`.

    * [Future ideas/development, issues](https://github.com/spekulat/silverstripe-timezones/issues),
    * [Contributing](https://github.com/spekulat/silverstripe-timezones/blob/master/CONTRIBUTING.md),
    * [License](https://github.com/spekulat/silverstripe-timezones/blob/master/license.md)

This project is supported by [bring your own ideas Ltd.](https://bringyourownideas.com). Bring Your Own Ideas Ltd. helps you to make your project ideas a reality.

[![bring your own ideas](https://bringyourownideas.com/images/byoi-light-bulb-transparent-background.png)](https://bringyourownideas.com)
