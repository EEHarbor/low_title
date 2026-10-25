<?php

namespace LowTitleTests;

class Process
{
    /**
     * Run an owned process with independent output streams and a finite deadline.
     *
     * @param array $command
     * @param string $directory
     * @param array $environment
     * @param float $timeout
     * @param array $expectedDiagnostics Explicitly supervised negative-control receipts.
     * @return array
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public static function run(array $command, $directory, array $environment, $timeout = 2.0, array $expectedDiagnostics = array())
    {
        if (!is_numeric($timeout) || !is_finite((float) $timeout) || $timeout <= 0) {
            throw new \InvalidArgumentException('Process deadline must be positive and finite.');
        }
        if ($command[0] === PHP_BINARY) {
            $command = self::guardPhpCommand($command);
        }
        $identityPath = getenv('LOW_TITLE_RUNTIME_IDENTITIES');
        if ($identityPath && !array_key_exists('LOW_TITLE_RUNTIME_IDENTITIES', $environment)) {
            $environment['LOW_TITLE_RUNTIME_IDENTITIES'] = $identityPath;
        }
        $output = tmpfile();
        $errors = tmpfile();
        $process = null;
        $control = tmpfile();
        $pid = null;
        $ownedGroup = false;
        $controlJournal = $expectedDiagnostics ? tempnam(sys_get_temp_dir(), 'low-title-control-') : null;
        $environment['LOW_TITLE_DIAGNOSTIC_JOURNAL'] = $controlJournal ?: \LowTitleDiagnostics::journal();
        $journal = $environment['LOW_TITLE_DIAGNOSTIC_JOURNAL'];
        $journalBefore = strlen(file_get_contents($journal));
        if ($output === false || $errors === false || $control === false) {
            if (is_resource($output)) {
                fclose($output);
            }
            if (is_resource($errors)) {
                fclose($errors);
            }
            if (is_resource($control)) {
                fclose($control);
            }
            throw new \RuntimeException('Cannot allocate native process output files');
        }
        try {
            $controlPath = stream_get_meta_data($control)['uri'];
            $wrapper = array(PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'log_errors=0', '-d', 'xdebug.mode=off', dirname(__DIR__) . '/scripts/process-worker.php', $controlPath);
            $process = proc_open(array_merge($wrapper, $command), array(0 => array('pipe', 'r'), 1 => $output, 2 => $errors), $pipes, $directory, $environment);
            if (!is_resource($process)) {
                throw new \RuntimeException('Cannot start the native process');
            }
            fclose($pipes[0]);
            $deadline = hrtime(true) + $timeout * 1000000000;
            $timedOut = false;
            do {
                $status = proc_get_status($process);
                $pid = $status['pid'];
                rewind($control);
                $marker = stream_get_contents($control);
                $ownedGroup = $marker === (string) $pid;
                if (!$status['running']) {
                    break;
                }
                if (hrtime(true) >= $deadline) {
                    $timedOut = true;
                    self::stop($process, $pid, $ownedGroup);
                    $status = proc_get_status($process);
                    break;
                }
                usleep(10000);
            } while (true);
            if ($ownedGroup) {
                posix_kill(-$pid, 9);
            }
            $closed = proc_close($process);
            $process = null;
            $exit = $status['exitcode'] >= 0 ? $status['exitcode'] : $closed;
            rewind($output);
            rewind($errors);
            $stdout = stream_get_contents($output);
            $stderr = stream_get_contents($errors);
            \LowTitleDiagnostics::observeNativeOutput($stderr, $journal, $journalBefore);
            return array('exit' => $timedOut ? 124 : $exit, 'stdout' => $stdout, 'stderr' => $stderr, 'timed_out' => $timedOut, 'pid' => $pid);
        } finally {
            if (is_resource($process)) {
                self::stop($process, $pid, $ownedGroup);
                proc_close($process);
            }
            if ($controlJournal !== null) {
                try {
                    \LowTitleDiagnostics::joinControl($controlJournal, $expectedDiagnostics);
                } finally {
                    unlink($controlJournal);
                }
            }
            fclose($output);
            fclose($errors);
            if (is_resource($control)) {
                fclose($control);
            }
        }
    }

    /**
     * Terminate the owned child and its confirmed process group before reaping.
     *
     * @param resource $process
     * @param int|null $pid
     * @param bool $ownedGroup
     * @return void
     */
    private static function stop($process, $pid, $ownedGroup)
    {
        foreach (array(15, 9) as $signal) {
            if ($ownedGroup && $pid !== null) {
                posix_kill(-$pid, $signal);
            }
            proc_terminate($process, $signal);
            $deadline = hrtime(true) + 250000000;
            do {
                $status = proc_get_status($process);
                if (!$status['running']) {
                    if ($ownedGroup && $pid !== null) {
                        posix_kill(-$pid, 9);
                    }
                    return;
                }
                usleep(10000);
            } while (hrtime(true) < $deadline);
        }
    }
    /**
     * Guard owned PHP file and inline entrypoints before compiling their source.
     *
     * @param array $command Selected PHP command and arguments.
     * @return array Strict command with application arguments unchanged.
     */
    private static function guardPhpCommand(array $command): array
    {
        $guard = dirname(__DIR__) . '/strict-diagnostics.php';
        $hasPrepend = false;
        $inlineOptions = array('-r', '--run', '-B', '--process-begin', '-R', '--process-code', '-E', '--process-end');
        for ($index = 1; isset($command[$index]); $index++) {
            $argument = $command[$index];
            if ($argument === '--' || $argument === '' || $argument[0] !== '-') {
                break;
            }
            if (in_array($argument, array('-d', '--define', '-c', '--php-ini', '-z', '--zend-extension'), true)) {
                if (($argument === '-d' || $argument === '--define') && isset($command[$index + 1])
                    && strpos($command[$index + 1], 'auto_prepend_file=') === 0) {
                    $hasPrepend = true;
                }
                $index++;
                continue;
            }
            if (strpos($argument, '-dauto_prepend_file=') === 0 || strpos($argument, '--define=auto_prepend_file=') === 0) {
                $hasPrepend = true;
                continue;
            }
            if (in_array($argument, $inlineOptions, true) && isset($command[$index + 1])) {
                $code = $command[++$index];
                $command[$index] = 'require_once ' . var_export($guard, true) . '; eval(' . var_export($code, true) . ');';
                continue;
            }
            foreach ($inlineOptions as $option) {
                $prefix = strlen($option) === 2 ? $option : $option . '=';
                if (strpos($argument, $prefix) !== 0 || strlen($argument) <= strlen($prefix)) {
                    continue;
                }
                $code = substr($argument, strlen($prefix));
                $command[$index] = $prefix . 'require_once ' . var_export($guard, true) . '; eval(' . var_export($code, true) . ');';
                break;
            }
        }
        $flags = array('-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'log_errors=0');
        if (!$hasPrepend) {
            $flags[] = '-d';
            $flags[] = 'auto_prepend_file=' . $guard;
        }
        array_splice($command, 1, 0, $flags);
        return $command;
    }

}
