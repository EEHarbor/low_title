<?php

namespace LowTitleTests;

class CheckedDiagnosticsTest extends TestCase
{
    /**
     * Return actual checked contexts and a healthy runner control.
     *
     * @return array
     */
    public static function contexts(): array
    {
        return array(array('clean'), array('body'), array('provider'), array('native'), array('parser-callback'), array('missing-class'));
    }

    /**
     * Reject caught suppressed diagnostics after a healthy test or native return.
     *
     * @dataProvider contexts
     * @param string $phase Owned execution context.
     * @return void
     */
    public function testCaughtDiagnosticsCannotPass($phase): void
    {
        $root = dirname(__DIR__, 3);
        $environment = array_merge(getenv(), array('LOW_TITLE_DIAGNOSTIC_CONTROL' => $phase, 'LOW_TITLE_COVERAGE_SOURCE' => '', 'LOW_TITLE_BRANCH_REPORT' => ''));
        $command = array(PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'auto_prepend_file=' . $root . '/tests/strict-diagnostics.php', $root . '/tests/.phpunit/phpunit-9.phar', '--no-configuration', '--bootstrap', $root . '/tests/bootstrap.php', '--do-not-cache-result', $root . '/tests/fixtures/DiagnosticControl.php');
        if ($phase === 'native') {
            $command = array(PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', $root . '/tests/scripts/native.php', 'caught-diagnostic');
        }
        $expected = array();
        if ($phase !== 'clean') {
            $expected = array(array(E_USER_DEPRECATED, '/\ALow Title owned caught diagnostic\z/'));
            if ($phase === 'missing-class') {
                $expected = array(array(E_WARNING, "/\Aunserialize\(\): Function LowTitleTests\\\\MissingSerializationCallback::load\(\) hasn't defined the class it was called for\z/"));
            }
        }
        $result = Process::run($command, $root, $environment, 2.0, $expected);
        self::assertFalse($result['timed_out']);
        if ($phase === 'clean') {
            self::assertSame(0, $result['exit'], $result['stdout'] . $result['stderr']);
            self::assertSame('', $result['stderr']);
            self::assertStringContainsString('OK (1 test, 2 assertions)', $result['stdout']);
            return;
        }
        self::assertNotSame(0, $result['exit'], $result['stdout']);
        self::assertStringContainsString('LOW_TITLE_DIAGNOSTIC', $result['stderr']);
        self::assertStringContainsString($phase === 'missing-class' ? 'hasn\'t defined the class' : 'Low Title owned caught diagnostic', $result['stderr']);
        if ($phase === 'native') {
            self::assertTrue(json_decode($result['stdout'], true)['ok']);
            return;
        }
        self::assertStringContainsString('OK (1 test, 2 assertions)', $result['stdout']);
    }
}
