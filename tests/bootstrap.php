<?php

use SilverStripe\Assets\File;

$loader = require getenv('TIMEZONES_TEST_AUTOLOAD') ?: 'vendor/autoload.php';
$loader->addPsr4(
    'Spekulatius\\TimeZones\\Tests\\',
    DIRECTORY_SEPARATOR . File::join_paths(__DIR__)
);

require DIRECTORY_SEPARATOR . File::join_paths(BASE_PATH, 'vendor/silverstripe/framework/tests/bootstrap.php');
