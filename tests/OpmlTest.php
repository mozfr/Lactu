<?php

use PHPUnit\Framework\TestCase;

class OpmlTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'opml');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        @unlink($this->file . '.bak');
    }

    public function test_parse_reads_the_title_and_the_feeds(): void
    {
        $opml = new Opml();
        $entries = $opml->parse(<<<'XML'
            <?xml version="1.0"?>
            <opml version="1.1">
              <head><title>My people</title></head>
              <body>
                <outline text="Alice" htmlUrl="http://alice.example/" xmlUrl="http://alice.example/feed" isDown=""/>
                <outline title="Bob" url="http://bob.example/" xmlUrl="http://bob.example/feed" isDown="1"/>
              </body>
            </opml>
            XML);

        $this->assertSame('My people', $opml->getTitle());
        $this->assertCount(2, $entries);
        $this->assertSame($entries, $opml->getPeople());
        $this->assertEquals([
            'name'    => 'Alice',
            'website' => 'http://alice.example/',
            'feed'    => 'http://alice.example/feed',
            'isDown'  => '',
        ], $entries[0]);
        $this->assertSame('Bob', $entries[1]['name']);
        $this->assertSame('http://bob.example/', $entries[1]['website']);
        $this->assertSame('1', $entries[1]['isDown']);
    }

    public function test_save_and_load_round_trip(): void
    {
        $opml = new Opml();
        $opml->title = 'Planet & co';
        $opml->entries = [
            ['name' => 'Alice "A" <a>', 'website' => 'http://a.example/?x=1&y=2', 'feed' => 'http://a.example/feed', 'isDown' => ''],
            // Missing keys must not break the file
            ['feed' => 'http://b.example/feed'],
        ];

        OpmlManager::save($opml, $this->file);
        $loaded = OpmlManager::load($this->file);

        $this->assertSame('Planet & co', $loaded->getTitle());
        $this->assertCount(2, $loaded->entries);
        $this->assertSame('Alice "A" <a>', $loaded->entries[0]['name']);
        $this->assertSame('http://a.example/?x=1&y=2', $loaded->entries[0]['website']);
        $this->assertSame('http://b.example/feed', $loaded->entries[1]['feed']);
        $this->assertSame('', $loaded->entries[1]['name']);
    }

    public function test_load_ignores_a_byte_order_mark(): void
    {
        file_put_contents(
            $this->file,
            "\xEF\xBB\xBF" . '<?xml version="1.0"?><opml version="1.1"><head><title>T</title></head>'
            . '<body><outline text="A" xmlUrl="http://a.example/feed"/></body></opml>'
        );

        $this->assertSame('http://a.example/feed', OpmlManager::load($this->file)->entries[0]['feed']);
    }

    public function test_load_a_missing_file_throws(): void
    {
        $this->expectException(Exception::class);
        OpmlManager::load($this->file . '.missing');
    }

    public function test_backup_copies_the_file(): void
    {
        file_put_contents($this->file, 'data');
        OpmlManager::backup($this->file);

        $this->assertSame('data', file_get_contents($this->file . '.bak'));
    }
}
