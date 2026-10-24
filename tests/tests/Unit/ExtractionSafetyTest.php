<?php

namespace LowTitleTests;

class ExtractionSafetyTest extends TestCase
{
    /**
     * Return shared-container and HTTP sibling paths that must stay outside extraction.
     *
     * @return array
     */
    public static function unsafePaths()
    {
        return array(array('container-link'), array('broken-container-link'), array('container-file'), array('container-readonly'), array('root-link'), array('http-sibling'));
    }

    /**
     * Reject parent links and canonical HTTP siblings without changing their files.
     *
     * @dataProvider unsafePaths
     * @param string $case Unsafe extraction boundary.
     * @return void
     */
    public function testOutsideFilesArePreserved($case)
    {
        $directory = sys_get_temp_dir() . '/low-title-extraction-boundary-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        mkdir($directory . '/temp', 0700);
        mkdir($directory . '/outside', 0700);
        file_put_contents($directory . '/outside/sentinel', 'owned outside target');
        if ($case === 'container-link') {
            mkdir($directory . '/outside/low_title', 0700);
            file_put_contents($directory . '/outside/low_title/sentinel', 'owned nested target');
            symlink($directory . '/outside', $directory . '/temp/pharextract');
        }
        if ($case === 'broken-container-link') {
            symlink($directory . '/outside/missing', $directory . '/temp/pharextract');
        }
        if ($case === 'container-file') {
            file_put_contents($directory . '/temp/pharextract', 'occupied container');
        }
        if ($case === 'container-readonly') {
            mkdir($directory . '/temp/pharextract', 0555);
        }
        if ($case === 'root-link') {
            mkdir($directory . '/temp/pharextract', 0700);
            symlink($directory . '/outside', $directory . '/temp/pharextract/low_title');
        }
        if ($case === 'http-sibling') {
            mkdir($directory . '/temp/pharextract', 0700);
            mkdir($directory . '/temp/pharextract/low_title-outside', 0700);
            file_put_contents($directory . '/temp/pharextract/low_title-outside/sentinel.txt', 'OWNED_HTTP_SECRET');
        }
        $root = dirname(__DIR__, 3);
        $command = array(PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=stderr', '-d', 'display_startup_errors=1', '-d', 'sys_temp_dir=' . $directory . '/temp', $root . '/tests/scripts/extraction-safety.php', $root . '/low_title/low_title.phar', $case);
        try {
            $result = Process::run($command, $root, array_merge(getenv(), array('TMPDIR' => $directory . '/temp', 'LOW_TITLE_BRANCH_REPORT' => '', 'LOW_TITLE_COVERAGE_SOURCE' => '')));
            self::assertFalse($result['timed_out']);
            self::assertSame('', $result['stderr']);
            self::assertStringNotContainsString('UNSAFE_RETURN', $result['stdout']);
            self::assertSame('owned outside target', file_get_contents($directory . '/outside/sentinel'));
            if ($case === 'container-link') {
                self::assertSame('Could not locate temporary directory to extract phar', $result['stdout']);
                self::assertTrue(is_link($directory . '/temp/pharextract'));
                self::assertSame('owned nested target', file_get_contents($directory . '/outside/low_title/sentinel'));
                self::assertSame(array('sentinel'), array_values(array_diff(scandir($directory . '/outside/low_title'), array('.', '..'))));
            }
            if (in_array($case, array('broken-container-link', 'container-file', 'container-readonly'), true)) {
                self::assertSame('Could not locate temporary directory to extract phar', $result['stdout']);
            }
            if ($case === 'broken-container-link') {
                self::assertTrue(is_link($directory . '/temp/pharextract'));
                self::assertDirectoryDoesNotExist($directory . '/outside/missing');
            }
            if ($case === 'container-file') {
                self::assertSame('occupied container', file_get_contents($directory . '/temp/pharextract'));
            }
            if ($case === 'root-link') {
                self::assertSame('SAFE_RETURN', $result['stdout']);
                self::assertFalse(is_link($directory . '/temp/pharextract/low_title'));
                self::assertFileExists($directory . '/temp/pharextract/low_title/index.php');
                self::assertSame(array('sentinel'), array_values(array_diff(scandir($directory . '/outside'), array('.', '..'))));
            }
            if ($case === 'http-sibling') {
                self::assertStringContainsString('File Not Found', $result['stdout']);
                self::assertStringNotContainsString('OWNED_HTTP_SECRET', $result['stdout']);
                self::assertSame('OWNED_HTTP_SECRET', file_get_contents($directory . '/temp/pharextract/low_title-outside/sentinel.txt'));
            }
        } finally {
            if ($case === 'container-readonly') {
                chmod($directory . '/temp/pharextract', 0700);
            }
            $this->removeDirectory($directory);
            self::assertDirectoryDoesNotExist($directory);
        }
    }

    /**
     * Remove only the owned fixture while preserving directory-link targets.
     *
     * @param string $directory Owned fixture path.
     * @return void
     */
    private function removeDirectory($directory)
    {
        foreach (new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS) as $file) {
            if ($file->isDir() && !$file->isLink()) {
                $this->removeDirectory($file->getPathname());
                continue;
            }
            unlink($file->getPathname());
        }
        rmdir($directory);
    }
}
