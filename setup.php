<?php
/**
 * GLPI Inventory - Custom Asset SNMP targets
 * Adds custom GLPI asset definitions configured as Network device
 * to the GLPI Inventory Network Inventory (SNMP) task target selector.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

define('PLUGIN_FUSINVCUSTOMASSETS_VERSION', '1.0.0');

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
                'min' => '12.0.2',
                'max' => '12.0.99',
            ],
        ],
    ];
}

function plugin_fusinvcustomassets_check_prerequisites(): bool
{
    // GLPI Inventory is required. This addon uses its module-extension API.
    return class_exists('PluginGlpiinventoryStaticmisc')
        && class_exists('PluginGlpiinventoryModule')
        && class_exists('PluginGlpiinventoryNetworkinventory');
}

function plugin_fusinvcustomassets_check_config($verbose = false): bool
{
    return true;
}

/** Callback used by GLPI Inventory when storing a selected target type. */
function plugin_fusinvcustomassets_task_selection_type_networkinventory($itemtype): string
{
    return PluginFusinvcustomassetsStaticmisc::task_selection_type_networkinventory($itemtype);
}

function plugin_init_fusinvcustomassets(): void
{
    global $PLUGIN_HOOKS;

    require_once __DIR__ . '/inc/staticmisc.class.php';
    require_once __DIR__ . '/inc/networkinventory.class.php';

    $PLUGIN_HOOKS['csrf_compliant']['fusinvcustomassets'] = true;
    $PLUGIN_HOOKS['config_page']['fusinvcustomassets'] = 'front/config.form.php';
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
