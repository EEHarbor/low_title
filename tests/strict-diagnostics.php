<?php

final class LowTitleDiagnostics
{
    private static $diagnostics = array();

    /**
     * Retain every diagnostic before throwing so catching cannot erase it.
     *
     * @param int $severity PHP diagnostic level.
     * @param string $message Diagnostic text.
     * @param string $file Source file.
     * @param int $line Source line.
     * @return void
     * @throws ErrorException
     */
    public static function handle($severity, $message, $file, $line): void
    {
        self::$diagnostics[] = array($severity, $message, $file, $line);
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    /**
     * Count process-owned receipts without exposing mutable state.
     *
     * @return int
     */
    public static function count(): int
    {
        return count(self::$diagnostics);
    }

    /**
     * Reject diagnostic-bearing execution after application exception handling.
     *
     * @return void
     */
    public static function finish(): void
    {
        if (!self::$diagnostics) {
            return;
        }
        foreach (self::$diagnostics as $diagnostic) {
            file_put_contents('php://stderr', 'LOW_TITLE_DIAGNOSTIC ' . json_encode($diagnostic) . "\n");
        }
        exit(70);
    }
}

error_reporting(-1);
set_error_handler(array(LowTitleDiagnostics::class, 'handle'), E_ALL);
register_shutdown_function(array(LowTitleDiagnostics::class, 'finish'));
$identityPath = getenv('LOW_TITLE_RUNTIME_IDENTITIES');
if ($identityPath) {
    file_put_contents($identityPath, json_encode(array('pid' => getmypid(), 'binary' => PHP_BINARY, 'version' => PHP_VERSION, 'error_reporting' => error_reporting(), 'display_errors' => ini_get('display_errors'), 'display_startup_errors' => ini_get('display_startup_errors'), 'entry' => $_SERVER['SCRIPT_FILENAME'] ?? null)) . "\n", FILE_APPEND | LOCK_EX);
}
