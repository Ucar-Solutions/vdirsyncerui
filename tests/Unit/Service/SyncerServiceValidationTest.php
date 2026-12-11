<?php
declare(strict_types=1);

namespace OCA\VdirSyncerUI\Tests\Unit\Service;

use OCA\VdirSyncerUI\Service\SyncerService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Pure input-validation tests: they do not need a Nextcloud server.
 * Run with:
 *   vendor/bin/phpunit --no-configuration --bootstrap tests/standalone-bootstrap.php tests/Unit/Service
 */
class SyncerServiceValidationTest extends TestCase {

    private SyncerService $service;

    protected function setUp(): void {
        // the validators do not use the constructor dependencies
        $this->service = (new ReflectionClass(SyncerService::class))->newInstanceWithoutConstructor();
    }

    public static function badCollections(): array {
        return [
            'injection from the report' => ['x; id > /tmp/PWNED; #'],
            'command substitution'      => ['$(id)'],
            'backticks'                 => ['`id`'],
            'pipe'                      => ['a|b'],
            'ampersand'                 => ['a&b'],
            'quote'                     => ['a"b'],
            'single quote'              => ["a'b"],
            'backslash'                 => ['a\\b'],
            'newline'                   => ["a\nb"],
            'slash'                     => ['a/b'],
            'empty'                     => [''],
            'only spaces'               => ['   '],
            'leading dot'               => ['.hidden'],
            'too long'                  => [str_repeat('a', 101)],
        ];
    }

    #[DataProvider('badCollections')]
    public function testRejectsUnsafeCollections(string $collection): void {
        $this->assertFalse($this->service->isValidCollection($collection));
    }

    public static function goodCollections(): array {
        return [['personal'], ['Work Calendar'], ['cal-1_2.x'], ['Kalender Büro'], [str_repeat('a', 100)]];
    }

    #[DataProvider('goodCollections')]
    public function testAcceptsNormalCollections(string $collection): void {
        $this->assertTrue($this->service->isValidCollection($collection));
    }

    public function testConfigValuesRejectControlCharacters(): void {
        $this->assertFalse($this->service->isValidConfigValue("user\"\npassword.fetch = [\"command\", \"id\"]"));
        $this->assertFalse($this->service->isValidConfigValue("a\rb"));
        $this->assertFalse($this->service->isValidConfigValue("a\0b"));
        $this->assertTrue($this->service->isValidConfigValue('p@ss"w\\ord with spaces'));
    }

    public function testFingerprint(): void {
        $this->assertTrue($this->service->isValidFingerprint('AB:CD:12:ef'));
        $this->assertFalse($this->service->isValidFingerprint('AB"; id #'));
        $this->assertFalse($this->service->isValidFingerprint(''));
    }

    public function testUrl(): void {
        $this->assertTrue($this->service->isValidUrl('https://cloud.example.com/remote.php/dav/calendars/u/c/'));
        $this->assertTrue($this->service->isValidUrl('http://localhost:8080/dav'));
        $this->assertFalse($this->service->isValidUrl('file:///etc/passwd'));
        $this->assertFalse($this->service->isValidUrl('javascript:alert(1)'));
        $this->assertFalse($this->service->isValidUrl('not a url'));
        $this->assertFalse($this->service->isValidUrl(''));
    }

    public function testTomlEscaping(): void {
        $method = new \ReflectionMethod(SyncerService::class, 'toml');
        $this->assertSame('a\\"b\\\\c', $method->invoke($this->service, 'a"b\\c'));
    }

}
