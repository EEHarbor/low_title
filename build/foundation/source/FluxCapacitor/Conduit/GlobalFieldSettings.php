<?php

namespace Low\Title\FluxCapacitor\Conduit;

use Low\Title\FluxCapacitor\FluxCapacitor;

class GlobalFieldSettings
{
    public $flux;
    public $fieldtype_name;

    public function __construct($fieldtype_name=null)
    {
        $this->flux = new FluxCapacitor;
        $this->fieldtype_name = $fieldtype_name ?: $this->flux->shortname;
    }

    /**
     * Read one fieldtype setting without diagnosing a missing key.
     *
     * @param string $name Setting name.
     * @return mixed Setting value or null when absent.
     * @throws \Throwable When a stored object callback or external diagnostic handler throws.
     */
    public function getSetting($name)
    {
        $ftSettings = $this->getSettings();
        if ($ftSettings) {
            return array_key_exists($name, $ftSettings) ? $ftSettings[$name] : null;
        }
        return null;
    }

    /**
     * Read a persisted fieldtype dictionary while preserving valid legacy storage.
     *
     * @return array|null Settings, or null when no fieldtype row exists.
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
            $decoded = is_string($stored) && strpos($stored, 'a:') === 0 ? \Low\Title\SerializedData::decode($stored) : false;
            $ftSettings = is_array($decoded) ? $decoded : array();
        } else {
            return null;
        }

        return $ftSettings;
    }

    public function updateSetting($key, $value)
    {
        $ftSettings = $this->getSettings();

        if (!is_null($ftSettings)) {
            $ftSettings[$key] = $value;
            $settingsForDb = array('settings' => base64_encode(serialize($ftSettings)));

            ee()->db->where('name', $this->fieldtype_name)
                ->update('fieldtypes', $settingsForDb);
        } else {
            return false;
        }

        return true;
    }
}
