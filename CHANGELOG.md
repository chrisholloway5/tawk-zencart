# Changelog

## 2.0.0 - 2026-12-17

By Progressive Robot, based on version 1.2.0 by tawk.to.

- Encapsulated plugin for Zen Cart 2.2.x and PHP 8.2 to 8.5: install and uninstall with Plugin Manager, no files to copy into the admin or template folders.
- Fixed: an admin who is not a superuser could open the page, but could not save a widget.
- Security: saving now needs the security token, which 1.2.0 did not check. Messages are accepted only from the tawk.to frame. Ids are checked before they are saved and before they are printed.
- New: the admin page shows the active widget and has a form to enter the ids by hand.
- New: show the chat only after consent, with a browser event and a notifier for other code.
- New: support for a Content-Security-Policy nonce.
- The chat code is now just before `</body>` and is not printed during maintenance.
- Upgrade from 1.2.0 keeps the widget and removes the old files that were not changed.

## 1.2.0 and older

By tawk.to, see https://github.com/tawk/tawk-zencart/releases
