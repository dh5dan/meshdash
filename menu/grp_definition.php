<?php
require_once '../dbinc/param.php';
require_once '../include/func_php_core.php';
require_once '../include/func_php_index.php';

$previousWorkingDirectory = getcwd();
try
{
    chdir(dirname(__DIR__));
    if (!file_exists('database/db_migrations.db'))
    {
        initSQLiteDatabase('db_migrations');
    }
    if (!file_exists('database/groups.db'))
    {
        initSQLiteDatabase('groups');
    }
    checkDbUpgrade('groups');
}
catch (Throwable $exception)
{
    error_log('EmergencyGroup-Migration: ' . $exception->getMessage());
    http_response_code(500);
    echo '<p class="failureHint">Die Gruppeneinstellungen konnten wegen eines Datenbank-Migrationskonflikts nicht geladen werden. Bitte Administrator informieren.</p>';
    return;
}
finally
{
    if ($previousWorkingDirectory !== false) { chdir($previousWorkingDirectory); }
}

$userLang = getParamData('language');
$userLang = $userLang == '' ? 'de' : $userLang;

echo '<!DOCTYPE html>';
echo '<html lang="' . $userLang . '">';
echo '<head><title data-i18n="submenu.grp_definition.lbl.title">Gruppendefinition</title>';

#Prevnts UTF8 Errors on misconfigured php.ini
ini_set( 'default_charset', 'UTF-8' );

echo '<script type="text/javascript" src="../jquery/jquery.min.js"></script>';
echo '<script type="text/javascript" src="../jquery/jquery-ui.js"></script>';
echo '<link rel="stylesheet" href="../jquery/jquery-ui.css">';
echo '<link rel="stylesheet" href="../jquery/css/jq_custom.css">';

if ((getParamData('darkMode') ?? 0) == 1)
{
    echo '<link rel="stylesheet" href="../css/dark_mode.css?' . microtime() . '">';
}
else
{
    echo '<link rel="stylesheet" href="../css/normal_mode.css?' . microtime() . '">';
}

echo '<link rel="stylesheet" href="../css/grp_definition.css?' . microtime() . '">';
echo '<link rel="stylesheet" href="../css/loader.css?' . microtime() . '">';
echo '</head>';
echo '<body>';

require_once '../include/func_js_grp_definition.php';
require_once '../include/func_php_grp_definition.php';
require_once '../include/func_php_config_alerting.php';
require_once '../include/func_js_core.php';

#Show all Errors for debugging
error_reporting(E_ALL);
ini_set('display_errors',1);

$sendData       = $_REQUEST['sendData'] ?? 0;
$sendDataUpload = $_REQUEST['sendDataUpload'] ?? 0;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && groupSettingsRequestTooLarge()
    && !array_key_exists('sendData', $_POST))
{
    echo '<span class="failureHint">' . date('H:i:s') . '-Die Anfrage überschreitet das PHP-POST-Limit. Es wurden keine Einstellungen geändert.</span>';
}

#Check what oS is running
$osIssWindows = chkOsIsWindows();
$osName       = $osIssWindows === true ? 'Windows' : 'Linux';

$callSign = getParamData('callSign');
$ownCall  = explode('-', $callSign)[0];

$basename     = pathinfo(getcwd())['basename'];
$soundDirSub  = '../sound/';
$soundDirRoot = 'sound/';
$soundDir     = $basename == 'menu' ? $soundDirSub: $soundDirRoot;

if ($sendData === '1')
{
    $resSaveGroupsSetting = saveGroupsSettings();

    if ($resSaveGroupsSetting)
    {
        $saveSucceeded = true;
        echo '<span class="successHint">' . date('H:i:s') . '-Settings erfolgreich abgespeichert!</span>';
    }
    else
    {
        $errorMessage = $GLOBALS['groupSettingsError'] ?? 'Es gab einen Fehler beim Abspeichern der Settings!';
        echo '<span class="failureHint">' . date('H:i:s') . '-' . htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}

#Delete Soundfile
if ($sendDataUpload === '3')
{
    $deleteFileImage         = trim($_POST['deleteFileImage']);
    $deleteFileImageFullPath = $soundDir . $deleteFileImage;

    if (file_exists($deleteFileImageFullPath))
    {
        if(unlink($deleteFileImageFullPath))
        {
            echo '<br><span class="successHint">' . date('H:i:s') . '-' . $deleteFileImage . ' erfolgreich gelöscht.</span>';
        }
        else
        {
            echo '<br><span class="failureHint">' . date('H:i:s') . '-Fehler beim Löschen von ' . $deleteFileImage . '</span>';
        }
    }
    else
    {
        echo '<br><span class="failureHint">' . date('H:i:s') . '-' . $deleteFileImage . ' nicht im Sound-Verzeichnis gefunden.</span>';
    }
}

#Upload soundfile
if ($sendDataUpload === '6')
{
    // Prüft, ob eine Datei hochgeladen wurde und ob sie eine ZIP-Datei ist
    if (isset($_FILES['uploadSoundFile']) && $_FILES['uploadSoundFile']['error'] === UPLOAD_ERR_OK)
    {
        if (copy($_FILES['uploadSoundFile']['tmp_name'], $soundDir . $_FILES['uploadSoundFile']['name']))
        {
            unlink($_FILES['uploadSoundFile']['tmp_name']);

            if ($osIssWindows === false)
            {
                exec('chmod 644 ' . $soundDir . $_FILES['uploadSoundFile']['name']);
            }

            echo '<span class="successHint">' . date('H:i:s') . '-'
                . $_FILES['uploadSoundFile']['name'] . ' erfolgreich hochgeladen!</span>';
        }
        else
        {
            echo '<span class="failureHint">' . date('H:i:s') . '-Fehler beim Hochladen von: '
                . $_FILES['uploadSoundFile']['name'] . '!</span>';
        }
    }
}

$resGetGroupParameter = getGroupParameter();
$resGetGroupParameter = is_array($resGetGroupParameter) ? $resGetGroupParameter : array();
$mainGroups = array();

foreach ($resGetGroupParameter as $groupId => $groupData)
{
    if ($groupId > 0)
    {
        $mainGroups[$groupId] = $groupData;
    }
}

$originalMainGroupIds = array_map('strval', array_keys($mainGroups));

$groupEnabledEmergency = $resGetGroupParameter[-112]['groupEnabled'] ?? 0; // Notfall gruppe

$groupPosEnabled = $resGetGroupParameter[-3]['groupEnabled'] ?? 0; // Pos gruppe
$groupCetEnabled = $resGetGroupParameter[-4]['groupEnabled'] ?? 0; // Cet gruppe

$groupEnabledEmergencyChecked = $groupEnabledEmergency == 1 ? 'checked' : ''; // Notfall gruppe
$groupPosEnabledChecked = $groupPosEnabled == 1 ? 'checked' : '';
$groupCetEnabledChecked = $groupCetEnabled == 1 ? 'checked' : '';

$groupSoundEmergency        = $resGetGroupParameter[-112]['groupSound'] ?? 0; // Notfall-Gruppe
$groupSoundNoFilterEnabled = $resGetGroupParameter[-1]['groupSound'] ?? 0; // Kein Filter
$groupSoundOwnCallEnabled  = $resGetGroupParameter[-2]['groupSound'] ?? 0; // Own Call
$groupSoundPosEnabled      = $resGetGroupParameter[-3]['groupSound'] ?? 0; // Kein Filter
$groupSoundCetEnabled      = $resGetGroupParameter[-4]['groupSound'] ?? 0; // Own Call

$groupSoundEmergencyChecked        = $groupSoundEmergency == 1 ? 'checked' : ''; // Notfall-Gruppe
$groupSoundOwnCallEnabledChecked  = $groupSoundOwnCallEnabled == 1 ? 'checked' : ''; // Own Call
$groupSoundNoFilterEnabledChecked = $groupSoundNoFilterEnabled == 1 ? 'checked' : ''; // Kein Filter
$groupSoundPosEnabledChecked  = $groupSoundPosEnabled == 1 ? 'checked' : ''; // POS Call
$groupSoundCetEnabledChecked = $groupSoundCetEnabled == 1 ? 'checked' : ''; // CET Filter

$groupNumberEmergency = $resGetGroupParameter[-112]['groupNumber'] ?? 0; // Notfall gruppe

$groupSoundFile = getParamData('groupSoundFile');
$groupSoundFile = $groupSoundFile == '' ? 'new_message.wav' : $groupSoundFile;

$msgExportGroup    = getParamData('msgExportGroup') ?? '';
$msgExportEnable   = getParamData('msgExportEnable') ?? 0;
$msgExportEnableChecked   = $msgExportEnable == 1 ? 'checked' : '';

echo '<h2><span data-i18n="submenu.grp_definition.lbl.title">Gruppendefinition</span>';
echo '<br><span class="hintText failureHint"><span data-i18n="submenu.grp_definition.lbl.sub-title">Hinweis: Reload nötig für Anzeige!</span></span></h2>';

echo '<form id="frmGrpDefinition" method="post" action="' . $_SERVER['REQUEST_URI'] . '">';
echo '<input type="hidden" name="sendData" id="sendData" value="0" />';
echo '<input type="hidden" name="groupRequestStart" value="mesh-groups-v1" />';
echo '<input type="hidden" name="groupsPayload" id="groupsPayload" value="" />';
echo '<table id="groupSettingsTable">';

echo '<tr>';
echo '<td>&nbsp</td>';
echo '<td>&nbsp;</td>';
echo '<td>&#x2714;&#65039;/&#x274C;</td>';
echo '<td>&#x1F50A;/&#x1F507;</td>';
echo '</tr>';

echo '<tbody id="mainGroupRows" data-original-ids="' . htmlspecialchars(json_encode($originalMainGroupIds), ENT_QUOTES, 'UTF-8') . '">';
$visibleGroupNumber = 1;
foreach ($mainGroups as $groupId => $groupData)
{
    $safeGroupId = htmlspecialchars((string) $groupId, ENT_QUOTES, 'UTF-8');
    $groupNumber = htmlspecialchars((string) ($groupData['groupNumber'] ?? 0), ENT_QUOTES, 'UTF-8');
    $enabled     = ($groupData['groupEnabled'] ?? 0) == 1 ? 'checked' : '';
    $sound       = ($groupData['groupSound'] ?? 0) == 1 ? 'checked' : '';

    echo '<tr class="mainGroupRow" data-group-id="' . $safeGroupId . '">';
    echo '<td><span data-i18n="submenu.grp_definition.lbl.group">Gruppe</span> <span class="visibleGroupNumber">' . $visibleGroupNumber . '</span>:';
    echo ' <button type="button" class="removeMainGroup" aria-label="Gruppe entfernen" title="Gruppe entfernen">&times;</button></td>';
    echo '<td><input type="text" class="groupIdField mainGroupNumber" value="' . $groupNumber . '" placeholder="1-99999" /></td>';
    echo '<td class="tdCenter"><input type="checkbox" class="mainGroupEnabled" value="1" ' . $enabled . ' /></td>';
    echo '<td class="tdCenter"><input type="checkbox" class="mainGroupSound" value="1" ' . $sound . ' /></td>';
    echo '</tr>';
    $visibleGroupNumber++;
}
echo '</tbody>';

echo '<tbody><tr><td colspan="4"><button type="button" class="btnSaveGrpDefinition" id="btnAddMainGroup">+ Gruppe hinzufügen</button></td></tr></tbody>';
echo '<tbody>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.grp-own-call">Own-Call</span>:</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupSoundOwnCallEnabled" ' . $groupSoundOwnCallEnabledChecked . ' id="groupSoundOwnCallEnabled" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.grp-no-filter">Kein Filter</span>:</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupSoundNoFilterEnabled" ' . $groupSoundNoFilterEnabledChecked . ' id="groupSoundNoFilterEnabled" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="5">&nbsp;</td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.grp-pos-filter">POS-Filter</span>:</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupPosEnabled" ' . $groupPosEnabledChecked . ' id="groupPosEnabled" value="1" /></td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupSoundPosEnabled" ' . $groupSoundPosEnabledChecked . ' id="groupSoundPosEnabled" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.grp-cet-filter">CET-Filter</span>:</td>';
echo '<td class="">&nbsp;</td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupCetEnabled" ' . $groupCetEnabledChecked . ' id="groupCetEnabled" value="1" /></td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupSoundCetEnabled" ' . $groupSoundCetEnabledChecked . ' id="groupSoundCetEnabled" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="5">&nbsp;</td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.emergency-group">Notfall-Gruppe</span>:</td>';
echo '<td class="tdCenter"><input type="text" class="groupIdField" name="groupNumberEmergency" id="groupNumberEmergency" value="' . $groupNumberEmergency . '" placeholder="1-99999"  /></td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupEnabledEmergency" ' . $groupEnabledEmergencyChecked . ' id="groupEnabledEmergency" value="1" /></td>';
echo '<td class="tdCenter"><input type="checkbox" name="groupSoundEmergency" ' . $groupSoundEmergencyChecked . ' id="groupSoundEmergency" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.html-export-group">HTML-Export Gruppe</span>:</td>';
echo '<td class="tdCenter"><input type="text" name="msgExportGroup" id="msgExportGroup" class="groupExportField" value="' . $msgExportGroup . '" /></td>';
echo '<td class="tdCenter"><input type="checkbox" name="msgExportEnable" ' . $msgExportEnableChecked . ' id="msgExportEnable" value="1" /></td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="3" class="tdCenter smallHintText">* = all, Own-Call = ' . $ownCall . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="5"><hr></td>';
echo '</tr>';

echo '<tr>';
echo '<td><span data-i18n="submenu.grp_definition.lbl.media-file">Sound-Datei</span>:</td>';

echo '<td colspan="5">';
echo '<select name="groupSoundFile" id="groupSoundFile">';
selectSoundFile(showAlertMediaFiles(false), $groupSoundFile);
echo '</select>';
echo '</td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="5"><hr></td>';
echo '</tr>';

echo '<tr>';
echo '<td colspan="4">';
if (!empty($saveSucceeded))
{
    echo '<button type="button" class="failureHint" id="btnGrpDefinitionReload">
            <span data-i18n="submenu.grp_definition.btn.reload">MeshDash-Seite neu laden</span>
          </button>
         ';
}
else
{
    echo '<button type="button" class="btnSaveGrpDefinition" id="btnSaveGrpDefinition">
            <span data-i18n="submenu.grp_definition.btn.save-settings">Settings speichern</span>
          </button>
         ';
}
echo '</td>';
echo '</tr>';

echo '</tbody>';
echo '</table>';
echo '<input type="hidden" name="groupRequestEnd" value="mesh-groups-v1" />';
echo '</form>';

echo '<br>';
showAlertMediaFiles();

echo '<div id="pageLoading" class="pageLoadingSub"></div>';

echo '<script>
            $.getJSON("../translation.php?lang=' . $userLang . '", function(dict) {
            applyTranslation(dict); // siehe JS oben
            });
        </script>';

echo '</body>';
echo '</html>';
