<?php
/**
 * tawk.to Live Chat: prints tawk.to's embed code just before </body>.
 *
 * @copyright Copyright 2021 tawk.to
 * @copyright Copyright 2026 Progressive Robot
 * @license GNU General Public License, see license.txt
 */

use Zencart\Plugins\Catalog\TawkTo\TawkTo;

class zcObserverTawkTo extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_FOOTER_END']);
    }

    public function notify_footer_end(&$class, $eventID, $page): void
    {
        $widget = TawkTo::activeWidget();
        if ($widget === '' || DOWN_FOR_MAINTENANCE === 'true') {
            return;
        }

        // 'show': the widget starts now. 'wait': it starts when the page fires the event tawkto:allow. 'hide': no code at all.
        $state = (TAWK_TO_SHOW === 'Always' || $this->consentCookieIsSet()) ? 'show' : 'wait';
        $nonce = function_exists('pgr_csp_nonce') ? (string)pgr_csp_nonce() : '';

        // Other code can change both: $state as above, $nonce is the store's Content-Security-Policy nonce.
        $this->notify('NOTIFY_TAWK_TO_WIDGET', $page, $state, $nonce);
        if ($state !== 'show' && $state !== 'wait') {
            return;
        }

        $nonceAttribute = empty($nonce) ? '' : ' nonce="' . htmlspecialchars((string)$nonce, ENT_QUOTES) . '"';
        $url = json_encode('https://embed.tawk.to/' . $widget, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES);
        ?>
<!--Start of Tawk.to Script-->
<script<?= $nonceAttribute ?>>
(function () {
    var url = <?= $url ?>, nonce = document.currentScript.nonce;
    function start() {
        if (document.querySelector('script[src^="https://embed.tawk.to/"]')) {
            return;
        }
        window.Tawk_API = window.Tawk_API || {};
        window.Tawk_LoadStart = new Date();
        var s1 = document.createElement('script'), s0 = document.getElementsByTagName('script')[0];
        s1.async = true;
        s1.src = url;
        s1.charset = 'UTF-8';
        s1.setAttribute('crossorigin', '*');
        if (nonce) {
            s1.nonce = nonce;
        }
        s0.parentNode.insertBefore(s1, s0);
    }
    <?= $state === 'show' ? 'start();' : "document.addEventListener('tawkto:allow', start);" ?>

})();
</script>
<!--End of Tawk.to Script-->
        <?php
    }

    private function consentCookieIsSet(): bool
    {
        // PHP turns a dot in a cookie name into an underscore.
        $cookie = $_COOKIE[str_replace('.', '_', TAWK_TO_CONSENT_COOKIE)] ?? null;

        return TAWK_TO_CONSENT_VALUE !== '' && $cookie === TAWK_TO_CONSENT_VALUE;
    }
}
