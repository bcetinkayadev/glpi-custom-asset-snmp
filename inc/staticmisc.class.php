<?php
/**
 * Adds custom GLPI asset definitions configured as Network device inventory
 * targets to the native GLPI Inventory Network inventory (SNMP) task.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginFusinvcustomassetsStaticmisc
{
    /**
     * GLPI Inventory discovers active plugins whose directory starts with fusinv.
     * This module intentionally uses the same method name as the native SNMP
     * task so its target types can be appended to the native list.
     *
     * @return array<int, array<string, string>>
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
     * Get active custom asset itemtypes using the GenericNetworkAsset inventory
     * main asset. Generic/Computer custom assets are deliberately excluded.
     *
     * @return string[]
     */
    public static function getNetworkAssetTypes(): array
    {
        $manager_class = 'Glpi\\Asset\\AssetDefinitionManager';
        $capacity_class = 'Glpi\\Asset\\Capacity\\IsInventoriableCapacity';
        $main_asset_class = 'Glpi\\Inventory\\MainAsset\\GenericNetworkAsset';

        if (!class_exists($manager_class)
            || !class_exists($capacity_class)
            || !class_exists($main_asset_class)
        ) {
            return [];
        }

        $manager = $manager_class::getInstance();
        $definitions = $manager->getDefinitions(true);
        $itemtypes = [];

        foreach ($definitions as $definition) {
            if (!$definition->hasCapacityEnabled(new $capacity_class())) {
                continue;
            }

            $configuration = $definition->getCapacityConfiguration($capacity_class);
            if ($configuration === null) {
                continue;
            }

            if ($configuration->getValue('inventory_mainasset') !== $main_asset_class) {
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
     * Extend the built-in SNMP target type dropdown.
     *
     * @param array<string, string> $itemtypes
     * @return array<string, string>
     */
    public static function task_definitiontype_networkinventory($itemtypes): array
    {
        $itemtypes = PluginGlpiinventoryStaticmisc::task_definitiontype_networkinventory($itemtypes);

        foreach (self::getNetworkAssetTypes() as $itemtype) {
            $itemtypes[$itemtype] = $itemtype::getTypeName(Session::getPluralNumber());
        }

        return $itemtypes;
    }

    /**
     * Return the selection widget for a selected custom asset type.
     * The task UI calls this dynamically based on the selected itemtype.
     */
    public static function __callStatic(string $name, array $arguments)
    {
        if (!preg_match('/^task_definitionselection_(.+)_networkinventory$/', $name, $matches)) {
            return null;
        }

        $itemtype = $matches[1];
        if (!in_array($itemtype, self::getNetworkAssetTypes(), true)) {
            return null;
        }

        return Dropdown::show($itemtype, [
            'entity'      => $_SESSION['glpiactive_entity'] ?? 0,
            'entity_sons' => 1,
            'name'        => 'definitionselectiontoadd',
        ]);
    }

    /**
     * Tell the task UI that custom network assets are direct device targets.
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
     * Include supported custom asset types in the method's available actions.
     *
     * @return array<int, string>
     */
    public static function task_action_networkinventory(): array
    {
        $types = PluginGlpiinventoryStaticmisc::task_action_networkinventory();
        foreach (self::getNetworkAssetTypes() as $itemtype) {
            $types[] = $itemtype;
        }
        return array_values(array_unique($types));
    }
}
