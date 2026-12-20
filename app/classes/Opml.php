<?php

declare(strict_types=1);

class Opml
{
    /** OPML attribute (upper case, the XML parser folds case) => key of an entry */
    private const array MAP = [
        'URL'         => 'website',
        'HTMLURL'     => 'website',
        'TEXT'        => 'name',
        'TITLE'       => 'name',
        'XMLURL'      => 'feed',
        'DESCRIPTION' => 'description',
        'ISDOWN'      => 'isDown',
    ];

    private string $currentTag = '';

    public string $title = '';

    /** @var list<array<string, string>> */
    public array $entries = [];

    /**
     * @return list<array<string, string>>
     */
    public function parse(string $data): array
    {
        $parser = xml_parser_create('UTF-8');
        xml_set_element_handler($parser, $this->openTag(...), $this->closeTag(...));
        xml_set_character_data_handler($parser, $this->cData(...));

        xml_parse($parser, $data);
        unset($parser); // frees it

        return $this->entries;
    }

    /**
     * @param array<string, string> $attrs
     */
    private function openTag(XMLParser $parser, string $tag, array $attrs): void
    {
        $this->currentTag = $tag;

        if ($tag === 'TITLE') {
            $this->title = '';
        }

        if ($tag === 'OUTLINE') {
            $i = count($this->entries);
            foreach (self::MAP as $attribute => $key) {
                if (isset($attrs[$attribute])) {
                    $this->entries[$i][$key] = $attrs[$attribute];
                }
            }
        }
    }

    private function closeTag(XMLParser $parser, string $tag): void
    {
        $this->currentTag = '';
    }

    private function cData(XMLParser $parser, string $cdata): void
    {
        // The parser gives the text in several parts, for example around "&amp;"
        if ($this->currentTag === 'TITLE') {
            $this->title .= $cdata;
        }
    }

    /**
     * Keep only what an entry of the OPML can contain, as strings. The website
     * is shown as a link, it can only be a web address.
     *
     * @param  array<mixed> $person Entry coming from a form
     * @return array<string, string>
     */
    public static function cleanEntry(array $person): array
    {
        $clean = [];
        foreach (array_values(self::MAP) as $key) {
            $value = $person[$key] ?? '';
            $clean[$key] = is_scalar($value) ? (string) $value : '';
        }
        $clean['website'] = safe_url($clean['website'], '');
        $clean['feed'] = is_feed_url($clean['feed']) ? $clean['feed'] : '';

        return $clean;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @return list<array<string, string>>
     */
    public function getPeople(): array
    {
        return $this->entries;
    }
}
