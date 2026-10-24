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
     * @param string $name Setting key.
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
