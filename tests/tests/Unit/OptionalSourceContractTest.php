<?php

namespace LowTitleTests;

class OptionalSourceContractTest extends TestCase
{
    /**
     * Exercise readable and unavailable optional add-on customizations.
     *
     * @return array
     */
    public static function optionalFiles(): array
    {
        return array(array('navigation', true), array('navigation', false), array('updater', true), array('updater', false));
    }

    /**
     * Skip unreadable optional files while preserving readable customization execution.
     *
     * @dataProvider optionalFiles
     * @param string $kind Native caller under test.
     * @param bool $readable Whether the optional file can be loaded.
     * @return void
     */
    public function testOptionalFilePermissions($kind, $readable): void
    {
        $root = dirname(__DIR__, 3);
        $arguments = array($root . '/tests/optional-source-contract.php', $root . '/low_title/low_title.phar', 'low_title', 'Low\Title', $kind, $readable ? 'readable' : 'unreadable');
        require_once $root . '/tests/Support/NativeContract.php';
        $result = NativeContract::run($arguments);
        $status = $result['exit']; $stdout = $result['stdout']; $stderr = $result['stderr'];
        self::assertSame(0, $status, $stdout . $stderr);
        self::assertSame('', $stderr);
        self::assertSame(array('readable' => $readable, 'optional_loaded' => $readable, 'result' => true), json_decode($stdout, true));
    }
}
