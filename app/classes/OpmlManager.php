<?php

declare(strict_types=1);

class OpmlManager
{
    public static function load(string $file): Opml
    {
        if (!file_exists($file)) {
            throw new Exception('OPML file not found!');
        }

        $opml = new Opml();

        $fileContent = file_get_contents($file);
        if ($fileContent === false) {
            throw new Exception('OPML file can not be read!');
        }

        // Remove BOM if needed
        if (str_starts_with($fileContent, "\xEF\xBB\xBF")) {
            $fileContent = substr($fileContent, 3);
        }

        $opml->parse($fileContent);

        return $opml;
    }

    public static function save(Opml $opml, string $file): void
    {
        $out = '<?xml version="1.0"?>' . "\n";
        $out .= '<opml version="1.1">' . "\n";
        $out .= '<head>' . "\n";
        $out .= '<title>' . htmlspecialchars($opml->getTitle()) . '</title>' . "\n";
        $out .= '<dateCreated>' . date('c') . '</dateCreated>' . "\n";
        $out .= '<dateModified>' . date('c') . '</dateModified>' . "\n";
        $out .= '</head>' . "\n";
        $out .= '<body>' . "\n";
        foreach ($opml->entries as $person) {
            $out .= '<outline text="' . htmlspecialchars($person['name'] ?? '', ENT_QUOTES)
                . '" htmlUrl="' . htmlspecialchars($person['website'] ?? '', ENT_QUOTES)
                . '" xmlUrl="' . htmlspecialchars($person['feed'] ?? '', ENT_QUOTES)
                . '" isDown="' . htmlspecialchars($person['isDown'] ?? '', ENT_QUOTES) . '"/>' . "\n";
        }
        $out .= '</body>' . "\n";
        $out .= '</opml>';

        file_put_contents($file, $out);
    }

    public static function backup(string $file): void
    {
        copy($file, $file . '.bak');
    }
}
