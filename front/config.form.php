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

echo "<div class='container-fluid'>";
echo "<div class='card'>";
echo "<div class='card-header'><h2>" . htmlescape(__('Custom asset SNMP settings', 'fusinvcustomassets')) . "</h2></div>";
echo "<div class='card-body'>";
echo "<p>" . htmlescape(__('Select the default SNMP credential used when a custom network asset is selected as a task target.', 'fusinvcustomassets')) . "</p>";
echo "<form method='post' action='" . htmlescape($_SERVER['PHP_SELF']) . "'>";
echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);
echo "<div class='mb-3'>";
echo "<label class='form-label'>" . htmlescape(SNMPCredential::getTypeName(1)) . "</label>";
Dropdown::show(SNMPCredential::class, [
    'name'        => 'snmpcredentials_id',
    'value'       => $current_credential,
    'entity'      => $_SESSION['glpiactive_entity'] ?? 0,
    'entity_sons' => 1,
]);
echo "</div>";
echo "<button type='submit' class='btn btn-primary' name='update' value='1'>" . htmlescape(_x('button', 'Save')) . "</button>";
Html::closeForm();
echo "</div></div></div>";

Html::footer();
