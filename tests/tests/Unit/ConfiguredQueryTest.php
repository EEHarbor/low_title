<?php

namespace LowTitleTests;

use Low\Title\FluxCapacitor\Conduit\StaticCache;

class ConfiguredQueryTest extends TestCase
{
    /**
     * Start each configured-query context with an independent request cache.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        StaticCache::clear();
    }

    /**
     * Restore the request cache before returning the caller's EE environment.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        StaticCache::clear();
        parent::tearDown();
    }

    /**
     * Keep configured initial metadata separate from facade and per-query caches.
     *
     * @return void
     */
    public function testConfiguredDefaultsSurviveFacadeRemovalAndReplacement()
    {
        $backend = $this->environment->db;
        $initial = array('table_names' => array('exp_initial'), 'unrelated' => 'keep');
        $backend->initialDataCache = $initial;
        $backend->data_cache = array('table_names' => array('exp_facade'));
        $first = ee('db');
        $this->assertSame($initial, $first->data_cache);
        unset($first->data_cache['table_names']);

        $this->environment->remove('db');
        $second = ee('db');
        $replacement = new Database;
        $replacement->initialDataCache = array('replacement' => true);
        $this->environment->set('db', $replacement);
        $third = ee('db');

        $this->assertNotSame($first, $second);
        $this->assertNotSame($second, $third);
        $this->assertSame($initial, $second->data_cache);
        $this->assertSame($initial, $third->data_cache);
        $this->assertSame(array('unrelated' => 'keep'), $first->data_cache);
        $this->assertSame($initial, $backend->initialDataCache);
        $this->assertSame(array('table_names' => array('exp_facade')), $backend->data_cache);
        $this->assertSame($replacement, $this->environment->db);
        $this->assertSame(array(), $replacement->data_cache);
    }

}
