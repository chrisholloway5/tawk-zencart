<?php
/**
 * tawk.to Live Chat: the active widget, used by the admin page and by the storefront.
 *
 * @copyright Copyright 2021 tawk.to
 * @copyright Copyright 2026 Progressive Robot
 * @license GNU General Public License, see license.txt
 */

namespace Zencart\Plugins\Catalog\TawkTo;

class TawkTo
{
    /** The id format that tawk.to's own plugins accept: 24 hexadecimal characters, and 1 to 50 letters or digits. */
    public static function idsAreValid(string $propertyId, string $widgetId): bool
    {
        return preg_match('/^[0-9a-f]{24}$/iD', $propertyId) === 1 && preg_match('/^[a-z0-9]{1,50}$/iD', $widgetId) === 1;
    }

    /** "propertyId/widgetId" of the active widget, or '' when none is set or the stored ids are not valid. */
    public static function activeWidget(): string
    {
        // The keys in the database are lower case, as in version 1.2.0. Zen Cart makes upper case constants of them.
        return self::idsAreValid(TAWK_TO_PAGE_ID, TAWK_TO_WIDGET_ID) ? TAWK_TO_PAGE_ID . '/' . TAWK_TO_WIDGET_ID : '';
    }
}
