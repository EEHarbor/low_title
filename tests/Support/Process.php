<?php

namespace LowTitleTests;

class Process
{
    /**
     * Retain and join each native outcome before returning it to the checked caller.
     *
     * @param array $command Original executable and argument bytes.
     * @param string $directory Actual native working directory.
     * @param array $environment Selected child environment.
     * @param float $timeout Positive finite deadline after process creation.
     * @param array $bindings Explicit owned fixture paths, never diagnostic authority.
     * @return array Exit, complete streams, native log, deadline and owned native PID.
     * @throws \InvalidArgumentException When the deadline is invalid.
     * @throws \RuntimeException When native inputs or launch cannot be retained.
     */
    public static function run(array $command, $directory, array $environment, $timeout = 2.0, array $bindings = array())
    {
        if (!is_numeric($timeout) || !is_finite((float) $timeout) || $timeout <= 0) {
            throw new \InvalidArgumentException('Process deadline must be positive and finite.');
        }
        $original = $command;
        $prepend = null;
        $identityPath = getenv('LOW_TITLE_RUNTIME_IDENTITIES');
        if ($identityPath && !array_key_exists('LOW_TITLE_RUNTIME_IDENTITIES', $environment)) {
            $environment['LOW_TITLE_RUNTIME_IDENTITIES'] = $identityPath;
        }
        list($receipt, $environment) = \LowTitleNativeInvocation::begin($original, $command, $environment, $timeout, $bindings, $directory);
        $output = fopen($receipt . '/stdout', 'w+');
        $errors = fopen($receipt . '/stderr', 'w+');
        $control = fopen($receipt . '/group.pid', 'w+');
        if ($output === false || $errors === false || $control === false) {
            throw new \RuntimeException('Cannot retain native process streams and group identity.');
        }
        $process = null;
        $pid = null;
        $ownedGroup = false;
        $result = array('exit' => null, 'stdout' => '', 'stderr' => '', 'timed_out' => false, 'pid' => null, 'native_errors' => '');
        try {
            if (isset($command[0]) && $command[0] === PHP_BINARY) {
                $command = self::guardPhpCommand($command, $prepend, $environment['LOW_TITLE_NATIVE_ERROR_LOG']);
            }
            \LowTitleNativeInvocation::guardedCommand($receipt, $command);
            if ($prepend !== null) {
                self::validatePrepend($prepend, $bindings);
            }
            $wrapper = array(PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'log_errors=1', '-d', 'error_log=' . $environment['LOW_TITLE_NATIVE_ERROR_LOG'], '-d', 'html_errors=0', '-d', 'xdebug.mode=off', dirname(__DIR__) . '/scripts/process-worker.php', $receipt . '/group.pid');
            $process = proc_open(array_merge($wrapper, $command), array(0 => array('pipe', 'r'), 1 => $output, 2 => $errors), $pipes, $directory, $environment);
            if (!is_resource($process)) {
                throw new \RuntimeException('Cannot start the native process.');
            }
            fclose($pipes[0]);
            \LowTitleNativeInvocation::started($receipt, proc_get_status($process), $timeout);
            $deadline = hrtime(true) + $timeout * 1000000000;
            do {
                $status = proc_get_status($process);
                $pid = $status['pid'];
                rewind($control);
                $ownedGroup = stream_get_contents($control) === (string) $pid;
                if (!$status['running']) {
                    break;
                }
                if (hrtime(true) >= $deadline) {
                    $result['timed_out'] = true;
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
            $result['exit'] = $result['timed_out'] ? 124 : $exit;
            $result['pid'] = $pid;
        } finally {
            if (is_resource($process)) {
                self::stop($process, $pid, $ownedGroup);
                proc_close($process);
            }
            rewind($output);
            rewind($errors);
            $result['stdout'] = stream_get_contents($output);
            $result['stderr'] = stream_get_contents($errors);
            $result['native_errors'] = file_get_contents($environment['LOW_TITLE_NATIVE_ERROR_LOG']);
            \LowTitleDiagnostics::observeNativeOutput($result['stderr'], $environment['LOW_TITLE_DIAGNOSTIC_JOURNAL'], 0);
            \LowTitleNativeInvocation::complete($receipt, array_merge($result, array('status' => $result['exit'])));
            fclose($output);
            fclose($errors);
            fclose($control);
        }

        return $result;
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
     * @param string|null $prepend Effective declared native prepend path.
     * @param string $nativeLog Parent-owned native error-log destination.
     * @return array Strict command with application arguments unchanged.
     */
    private static function guardPhpCommand(array $command, &$prepend, $nativeLog): array
    {
        $guard = dirname(__DIR__) . '/strict-diagnostics.php';
        $hasPrepend = false;
        $inlineOptions = array('-r', '--run', '-B', '--process-begin', '-R', '--process-code', '-E', '--process-end');
        $valueOptions = array('-d', '--define', '-c', '--php-ini', '-z', '--zend-extension',
            '-t', '--docroot', '-S', '--server', '-f', '--file', '-F', '--process-file',
            '--rf', '--rc', '--re', '--rz', '--ri');
        for ($index = 1; isset($command[$index]); $index++) {
            $argument = $command[$index];
            if ($argument === '--' || $argument === '' || $argument[0] !== '-') {
                break;
            }
            if (in_array($argument, $valueOptions, true)) {
                if (($argument === '-d' || $argument === '--define') && isset($command[$index + 1])
                    && strpos($command[$index + 1], 'auto_prepend_file=') === 0) {
                    $hasPrepend = true;
                    $prepend = substr($command[$index + 1], strlen('auto_prepend_file='));
                }
                $index++;
                continue;
            }
            if (strpos($argument, '-dauto_prepend_file=') === 0 || strpos($argument, '--define=auto_prepend_file=') === 0) {
                $hasPrepend = true;
                $prepend = substr($argument, strpos($argument, 'auto_prepend_file=') + strlen('auto_prepend_file='));
                continue;
            }
            if (in_array($argument, $inlineOptions, true) && isset($command[$index + 1])) {
                $code = $command[++$index];
                $command[$index] = self::guardInlineCode($code, $guard);
                continue;
            }
            foreach ($inlineOptions as $option) {
                $prefix = strlen($option) === 2 ? $option : $option . '=';
                if (strpos($argument, $prefix) !== 0 || strlen($argument) <= strlen($prefix)) {
                    continue;
                }
                $code = substr($argument, strlen($prefix));
                $command[$index] = $prefix . self::guardInlineCode($code, $guard);
                break;
            }
        }
        // Native CLI HTML startup diagnostics can bypass stderr on PHP8.5.
        $flags = array('-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'log_errors=1', '-d', 'error_log=' . $nativeLog, '-d', 'html_errors=0');
        if (!$hasPrepend) {
            $prepend = $guard;
            $flags[] = '-d';
            $flags[] = 'auto_prepend_file=' . $guard;
        }
        // Keep startup settings authoritative after the original PHP options.
        array_splice($command, $index, 0, $flags);
        return $command;
    }

    /**
     * Require the canonical guard before any declared native primary prelude.
     *
     * @param string $prepend Effective original PHP prepend path.
     * @param array $bindings Declared owned input paths retained before validation.
     * @return void
     * @throws \RuntimeException When a prelude could execute without strict diagnostics.
     */
    private static function validatePrepend($prepend, array $bindings): void
    {
        $guard = dirname(__DIR__) . '/strict-diagnostics.php';
        if (is_file($prepend) && hash_file('sha256', $prepend) === hash_file('sha256', $guard)) {
            return;
        }
        if (isset($bindings['work']) && $prepend === $bindings['work'] . '/gate.php') {
            $expected = '<?php require ' . var_export($guard, true) . '; require '
                . var_export($bindings['work'] . '/prepend.php', true) . ';';
            if (is_file($prepend) && file_get_contents($prepend) === $expected) {
                return;
            }
        }
        throw new \RuntimeException('Native PHP prepend must use the canonical guard or an exact declared primary gate.');
    }

    /**
     * Install the native guard after required declarations without relocating inline code.
     *
     * @param string $code Original CLI code without an opening tag.
     * @param string $guard Canonical diagnostic bootstrap.
     * @return string Original inline source with a same-line guard statement.
     */
    private static function guardInlineCode($code, $guard): string
    {
        $tokens = \token_get_all('<?php ' . $code);
        $offset = \strlen($tokens[0][1]);
        $insertion = 0;
        $count = \count($tokens);
        for ($index = 1; $index < $count;) {
            $token = $tokens[$index];
            if (\is_array($token) && \in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                $offset += \strlen($token[1]);
                $index++;
                continue;
            }
            if (!\is_array($token) || !\in_array($token[0], array(T_DECLARE, T_NAMESPACE), true)) {
                break;
            }

            $declaration = $token[0];
            $namespaceName = false;
            $depth = 0;
            $complete = false;
            for (; $index < $count; $index++) {
                $part = $tokens[$index];
                $offset += \strlen(\is_array($part) ? $part[1] : $part);
                if (\is_array($part)) {
                    if ($declaration === T_NAMESPACE) {
                        if ($part[0] === T_NS_SEPARATOR && !$namespaceName) {
                            break 2;
                        }
                        if (!\in_array($part[0], array(T_NAMESPACE, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                            $namespaceName = true;
                        }
                    }
                    continue;
                }
                if ($part === '(') {
                    $depth++;
                }
                if ($part === ')') {
                    $depth--;
                }
                if ($depth !== 0 || !\in_array($part, array(';', '{', ':'), true)) {
                    continue;
                }
                $insertion = $offset - 6;
                $complete = true;
                $index++;
                if ($part !== ';') {
                    $emptyEnd = $declaration === T_DECLARE ? self::emptyDeclarationEnd($tokens, $index, $part) : null;
                    if ($emptyEnd === null) {
                        break 2;
                    }
                    for (; $index <= $emptyEnd; $index++) {
                        $token = $tokens[$index];
                        $offset += \strlen(\is_array($token) ? $token[1] : $token);
                    }
                    $insertion = $offset - 6;
                }
                break;
            }
            if (!$complete) {
                break;
            }
        }

        return \substr($code, 0, $insertion) . 'require_once ' . \var_export($guard, true) . ';'
            . \substr($code, $insertion);
    }

    /**
     * Skip an empty declare body that PHP7.4 permits before a namespace header.
     *
     * @param array $tokens Native inline tokens.
     * @param int $index First token inside the declaration body.
     * @param string $delimiter Opening brace or alternate-syntax colon.
     * @return int|null Closing token when no statement executes in the body.
     */
    private static function emptyDeclarationEnd(array $tokens, $index, $delimiter): ?int
    {
        while (isset($tokens[$index]) && \is_array($tokens[$index])
            && \in_array($tokens[$index][0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
            $index++;
        }
        if ($delimiter === '{') {
            return ($tokens[$index] ?? null) === '}' ? $index : null;
        }
        if (!isset($tokens[$index]) || !\is_array($tokens[$index]) || $tokens[$index][0] !== T_ENDDECLARE) {
            return null;
        }
        $index++;
        while (isset($tokens[$index]) && \is_array($tokens[$index])
            && \in_array($tokens[$index][0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
            $index++;
        }

        return ($tokens[$index] ?? null) === ';' ? $index : null;
    }

}
