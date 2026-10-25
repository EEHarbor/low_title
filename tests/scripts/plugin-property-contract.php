<?php

require_once $argv[1] . '/tests/bootstrap.php';
$kind = $argv[2];
if ($kind === 'public') {
    class NativePluginPropertyConsumer extends Low_title { public $return_data = 'owned'; }
}
if ($kind === 'protected') {
    class NativePluginPropertyConsumer extends Low_title { protected $return_data = 'owned'; }
}
if ($kind === 'private') {
    class NativePluginPropertyConsumer extends Low_title { private $return_data = 'owned'; }
}
if ($kind === 'bare') {
    class NativePluginPropertyConsumer extends Low_title {}
}
if ($kind === 'magic') {
    class NativePluginPropertyConsumer extends Low_title
    {
        private $values = array('return_data' => 'owned');
        public $reads = array();

        /**
         * Keep native property reads attached to the consumer's own storage.
         *
         * @param string $name Requested legacy property.
         * @return mixed Reference to the saved native value.
         */
        public function &__get($name)
        {
            $this->reads[] = $name;
            return $this->values[$name];
        }
    }
}
$plugin = (new ReflectionClass(NativePluginPropertyConsumer::class))->newInstanceWithoutConstructor();
if ($kind === 'bare') {
    $plugin->return_data = 'owned';
}
if ($kind === 'magic') {
    $value = $plugin->return_data;
} else {
    $property = new ReflectionProperty($plugin, 'return_data');
    if (PHP_VERSION_ID < 80100) {
        $property->setAccessible(true);
    }
    $value = $property->getValue($plugin);
}
echo json_encode(array('value' => $value, 'reads' => $kind === 'magic' ? $plugin->reads : array())), "\n";
