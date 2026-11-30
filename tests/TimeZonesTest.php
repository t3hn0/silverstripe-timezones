<?php

namespace Spekulatius\TimeZones\Tests;

use DateTimeZone;
use InvalidArgumentException;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\Form;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\PolyExecution\PolyOutput;
use Spekulatius\TimeZones\Forms\TimeZoneField;
use Spekulatius\TimeZones\Model\FieldType\TimeZone;
use Spekulatius\TimeZones\Model\TimeZoneData;
use Spekulatius\TimeZones\Task\PopulateTimeZonesTask;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Output\BufferedOutput;

class TimeZonesTest extends SapphireTest
{
    protected $usesDatabase = true;

    private string $originalTimezone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalTimezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Ljubljana');
        foreach (TimeZoneData::get() as $timezone) {
            $timezone->delete();
        }
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->originalTimezone);
        parent::tearDown();
    }

    public function testPopulationCreatesPhpTimezonesWithReadableTitles(): void
    {
        $this->runMigration();

        $this->assertSame(DateTimeZone::listIdentifiers(), TimeZoneData::get()->sort('ID')->column('Identifier'));
        $timezone = TimeZoneData::get()->find('Identifier', 'America/New_York');
        $this->assertSame('America', $timezone->Region);
        $this->assertSame('New York', $timezone->Name);
        $this->assertSame('New York', $timezone->Title);
    }

    public function testRepeatedPopulationPreservesRecords(): void
    {
        $this->runMigration();
        $records = TimeZoneData::get()->sort('ID')->map('Identifier', 'ID')->toArray();

        $this->runMigration();

        $this->assertSame($records, TimeZoneData::get()->sort('ID')->map('Identifier', 'ID')->toArray());
    }

    public function testPopulationRebuildsOutdatedTitles(): void
    {
        $timezone = $this->createTimezone('Europe/Ljubljana', 'Outdated title');

        $this->runMigration();

        $this->assertSame(1, TimeZoneData::get()->count());
        $this->assertSame('Ljubljana', TimeZoneData::get()->byID($timezone->ID)->Title);
    }

    public function testDownRemovesTimezones(): void
    {
        $this->createTimezone('Europe/Ljubljana', 'Ljubljana');
        $this->runMigration('down');

        $this->assertSame(0, TimeZoneData::get()->count());
    }

    public function testDefaultRecordsRespectPopulationConfiguration(): void
    {
        PopulateTimeZonesTask::config()->set('run_during_dev_build', false);
        (new TimeZoneData())->requireDefaultRecords();
        $this->assertSame(0, TimeZoneData::get()->count());

        PopulateTimeZonesTask::config()->set('run_during_dev_build', true);
        $this->expectOutputRegex('/Finished adding new time zone entries/');
        (new TimeZoneData())->requireDefaultRecords();
        $this->assertSame(count(DateTimeZone::listIdentifiers()), TimeZoneData::get()->count());
    }

    public function testCustomTitleFormat(): void
    {
        $timezone = $this->createTimezone('Europe/Ljubljana', 'Ljubljana');
        $timezone->format = '%Name (%Region) [%Identifier]';

        $this->assertSame('Ljubljana (Europe) [Europe/Ljubljana]', $timezone->prepareTitle());
    }

    public function testDropdownSortsOptionsAndUsesPhpTimezoneAsEmptyLabel(): void
    {
        $this->createTimezone('Europe/Zurich', 'Zurich');
        $this->createTimezone('Europe/Ljubljana', 'Ljubljana');
        $this->createTimezone('Europe/Amsterdam', 'Amsterdam');

        $field = new TimeZoneField('Timezone', 'Time zone', null, 'Europe/Zurich');

        $this->assertSame([
            'Europe/Amsterdam' => 'Amsterdam',
            'Europe/Ljubljana' => 'Ljubljana',
            'Europe/Zurich' => 'Zurich',
        ], $field->getSource());
        $this->assertSame('Europe/Zurich', $field->getValue());
        $this->assertSame('Ljubljana', $field->getEmptyString());
        $this->assertTrue($field->getHasEmptyDefault());
    }

    public function testDropdownAcceptsCustomListFormAndEmptyLabel(): void
    {
        $ljubljana = $this->createTimezone('Europe/Ljubljana', 'Ljubljana');
        $this->createTimezone('Europe/Amsterdam', 'Amsterdam');
        $form = $this->createMock(Form::class);
        $field = new TimeZoneField('Timezone', 'Time zone', new ArrayList([$ljubljana]), '', $form, 'Choose');

        $this->assertSame(['Europe/Ljubljana' => 'Ljubljana'], $field->getSource());
        $this->assertSame($form, $field->getForm());
        $this->assertSame('Choose', $field->getEmptyString());
    }

    public function testExplicitBlankLabelOverridesDefaultTimezone(): void
    {
        $this->createTimezone('Europe/Ljubljana', 'Ljubljana');
        $field = new TimeZoneField('Timezone', 'Time zone', null, '', null, '');

        $this->assertSame('', $field->getEmptyString());
        $this->assertTrue($field->getHasEmptyDefault());
    }

    public function testEmptyDropdownWorksWithoutDefaultTimezone(): void
    {
        $field = new TimeZoneField('Timezone', 'Time zone');

        $this->assertSame([], $field->getSource());
        $this->assertFalse($field->getHasEmptyDefault());
    }

    public function testDropdownRejectsInvalidSource(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TimeZoneField('Timezone', 'Time zone', []);
    }

    public function testDatabaseFieldScaffoldsTimezoneDropdown(): void
    {
        $field = (new TimeZone('UserTimeZone'))->scaffoldFormField('Time zone');

        $this->assertInstanceOf(TimeZoneField::class, $field);
        $this->assertSame('UserTimeZone', $field->getName());
        $this->assertSame('Time zone', $field->Title());
    }

    private function createTimezone(string $identifier, string $title): TimeZoneData
    {
        $parts = explode('/', $identifier);
        $timezone = new TimeZoneData();
        $timezone->Identifier = $identifier;
        $timezone->Region = $parts[0];
        $timezone->Name = str_replace('_', ' ', array_pop($parts));
        $timezone->Title = $title;
        $timezone->write();
        return $timezone;
    }

    private function runMigration(string $direction = 'up'): void
    {
        $task = new PopulateTimeZonesTask();
        $input = new ArrayInput(['--direction' => $direction], new InputDefinition($task->getOptions()));
        $buffer = new BufferedOutput();
        $output = new PolyOutput(PolyOutput::FORMAT_ANSI, wrappedOutput: $buffer);

        $this->assertSame(0, $task->run($input, $output));
    }
}
