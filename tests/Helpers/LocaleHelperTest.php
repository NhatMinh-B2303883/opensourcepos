<?php

namespace Tests\Helpers;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Tests\Support\OsposConfigFixtureTrait;

class LocaleHelperTest extends CIUnitTestCase
{
    use OsposConfigFixtureTrait;

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../../app/Helpers/locale_helper.php';

        $this->injectOsposSettings(['dateformat' => 'Y-m-d']);
    }

    public function testValidDateReturnsTrue(): void
    {
        $this->assertTrue(isValidDate('2024-06-10'));
    }

    public function testInvalidDateFormatReturnsFalse(): void
    {
        $this->assertFalse(isValidDate('10/06/2024'));
    }

    public function testImpossibleDateReturnsFalse(): void
    {
        $this->assertFalse(isValidDate('2024-13-01'));
    }

    public function testPhpDateOverflowReturnsFalse(): void
    {
        // PHP silently overflows Feb 30 → Mar 1; the format()===candidate check catches this
        $this->assertFalse(isValidDate('2024-02-30'));
    }

    public function testEmptyStringReturnsFalse(): void
    {
        $this->assertFalse(isValidDate(''));
    }

    public function testLeapDayValidReturnsTrue(): void
    {
        $this->assertTrue(isValidDate('2024-02-29'));
    }

    public function testLeapDayInvalidYearReturnsFalse(): void
    {
        $this->assertFalse(isValidDate('2023-02-29'));
    }

    public function testPartialDateReturnsFalse(): void
    {
        $this->assertFalse(isValidDate('2024-06'));
    }

    public function testGetLanguages_UsesEndonymsWithExistingKeys(): void
    {
        $languages = get_languages();
        $this->assertCount(46, $languages);
        $this->assertSame('Tiếng Việt', $languages['vi:vietnamese']);
        $this->assertSame('Deutsch (Schweiz)', $languages['de-CH:german']);
        $this->assertSame('简体中文', $languages['zh-Hans:simplified-chinese']);
    }

    public function testGetTimezones_LocalizesLabelsAndPreservesKeys(): void
    {
        $language = Services::language();
        $originalLocale = $language->getLocale();

        try {
            $language->setLocale('en');
            $english = get_timezones();
            $language->setLocale('vi');
            $vietnamese = get_timezones();
            $language->setLocale('fr');

            $this->assertCount(93, $english);
            $this->assertSame(array_keys($english), array_keys($vietnamese));
            $this->assertSame('(GMT+07:00) Bangkok, Hanoi, Jakarta', $english['Asia/Bangkok']);
            $this->assertSame('(GMT+07:00) Bangkok, Hà Nội, Jakarta', $vietnamese['Asia/Bangkok']);
            $this->assertSame($english, get_timezones());
        } finally {
            $language->setLocale($originalLocale);
        }
    }
}
