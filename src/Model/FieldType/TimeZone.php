<?php

namespace Spekulatius\TimeZones\Model\FieldType;

use SilverStripe\ORM\FieldType\DBVarchar;
use SilverStripe\Forms\FormField;
use Spekulatius\TimeZones\Forms\TimeZoneField;

/**
 * allows to define a timezone field directly in the $db
 */
class TimeZone extends DBVarchar
{
    /**
     * @param string $title
     * @param array $params
     * @return TimeZoneField
     */
    public function scaffoldFormField(?string $title = null, array $params = []): ?FormField
    {
        return new TimeZoneField($this->name, $title);
    }
}
