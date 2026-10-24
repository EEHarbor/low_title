<?php

require_once dirname(__DIR__) . '/bootstrap.php';
require_once PATH_THIRD . 'low_title/serialization.php';
\Low\Title\FluxCapacitor\Conduit\StaticCache::put('app_settings', array('version' => '1.2.3'));

class LowTitleNativeCallback
{
    public static $calls = 0;
    public static $mode;

    /**
     * Record native hydration and raise the requested owned callback control.
     *
     * @return void
     * @throws RuntimeException When the ordinary exception control is selected.
     */
    public static function run(): void
    {
        self::$calls++;
        if (self::$mode === 'exception') {
            throw new RuntimeException('owned malformed callback exception');
        }
        if (self::$mode === 'diagnostic') {
            @trigger_error('owned malformed callback diagnostic', E_USER_DEPRECATED);
        }
    }

    /**
     * Exercise native deferred legacy hydration.
     *
     * @return void
     */
    public function __wakeup(): void
    {
        self::run();
    }
}

class LowTitleNativeModern
{
    /**
     * Exercise native deferred modern hydration.
     *
     * @param array $data Stored object fields.
     * @return void
     */
    public function __unserialize(array $data): void
    {
        LowTitleNativeCallback::run();
    }
}

$caller = $argv[1];
$tail = $argv[2];
LowTitleNativeCallback::$mode = $argv[3];
$class = $argv[4] === 'modern' ? LowTitleNativeModern::class : LowTitleNativeCallback::class;
$wire = 'a:3:{i:0;S:1:"\41";i:1;' . serialize(new $class()) . 'i:2;' . $tail . '}';
$probe = static function () {};
$previous = set_error_handler($probe);
restore_error_handler();
$value = null;
$error = null;
$cache = 'Low\Title\FluxCapacitor\Conduit\PersistentCache';
try {
    if ($caller === 'decoder') {
        $value = \Low\Title\SerializedData::decode($wire, $valid);
    }
    if ($caller === 'global') {
        ee()->db->results = array(array(array('settings' => base64_encode($wire))));
        $value = (new \Low\Title\FluxCapacitor\Conduit\GlobalFieldSettings())->getSettings();
    }
    if ($caller === 'persistent') {
        $cache::set('owned-native-malformed', array());
        file_put_contents(PATH_CACHE . 'low_title/' . sha1('owned-native-malformed'), $wire);
        \Low\Title\FluxCapacitor\Conduit\StaticCache::clear();
        $value = $cache::get('owned-native-malformed');
    }
} catch (Throwable $exception) {
    $error = array(get_class($exception), $exception->getMessage());
} finally {
    if ($caller === 'persistent') {
        $cache::delete('owned-native-malformed');
    }
    $after = set_error_handler($probe);
    restore_error_handler();
}
echo json_encode(array('calls' => LowTitleNativeCallback::$calls, 'error' => $error, 'handler_restored' => $previous === $after, 'value' => serialize($value), 'wire' => $wire)), "\n";
