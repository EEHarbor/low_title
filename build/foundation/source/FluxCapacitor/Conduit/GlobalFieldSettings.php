<?php

namespace Low\Title\FluxCapacitor\Conduit;

use Low\Title\FluxCapacitor\FluxCapacitor;

// Retain legacy subclass visibility and magic storage for undeclared fields.
#[\AllowDynamicProperties]
class GlobalFieldSettings
{

    public function __construct($fieldtype_name=null)
    {
        $this->flux = new FluxCapacitor;
        $this->fieldtype_name = $fieldtype_name ?: $this->flux->shortname;
    }

    /**
     * Read array/string offsets or invoke the native ArrayAccess getter directly.
     *
     * @param mixed $name Native setting offset.
     * @return mixed Setting value or null when an array key is absent.
     * @throws \Throwable When a stored callback or native getter fails.
     */
    public function getSetting($name)
    {
        $ftSettings = $this->getSettings();
        if (!$ftSettings) {
            return null;
        }
        if ($ftSettings instanceof \ArrayAccess) {
            return $ftSettings[$name];
        }

        if (!is_array($ftSettings) && !is_string($ftSettings)) {
            return null;
        }

        if (is_array($ftSettings) && is_float($name)) {
            $name = self::nativeArrayKey($name);
        }

        return isset($ftSettings[$name]) ? $ftSettings[$name] : null;
    }

    /**
     * Read a persisted fieldtype dictionary while preserving valid legacy storage.
     *
     * @return mixed Native saved settings, an empty array, or null without a row.
     * @throws \Throwable When a stored object callback or external diagnostic handler throws.
     */
    public function getSettings()
    {
        $ftSettingsQuery = ee()->db->select('settings')
            ->where('name', $this->fieldtype_name)
            ->get('fieldtypes');

        if ((bool) $ftSettingsQuery->num_rows()) {
            require_once PATH_THIRD . 'low_title/serialization.php';
            $encoded = $ftSettingsQuery->row('settings');
            $stored = is_string($encoded) ? base64_decode($encoded) : false;
            $decoded = is_string($stored) ? \Low\Title\SerializedData::decode($stored) : false;
            $ftSettings = $decoded ?: array();
        } else {
            return null;
        }

        return $ftSettings;
    }

    /**
     * Preserve accepted byte writes and ordinary-array numeric key semantics.
     *
     * @param mixed $key Native setting offset.
     * @param mixed $value Setting value.
     * @return bool Whether a settings row was available for updating.
     * @throws \Throwable When an invalid carrier or a native callback fails.
     */
    public function updateSetting($key, $value)
    {
        $ftSettings = $this->getSettings();
        if ($ftSettings === null) {
            return false;
        }
        if (is_array($ftSettings) && is_float($key)) {
            $key = self::nativeArrayKey($key);
        }
        if (is_string($ftSettings) && (is_scalar($value) || is_resource($value)
            || (is_object($value) && method_exists($value, '__toString')))) {
            $value = (string) $value;
            if (strlen($value) > 1) {
                $value = $value[0];
            }
        }

        $ftSettings[$key] = $value;
        $settingsForDb = array('settings' => base64_encode(serialize($ftSettings)));
        ee()->db->where('name', $this->fieldtype_name)
            ->update('fieldtypes', $settingsForDb);

        return true;
    }

    /**
     * Retain native signed-word offsets without casting nonfinite or oversized floats.
     *
     * @param float $key Native ordinary-array offset.
     * @return int The signed machine-word key used by native arrays.
     */
    private static function nativeArrayKey($key)
    {
        if (!is_finite($key)) {
            return 0;
        }

        $width = 2.0 ** (PHP_INT_SIZE * 8);
        $half = $width / 2;
        $key = fmod($key, $width);
        if ($key >= $half) {
            $key -= $width;
        }
        if ($key < -$half) {
            $key += $width;
        }

        return (int) $key;
    }
}
