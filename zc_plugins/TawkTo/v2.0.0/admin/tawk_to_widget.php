<?php
/**
 * tawk.to Live Chat: Tools > tawk.to widget.
 *
 * @copyright Copyright 2021 tawk.to
 * @copyright Copyright 2026 Progressive Robot
 * @license GNU General Public License, see license.txt
 */

use Zencart\Plugins\Catalog\TawkTo\TawkTo;

require 'includes/application_top.php';

// Zen Cart has checked the page permission, and the security token of every POST that has an 'action'.
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
if ($action === 'set' || $action === 'remove') {
    $ids = ['tawk_to_page_id' => '', 'tawk_to_widget_id' => ''];
    if ($action === 'set') {
        foreach ($ids as $key => $value) {
            $ids[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        }
    }

    $success = $action === 'remove' || TawkTo::idsAreValid($ids['tawk_to_page_id'], $ids['tawk_to_widget_id']);
    if ($success) {
        foreach ($ids as $key => $value) {
            $db->Execute(
                "UPDATE " . TABLE_CONFIGURATION . "
                    SET configuration_value = '" . zen_db_input($value) . "', last_modified = now()
                  WHERE configuration_key = '" . $key . "'"
            );
        }
        zen_record_admin_activity('tawk.to widget changed to: ' . trim(implode('/', $ids), '/'), 'warning');
    }
    $message = !$success ? ERROR_WIDGET_IDS : ($action === 'set' ? SUCCESS_WIDGET_SAVED : SUCCESS_WIDGET_REMOVED);

    if (isset($_POST['json'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $success, 'message' => $message]);
        require DIR_WS_INCLUDES . 'application_bottom.php';
        exit;
    }
    $messageStack->add_session($message, $success ? 'success' : 'error');
    zen_redirect(zen_href_link(FILENAME_TAWK_TO));
}

$active = TawkTo::activeWidget();
[$property_id, $widget_id] = $active === '' ? ['', ''] : explode('/', $active);
$settings = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION . " WHERE configuration_key = 'TAWK_TO_SHOW'");
?>
<!doctype html>
<html <?= HTML_PARAMS ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
    <h1><?= HEADING_TITLE ?></h1>
    <p><?= TEXT_ACTIVE_WIDGET ?> <strong id="tawkActive"><?= $active === '' ? TEXT_NO_WIDGET : $active ?></strong></p>
    <p>
        <?= TAWK_TO_SHOW === 'Always' ? TEXT_SHOWN_ALWAYS : TEXT_SHOWN_AFTER_CONSENT ?>
        <a href="<?= zen_href_link(FILENAME_CONFIGURATION, 'gID=' . (int)$settings->fields['configuration_group_id']) ?>"><?= TEXT_SETTINGS ?></a>
    </p>
    <p id="tawkResult" role="status"></p>

    <h2><?= HEADING_PICKER ?></h2>
    <p><?= TEXT_PICKER ?></p>
    <iframe id="tawkIframe" title="<?= HEADING_PICKER ?>" referrerpolicy="origin" style="width:100%;height:400px;border:1px solid #ccc"></iframe>

    <h2><?= HEADING_BY_HAND ?></h2>
    <p><?= TEXT_BY_HAND ?></p>
    <?= zen_draw_form('tawk_to', FILENAME_TAWK_TO, '', 'post', 'id="tawkForm" class="form-inline"') ?>
        <label for="tawkProperty"><?= TEXT_PROPERTY_ID ?></label>
        <?= zen_draw_input_field('tawk_to_page_id', $property_id, 'id="tawkProperty" class="form-control" size="28" autocomplete="off"') ?>
        <label for="tawkWidget"><?= TEXT_WIDGET_ID ?></label>
        <?= zen_draw_input_field('tawk_to_widget_id', $widget_id, 'id="tawkWidget" class="form-control" size="20" autocomplete="off"') ?>
        <button type="submit" name="action" value="set" class="btn btn-primary"><?= IMAGE_SAVE ?></button>
        <button type="submit" name="action" value="remove" class="btn btn-default"><?= BUTTON_REMOVE_WIDGET ?></button>
    <?= '</form>' ?>
</div>
<script>
(function () {
    var origin = 'https://plugins.tawk.to';
    var text = <?= json_encode(['none' => TEXT_NO_WIDGET, 'failed' => ERROR_WIDGET_NOT_SAVED], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var form = document.getElementById('tawkForm');
    var property = document.getElementById('tawkProperty');
    var widget = document.getElementById('tawkWidget');
    var result = document.getElementById('tawkResult');
    var iframe = document.getElementById('tawkIframe');

    window.addEventListener('message', function (e) {
        if (e.origin !== origin || e.source !== iframe.contentWindow || !e.data) {
            return;
        }
        if (e.data.action === 'setWidget') {
            save('set', e.data.pageId, e.data.widgetId);
        } else if (e.data.action === 'removeWidget') {
            save('remove', '', '');
        } else if (e.data.action === 'reloadHeight' && e.data.height > 0) {
            iframe.style.height = Math.min(Number(e.data.height), 5000) + 'px';
        }
    });

    function save(action, propertyId, widgetId) {
        var body = new URLSearchParams({
            securityToken: form.elements.securityToken.value,
            action: action,
            tawk_to_page_id: propertyId,
            tawk_to_widget_id: widgetId,
            json: '1'
        });
        fetch(form.getAttribute('action'), {method: 'POST', body: body}).then(function (response) {
            return response.json();
        }).catch(function () {
            return {success: false, message: text.failed};
        }).then(function (answer) {
            result.textContent = answer.message;
            result.className = 'alert ' + (answer.success ? 'alert-success' : 'alert-danger');
            if (answer.success) {
                property.value = propertyId;
                widget.value = widgetId;
                document.getElementById('tawkActive').textContent = action === 'set' ? propertyId + '/' + widgetId : text.none;
            }
            iframe.contentWindow.postMessage({action: action + (answer.success ? 'Done' : 'Fail')}, origin);
        });
    }

    iframe.src = origin + '/generic/widgets?' + new URLSearchParams({
        currentWidgetId: widget.value,
        currentPageId: property.value,
        pltf: 'zencart',
        parentDomain: window.location.origin
    });
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
