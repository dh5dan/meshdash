<?php
function setGroupSettingsFailure(string $message, ?SQLite3 $db = null): bool
{
    $GLOBALS['groupSettingsError'] = $message;

    if ($db instanceof SQLite3 && $db->lastErrorCode() !== 0)
    {
        error_log('saveGroupsSettings: ' . $db->lastErrorMsg());
    }

    return false;
}

function groupSettingsPostMaxBytes(): int
{
    $value = trim((string) ini_get('post_max_size'));

    if ($value === '' || $value === '0')
    {
        return 0;
    }

    if (preg_match('/^(\d+)\s*([KMG])?$/i', $value, $matches) !== 1)
    {
        return 0;
    }

    $bytes = (int) $matches[1];
    $unit  = strtoupper($matches[2] ?? '');
    $power = $unit === 'G' ? 3 : ($unit === 'M' ? 2 : ($unit === 'K' ? 1 : 0));

    for ($i = 0; $i < $power; $i++)
    {
        $bytes *= 1024;
    }

    return $bytes;
}

function groupSettingsRequestTooLarge(): bool
{
    $contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);
    $postMaxBytes  = groupSettingsPostMaxBytes();

    return $contentLength !== false
        && $contentLength !== null
        && $postMaxBytes > 0
        && $contentLength > $postMaxBytes;
}

function isRegularMainGroupId($groupId): bool
{
    if (!is_int($groupId) && !is_string($groupId))
    {
        return false;
    }

    $groupId = (string) $groupId;

    if (preg_match('/^[1-9][0-9]*$/D', $groupId) !== 1)
    {
        return false;
    }

    return filter_var($groupId, FILTER_VALIDATE_INT) !== false;
}

function saveGroupsSettings(): bool
{
    $GLOBALS['groupSettingsError'] = '';

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || ($_POST['sendData'] ?? '') !== '1'
        || ($_POST['groupRequestStart'] ?? '') !== 'mesh-groups-v1'
        || ($_POST['groupRequestEnd'] ?? '') !== 'mesh-groups-v1')
    {
        return setGroupSettingsFailure('Die Gruppenanfrage ist unvollständig. Bitte die Seite neu laden und erneut speichern.');
    }

    if (groupSettingsRequestTooLarge())
    {
        return setGroupSettingsFailure('Die Anfrage überschreitet das zulässige POST-Limit. Es wurden keine Einstellungen geändert.');
    }

    if (!isset($_POST['groupsPayload']) || !is_string($_POST['groupsPayload']))
    {
        return setGroupSettingsFailure('Die Gruppenliste fehlt oder wurde abgeschnitten. Es wurden keine Einstellungen geändert.');
    }

    $payload = json_decode($_POST['groupsPayload'], true);

    $allowedPostFields = array(
        'sendData', 'groupRequestStart', 'groupsPayload', 'groupRequestEnd',
        'groupNumberEmergency', 'groupEnabledEmergency', 'groupSoundEmergency',
        'groupPosEnabled', 'groupCetEnabled', 'groupSoundPosEnabled', 'groupSoundCetEnabled',
        'groupSoundNoFilterEnabled', 'groupSoundOwnCallEnabled',
        'msgExportGroup', 'msgExportEnable', 'groupSoundFile',
    );
    foreach (array_keys($_POST) as $postField)
    {
        if (!is_string($postField) || !in_array($postField, $allowedPostFields, true))
        {
            return setGroupSettingsFailure('Die Anfrage enthält ein unerwartetes Formularfeld.');
        }
    }

    if (!is_array($payload)
        || ($payload['version'] ?? null) !== 1
        || !isset($payload['originalIds'], $payload['rows'], $payload['deletedIds'])
        || !is_array($payload['originalIds'])
        || !is_array($payload['rows'])
        || !is_array($payload['deletedIds']))
    {
        return setGroupSettingsFailure('Die Gruppenliste ist ungültig oder unvollständig. Es wurden keine Einstellungen geändert.');
    }

    foreach (array_keys($payload) as $payloadField)
    {
        if (!in_array($payloadField, array('version', 'originalIds', 'rows', 'deletedIds'), true))
        {
            return setGroupSettingsFailure('Die Gruppenliste enthält unerwartete Daten.');
        }
    }

    if (count($payload['rows']) > 50)
    {
        return setGroupSettingsFailure('Es sind höchstens 50 reguläre Hauptgruppen zulässig. Es wurden keine Einstellungen geändert.');
    }

    $requestStart = $_POST['groupRequestStart'];
    $requestEnd   = $_POST['groupRequestEnd'];

    if (!is_string($requestStart) || !is_string($requestEnd))
    {
        return setGroupSettingsFailure('Die Formularvollständigkeit konnte nicht bestätigt werden.');
    }

    $originalIds = array();
    foreach ($payload['originalIds'] as $groupId)
    {
        if (!isRegularMainGroupId($groupId))
        {
            return setGroupSettingsFailure('Die übermittelte Gruppen-ID ist ungültig oder reserviert.');
        }

        $groupId = (string) $groupId;
        if (in_array($groupId, $originalIds, true))
        {
            return setGroupSettingsFailure('Die Gruppenliste enthält doppelte interne IDs.');
        }

        $originalIds[] = $groupId;
    }

    $deletedIds = array();
    foreach ($payload['deletedIds'] as $groupId)
    {
        if (!isRegularMainGroupId($groupId))
        {
            return setGroupSettingsFailure('Die Löschliste enthält eine ungültige oder reservierte Gruppen-ID.');
        }

        $groupId = (string) $groupId;
        if (in_array($groupId, $deletedIds, true))
        {
            return setGroupSettingsFailure('Die Löschliste enthält doppelte interne IDs.');
        }

        $deletedIds[] = $groupId;
    }

    $rows = array();
    $updatedIds = array();

    foreach ($payload['rows'] as $row)
    {
        if (!is_array($row)
            || !array_key_exists('id', $row)
            || !array_key_exists('number', $row)
            || !array_key_exists('enabled', $row)
            || !array_key_exists('sound', $row)
            || !is_string($row['number'])
            || !is_bool($row['enabled'])
            || !is_bool($row['sound']))
        {
            return setGroupSettingsFailure('Mindestens eine Gruppenzeile ist unvollständig oder ungültig. Es wurden keine Einstellungen geändert.');
        }

        foreach (array_keys($row) as $rowField)
        {
            if (!in_array($rowField, array('id', 'number', 'enabled', 'sound'), true))
            {
                return setGroupSettingsFailure('Eine Gruppenzeile enthält unerwartete Daten.');
            }
        }

        $groupId = null;
        if ($row['id'] !== null)
        {
            if (!isRegularMainGroupId($row['id']))
            {
                return setGroupSettingsFailure('Eine Gruppenzeile verwendet eine reservierte oder ungültige interne ID.');
            }

            $groupId = (string) $row['id'];
            if (!in_array($groupId, $originalIds, true) || in_array($groupId, $updatedIds, true))
            {
                return setGroupSettingsFailure('Eine Gruppen-ID wurde manipuliert oder mehrfach übermittelt.');
            }

            $updatedIds[] = $groupId;
        }

        $number = trim($row['number']);
        if ($row['enabled'])
        {
            if (preg_match('/^[1-9][0-9]{0,4}$/D', $number) !== 1)
            {
                return setGroupSettingsFailure('Aktive Hauptgruppen benötigen eine Gruppennummer von 1 bis 99999.');
            }
        }
        elseif ($number !== ''
            && (preg_match('/^-?[0-9]+$/D', $number) !== 1 || filter_var($number, FILTER_VALIDATE_INT) === false))
        {
            return setGroupSettingsFailure('Eine deaktivierte Gruppennummer muss leer oder eine gültige Ganzzahl sein.');
        }

        $rows[] = array(
            'id'      => $groupId,
            'number'  => $number === '' ? 0 : (int) $number,
            'enabled' => $row['enabled'] ? 1 : 0,
            'sound'   => $row['sound'] ? 1 : 0,
        );
    }

    if (count($rows) > 50)
    {
        return setGroupSettingsFailure('Es sind höchstens 50 reguläre Hauptgruppen zulässig. Es wurden keine Einstellungen geändert.');
    }

    for ($i = 0; $i < count($rows); $i++)
    {
        $row = $rows[$i];
        if ($row['enabled'] !== 1)
        {
            continue;
        }

        for ($j = $i + 1; $j < count($rows); $j++)
        {
            if ($rows[$j]['enabled'] === 1 && $rows[$j]['number'] === $row['number'])
            {
                return setGroupSettingsFailure('Aktive Hauptgruppen dürfen keine doppelten Gruppennummern besitzen.');
            }
        }
    }

    $postedCheckboxes = array(
        'groupEnabledEmergency', 'groupSoundEmergency', 'groupPosEnabled', 'groupCetEnabled',
        'groupSoundNoFilterEnabled', 'groupSoundOwnCallEnabled', 'groupSoundPosEnabled', 'groupSoundCetEnabled',
        'msgExportEnable',
    );
    $checkboxValues = array();
    foreach ($postedCheckboxes as $fieldName)
    {
        if (!array_key_exists($fieldName, $_POST))
        {
            $checkboxValues[$fieldName] = 0;
        }
        elseif ($_POST[$fieldName] === '1')
        {
            $checkboxValues[$fieldName] = 1;
        }
        else
        {
            return setGroupSettingsFailure('Ein Kontrollkästchen enthält einen ungültigen Wert.');
        }
    }

    foreach (array('groupNumberEmergency', 'groupSoundFile', 'msgExportGroup') as $fieldName)
    {
        if (!isset($_POST[$fieldName]) || !is_string($_POST[$fieldName]))
        {
            return setGroupSettingsFailure('Ein erforderliches Einstellungsfeld fehlt oder ist ungültig.');
        }
    }

    $emergencyNumber = trim($_POST['groupNumberEmergency']);
    if ($checkboxValues['groupEnabledEmergency'] === 1
        && preg_match('/^[1-9][0-9]{0,4}$/D', $emergencyNumber) !== 1)
    {
        return setGroupSettingsFailure('Die aktive Notfallgruppe benötigt eine Gruppennummer von 1 bis 99999.');
    }

    if ($checkboxValues['groupEnabledEmergency'] === 0
        && $emergencyNumber !== ''
        && preg_match('/^(?:0|[1-9][0-9]{0,4})$/D', $emergencyNumber) !== 1)
    {
        return setGroupSettingsFailure('Die deaktivierte Notfall-Gruppennummer ist ungültig.');
    }

    $msgExportGroup = trim($_POST['msgExportGroup']);
    if ($checkboxValues['msgExportEnable'] === 1)
    {
        $validExportGroup = $msgExportGroup !== '' && $msgExportGroup !== '0';
        if ($validExportGroup && preg_match('/^\d+$/D', $msgExportGroup) !== 1)
        {
            $validExportGroup = $msgExportGroup === '*'
                || (strlen($msgExportGroup) <= 6 && preg_match('/^[A-Z0-9]{1,2}[0-9][A-Z0-9]{1,4}$/iD', $msgExportGroup) === 1);
        }

        if (!$validExportGroup)
        {
            return setGroupSettingsFailure('Die aktivierte HTML-Export-Gruppe ist ungültig.');
        }
    }

    $groupSoundFile = trim($_POST['groupSoundFile']);
    $validSoundFile = $groupSoundFile === '' || $groupSoundFile === 'new_message.wav';
    if (!$validSoundFile && strlen($groupSoundFile) <= 255)
    {
        $soundFiles = array_merge(
            glob(dirname(__DIR__) . '/sound/*.wav') ?: array(),
            glob(dirname(__DIR__) . '/sound/*.mp3') ?: array()
        );
        foreach ($soundFiles as $soundFilePath)
        {
            if (basename($soundFilePath) === $groupSoundFile)
            {
                $validSoundFile = true;
                break;
            }
        }
    }

    if (!$validSoundFile)
    {
        return setGroupSettingsFailure('Die ausgewählte Sound-Datei ist ungültig.');
    }

    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/groups.db';
    $dbFilenameRoot = 'database/groups.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $db              = null;
    $inTransaction   = false;

    try
    {
        $db = new SQLite3($dbFilename, SQLITE3_OPEN_READWRITE);
        $db->busyTimeout(SQLITE3_BUSY_TIMEOUT);
        if (!$db->exec('PRAGMA synchronous = NORMAL;'))
        {
            throw new RuntimeException('Die Gruppen-Datenbank konnte nicht vorbereitet werden.');
        }

        if (!$db->exec('BEGIN IMMEDIATE TRANSACTION'))
        {
            setGroupSettingsFailure('Die Gruppen-Datenbank ist derzeit gesperrt. Bitte erneut versuchen.', $db);
            $db->close();
            return false;
        }
        $inTransaction = true;

        $result = $db->query('SELECT groupId FROM groups WHERE groupId > 0 ORDER BY groupId');
        if (!$result instanceof SQLite3Result)
        {
            throw new RuntimeException('Hauptgruppen konnten nicht gelesen werden.');
        }

        $currentIds = array();
        while ($record = $result->fetchArray(SQLITE3_ASSOC))
        {
            $currentIds[] = (string) $record['groupId'];
        }
        $result->finalize();

        if ($originalIds !== $currentIds)
        {
            throw new DomainException('Die Gruppenliste wurde zwischenzeitlich geändert. Bitte neu laden.');
        }

        foreach ($deletedIds as $groupId)
        {
            if (!in_array($groupId, $originalIds, true) || in_array($groupId, $updatedIds, true))
            {
                throw new DomainException('Eine Löschanweisung ist ungültig oder widerspricht einer Änderung.');
            }
        }

        $coveredIds = array_merge($deletedIds, $updatedIds);
        sort($coveredIds, SORT_NUMERIC);
        $sortedOriginalIds = $originalIds;
        sort($sortedOriginalIds, SORT_NUMERIC);
        if ($coveredIds !== $sortedOriginalIds)
        {
            throw new DomainException('Die Gruppenanfrage enthält nicht alle vorhandenen Gruppen. Es wurde nichts gespeichert.');
        }

        $updateStatement = $db->prepare('UPDATE groups SET groupId = :newId, groupNumber = :number, groupEnabled = :enabled, groupSound = :sound WHERE groupId = :id');
        $insertStatement = $db->prepare('INSERT INTO groups (groupId, groupNumber, groupEnabled, groupSound) VALUES (:id, :number, :enabled, :sound)');
        $deleteStatement = $db->prepare('DELETE FROM groups WHERE groupId = :id');
        $specialStatement = $db->prepare('INSERT OR REPLACE INTO groups (groupId, groupNumber, groupEnabled, groupSound) VALUES (:id, :number, :enabled, :sound)');

        if (!$updateStatement instanceof SQLite3Stmt
            || !$insertStatement instanceof SQLite3Stmt
            || !$deleteStatement instanceof SQLite3Stmt
            || !$specialStatement instanceof SQLite3Stmt)
        {
            throw new RuntimeException('SQL-Statements konnten nicht vorbereitet werden.');
        }

        $keptRows = array();
        foreach ($rows as $row)
        {
            if ($row['enabled'] === 0 && $row['number'] === 0)
            {
                continue;
            }
            $keptRows[] = $row;
        }

        if (count($keptRows) > 50)
        {
            throw new DomainException('Es sind höchstens 50 gespeicherte Hauptgruppen zulässig.');
        }

        $deleteIds = array_values(array_unique(array_merge($deletedIds, array_map(
            static fn(array $row): string => (string) $row['id'],
            array_filter($rows, static fn(array $row): bool => $row['id'] !== null && $row['enabled'] === 0 && $row['number'] === 0)
        ))));

        foreach ($deleteIds as $groupId)
        {
            if (!$deleteStatement->bindValue(':id', (int) $groupId, SQLITE3_INTEGER))
            {
                throw new RuntimeException('Eine Gruppen-ID konnte nicht gebunden werden.');
            }
            $deleteResult = $deleteStatement->execute();
            if (!$deleteResult instanceof SQLite3Result || $db->changes() !== 1)
            {
                if ($deleteResult instanceof SQLite3Result) { $deleteResult->finalize(); }
                throw new RuntimeException('Eine zu entfernende Hauptgruppe konnte nicht gelöscht werden.');
            }
            $deleteResult->finalize();
            $deleteStatement->reset();
        }

        $tempRows = array();
        $candidateTempId = PHP_INT_MIN + 1024;
        foreach ($keptRows as $index => $row)
        {
            do
            {
                $tempId = $candidateTempId++;
                $occupied = $db->querySingle('SELECT 1 FROM groups WHERE groupId = ' . $tempId);
                if ($occupied === false)
                {
                    throw new RuntimeException('Eine temporäre Neuindizierungs-ID konnte nicht geprüft werden.');
                }
            }
            while ($occupied !== null);

            $tempRows[] = array('tempId' => $tempId, 'row' => $row);
            if ($row['id'] === null)
            {
                $statement = $insertStatement;
                $id = $tempId;
            }
            else
            {
                $statement = $updateStatement;
                $id = (int) $row['id'];
            }

            if (!$statement->bindValue(':id', $id, SQLITE3_INTEGER)
                || ($row['id'] !== null && !$statement->bindValue(':newId', $tempId, SQLITE3_INTEGER))
                || !$statement->bindValue(':number', $row['number'], SQLITE3_INTEGER)
                || !$statement->bindValue(':enabled', $row['enabled'], SQLITE3_INTEGER)
                || !$statement->bindValue(':sound', $row['sound'], SQLITE3_INTEGER))
            {
                throw new RuntimeException('Gruppenwerte konnten nicht an das SQL-Statement gebunden werden.');
            }
            $writeResult = $statement->execute();
            if (!$writeResult instanceof SQLite3Result)
            {
                throw new RuntimeException('Eine Hauptgruppe konnte nicht gespeichert werden.');
            }
            $writeResult->finalize();
            $statement->reset();
        }

        $reindexStatement = $db->prepare('UPDATE groups SET groupId = :newId WHERE groupId = :oldId');
        if (!$reindexStatement instanceof SQLite3Stmt)
        {
            throw new RuntimeException('Die Neuindizierung konnte nicht vorbereitet werden.');
        }
        foreach ($tempRows as $index => $tempRow)
        {
            $finalId = $index + 1;
            $currentId = $tempRow['tempId'];
            if (!$reindexStatement->bindValue(':newId', $finalId, SQLITE3_INTEGER)
                || !$reindexStatement->bindValue(':oldId', $currentId, SQLITE3_INTEGER))
            { throw new RuntimeException('Eine interne Gruppen-ID konnte nicht neu indiziert werden.'); }
            $reindexResult = $reindexStatement->execute();
            if (!$reindexResult instanceof SQLite3Result || $db->changes() !== 1)
            {
                if ($reindexResult instanceof SQLite3Result) { $reindexResult->finalize(); }
                throw new RuntimeException('Eine Hauptgruppe konnte nicht neu indiziert werden.');
            }
            $reindexResult->finalize();
            $reindexStatement->reset();
        }

        $specialRows = array(
            -1 => array(0, 0, $checkboxValues['groupSoundNoFilterEnabled']),
            -2 => array(0, 0, $checkboxValues['groupSoundOwnCallEnabled']),
            -3 => array(-3, $checkboxValues['groupPosEnabled'], $checkboxValues['groupSoundPosEnabled']),
            -4 => array(-4, $checkboxValues['groupCetEnabled'], $checkboxValues['groupSoundCetEnabled']),
            -112 => array($emergencyNumber === '' ? 0 : (int) $emergencyNumber, $checkboxValues['groupEnabledEmergency'], $checkboxValues['groupSoundEmergency']),
        );

        foreach ($specialRows as $groupId => $values)
        {
            if (!$specialStatement->bindValue(':id', $groupId, SQLITE3_INTEGER)
                || !$specialStatement->bindValue(':number', $values[0], SQLITE3_INTEGER)
                || !$specialStatement->bindValue(':enabled', $values[1], SQLITE3_INTEGER)
                || !$specialStatement->bindValue(':sound', $values[2], SQLITE3_INTEGER))
            {
                throw new RuntimeException('Sondergruppenwerte konnten nicht an das SQL-Statement gebunden werden.');
            }
            $specialResult = $specialStatement->execute();
            if (!$specialResult instanceof SQLite3Result)
            {
                throw new RuntimeException('Eine Sondergruppe konnte nicht gespeichert werden.');
            }
            $specialResult->finalize();
            $specialStatement->reset();
        }

        if (!$db->exec('COMMIT'))
        {
            throw new RuntimeException('Die Gruppenänderung konnte nicht bestätigt werden.');
        }
        $inTransaction = false;
        $db->close();
        $db = null;
    }
    catch (Throwable $exception)
    {
        if ($db instanceof SQLite3 && $inTransaction)
        {
            $db->exec('ROLLBACK');
        }

        if ($db instanceof SQLite3)
        {
            $lastError = $db->lastErrorMsg();
            if ($lastError !== 'not an error')
            {
                error_log('saveGroupsSettings: ' . $lastError);
            }
            $db->close();
        }

        $message = $exception instanceof DomainException
            ? $exception->getMessage()
            : 'Die Gruppen konnten nicht vollständig gespeichert werden. Es wurden keine Gruppenänderungen übernommen.';
        return setGroupSettingsFailure($message);
    }

    $parameterValues = array(
        array('groupSoundFile', $groupSoundFile, 'txt'),
        array('msgExportGroup', $msgExportGroup, 'txt'),
        array('msgExportEnable', $checkboxValues['msgExportEnable'], 'int'),
    );

    foreach ($parameterValues as $parameter)
    {
        try
        {
            if (!setParamData($parameter[0], $parameter[1], $parameter[2]))
            {
                return setGroupSettingsFailure('Die Hauptgruppen wurden gespeichert; ein allgemeiner Parameter konnte danach nicht gespeichert werden. Bitte Einstellungen prüfen.');
            }
        }
        catch (Throwable $exception)
        {
            return setGroupSettingsFailure('Die Hauptgruppen wurden gespeichert; ein allgemeiner Parameter konnte danach nicht gespeichert werden. Bitte Einstellungen prüfen.');
        }
    }

    return true;
}

function getGroupParameter(int $mode = 0): bool|array
{
    #Ermitte Aufrufpfad um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/groups.db';
    $dbFilenameRoot = 'database/groups.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $returnValue    = array();

    $db  = new SQLite3($dbFilename, SQLITE3_OPEN_READONLY);
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

    $sql = "SELECT * 
              FROM groups
          ORDER BY groupId;
         ";

    $logArray   = array();
    $logArray[] = "getGroupParameter: Database: $dbFilename";

    $res = safeDbRun( $db,  $sql, 'query', $logArray);

    if ($res === false)
    {
        #Close and write Back WAL
        $db->close();
        unset($db);

        return false;
    }

    $rows = 0;
    while ($dsData = $res->fetchArray(SQLITE3_ASSOC))
    {
        $rows++;

        if ($mode == 0)
        {
            $groupId                               = $dsData['groupId'] ?? 0;
            $returnValue[$groupId]['groupNumber']  = $dsData['groupNumber'] ?? 0;
            $returnValue[$groupId]['groupEnabled'] = $dsData['groupEnabled'] ?? 0;
            $returnValue[$groupId]['groupSound']   = $dsData['groupSound'] ?? 0;
        }
        else if ( $dsData['groupEnabled'] ?? 0 == 1)
        {
            $groupId                        = $dsData['groupId'] ?? 0;
            $groupNumber                    = $dsData['groupNumber'] ?? 0;
            $returnValue[$groupId]['id']    = $groupNumber;

            if (isMobile() === false)
            {
                $returnValue[$groupId]['label'] = 'Gruppe ' . $groupNumber;
            }
            else
            {
                $returnValue[$groupId]['label'] = $groupNumber;
            }

            switch ($groupId)
            {
                case -3:
                    $returnValue[$groupId]['label'] = 'POS';
                    break;
                case -4:
                    $returnValue[$groupId]['label'] = 'CET';
                    break;
            }
        }
    }

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($rows == 0)
    {
        return false;
    }

    return $returnValue;
}

function getGroupTabsJson(): bool|string
{
    $tabs     = array();
    $callSign = getParamData('callSign');

    #Predefined fixed Tabs
    $tabs[0]['id'] = -2;
    $tabs[0]['label'] = $callSign;
    $tabs[1]['id'] = -1;
    $tabs[1]['label'] = 'Kein Filter';

    #User defined Tabs
    $resGetGroupParameter = getGroupParameter(1);

    if ($resGetGroupParameter !== false)
    {
        $emergencyTab = null;

        foreach ($resGetGroupParameter as $groupId => $tabData)
        {
            if ((int) $groupId === -112)
            {
                $emergencyTab = $tabData;
                continue;
            }

            $tabs[] = $tabData;
        }

        if ($emergencyTab !== null)
        {
            $tabs[] = $emergencyTab;
        }
    }

    return json_encode($tabs, JSON_UNESCAPED_UNICODE);
}

