<?php
/**
 * SNMP runner for custom network assets. Native NetworkEquipment and Printer
 * targets are passed to the unmodified parent implementation.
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
        $custom_types = PluginFusinvcustomassetsStaticmisc::getNetworkAssetTypes();

        if (!in_array($itemtype, $custom_types, true)) {
            return parent::run($jobstate);
        }

        $state_id = (int) ($jobstate->fields['id'] ?? 0);
        $item_id = (int) ($jobstate->fields['items_id'] ?? 0);
        $taskjob_id = (int) ($jobstate->fields['plugin_glpiinventory_taskjobs_id'] ?? 0);

        $taskjob = new PluginGlpiinventoryTaskjob();
        if (!$taskjob->getFromDB($taskjob_id)) {
            return $this->finishWithError($jobstate, 'Görev kaydı bulunamadı.');
        }

        $agent = new Agent();
        if (!$agent->getFromDB((int) ($jobstate->fields['agents_id'] ?? 0))) {
            return $this->finishWithError($jobstate, 'Envanter aracısı bulunamadı.');
        }

        // Reuse GLPI Inventory's native IP resolver. It reads IPs attached to
        // Network Ports, including ports linked to custom assets.
        $tasks_id = (int) ($taskjob->fields['plugin_glpiinventory_tasks_id'] ?? 0);
        $ip = $this->getDeviceIPOfTaskID($itemtype, $item_id, $tasks_id);
        if (!is_string($ip) || trim($ip) === '') {
            return $this->finishWithError(
                $jobstate,
                'Bu özel varlıkta IP adresi bulunamadı. Ağ bağlantı noktası kapasitesini ve port IP adresini kontrol edin.'
            );
        }

        $settings = Config::getConfigurationValues(
            'plugin:fusinvcustomassets',
            ['snmpcredentials_id']
        );
        $credential_id = (int) ($settings['snmpcredentials_id'] ?? 0);
        $credential = new SNMPCredential();
        if ($credential_id <= 0 || !$credential->getFromDB($credential_id)) {
            return $this->finishWithError(
                $jobstate,
                'Özel ağ varlıkları için varsayılan SNMP kimlik bilgisi seçilmemiş. Eklenti ayarlarından bir kimlik bilgisi seçin.'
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
        $device_attrs = [
            'TYPE'        => 'NETWORKING',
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
