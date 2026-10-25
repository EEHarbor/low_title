<?php

namespace LowTitleTests;

require_once dirname(__DIR__, 2) . '/Support/NativeContract.php';

class NativeSettingsLifetimeTest extends TestCase
{
    /**
     * Preserve native temporary destruction, callee lifetime and public setter ownership.
     *
     * @return void
     */
    public function testNativeSettingsArgumentsKeepTheirOriginalLifetime(): void
    {
        foreach (array('encoded', 'decoded', 'row-hooks', 'access', 'setter', 'setter-db', 'setter-dtor', 'setter-db-dtor') as $mode) {
            $result = NativeContract::run(array(dirname(__DIR__, 2) . '/scripts/settings-lifetime.php', PATH_THIRD . 'low_title/low_title.phar', $mode));
            self::assertSame(0, $result['exit'], $result['stdout'] . $result['stderr']);
            self::assertSame('', $result['stderr']);
            $value = json_decode($result['stdout'], true);
            if ($mode === 'encoded' || $mode === 'decoded') {
                self::assertTrue($value['value']);
                self::assertSame(array('convert:' . $mode, 'destroy:' . $mode, 'hydrate'), $value['events']);
                self::assertSame(array(), $value['error']);
                continue;
            }
            if ($mode === 'row-hooks') {
                self::assertSame(array(array('kept' => 7), array('kept' => 7), array('kept' => 7)), $value['value']);
                self::assertSame(array(), $value['error']);
                continue;
            }
            if ($mode === 'access') {
                self::assertTrue($value['value']);
                self::assertSame(array('assign', 'write', 'destroy:key', 'destroy:value'), $value['events']);
                self::assertSame(array(), $value['error']);
                continue;
            }
            self::assertSame(array('convert:value', 'write', 'destroy:value'), $value['events']);
            self::assertSame(array(base64_encode(serialize('aXc'))), $value['writes']);
            $expected = strpos($mode, 'dtor') !== false ? array('dtor') : array();
            if (strpos($mode, 'db') !== false) { $expected[] = 'db'; }
            sort($expected);
            sort($value['error']);
            self::assertSame($expected, $value['error']);
        }
    }
    /**
     * Preserve optional false-like components and distinct meaningful or escaped key parts.
     *
     * @return void
     */
    public function testActualCacheKeysRetainOptionalAliasesAndCollisionIsolation(): void
    {
        $static = '\\Low\\Title\\FluxCapacitor\\Conduit\\StaticCache';
        $persistent = '\\Low\\Title\\FluxCapacitor\\Conduit\\PersistentCache';
        foreach (array($static, $persistent) as $cache) {
            foreach (array(array(), 0.0, -0.0, null, false, '') as $optional) {
                $static::clear();
                try {
                    $cache::set(array('entry', $optional), array('kept' => 7));
                    self::assertSame(array('kept' => 7), $cache::get('entry'));
                    $cache::set(array('entry', '0'), 'zero');
                    self::assertSame('zero', $cache::get('entry:0'));
                    self::assertSame(array('kept' => 7), $cache::get('entry'));
                } finally {
                    $cache::delete('entry');
                    $cache::delete('entry:0');
                    $static::clear();
                }
            }
            foreach (array(false, true) as $reverse) {
                $keys = array(array('a:b', 'c'), 'a\\:b:c');
                if ($reverse) { $keys = array_reverse($keys); }
                try {
                    $cache::set($keys[0], 'first');
                    $cache::set($keys[1], 'second');
                    if ($cache === $persistent) { $static::clear(); }
                    self::assertSame('first', $cache::get($keys[0]));
                    self::assertSame('second', $cache::get($keys[1]));
                } finally {
                    $cache::delete($keys[0]);
                    $cache::delete($keys[1]);
                    $static::clear();
                }
            }
        }
    }

}
