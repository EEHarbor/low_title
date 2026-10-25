<?php

namespace LowTitleTests;

class MissingSerializationCallback
{
    /**
     * Raise an authored callback warning before native missing-class fallback.
     *
     * @param string $name Requested class.
     * @return void
     */
    public static function load($name): void
    {
        trigger_error('Low Title owned missing class callback', E_USER_WARNING);
    }
}

class DiagnosticSerializationCallback
{
    /**
     * Raise an unexpected callback diagnostic for the owned parser control.
     *
     * @return void
     */
    public function __wakeup(): void
    {
        @trigger_error('Low Title owned caught diagnostic', E_USER_DEPRECATED);
    }
}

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
     * Exercise actual checked body and parser contexts without losing their receipts.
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
        $oldCallback = ini_get('unserialize_callback_func');
        try {
            if ($phase === 'body') {
                @trigger_error('Low Title owned caught diagnostic', E_USER_DEPRECATED);
            }
            if ($phase === 'parser-callback' || $phase === 'missing-class') {
                require_once PATH_THIRD . 'low_title/serialization.php';
                $stored = serialize(new DiagnosticSerializationCallback());
                if ($phase === 'missing-class') {
                    ini_set('unserialize_callback_func', MissingSerializationCallback::class . '::load');
                    $stored = 'O:24:"OwnedMissingRuntimeClass":0:{}';
                }
                \Low\Title\SerializedData::decode($stored);
            }
        } catch (\ErrorException $error) {
        } finally {
            ini_set('unserialize_callback_func', $oldCallback);
            $after = set_error_handler($probe);
            restore_error_handler();
            self::assertSame($before, $after);
        }
        self::assertTrue($value);
    }
}
