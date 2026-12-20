<?php

declare(strict_types=1);

/**
 * Planet item
 */
class PlanetItem extends SimplePie_Item
{
    /**
     * Sort items from the most recent to the oldest.
     */
    public static function compare(self $item1, self $item2): int
    {
        return (int) $item2->get_date('U') <=> (int) $item1->get_date('U');
    }
}
