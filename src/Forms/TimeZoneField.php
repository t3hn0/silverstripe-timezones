<?php

namespace Spekulatius\TimeZones\Forms;

use InvalidArgumentException;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\Form;
use Spekulatius\TimeZones\Model\TimeZoneData;
use SilverStripe\Model\List\SS_List;

/**
 * Provides a field for the time zones.
 *
 * You can either define a list or use the default values provided.
 */
class TimeZoneField extends DropdownField
{
    /**
     * making sure that the styling in the admin section remains as expected.
     *
     * @var array
     */
    protected $extraClasses = ['dropdown'];

    /**
     * @throws InvalidArgumentException
     *
     * @param string $name
     * @param string $title = null
     * @param SS_List $source = null
     * @param string $value = ''
     * @param Form $form = null
     * @param string $emptyString = null
     */
    public function __construct($name, $title = null, $source = null, $value = '', $form = null, $emptyString = null)
    {
        // if a source is given it should be a SS_List of TimeZone objects
        if (!is_null($source) && !is_a($source, SS_List::class)) {
            throw new InvalidArgumentException(
                '$source must be null to use the provided values, or an SS_List of TimeZoneData objects'
            );
        }

        // if no source has been defined we assume the default time zones will be used
        if (!$source) {
            $source = TimeZoneData::get();
        }

        // default to setting defined in php configuration
        $defaultTZ = TimeZoneData::get()->filter([
            'Identifier' => date_default_timezone_get()
        ])->first();

        parent::__construct(
            $name,
            $title,
            $source->sort('Title')->map('Identifier', 'Title'),
            $value
        );

        if ($form !== null) {
            $this->setForm($form);
        }

        if ($emptyString !== null) {
            $this->setEmptyString($emptyString);
        } elseif ($defaultTZ) {
            $this->setEmptyString($defaultTZ->Title);
        }
    }
}
