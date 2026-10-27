<?php

namespace LowTitleTests;

class DiagnosticControl extends TestCase
{
    /**
     * Keep discovery green while proving caught provider diagnostics remain durable.
     *
     * @return array
     */
    public static function values(): array
    {
        if (getenv('LOW_TITLE_DIAGNOSTIC_CONTROL') === 'provider') {
            try {
                @trigger_error('Low Title owned caught diagnostic', E_USER_DEPRECATED);
            } catch (\ErrorException $error) {
            }
        }
        return array(array(true));
    }

    /**
     * Exercise actual checked body and provider contexts without losing their receipts.
     *
     * @dataProvider values
     * @param bool $value Healthy test value.
     * @return void
     */
    public function testCaught($value): void
    {
        $phase = getenv('LOW_TITLE_DIAGNOSTIC_CONTROL');
        $probe = static function () {};
        $before = set_error_handler($probe);
        restore_error_handler();
        try {
            if ($phase === 'body') {
                @trigger_error('Low Title owned caught diagnostic', E_USER_DEPRECATED);
            }
        } catch (\ErrorException $error) {
        } finally {
            $after = set_error_handler($probe);
            restore_error_handler();
            self::assertSame($before, $after);
        }
        self::assertTrue($value);
    }
}
