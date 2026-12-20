<?php

declare(strict_types=1);

/**
 * Make the HTML of a feed safe to display on our pages.
 *
 * The content of a feed is written by someone else, and is displayed on the
 * same origin as the administration: it must never be able to run a script.
 * This is an allowlist (everything which is not listed is removed), unlike the
 * lists of tags and attributes to strip of SimplePie which only know about a
 * part of what browsers will execute.
 */
class HtmlSanitizer
{
    private const string ALLOWED_TAGS = 'p,br,hr,div,span,a[href|title],img[src|alt|title|width|height],'
        . 'ul,ol,li,dl,dt,dd,blockquote,pre,code,kbd,samp,em,strong,b,i,u,s,strike,sub,sup,small,'
        . 'h1,h2,h3,h4,h5,h6,table,caption,thead,tbody,tfoot,tr,th[colspan|rowspan],td[colspan|rowspan],'
        . 'figure,figcaption,abbr[title],cite,q,del,ins,mark';

    private static ?HTMLPurifier $purifier = null;

    /**
     * @param string $html HTML coming from a feed
     * @return string      HTML with only harmless tags, attributes and links
     */
    public static function clean(string $html): string
    {
        return self::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            $config->set('HTML.Allowed', self::ALLOWED_TAGS);
            // Links and images: only the web (and mails for links)
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            // Links to other sites don't get a search engine ranking from us
            $config->set('HTML.Nofollow', true);

            // Keep the generated definitions in the cache folder if we can
            $cache = __DIR__ . '/../../cache/htmlpurifier';
            if (is_dir($cache) || @mkdir($cache, 0755, true)) {
                $config->set('Cache.SerializerPath', $cache);
            } else {
                $config->set('Cache.DefinitionImpl', null);
            }

            self::$purifier = new HTMLPurifier($config);
        }

        return self::$purifier;
    }
}
