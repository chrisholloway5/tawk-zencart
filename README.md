# tawk.to Live Chat for Zen Cart

Adds the free [tawk.to](https://www.tawk.to/) live chat widget to your store.

Version 2.0.0 is an encapsulated plugin for Zen Cart 2.2.x with PHP 8.2 to 8.5. It was tested on Zen Cart 2.2.2. You need a tawk.to account.

## Install

1. Make a backup of your files and database.
2. Unzip, and upload the folder `zc_plugins` to the folder of your store.
3. Go to **Modules > Plugin Manager**, select **tawk.to Live Chat** and click **Install**.
4. Go to **Tools > tawk.to widget**, sign in to tawk.to, and choose a property and a widget.

If the tawk.to list does not load, enter the property ID and the widget ID by hand on the same page. tawk.to explains [where to find them](https://help.tawk.to/article/where-can-i-find-the-property-and-widget-id).

The chat shows on all pages that use the normal page layout, but not in popups. It does not show while the store is down for maintenance.

## Upgrade from 1.2.0

Follow the same steps. You do not need to remove version 1.2.0 first.

- Your widget and the admin permissions for the page are kept.
- The installer deletes the files of version 1.2.0, in the admin folder, in `includes/extra_datafiles` and in every template folder.
- It does not delete a file that was changed. Plugin Manager then shows a message with the names of these files. Delete them yourself: an old template file shows the chat without looking at the consent setting.

## Uninstall

Click **Un-Install** in Plugin Manager. This removes the settings, the widget ids and the admin pages. Then you can delete the folder `zc_plugins/TawkTo`.

## Cookies and consent

The setting is in **Configuration > tawk.to Live Chat**.

| Setting | Meaning |
| --- | --- |
| Show the chat widget | **Always** (default): to every visitor. **After consent**: only when the visitor has the consent cookie. |
| Consent cookie: name | The cookie that your cookie banner sets when the visitor agrees. |
| Consent cookie: value | The exact value of that cookie when the visitor agreed. |

The widget stores cookies and other data in the visitor's browser, for example a visitor ID that is kept for 6 months. tawk.to has [a list](https://help.tawk.to/article/what-are-tawkto-cookies-and-what-do-they-do). It marks some of them as essential and others as "performance and functionality".

In the UK (PECR, regulation 6) and in the EU (ePrivacy Directive, article 5(3)), a website generally needs consent before it stores data on a visitor's device, unless this is strictly necessary for a service that the visitor asked for. A chat that loads on every page, before the visitor opens it, may not meet that exception. Other countries have other rules. This is general information and not legal advice: the store owner decides which setting is right. Mention tawk.to in your privacy notice and cookie policy.

This plugin has no cookie banner of its own. With **After consent**, no request goes to tawk.to until consent is given.

### Start the chat without a page reload

When the visitor agrees, your banner sets its cookie. To start the chat on the same page, it can also fire this event:

```js
document.dispatchEvent(new Event('tawkto:allow'));
```

If the visitor withdraws consent, change the cookie and reload the page. The plugin does not delete cookies that tawk.to has already set.

### Decide in PHP

For a banner that keeps its answer in another way, use the notifier `NOTIFY_TAWK_TO_WIDGET` in an observer class. For example, `includes/classes/observers/auto.my_chat.php`:

```php
<?php
class zcObserverMyChat extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_TAWK_TO_WIDGET']);
    }

    public function notify_tawk_to_widget(&$class, $eventID, $page, &$state, &$nonce): void
    {
        if ($page === 'checkout_payment') {
            $state = 'hide';
        }
    }
}
```

- `$page`: the current page.
- `$state`: `show` starts the chat, `wait` waits for the event `tawkto:allow`, `hide` prints nothing.
- `$nonce`: the nonce of your Content-Security-Policy, see below.

## Content-Security-Policy

Only needed when your store sends this header. tawk.to [lists these sources](https://help.tawk.to/article/why-are-images-not-showing-up-in-the-widget) (read in December 2026):

| Directive | Sources |
| --- | --- |
| script-src | `*.tawk.to cdn.jsdelivr.net` |
| style-src | `*.tawk.to fonts.googleapis.com cdn.jsdelivr.net` |
| font-src | `*.tawk.to fonts.gstatic.com` |
| img-src | `*.tawk.to cdn.jsdelivr.net tawk.link s3.amazonaws.com` |
| connect-src | `*.tawk.to wss://*.tawk.to` |
| frame-src | `*.tawk.to` |
| form-action | `*.tawk.to` |

The plugin's own script is inline, so a strict policy must allow it with a nonce. The plugin uses the nonce from the function `pgr_csp_nonce()` when your store has that function. Otherwise, set `$nonce` in the notifier above.

## Help and license

For questions about the chat and your tawk.to account, see the [tawk.to Help Center](https://help.tawk.to/).

Original plugin by [tawk.to](https://github.com/tawk/tawk-zencart). Version 2.0.0 by Progressive Robot; it is not an official tawk.to release. GNU General Public License, see `license.txt`. Changes are in `CHANGELOG.md`.
