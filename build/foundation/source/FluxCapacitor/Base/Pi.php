<?php
namespace Low\Title\FluxCapacitor\Base;

use Low\Title\FluxCapacitor\FluxCapacitor;

/**
 * EEHarbor Pi parent class
 *
 * @package         EEHarbor plugin Parent
 * @version         4.9.0
 * @author          Tom Jaeger <Tom@EEHarbor.com>
 * @link            https://eeharbor.com
 * @copyright       Copyright (c) 2018, Tom Jaeger/EEHarbor
 */

// Retain legacy subclass visibility and magic storage for undeclared fields.
#[\AllowDynamicProperties]
class Pi
{
    public $flux;


    public function __construct()
    {
        $this->flux = new FluxCapacitor;
        $this->version = $this->flux->getConfig('version');
    }

    /**
     * Read plugin metadata without an instance of the tag class.
     *
     * @return array Plugin metadata.
     */
    public static function info()
    {
        $flux = new FluxCapacitor;
        return array(
            'pi_name'           => $flux->getConfig('name'),
            'pi_version'        => $flux->getConfig('version'),
            'pi_author'         => 'EEHarbor',
            'pi_author_url'     => 'https://eeharbor.com',
            'pi_description'    => $flux->getConfig('description')
        );
    }
}
