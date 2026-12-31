<?php

if (!defined('GLPI_ROOT')) {
    die('Direct access not allowed');
}

Session::checkRight(Config::$rightname, UPDATE);

if (isset($_POST['update'])) {
    Session::checkCSRF($_POST);
    $credential_id = (int) ($_POST['snmpcredentials_id'] ?? 0);
    Config::setConfigurationValues('plugin:fusinvcustomassets', [
        'snmpcredentials_id' => $credential_id,
    ]);
    Session::addMessageAfterRedirect(__('Settings saved'));
    Html::redirect($CFG_GLPI['root_doc'] . '/plugins/fusinvcustomassets/front/config.form.php');
}

$settings = Config::getConfigurationValues('plugin:fusinvcustomassets', ['snmpcredentials_id']);
$current_credential = (int) ($settings['snmpcredentials_id'] ?? 0);

Html::header(
    __('Custom asset SNMP settings', 'fusinvcustomassets'),
    $_SERVER['PHP_SELF'],
    'config',
    'plugins'
);

echo "<div class='container-fluid'><div class='card'><div class='card-header'><h2>";
echo htmlescape(__('Custom asset SNMP settings', 'fusinvcustomassets'));
echo "</h2></div><div class='card-body'>";
echo '<p>' . htmlescape(__('Select the default SNMP credential used for custom network asset targets.', 'fusinvcustomassets')) . '</p>';

echo "<form method='post' action='" . htmlescape($_SERVER['PHP_SELF']) . "'>";
echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);
echo "<div class='mb-3'><label class='form-label'>";
echo htmlescape(SNMPCredential::getTypeName(1));
echo '</label>';
Dropdown::show(SNMPCredential::class, [
    'name'        => 'snmpcredentials_id',
    'value'       => $current_credential,
    'entity'      => $_SESSION['glpiactive_entity'] ?? 0,
    'entity_sons' => 1,
]);
echo "</div><button type='submit' class='btn btn-primary' name='update' value='1'>";
echo htmlescape(_x('button', 'Save'));
echo '</button>';
Html::closeForm();

echo '<hr><h3>' . htmlescape(__('Detected custom network asset types')) . '</h3>';
if (class_exists('PluginFusinvcustomassetsStaticmisc')) {
    $types = PluginFusinvcustomassetsStaticmisc::getNetworkAssetTypes();
    if ($types === []) {
        echo '<p class="text-warning">' . htmlescape(__('No custom asset definitions with Inventory → Network device capacity were detected.')) . '</p>';
    } else {
        echo '<ul>';
        foreach ($types as $itemtype) {
            echo '<li>' . htmlescape($itemtype::getTypeName(Session::getPluralNumber())) . ' <small>(' . htmlescape($itemtype) . ')</small></li>';
        }
        echo '</ul>';
    }
}

echo '</div></div></div>';
Html::footer();
