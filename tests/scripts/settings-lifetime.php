<?php

require_once dirname(__DIR__) . '/strict-diagnostics.php';
define('BASEPATH', __DIR__);
$mode = $argv[2];
$events = array();
$ready = false;
$writes = array();

class LifetimeValue
{
    public $ready;

    /**
     * Observe whether the original temporary argument was released before hydration.
     *
     * @return void
     */
    public function __wakeup(): void
    {
        $GLOBALS['events'][] = 'hydrate';
        $this->ready = $GLOBALS['ready'];
    }
}

class LifetimeArgument
{
    private $role;
    private $text;

    /**
     * Own one original argument without introducing a second external reference.
     *
     * @param string $role Native argument identity.
     * @param string $text Native conversion bytes.
     */
    public function __construct($role, $text)
    {
        $this->role = $role;
        $this->text = $text;
    }

    /**
     * Convert only when the native operation requires it.
     *
     * @return string
     */
    public function __toString()
    {
        $GLOBALS['events'][] = 'convert:' . $this->role;
        return $this->text;
    }

    /**
     * Retain native destruction order, including an exception after a database write.
     *
     * @throws RuntimeException In the explicit destructor-failure control.
     */
    public function __destruct()
    {
        $GLOBALS['events'][] = 'destroy:' . $this->role;
        $GLOBALS['ready'] = true;
        if ($this->role === 'value' && strpos($GLOBALS['mode'], 'dtor') !== false) {
            throw new RuntimeException('dtor');
        }
    }
}

class LifetimeAccess implements ArrayAccess
{
    /**
     * Keep native direct offset dispatch available.
     *
     * @param mixed $key Original offset.
     * @return bool
     */
    public function offsetExists($key): bool { return true; }
    /**
     * Return the computed native default.
     *
     * @param mixed $key Original offset.
     * @return mixed
     */
    #[ReturnTypeWillChange]
    public function offsetGet($key) { return null; }
    /**
     * Observe assignment without retaining either original argument.
     *
     * @param mixed $key Original offset.
     * @param mixed $value Original value.
     * @return void
     */
    public function offsetSet($key, $value): void { $GLOBALS['events'][] = 'assign'; }
    /**
     * Leave the owned fixture empty after a native unset.
     *
     * @param mixed $key Original offset.
     * @return void
     */
    public function offsetUnset($key): void {}
}

class LifetimeDatabase
{
    /**
     * Retain the original selected column.
     *
     * @param string $field Original column.
     * @return self
     */
    public function select($field) { return $this; }
    /**
     * Retain the original native where operation.
     *
     * @param string $field Original column.
     * @param mixed $value Original predicate value.
     * @return self
     */
    public function where($field, $value) { return $this; }
    /**
     * Return this owned fieldtype row query.
     *
     * @param string $table Original table.
     * @return self
     */
    public function get($table) { return $this; }
    /**
     * Expose one native fieldtype settings row.
     *
     * @return int
     */
    public function num_rows() { return 1; }

    /**
     * Return an original temporary row carrier or register a hook after resolution.
     *
     * @param string $field Original row column.
     * @return mixed Native database carrier.
     */
    public function row($field)
    {
        $mode = $GLOBALS['mode'];
        if ($mode === 'encoded') {
            return new LifetimeArgument('encoded', base64_encode($GLOBALS['wire']));
        }
        if ($mode === 'row-hooks' && !function_exists('Low\\Title\\FluxCapacitor\\Conduit\\unserialize')) {
            eval('namespace Low\\Title\\FluxCapacitor\\Conduit; function unserialize($value) { return array("kept" => 99); } function base64_decode($value) { return "late"; }');
        }
        return base64_encode($GLOBALS['wire']);
    }

    /**
     * Record actual persisted bytes before an optional database exception.
     *
     * @param string $table Native table name.
     * @param array $data Serialized settings update.
     * @return bool
     * @throws RuntimeException In the explicit database-failure control.
     */
    public function update($table, $data)
    {
        $GLOBALS['events'][] = 'write';
        $GLOBALS['writes'][] = $data['settings'];
        if (strpos($GLOBALS['mode'], 'db') !== false) {
            throw new RuntimeException('db');
        }
        return true;
    }
}

/**
 * Supply only the native public getter/setter's database collaborator.
 *
 * @return object
 */
function ee()
{
    static $app;
    if ($app === null) { $app = (object) array('db' => new LifetimeDatabase()); }
    return $app;
}

$wire = serialize(new LifetimeValue());
if ($mode === 'decoded') {
    eval('namespace Low\\Title\\FluxCapacitor\\Conduit; function base64_decode($value) { return new \\LifetimeArgument("decoded", $GLOBALS["wire"]); }');
}
require 'phar://' . $argv[1] . '/FluxCapacitor/Conduit/GlobalFieldSettings.php';
$reflection = new ReflectionClass(Low\Title\FluxCapacitor\Conduit\GlobalFieldSettings::class);
$settings = $reflection->newInstanceWithoutConstructor();
$settings->fieldtype_name = 'low_title';
$error = array();
$value = null;
try {
    if (strpos($mode, 'setter') === 0) {
        $wire = serialize('abc');
        $value = $settings->updateSetting(1, new LifetimeArgument('value', 'X'));
    }
    if ($mode === 'access') {
        $wire = serialize(new LifetimeAccess());
        $value = $settings->updateSetting(new LifetimeArgument('key', 'key'), new LifetimeArgument('value', 'value'));
    }
    if ($mode === 'row-hooks') {
        $wire = serialize(array('kept' => 7));
        eval('class LifetimeChild extends \\Low\\Title\\FluxCapacitor\\Conduit\\GlobalFieldSettings {}');
        $child = (new ReflectionClass(LifetimeChild::class))->newInstanceWithoutConstructor();
        $child->fieldtype_name = 'low_title';
        $value = array($settings->getSettings(), $child->getSettings(), $settings->getSettings());
    }
    if ($mode === 'encoded' || $mode === 'decoded') {
        $value = $settings->getSettings()->ready;
    }
} catch (Throwable $exception) {
    try {
        recordLifetimeError($exception);
        // Releasing a native exception trace can itself release its original argument.
        unset($exception);
    } catch (Throwable $cleanupException) {
        recordLifetimeError($cleanupException);
        unset($cleanupException);
    }
}
echo json_encode(array('value' => $value, 'events' => $events, 'writes' => $writes, 'error' => array_keys($error)));

/**
 * Observe both native exception channels without retaining their original argument traces.
 *
 * @param Throwable $exception Native callback or database exception.
 * @return void
 */
function recordLifetimeError(Throwable $exception): void
{
    do {
        $GLOBALS['error'][$exception->getMessage()] = true;
        $exception = $exception->getPrevious();
    } while ($exception !== null);
}
