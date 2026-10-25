<?php

namespace LowTitleTests;

class NativeContract
{
    /**
     * Execute one actual native API child within a unique owned temporary directory.
     *
     * @param array $arguments PHP script arguments or an owned inline control.
     * @param array $bindings Explicit owned input paths, never diagnostic authority.
     * @return array Exit status and separate output streams.
     * @throws \RuntimeException When the child cannot start or be reaped.
     */
    public static function run(array $arguments, array $bindings = array()): array
    {
        $root = dirname(__DIR__, 2);
        $directory = sys_get_temp_dir() . '/low-title-contract-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        try {
            $command = array_merge(array(PHP_BINARY, '-d', 'sys_temp_dir=' . $directory), $arguments);
            return Process::run($command, $root, array_merge(getenv(), array('TMPDIR' => $directory, 'LOW_TITLE_BRANCH_REPORT' => '', 'LOW_TITLE_COVERAGE_SOURCE' => '')), 2.0, array_merge(array('work' => $directory), $bindings));
        } finally {
            self::removeDirectory($directory);
        }
    }

    /**
     * Remove only the owned child tree without traversing symbolic links.
     *
     * @param string $directory Owned temporary directory.
     * @return void
     */
    private static function removeDirectory($directory): void
    {
        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
            if ($file->isDir() && !$file->isLink()) {
                self::removeDirectory($file->getPathname());
                continue;
            }
            unlink($file->getPathname());
        }
        rmdir($directory);
    }
}
