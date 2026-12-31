<?php
/**
 * Extends GLPI Inventory task definitions without modifying GLPI core/plugin files.
 */

use Glpi\Asset\AssetDefinitionManager;
use Glpi\Asset\Capacity\IsInventoriableCapacity;
use Glpi\Inventory\MainAsset\GenericNetworkAsset;

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginFusinvcustomassetsStaticmisc
{
    /**
     * GLPI Inventory discovers extension modules whose directory starts with
     * "fusinv". Keeping the original method name overrides only the SNMP task
     * runner while preserving the built-in task in the UI.
     */
    public static function task_methods(): array
    {
        return [[
            'module'    => 'fusinvcustomassets',
            'classname' => PluginFusinvcustomassetsNetworkinventory::class,
            'method'    => 'networkinventory',
            'name'      => __('Network inventory (SNMP)', 'glpiinventory'),
        ]];
    }

    /**
     * Return active custom asset itemtypes configured for Network device inventory.
     *
     * @return string[]
     */
    public static function getNetworkAssetTypes(): array
    {
        if (!class_exists(AssetDefinitionManager::class)
            || !class_exists(IsInventoriableCapacity::class)
            || !class_exists(GenericNetworkAsset::class)
        ) {
            return [];
        }

        $itemtypes = [];
        $definitions = AssetDefinitionManager::getInstance()->getDefinitions(true);

        foreach ($definitions as $definition) {
            if (!$definition->hasCapacityEnabled(new IsInventoriableCapacity())) {
                continue;
            }

            $capacity_config = $definition->getCapacityConfiguration(IsInventoriableCapacity::class);
            if ($capacity_config === null) {
                continue;
            }

            $main_asset = $capacity_config->getValue('inventory_mainasset');
            if ($main_asset !== GenericNetworkAsset::class) {
                continue;
            }

            $itemtype = $definition->getAssetClassName();
            if (is_string($itemtype) && class_exists($itemtype)) {
                $itemtypes[] = $itemtype;
            }
        }

        return array_values(array_unique($itemtypes));
    }

    /**
     * Add supported custom network assets to the existing target-type dropdown.
     *
     * @param array<string, string> $a_itemtype
     * @return array<string, string>
     */
    public static function task_definitiontype_networkinventory($a_itemtype): array
    {
        // Preserve the stock IP range, Network Equipment and Printer choices.
        $a_itemtype = PluginGlpiinventoryStaticmisc::task_definitiontype_networkinventory($a_itemtype);

        foreach (self::getNetworkAssetTypes() as $itemtype) {
            $a_itemtype[$itemtype] = $itemtype::getTypeName(Session::getPluralNumber());
        }

        return $a_itemtype;
    }

    /**
     * GLPI Inventory uses "devices" for directly selected assets and "iprange"
     * for IP range targets. Custom network assets are direct device targets.
     */
    public static function task_selection_type_networkinventory($itemtype): string
    {
        if ($itemtype === PluginGlpiinventoryIPRange::class) {
            return 'iprange';
        }

        if (in_array($itemtype, [NetworkEquipment::class, Printer::class], true)
            || in_array($itemtype, self::getNetworkAssetTypes(), true)
        ) {
            return 'devices';
        }

        return '';
    }

    /**
     * Keep the stock action types and include custom network assets where the
     * Inventory task UI asks for available action itemtypes.
     */
    public static function task_action_networkinventory(): array
    {
        $types = PluginGlpiinventoryStaticmisc::task_action_networkinventory();
        foreach (self::getNetworkAssetTypes() as $itemtype) {
            $types[] = $itemtype;
        }
        return array_values(array_unique($types));
    }

    /**
     * The task UI generates selection callback names from the selected itemtype.
     * Custom class names are dynamic, so handle them through __callStatic.
     */
    public static function __callStatic(string $name, array $arguments)
    {
        $native_callbacks = [
            'task_definitionselection_PluginGlpiinventoryIPRange_networkinventory',
            'task_definitionselection_NetworkEquipment_networkinventory',
            'task_definitionselection_Printer_networkinventory',
        ];

        if (in_array($name, $native_callbacks, true)) {
            return call_user_func_array([PluginGlpiinventoryStaticmisc::class, $name], $arguments);
        }

        if (preg_match('/^task_definitionselection_(.+)_networkinventory$/', $name, $matches)) {
            $itemtype = $matches[1];
            if (in_array($itemtype, self::getNetworkAssetTypes(), true)) {
                $options = [
                    'entity'      => $_SESSION['glpiactive_entity'] ?? 0,
                    'entity_sons' => 1,
                    'name'        => 'definitionselectiontoadd',
                ];
                return Dropdown::show($itemtype, $options);
            }
        }

        return null;
    }
}
