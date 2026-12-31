<?php
/**
 * GLPI Inventory extension: use custom asset definitions as SNMP targets.
 *
 * Compatible with GLPI 12.0.x and GLPI Inventory 1.7.x.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

define('PLUGIN_FUSINVCUSTOMASSETS_VERSION', '1.0.2');

function plugin_version_fusinvcustomassets(): array
{
    return [
        'name'         => 'GLPI Inventory - Custom Asset Targets',
        'version'      => PLUGIN_FUSINVCUSTOMASSETS_VERSION,
        'author'       => 'bcetinkayadev',
        'license'      => 'GPL-3.0-or-later',
        'requirements' => [
            'glpi' => [
                'min' => '12.0.0',
                'max' => '12.0.99',
            ],
        ],
    ];
}

function plugin_fusinvcustomassets_check_prerequisites(): bool
{
    // GLPI may evaluate prerequisites before all plugin classes are loaded.
    // Keep activation independent from plugin initialization order.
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

    $plugin = new Plugin();
    if (!$plugin->isActivated('glpiinventory')) {
        return;
    }

    // Load the Inventory classes used by this extension when plugin autoloading
    // has not loaded them yet. GLPI Inventory defines this directory constant.
    if (defined('PLUGIN_GLPI_INVENTORY_DIR')) {
        $inventory_dir = PLUGIN_GLPI_INVENTORY_DIR;
        $required = [
            'staticmisc.class.php',
            'communication.class.php',
            'networkinventory.class.php',
        ];
        foreach ($required as $filename) {
            $path = $inventory_dir . '/inc/' . $filename;
            if (is_file($path)) {
                require_once $path;
            }
        }
    }

    if (!class_exists('PluginGlpiinventoryStaticmisc')
        || !class_exists('PluginGlpiinventoryNetworkinventory')
    ) {
        return;
    }

    require_once __DIR__ . '/inc/staticmisc.class.php';
    require_once __DIR__ . '/inc/networkinventory.class.php';
}

function plugin_fusinvcustomassets_install(): bool
{
    // No configuration page and no additional database tables are required.
    return true;
}

function plugin_fusinvcustomassets_uninstall(): bool
{
    return true;
}
