<?php

namespace LowTitleTests;

require_once dirname(__DIR__, 2) . "/Support/NativeContract.php";

class NativeJournalOwnershipTest extends TestCase
{
    /**
     * Guard inline and file entrypoints while retaining literal application arguments.
     *
     * @return void
     */
    public function testNativeEntrypointsAndArgumentsAreRetained(): void
    {
        $directory = sys_get_temp_dir() . '/owned-entry-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $code = 'try { @trigger_error("owned bare diagnostic", E_USER_DEPRECATED); } catch (\\ErrorException $error) {}';
        try {
            file_put_contents($directory . '/entry.php', '<?php ' . $code);
            foreach (array(array(PHP_BINARY, '-r', $code), array(PHP_BINARY, '-r' . $code),
                array(PHP_BINARY, '--run', $code), array(PHP_BINARY, '--run=' . $code),
                array(PHP_BINARY, '-B', $code, '-R', ';'), array(PHP_BINARY, '--process-begin=' . $code, '-R', ';'),
                array(PHP_BINARY, '-R', ';', '-E', $code), array(PHP_BINARY, '-R', ';', '--process-end=' . $code),
                array(PHP_BINARY, $directory . '/entry.php')) as $command) {
                $result = Process::run($command, dirname(__DIR__, 3), getenv(), 5.0, array('work' => $directory));
                self::assertSame(70, $result['exit']);
                self::assertStringContainsString('LOW_TITLE_DIAGNOSTIC', $result['stderr']);
            }
            $healthy = array(
                'declare(strict_types=1); echo "strict code";',
                'declare(strict_types=1); namespace OwnedInline; echo "strict code";',
                'declare(strict_types=1); namespace OwnedInline { echo "strict code"; }',
                'declare(strict_types=1); namespace { echo "strict code"; }',
                '/* owned prefix */ declare(strict_types=1); echo "strict code";',
                'declare(ticks=1); echo "strict code";',
                'declare(ticks=1) { /* empty native header */ } namespace OwnedInline; echo "strict code";',
                'declare(ticks=1): /* empty native header */ enddeclare; namespace OwnedInline; echo "strict code";',
                'namespace\\printf("strict code");',
                'declare(ticks=1): echo "strict code"; enddeclare;',
                'namespace OwnedInline; echo namespace\\substr("strict code", 0);',
            );
            foreach ($healthy as $strict) {
                if (strpos($strict, 'namespace\\substr') !== false) {
                    $strict = 'namespace OwnedInline; function substr($value, $offset) { return \\substr($value, $offset); } echo namespace\\substr("strict code", 0);';
                }
                foreach (array('-r', '--run') as $option) {
                    $result = Process::run(array(PHP_BINARY, $option, $strict), dirname(__DIR__, 3), getenv(), 5.0);
                    self::assertSame(0, $result['exit'], $result['stderr']);
                    self::assertSame('strict code', $result['stdout']);
                }
            }
            foreach (array(array('-t', $directory), array('--docroot', $directory), array('--docroot=' . $directory)) as $options) {
                $result = Process::run(array_merge(array(PHP_BINARY), $options, array('--run', 'echo "docroot";')), dirname(__DIR__, 3), getenv(), 5.0);
                self::assertSame(0, $result['exit'], $result['stderr']);
                self::assertSame('docroot', $result['stdout']);
            }
            $literal = "Warning: owned literal in Command line code on line 1\n<br />\n<b>Warning</b>: owned literal in <b>Command line code</b> on line <b>1</b><br />\n";
            $result = Process::run(array(PHP_BINARY, '-r', 'echo ' . var_export($literal, true) . ';'), dirname(__DIR__, 3), getenv(), 5.0);
            self::assertSame(0, $result['exit'], $result['stderr']);
            self::assertSame($literal, $result['stdout']);
            self::assertSame('', $result['native_errors']);
            file_put_contents($directory . '/arguments.php', '<?php echo json_encode(array_slice($argv, 1));');
            $command = array(PHP_BINARY, $directory . '/arguments.php', '-r', 'literal value');
            $result = Process::run($command, dirname(__DIR__, 3), getenv(), 5.0, array('work' => $directory));
            self::assertSame(0, $result['exit'], $result['stderr']);
            self::assertSame(array('-r', 'literal value'), json_decode($result['stdout'], true));
        } finally {
            foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
                unlink($file->getPathname());
            }
            rmdir($directory);
        }
    }

    /**
     * Reject a caught diagnostic in a shutdown callback registered after the guard.
     *
     * @return void
     */
    public function testLateShutdownDiagnosticCannotPass(): void
    {
        $code = 'require ' . var_export(dirname(__DIR__, 2) . '/bootstrap.php', true) . '; register_shutdown_function(static function () { try { @trigger_error("owned shutdown diagnostic", E_USER_DEPRECATED); } catch (ErrorException $error) {} }); echo "completed";';
        $result = NativeContract::run(array('-r', $code));
        self::assertSame(70, $result['exit']);
        self::assertSame('completed', $result['stdout']);
        self::assertStringContainsString('LOW_TITLE_DIAGNOSTIC', $result['stderr']);
    }

    /**
     * Cover ordinary ignored results and diagnostic children terminated by a deadline.
     *
     * @return array
     */
    public static function childLifecycles(): array
    {
        return array('ordinary' => array(false, false), 'deadline' => array(true, false), 'long-inline' => array(false, true),
            'nonzero' => array(false, false, 'nonzero'), 'stderr' => array(false, false, 'stderr'),
            'timeout-before-diagnostic' => array(false, false, 'timeout'), 'untrusted-prepend' => array(false, false, 'prepend'),
            'duplicate-unregistered-frame' => array(false, false, 'duplicate'),
            'startup-plain' => array(false, false, 'startup'), 'startup-html' => array(false, false, 'startup-html'),
            'native-stdout-plain' => array(false, false, 'native-stdout'),
            'native-stdout-html' => array(false, false, 'native-stdout-html'),
            'native-late-stdout' => array(false, false, 'native-late-stdout'));
    }

    /**
     * Reject an actual checked parent even when its native result is ignored.
     *
     * @dataProvider childLifecycles
     * @param bool $timeout Terminate the child after it records its diagnostic.
     * @param bool $inline Exercise the native long inline option.
     * @param string $fault Native ownership failure being supervised.
     * @return void
     */
    public function testIgnoredChildDiagnosticCannotPass($timeout, $inline, $fault = 'diagnostic'): void
    {
        $root = dirname(__DIR__, 3);
        $directory = sys_get_temp_dir() . '/low_title-owned-journal-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $code = 'require ' . var_export($root . '/tests/bootstrap.php', true) . '; try { @trigger_error("owned ignored child diagnostic", E_USER_DEPRECATED); } catch (\ErrorException $error) {}' . ($timeout ? ' usleep(2000000);' : '');
        if ($fault === 'nonzero') { $code = 'exit(23);'; }
        if ($fault === 'stderr') { $code = 'fwrite(STDERR, "owned native stderr");'; }
        if ($fault === 'timeout') { $code = 'usleep(2000000);'; }
        if ($fault === 'duplicate') {
            file_put_contents($directory . '/unregistered.php', '<?php try { @trigger_error("owned ignored child diagnostic", E_USER_DEPRECATED); } catch (ErrorException $error) {}');
            $code = 'require ' . var_export($directory . '/unregistered.php', true) . '; require ' . var_export($directory . '/unregistered.php', true) . ';';
        }
        if (in_array($fault, array('native-stdout', 'native-stdout-html', 'native-late-stdout'), true)) {
            $code = 'require ' . var_export('phar://' . $root . '/low_title/low_title.phar/FluxCapacitor/Conduit/StaticCache.php', true) . '; '
                . '$cache="\\Low\\Title\\FluxCapacitor\\Conduit\\StaticCache"; $cache::put("owned-native-log", "kept"); '
                . 'echo json_encode(array($cache::get("owned-native-log"), class_exists("LowTitleDiagnostics", false)));';
            $warning = '$display=ini_get("display_errors"); $html=ini_get("html_errors"); '
                . 'ini_set("display_errors", "1"); ini_set("html_errors", ' . var_export($fault === 'native-stdout' ? '0' : '1', true) . '); '
                . 'set_error_handler(static function () { return false; }); trigger_error("owned native stdout diagnostic", E_USER_WARNING); '
                . 'restore_error_handler(); ini_set("display_errors", $display); ini_set("html_errors", $html);';
            $code .= $fault === 'native-late-stdout'
                ? 'register_shutdown_function(static function () { ' . $warning . ' exit(0); });'
                : $warning;
        }
        $child = array(PHP_BINARY, $inline ? '--run' : '-r', $code);
        if ($fault === 'prepend') {
            file_put_contents($directory . '/empty.php', '<?php');
            $child = array(PHP_BINARY, '-d', 'auto_prepend_file=' . $directory . '/empty.php', '-r', 'echo "unguarded";');
        }
        $body = 'try { \\LowTitleTests\\Process::run(' . var_export($child, true) . ', ' . var_export($root, true)
            . ', getenv(), 0.4); } catch (RuntimeException $error) {} self::assertTrue(true);';
        if ($fault === 'startup' || $fault === 'startup-html') {
            $startup = '$cache="\\Low\\Title\\FluxCapacitor\\Conduit\\StaticCache"; $cache::put("owned-startup", "kept"); '
                . 'echo json_encode(array($cache::get("owned-startup"), error_reporting(), ini_get("display_errors"), ini_get("display_startup_errors"), ini_get("html_errors")));';
            file_put_contents($directory . '/startup.php', '<?php require '
                . var_export('phar://' . $root . '/low_title/low_title.phar/FluxCapacitor/Conduit/StaticCache.php', true) . '; ' . $startup);
            $child = array(PHP_BINARY, '-d', 'extension=low_title_owned_missing_2026.so',
                '-d', 'error_reporting=0', '-d', 'display_errors=1', '-d', 'display_startup_errors=0', '-d', 'log_errors=0',
                '-d', 'html_errors=' . ($fault === 'startup-html' ? '1' : '0'), $directory . '/startup.php');
            $body = 'try { $childResult = \\LowTitleTests\\Process::run(' . var_export($child, true) . ', ' . var_export($root, true)
                . ', getenv(), 0.4); file_put_contents(' . var_export($directory . '/child.json', true)
                . ', json_encode($childResult)); } catch (RuntimeException $error) {} self::assertTrue(true);';
        }
        try {
            file_put_contents($directory . '/OwnedJournalTest.php', '<?php final class OwnedJournalTest extends \LowTitleTests\TestCase { public function testOwned(): void { ' . $body . ' } }');
            $arguments = array($root . '/tests/.phpunit/run-phpunit.sh', '--no-configuration', '--bootstrap', $root . '/tests/bootstrap.php', '--do-not-cache-result', '--log-junit', $directory . '/junit.xml', $directory . '/OwnedJournalTest.php');
            $result = Process::run($arguments, $root, array_merge(getenv(), array('LOW_TITLE_PHP_BIN' => PHP_BINARY)), 15.0, array('work' => $directory));
            $status = $result['exit']; $stdout = $result['stdout']; $stderr = $result['stderr'];
            self::assertNotSame(0, $status, $stdout);
            self::assertStringContainsString('LOW_TITLE_DIAGNOSTIC', $stderr);
            self::assertStringContainsString('Rejected native lifecycle', $stderr);
            $report = simplexml_load_file($directory . '/junit.xml');
            self::assertNotFalse($report);
            self::assertCount(1, $report->xpath('//testcase'));
            self::assertCount(1, $report->xpath('//testcase/failure | //testcase/error'));
            if ($fault === 'startup' || $fault === 'startup-html') {
                $childResult = json_decode(file_get_contents($directory . '/child.json'), true);
                self::assertSame(0, $childResult['exit']);
                self::assertStringContainsString('PHP Startup: Unable to load dynamic library', $childResult['stderr']);
                self::assertSame(array('kept', -1, 'stderr', '1', '0'), json_decode($childResult['stdout'], true));
            }
        } finally {
            foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
                unlink($file->getPathname());
            }
            rmdir($directory);
        }
    }
}
