<?php
/**
 * Adds SNMP-capable custom asset definitions to the Network Inventory target
 * dropdown. No separate settings page is created.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginFusinvcustomassetsStaticmisc
{
    /**
     * Register a second Network Inventory method implementation.
     * GLPI Inventory resolves the runner by method name. The custom runner
     * delegates all standard itemtypes to the original implementation.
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
     * Return custom asset itemtype => inventory main asset class.
     * Only GenericNetworkAsset and GenericPrinterAsset are valid SNMP targets.
     * Generic/Computer assets are intentionally excluded: they use GLPI Agent
     * computer inventory, not Network Inventory (SNMP).
     *
     * @return array<string, string>
     */
    public static function getSnmpAssetTypes(): array
    {
        $manager_class = 'Glpi\\Asset\\AssetDefinitionManager';
        $capacity_class = 'Glpi\\Asset\\Capacity\\IsInventoriableCapacity';
        $network_main_asset = 'Glpi\\Inventory\\MainAsset\\GenericNetworkAsset';
        $printer_main_asset = 'Glpi\\Inventory\\MainAsset\\GenericPrinterAsset';

        if (!class_exists($manager_class)
            || !class_exists($capacity_class)
            || !class_exists($network_main_asset)
            || !class_exists($printer_main_asset)
        ) {
            return [];
        }

        $manager = $manager_class::getInstance();
        $definitions = $manager->getDefinitions(true);
        $itemtypes = [];
        $capacity = new $capacity_class();

        foreach ($definitions as $definition) {
            if (!$definition->hasCapacityEnabled($capacity)) {
                continue;
            }

            $configuration = $definition->getCapacityConfiguration($capacity_class);
            if ($configuration === null) {
                continue;
            }

            $main_asset = $configuration->getValue('inventory_mainasset');
            if (!in_array($main_asset, [$network_main_asset, $printer_main_asset], true)) {
                continue;
            }

            $itemtype = $definition->getAssetClassName();
            if (is_string($itemtype) && class_exists($itemtype)) {
                $itemtypes[$itemtype] = $main_asset;
            }
        }

        return $itemtypes;
    }

    /**
     * Definition types for Network Inventory (SNMP).
     * GLPI Inventory's own method adds IP ranges, network equipment and printers.
     * This method only appends the custom asset types.
     *
     * @param array<string, string> $itemtypes
     * @return array<string, string>
     */
    public static function task_definitiontype_networkinventory($itemtypes): array
    {
        foreach (self::getSnmpAssetTypes() as $itemtype => $main_asset) {
            $itemtypes[$itemtype] = $itemtype::getTypeName(Session::getPluralNumber());
        }

        return $itemtypes;
    }

    /**
     * GLPI Inventory dynamically calls a method named:
     * task_definitionselection_<itemtype>_networkinventory().
     * Use __callStatic to provide the same dropdown for each custom asset class.
     */
    public static function __callStatic(string $name, array $arguments)
    {
        $prefix = 'task_definitionselection_';
        $suffix = '_networkinventory';

        if (!str_starts_with($name, $prefix) || !str_ends_with($name, $suffix)) {
            return '';
        }

        $itemtype = substr($name, strlen($prefix), -strlen($suffix));
        if (!array_key_exists($itemtype, self::getSnmpAssetTypes())) {
            return '';
        }

        return Dropdown::show($itemtype, [
            'entity'      => $_SESSION['glpiactive_entity'] ?? 0,
            'entity_sons' => 1,
            'name'        => 'definitionselectiontoadd',
        ]);
    }

    /**
     * Network Inventory treats custom network/printer assets like devices.
     */
    public static function task_selection_type_networkinventory($itemtype): string
    {
        if ($itemtype === PluginGlpiinventoryIPRange::class) {
            return 'iprange';
        }

        if (in_array($itemtype, [NetworkEquipment::class, Printer::class], true)
            || array_key_exists($itemtype, self::getSnmpAssetTypes())
        ) {
            return 'devices';
        }

        return '';
    }

    /**
     * Add the custom SNMP-capable classes to the supported itemtype list.
     *
     * @return array<int, string>
     */
    public static function task_action_networkinventory(): array
    {
        $types = PluginGlpiinventoryStaticmisc::task_action_networkinventory();
        foreach (array_keys(self::getSnmpAssetTypes()) as $itemtype) {
            $types[] = $itemtype;
        }

        return array_values(array_unique($types));
    }
}
