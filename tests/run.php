<?php
declare(strict_types=1);

$root = dirname(__DIR__);
define('GLPI_ROOT', $root);
function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new LogicException($message);
    }
}

function __(string $name, string $domain): string { return $name; }
require $root . '/inc/staticmisc.class.php';
$methods = PluginFusinvcustomassetsStaticmisc::task_methods();
check(count($methods) === 1, 'Exactly one task method');
check($methods[0]['method'] === 'networkinventory', 'SNMP task method');
check($methods[0]['module'] === 'fusinvcustomassets', 'Plugin key');
check(PluginFusinvcustomassetsStaticmisc::getSnmpAssetTypes() === [], 'Safe when no classes have been loaded');
echo "Checks passed.\n";
