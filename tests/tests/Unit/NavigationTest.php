<?php

namespace LowTitleTests;

class NavigationTest extends TestCase
{
    /**
     * Preserve each URL service's captured request and independent route objects.
     *
     * @return void
     */
    public function testUrlFactoryRetainsItsInitialRequest()
    {
        require_once dirname(__DIR__, 2) . '/Support/Navigation.php';
        $this->environment->uri = new Uri;
        $this->environment->uri->path = 'cp/first';
        $factory = new NavigationUrlFactory($this->environment->uri->uri_string());
        $this->environment->uri->path = 'cp/second';
        $first = $factory->make('first');
        $second = $factory->make('second');
        $again = $factory->make('first');

        $this->assertNotSame($first, $second);
        $this->assertNotSame($first, $again);
        $this->assertSame('first', $first->path);
        $this->assertSame('second', $second->path);
        $this->assertTrue($first->isTheRequestedURI());
        $this->assertFalse($second->isTheRequestedURI());
        $this->assertTrue($again->isTheRequestedURI());
        $header = (new NavigationSidebar)->addHeader('First');
        $this->assertSame($header, $header->withUrl($first));
        $this->assertSame('active ', $header->class);
        $this->assertSame($header, $header->withUrl($second));
        $this->assertSame('active ', $header->class);
        $replacement = new NavigationUrlFactory($this->environment->uri->uri_string());
        $this->assertTrue($replacement->make('second')->isTheRequestedURI());
        $this->assertFalse($replacement->make('first')->isTheRequestedURI());
    }

}
