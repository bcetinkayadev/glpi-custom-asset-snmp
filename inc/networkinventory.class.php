<?php
/**
 * Extends the built-in GLPI Inventory SNMP task runner for custom network assets.
 */

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

class PluginFusinvcustomassetsNetworkinventory extends PluginGlpiinventoryNetworkinventory
{
    /**
     * Keep native printers/network equipment unchanged. For supported custom
     * network assets, use the configured default SNMP credential.
     *
     * @param PluginGlpiinventoryTaskjobstate $jobstate
     * @return array<string, mixed>
     */
    public function run($jobstate): array
    {
        $itemtype = $jobstate->fields['itemtype'] ?? '';
        if (!in_array($itemtype, PluginFusinvcustomassetsStaticmisc::getNetworkAssetTypes(), true)) {
            return parent::run($jobstate);
        }

        $state_id = (int) ($jobstate->fields['id'] ?? 0);
        $item_id  = (int) ($jobstate->fields['items_id'] ?? 0);
        $taskjob  = new PluginGlpiinventoryTaskjob();
        $agent    = new Agent();
        $state    = new PluginGlpiinventoryTaskjobstate();

        if (!$taskjob->getFromDB((int) ($jobstate->fields['plugin_glpiinventory_taskjobs_id'] ?? 0))) {
            return $this->finishWithError($jobstate, 'Görev kaydı bulunamadı.');
        }

        if (!$agent->getFromDB((int) ($jobstate->fields['agents_id'] ?? 0))) {
            return $this->finishWithError($jobstate, 'Envanter aracısı bulunamadı.');
        }

        $tasks_id = (int) ($taskjob->fields['plugin_glpiinventory_tasks_id'] ?? 0);
        $ip = $this->getDeviceIPOfTaskID($itemtype, $item_id, $tasks_id);
        if (!is_string($ip) || trim($ip) === '') {
            return $this->finishWithError(
                $jobstate,
                'Bu özel varlıkta IP adresi bulunamadı. Network Ports kapasitesini etkinleştirip bir portuna IP adresi tanımlayın.'
            );
        }

        $settings = Config::getConfigurationValues('plugin:fusinvcustomassets', ['snmpcredentials_id']);
        $credential_id = (int) ($settings['snmpcredentials_id'] ?? 0);
        $credential = new SNMPCredential();
        if ($credential_id <= 0 || !$credential->getFromDB($credential_id)) {
            return $this->finishWithError(
                $jobstate,
                'Özel varlıklar için varsayılan SNMP kimlik bilgisi seçilmemiş veya artık mevcut değil. Eklenti ayarlarından SNMP kimlik bilgisi seçin.'
            );
        }

        $plugin_config = new PluginGlpiinventoryConfig();
        $threads = (int) ($agent->fields['threads_networkinventory'] ?? 0);
        $timeout = (int) ($agent->fields['timeout_networkinventory'] ?? 0);

        $param_attrs = [
            'THREADS_QUERY' => $threads === 0
                ? $plugin_config->getValue('threads_networkinventory')
                : $threads,
            'TIMEOUT' => $timeout === 0
                ? $plugin_config->getValue('timeout_networkinventory')
                : $timeout,
            'PID' => $state_id,
        ];

        $device_attrs = [
            'TYPE'        => 'NETWORKING',
            'ID'          => $item_id,
            'IP'          => $ip,
            'AUTHSNMP_ID' => $credential_id,
        ];

        $state->changeStatus($state_id, 1);
        $taskjoblog = new PluginGlpiinventoryTaskjoblog();
        $taskjoblog->addTaskjoblog(
            $state_id,
            0,
            Agent::class,
            '1',
            $param_attrs['THREADS_QUERY'] . ' threads ' . $param_attrs['TIMEOUT'] . ' timeout'
        );

        $toolbox = new PluginGlpiinventoryToolbox();
        $auth_node = $toolbox->addAuth($credential_id);
        $auth_nodes = [];
        if (is_array($auth_node) && count($auth_node) > 0) {
            $auth_nodes[] = $auth_node;
        }

        return [
            'OPTION' => [
                'NAME' => 'SNMPQUERY',
                'PARAM' => [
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

    /**
     * Finish the job state cleanly when a custom target cannot be scanned.
     *
     * @param PluginGlpiinventoryTaskjobstate $jobstate
     * @param string $message
     * @return array
     */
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
