<?php
/**
 * tawk.to Live Chat: install and uninstall through Admin > Modules > Plugin Manager.
 *
 * @copyright Copyright 2026 Progressive Robot
 * @license GNU General Public License, see license.txt
 */

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    private const CONFIG_GROUP = 'tawk.to Live Chat';

    /** Page key of the Tools page. Version 1.2.0 used it too, so admin profiles keep their permission. */
    private const TOOLS_PAGE = 'tawkToWidget';
    private const SETTINGS_PAGE = 'configTawkTo';

    /**
     * The files of version 1.2.0 with the MD5 of their content.
     * 'shared' files are loaded or used by the others: they go only when none of the others is left.
     */
    private const OLD_ADMIN_FILES = [
        'tawk_to_widget_admin.php' => 'd83cba92fecff5e2df3a8ec7713b79a0',
        'tawk_to_widget_manager.php' => '76b1276c4648f1b259afbd21f1431684',
        'includes/auto_loaders/config.tawk_to_widget.php' => 'fc76068a466884001dfbf372c32a8b7d',
        'includes/functions/init_tawk_to_widget.php' => '57478d6871ffcf46b5388a36bc5eb1e4',
        'includes/functions/extra_functions/init_tawk_to_widget.php' => '101425793958085da73d8a187e75d0f9',
        'includes/languages/english/extra_definitions/tawk_to_widget_name.php' => '1248887de467576d4cc09cd07940c525',
    ];
    private const OLD_ADMIN_SHARED_FILES = [
        'includes/init_includes/init_tawk_to_widget.php' => 'ce407ff5715c837d02b1aba7975bf512',
        'includes/extra_datafiles/tawk_to_config_fields.php' => '498f0ba2788570f148042075d76d10f0',
    ];
    private const OLD_TEMPLATE_FILE = '1f4f388e9ae3a2a490136cb514575de4'; // jscript/jscript_tawk_to_widget.php
    private const OLD_CATALOG_SHARED_FILES = [
        'includes/extra_datafiles/tawk_to_widget_config.php' => '1ca36ee9ddb6cf2b2d02dfbdf5ddb294',
    ];

    protected function executeInstall()
    {
        $groupId = $this->getOrCreateConfigGroupId(self::CONFIG_GROUP, 'Settings of the tawk.to chat widget', null);

        $this->addConfigurationKey('TAWK_TO_SHOW', [
            'configuration_title' => 'Show the chat widget',
            'configuration_value' => 'Always',
            'configuration_description' => '<b>Always</b>: to every visitor.<br><b>After consent</b>: only when the visitor has the consent cookie below. tawk.to stores cookies in the visitor\'s browser. In the UK and the EU you may need consent first, see the README.',
            'configuration_group_id' => $groupId,
            'sort_order' => 10,
            'set_function' => "zen_cfg_select_option(['Always', 'After consent'],",
        ]);
        $this->addConfigurationKey('TAWK_TO_CONSENT_COOKIE', [
            'configuration_title' => 'Consent cookie: name',
            'configuration_value' => 'cookie_consent',
            'configuration_description' => 'Used with <b>After consent</b>: the name of the cookie that your cookie banner sets.',
            'configuration_group_id' => $groupId,
            'sort_order' => 20,
            'val_function' => '{"error":"ERROR_TAWK_TO_COOKIE_NAME","id":"FILTER_VALIDATE_REGEXP","options":{"options":{"regexp":"/^[A-Za-z0-9_.-]{1,64}$/D"}}}',
        ]);
        $this->addConfigurationKey('TAWK_TO_CONSENT_VALUE', [
            'configuration_title' => 'Consent cookie: value',
            'configuration_value' => 'yes',
            'configuration_description' => 'Used with <b>After consent</b>: the exact value that the cookie has when the visitor agreed.',
            'configuration_group_id' => $groupId,
            'sort_order' => 30,
        ]);

        // The ids are changed on the Tools page, so they are in group 6, which the Configuration menu does not show.
        // Version 1.2.0 used the same keys: an id that is already there is kept.
        foreach (['tawk_to_page_id' => 'tawk.to property ID', 'tawk_to_widget_id' => 'tawk.to widget ID'] as $key => $title) {
            $properties = [
                'configuration_title' => $title,
                'configuration_description' => 'Change it under Tools &gt; tawk.to widget.',
                'configuration_group_id' => 6,
            ];
            $this->addConfigurationKey($key, $properties + ['configuration_value' => '']);
            $this->updateConfigurationKey($key, $properties);
        }

        if (zen_page_key_exists(self::TOOLS_PAGE)) {
            $this->executeInstallerSql(
                "UPDATE " . TABLE_ADMIN_PAGES . "
                    SET language_key = 'BOX_TAWK_TO', main_page = 'FILENAME_TAWK_TO', page_params = '', menu_key = 'tools', display_on_menu = 'Y'
                  WHERE page_key = '" . self::TOOLS_PAGE . "'"
            );
        } else {
            zen_register_admin_page(self::TOOLS_PAGE, 'BOX_TAWK_TO', 'FILENAME_TAWK_TO', '', 'tools', 'Y');
        }
        if (!zen_page_key_exists(self::SETTINGS_PAGE)) {
            zen_register_admin_page(self::SETTINGS_PAGE, 'BOX_TAWK_TO_SETTINGS', 'FILENAME_CONFIGURATION', 'gID=' . $groupId, 'configuration', 'Y');
        }

        if (!$this->errorContainer->hasErrors()) {
            $this->removeOldFiles();
        }

        return true;
    }

    protected function executeUninstall()
    {
        zen_deregister_admin_pages([self::TOOLS_PAGE, self::SETTINGS_PAGE]);
        $this->deleteConfigurationKeys(['tawk_to_page_id', 'tawk_to_widget_id']);
        $this->deleteConfigurationGroup(self::CONFIG_GROUP, true);

        return true;
    }

    private function removeOldFiles(): void
    {
        $templateFiles = [];
        foreach (glob(DIR_FS_CATALOG . 'includes/templates/*/jscript/jscript_tawk_to_widget.php') ?: [] as $file) {
            $templateFiles[substr($file, strlen(DIR_FS_CATALOG))] = self::OLD_TEMPLATE_FILE;
        }

        $removed = 0;
        $left = [];
        $sides = [
            [DIR_FS_ADMIN, '[admin folder]/', self::OLD_ADMIN_FILES, self::OLD_ADMIN_SHARED_FILES],
            [DIR_FS_CATALOG, '', $templateFiles, self::OLD_CATALOG_SHARED_FILES],
        ];
        foreach ($sides as [$folder, $label, $files, $sharedFiles]) {
            $keepShared = false;
            foreach ($files + $sharedFiles as $file => $md5) {
                if (!is_file($folder . $file)) {
                    continue;
                }
                $isShared = isset($sharedFiles[$file]);
                if (!($isShared && $keepShared) && $this->removeUnchangedFile($folder . $file, $md5)) {
                    $removed++;
                    continue;
                }
                $left[] = $label . $file;
                $keepShared = $keepShared || !$isShared;
            }
        }

        global $messageStack;
        if ($removed > 0) {
            $messageStack->add_session(sprintf(TEXT_TAWK_TO_OLD_FILES_REMOVED, $removed), 'success');
        }
        if ($left !== []) {
            $messageStack->add_session(sprintf(TEXT_TAWK_TO_OLD_FILES_LEFT, htmlspecialchars(implode(', ', $left))), 'warning');
        }
    }

    /** Line endings are ignored: an FTP program may have changed them. */
    private function removeUnchangedFile(string $path, string $md5): bool
    {
        $content = @file_get_contents($path);

        return $content !== false && md5(str_replace("\r\n", "\n", $content)) === $md5 && @unlink($path);
    }
}
