<?php

use PHPUnit\Framework\TestCase;

/**
 * The classes are strictly typed: values that come from a YAML file or from
 * an OPML file are strings, they must be turned into the declared types.
 */
class TypedClassesTest extends TestCase
{
    public function test_config_values_read_from_yaml_are_cast_to_the_declared_types(): void
    {
        $conf = new PlanetConfig([
            'url'        => 'http://example.org/',
            'refresh'    => '120',
            'cache'      => '5',
            'items'      => '7',
            'categories' => null,
            'debug'      => 1,
        ]);

        $this->assertSame(120, $conf->getCacheTimeout());
        $this->assertSame(5, $conf->getOutputTimeout());
        $this->assertSame(7, $conf->getMaxDisplay());
        $this->assertSame('', $conf->getCategories());
        $this->assertTrue($conf->getDebug());
        $this->assertSame('http://example.org/', $conf->getUrl());
    }

    public function test_config_without_defaults_does_not_break_the_getters(): void
    {
        $conf = new PlanetConfig([], false);

        $this->assertSame(240, $conf->getCacheTimeout());
        $this->assertSame('', $conf->getName());
        $this->assertFalse($conf->getDebug());
    }

    public function test_planet_error_levels(): void
    {
        $this->assertSame('warning: careful', (new PlanetError(2, 'careful'))->toString());
        $this->assertSame('error / boom', (new PlanetError(3, 'boom'))->toString('%1$s / %2$s'));
    }

    public function test_planet_error_is_immutable(): void
    {
        $error = new PlanetError(1, 'foo');

        $this->expectException(Error::class);
        $error->message = 'bar';
    }

    public function test_load_opml_builds_feeds_even_when_attributes_are_missing(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'opml');
        file_put_contents($file, '<?xml version="1.0"?><opml version="1.1"><head/><body>'
            . '<outline xmlUrl="http://a.example/feed"/>'
            . '<outline text="B" htmlUrl="http://b.example/" xmlUrl="http://b.example/feed" isDown="1"/>'
            . '</body></opml>');

        $planet = new Planet();
        $this->assertSame(2, $planet->loadOpml($file));
        unlink($file);

        [$a, $b] = $planet->getPeople();
        $this->assertSame('', $a->getName());
        $this->assertFalse($a->getIsDown());
        $this->assertSame('http://a.example/feed', $a->getFeed());
        $this->assertTrue($b->getIsDown());
        $this->assertSame('B', $b->getName());
        $this->assertSame(PlanetFeed::TIMEOUT, $b->timeout);
    }

    public function test_loading_a_missing_opml_reports_an_error(): void
    {
        $planet = new Planet();

        $this->assertSame(0, $planet->loadOpml('/does/not/exist.opml'));
        $this->assertCount(1, $planet->errors);
        $this->assertSame(3, $planet->errors[0]->level);
    }

    public function test_feeds_use_planet_items(): void
    {
        $feed = new PlanetFeed('n', 'http://localhost/feed.xml', '', false);

        $this->assertSame(
            PlanetItem::class,
            $feed->get_registry()->get_class(\SimplePie\Item::class)
        );
    }
}
