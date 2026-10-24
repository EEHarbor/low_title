<?php
require_once dirname(__DIR__) . '/strict-diagnostics.php';
$archive = $argv[1];
$base = 'Low\\Title\\FluxCapacitor\\' . str_replace('/', '\\', $argv[2]);
$property = $argv[3];
$kind = $argv[4];
$root = dirname(__DIR__, 2);
$temporary = sys_get_temp_dir() . '/low-title-native-property-' . bin2hex(random_bytes(8));
mkdir($temporary . '/low_title/Conduit', 0700, true);
symlink($root . '/low_title/addon.json', $temporary . '/low_title/addon.json');
file_put_contents($temporary . '/low_title/Conduit/McpNav.php', '<?php');
register_shutdown_function(static function () use ($temporary) {
    unlink($temporary . '/low_title/addon.json');
    unlink($temporary . '/low_title/Conduit/McpNav.php');
    rmdir($temporary . '/low_title/Conduit');
    rmdir($temporary . '/low_title');
    rmdir($temporary);
});
define('BASEPATH', $root . '/tests/');
define('PATH_THIRD', $temporary . '/');
define('SYSPATH', rtrim(getenv('EE_SYSTEM_PATH') ?: '/Users/tomjaeger/Sites/ee_repo_2/system/', '/') . '/');
define('APPPATH', SYSPATH . 'ee/legacy/');
require SYSPATH . 'ee/ExpressionEngine/Service/Template/Variables/ModifiableTrait.php';
spl_autoload_register(static function ($class) use ($archive) {
    $prefix = 'Low\\Title\\';
    if (strpos($class, $prefix) === 0) {
        $file = 'phar://' . $archive . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require $file; }
    }
});
class_exists($base);
$member = '';
if (in_array($kind, array('public', 'protected', 'private'), true)) {
    $member = $kind . ' $' . $property . ' = "seed"; public function inspect() { return $this->' . $property . '; }';
}
if ($kind === 'magic') {
    $member = 'private $store = array(' . var_export($property, true) . ' => "seed"); public $calls = array(); public function &__get($name) { $this->calls[] = "get:".$name; return $this->store[$name]; } public function __set($name, $value) { $this->calls[] = "set:".$name; $this->store[$name] = $value; } public function inspect() { return $this->store[' . var_export($property, true) . ']; }';
}
if ($argv[2] === 'Base/Ft') { $member .= ' public function display_field($data) { return $data; }'; }
eval('class NativePropertyConsumer extends \\' . $base . ' { ' . $member . ' }');
$subject = (new ReflectionClass('NativePropertyConsumer'))->newInstanceWithoutConstructor();
$write = Closure::bind(static function ($subject, $property) { $subject->$property = 'changed'; return $subject->$property; }, null, $base);
$error = null;
try { $result = $write($subject, $property); } catch (Throwable $exception) { $error = array(get_class($exception), $exception->getMessage()); }
$value = method_exists($subject, 'inspect') ? $subject->inspect() : $subject->$property;
echo json_encode(array('error' => $error, 'value' => $value, 'magic' => property_exists($subject, 'calls') ? $subject->calls : array())), "\n";
