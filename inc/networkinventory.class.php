<?php
/**
 * Network Inventory runner for custom network/printer asset definitions.
 * Standard NetworkEquipment and Printer targets use the native parent runner.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginFusinvcustomassetsNetworkinventory extends PluginGlpiinventoryNetworkinventory
{
    /**
     * @param PluginGlpiinventoryTaskjobstate $jobstate
     * @return array<string, mixed>
     */
    public function run($jobstate): array
    {
        $itemtype = (string) ($jobstate->fields['itemtype'] ?? '');
        $custom_types = PluginFusinvcustomassetsStaticmisc::getSnmpAssetTypes();

        if (!array_key_exists($itemtype, $custom_types)) {
            return parent::run($jobstate);
        }

        $state_id = (int) ($jobstate->fields['id'] ?? 0);
        $item_id = (int) ($jobstate->fields['items_id'] ?? 0);
        $taskjob_id = (int) ($jobstate->fields['plugin_glpiinventory_taskjobs_id'] ?? 0);
        $agent_id = (int) ($jobstate->fields['agents_id'] ?? 0);

        $taskjob = new PluginGlpiinventoryTaskjob();
        if (!$taskjob->getFromDB($taskjob_id)) {
            return $this->finishWithError($jobstate, 'Görev kaydı bulunamadı.');
        }

        $agent = new Agent();
        if (!$agent->getFromDB($agent_id)) {
            return $this->finishWithError($jobstate, 'Envanter aracısı bulunamadı.');
        }

        $asset = new $itemtype();
        if (!$asset->getFromDB($item_id)) {
            return $this->finishWithError($jobstate, 'Seçilen özel varlık kaydı bulunamadı.');
        }

        // The native Inventory capacity stores SNMP credentials on the
        // custom network/printer asset itself, just as on native devices.
        $credential_id = (int) ($asset->fields['snmpcredentials_id'] ?? 0);
        $credential = new SNMPCredential();
        if ($credential_id <= 0 || !$credential->getFromDB($credential_id)) {
            return $this->finishWithError(
                $jobstate,
                'Bu özel varlığa SNMP kimlik bilgisi atanmamış. Varlık kaydındaki SNMP kimlik bilgisi alanını doldurun.'
            );
        }

        $tasks_id = (int) ($taskjob->fields['plugin_glpiinventory_tasks_id'] ?? 0);
        $ip = $this->getDeviceIPOfTaskID($itemtype, $item_id, $tasks_id);
        if (!is_string($ip) || trim($ip) === '') {
            return $this->finishWithError(
                $jobstate,
                'Bu özel varlıkta IP adresi bulunamadı. Ağ bağlantı noktası ve IP adresi tanımını kontrol edin.'
            );
        }

        $plugin_config = new PluginGlpiinventoryConfig();
        $threads = (int) ($agent->fields['threads_networkinventory'] ?? 0);
        $timeout = (int) ($agent->fields['timeout_networkinventory'] ?? 0);
        $threads = $threads === 0
            ? (int) $plugin_config->getValue('threads_networkinventory')
            : $threads;
        $timeout = $timeout === 0
            ? (int) $plugin_config->getValue('timeout_networkinventory')
            : $timeout;

        $param_attrs = [
            'THREADS_QUERY' => $threads,
            'TIMEOUT'       => $timeout,
            'PID'           => $state_id,
        ];

        $main_asset = $custom_types[$itemtype];
        $printer_main_asset = 'Glpi\\Inventory\\MainAsset\\GenericPrinterAsset';
        $device_attrs = [
            'TYPE'        => $main_asset === $printer_main_asset ? 'PRINTER' : 'NETWORKING',
            'ID'          => $item_id,
            'IP'          => $ip,
            'AUTHSNMP_ID' => $credential_id,
        ];

        $state = new PluginGlpiinventoryTaskjobstate();
        $state->changeStatus($state_id, 1);

        $log = new PluginGlpiinventoryTaskjoblog();
        $log->addTaskjoblog(
            $state_id,
            0,
            Agent::class,
            '1',
            $threads . ' threads ' . $timeout . ' timeout'
        );

        $toolbox = new PluginGlpiinventoryToolbox();
        $auth_node = $toolbox->addAuth($credential_id);
        $auth_nodes = [];
        if (is_array($auth_node) && $auth_node !== []) {
            $auth_nodes[] = $auth_node;
        }

        return [
            'OPTION' => [
                'NAME'   => 'SNMPQUERY',
                'PARAM'  => [
                    'content'    => '',
                    'attributes' => $param_attrs,
                ],
                'DEVICE' => [
                    'content'    => '',
                    'attributes' => $device_attrs,
                ],
            ] + $auth_nodes,
        ];
    }

    private function finishWithError($jobstate, string $message): array
    {
        $state = new PluginGlpiinventoryTaskjobstate();
        $state->changeStatusFinish(
            (int) ($jobstate->fields['id'] ?? 0),
            (int) ($jobstate->fields['items_id'] ?? 0),
            (string) ($jobstate->fields['itemtype'] ?? ''),
            1,
            $message
        );

        return [];
    }
}
