<?php
/**
 * GLPI Inventory extension: custom network asset targets.
 *
 * This plugin registers an additional fusinv module. GLPI Inventory discovers
 * fusinv* plugins through PluginGlpiinventoryModule::getAll().
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

define('PLUGIN_FUSINVCUSTOMASSETS_VERSION', '1.0.1');

function plugin_version_fusinvcustomassets(): array
{
    return [
        'name'         => 'GLPI Inventory - Custom Asset SNMP Targets',
        'version'      => PLUGIN_FUSINVCUSTOMASSETS_VERSION,
        'author'       => 'bcetinkayadev',
        'license'      => 'GPL-3.0-or-later',
        'homepage'     => 'https://github.com/bcetinkayadev/glpi-custom-asset-snmp',
        'requirements' => [
            'glpi' => [
                'min' => '12.0.0',
                'max' => '12.0.99',
            ],
        ],
    ];
}

/**
 * Do not test GLPI Inventory classes here.
 * GLPI calls this function during activation, before all active plugin classes
 * are necessarily loaded. The old class_exists() checks caused auto-deactivation.
 */
function plugin_fusinvcustomassets_check_prerequisites(): bool
{
    return true;
}

function plugin_fusinvcustomassets_check_config($verbose = false): bool
{
    return true;
}

function plugin_init_fusinvcustomassets(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['fusinvcustomassets'] = true;
    $PLUGIN_HOOKS['config_page']['fusinvcustomassets'] = 'front/config.form.php';

    // Only register the Inventory module when GLPI Inventory is active.
    // Staticmisc is independent; the runner extends the native NetworkInventory class.
    $plugin = new Plugin();
    if (!$plugin->isActivated('glpiinventory')) {
        return;
    }

    if (defined('PLUGIN_GLPI_INVENTORY_DIR')) {
        // Load parent classes explicitly when plugin autoload has not loaded them yet.
        $communication_file = PLUGIN_GLPI_INVENTORY_DIR . '/inc/communication.class.php';
        $base_file = PLUGIN_GLPI_INVENTORY_DIR . '/inc/networkinventory.class.php';
        if (!class_exists('PluginGlpiinventoryCommunication') && is_file($communication_file)) {
            require_once $communication_file;
        }
        if (!class_exists('PluginGlpiinventoryNetworkinventory') && is_file($base_file)) {
            require_once $base_file;
        }
    }

    if (!class_exists('PluginGlpiinventoryNetworkinventory')) {
        // Keep the plugin enabled, but do not register a broken task module.
        return;
    }

    require_once __DIR__ . '/inc/staticmisc.class.php';
    require_once __DIR__ . '/inc/networkinventory.class.php';
}

function plugin_fusinvcustomassets_install(): bool
{
    Config::setConfigurationValues('plugin:fusinvcustomassets', [
        'snmpcredentials_id' => 0,
    ]);
    return true;
}

function plugin_fusinvcustomassets_uninstall(): bool
{
    $config = new Config();
    $config->deleteByCriteria(['context' => 'plugin:fusinvcustomassets']);
    return true;
}
