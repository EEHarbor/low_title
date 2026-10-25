<?php

namespace LowTitleTests;

require_once dirname(__DIR__, 2) . '/Support/NativeContract.php';

class NativePropertyContractTest extends TestCase
{
    /**
     * Cover original plugin field ownership, including inherited dynamic storage.
     *
     * @return array
     */
    public static function pluginPropertyKinds(): array
    {
        return array(array('bare'), array('public'), array('protected'), array('private'), array('magic'));
    }

    /**
     * Retain consumer visibility and native magic dispatch for plugin return values.
     *
     * @dataProvider pluginPropertyKinds
     * @param string $kind Consumer storage contract.
     * @return void
     */
    public function testPluginReturnPropertyContracts($kind): void
    {
        $root = dirname(__DIR__, 3);
        $result = NativeContract::run(array($root . '/tests/scripts/plugin-property-contract.php', $root, $kind));
        self::assertSame(0, $result['exit'], $result['stdout'] . $result['stderr']);
        self::assertSame('', $result['stderr']);
        self::assertSame(array('value' => 'owned', 'reads' => $kind === 'magic' ? array('return_data') : array()), json_decode($result['stdout'], true));
    }

    /**
     * Cover every property introduced into the generic4.9 hierarchy by the held candidate.
     *
     * @return array
     */
    public static function properties(): array
    {
        return array(array('Base/Ext', 'description'), array('Base/Ext', 'docs_url'), array('Base/Ext', 'name'), array('Base/Ext', 'version'), array('Base/Ft', 'GlobalFieldSettings'), array('Base/Ft', 'version'), array('Base/Mcp', 'data'), array('Base/Mcp', 'nav'), array('Base/Mcp', 'version'), array('Base/Mod', 'version'), array('Base/Pi', 'version'), array('Base/Tab', 'version'), array('Base/Upd', 'module_name'), array('Base/Upd', 'version'), array('Conduit/GlobalFieldSettings', 'fieldtype_name'), array('Conduit/GlobalFieldSettings', 'flux'), array('Conduit/McpNav', 'flux'), array('Conduit/Version', 'flux'));
    }

    /**
     * Preserve native visibility, dynamic writes and inherited magic for legacy consumers.
     *
     * @dataProvider properties
     * @param string $member Actual distributed class.
     * @param string $property Native storage slot.
     * @return void
     */
    public function testNativePropertyContracts($member, $property): void
    {
        foreach (array('bare', 'public', 'protected', 'private', 'magic') as $kind) {
            $result = NativeContract::run(array(dirname(__DIR__, 2) . '/scripts/property-contract.php', PATH_THIRD . 'low_title/low_title.phar', $member, $property, $kind));
            self::assertSame(0, $result['exit'], $result['stdout'] . $result['stderr']);
            self::assertSame('', $result['stderr']);
            $value = json_decode($result['stdout'], true);
            self::assertIsArray($value);
            if ($kind === 'private') {
                self::assertSame(array('Error', 'Cannot access private property NativePropertyConsumer::$' . $property), $value['error']);
                self::assertSame('seed', $value['value']);
                continue;
            }
            self::assertNull($value['error']);
            self::assertSame('changed', $value['value']);
            self::assertSame($kind === 'magic' ? array('set:' . $property, 'get:' . $property) : array(), $value['magic']);
        }
    }
}
