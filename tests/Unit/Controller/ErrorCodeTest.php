<?php
declare(strict_types=1);

namespace OCA\VdirSyncerUI\Tests\Unit\Controller;

use PHPUnit\Framework\TestCase;

/**
 * Static check (no Nextcloud server needed): every 400-response of the
 * controller carries a stable `code`, which the UI maps to a friendly text.
 * Run with:
 *   vendor/bin/phpunit --no-configuration --bootstrap tests/standalone-bootstrap.php tests/Unit/Controller/ErrorCodeTest.php
 */
class ErrorCodeTest extends TestCase {

    public function testEveryBadRequestResponseHasACode(): void {
        $source = file_get_contents(__DIR__ . '/../../../lib/Controller/VdirSyncerUIController.php');
        $this->assertNotFalse($source);

        preg_match_all('/new JSONResponse\(((?:(?!new JSONResponse\().)*?)Http::STATUS_BAD_REQUEST/s', $source, $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $response) {
            $this->assertStringContainsString("'code'", $response, 'missing error code in: ' . trim($response));
        }
    }
}
