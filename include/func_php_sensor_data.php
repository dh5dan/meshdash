<?php
function getSensorData($loraIp, int $mode = 0): bool|array
{
    $url       = "http" . "://" . $loraIp . "/wx";
    $wxArray   = array();
    $debugFlag = false;

    $html = @file_get_contents($url);

    if ($html === false)
    {
        echo '<span class="failureHint">' . date('H:i:s') . '-Fehler beim Abrufen der WX-Seite.</span>';

        return false;
    }

    $doc = new DOMDocument();
    libxml_use_internal_errors(true); // Fehler unterdrücken (wegen ungültigem HTML)
    $doc->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($doc);
    $rows  = $xpath->query("//table//tr");

    foreach ($rows as $row)
    {
        $cols = $row->getElementsByTagName("td");

        if ($cols->length == 2)
        {
            $key   = trim(strip_tags($cols->item(0)->textContent));
            $value = trim(strip_tags($cols->item(1)->textContent));

            // Falls der Wert eine Maßeinheit hat, direkt mit abspeichern
            $wxArray[$key] = $value;
        }
    }

    $arrayGetLoraInfo = getLoraInfo($loraIp);
    if (isset($arrayGetLoraInfo['ina226']))
    {
        $wxArray = array_merge($wxArray, $arrayGetLoraInfo['ina226']);
    }

    if ($debugFlag === true)
    {
        // Debug-Ausgabe
        echo "<pre>";
        print_r($wxArray);
        echo "</pre>";
    }

    if (count($wxArray) > 0)
    {
        setSensorData($wxArray);
    }

    if (count($wxArray) == 0)
    {
        echo '<span class="failureHint">Keine Sensordaten gefunden.';
        echo '<br>Zeige zuletzt gespeicherte Werte, wenn vorhanden.</br></span>';
        return false;
    }

    if ($mode === 1)
    {
        return $wxArray;
    }

    return true;
}
function getSensorData2($loraIp, int $mode = 0): bool|array
{
    $url       = 'http://' . $loraIp . '/?page=wx';
    $wxArray   = array();
    $html      = @file_get_contents($url);

    if ($html === false)
    {
        echo '<span class="failureHint">' . date('H:i:s') . '-Fehler beim Abrufen der WX-Seite.</span>';

        return false;
    }

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($doc);

    #Anpassung an V 4.35c. Trigger auf Css Klasse hat sich geändert.
    $rows  = $xpath->query('//table[contains(concat(" ", normalize-space(@class), " "), " table ")]//tr');

    foreach ($rows as $row) {
        $tds = $row->getElementsByTagName('td');

        if ($tds->length === 2)
        {
            $key   = trim($tds->item(0)->nodeValue);
            $value = trim($tds->item(1)->nodeValue);

            // Normalize key
            $key = strtolower($key);
            $key = str_replace([' ', '-', ':', '(', ')'], '_', $key);

            if ($key === 'item')
            {
                continue;
            }

            switch ($key)
            {
                case 'bme_p_280':
                case 'bme680':
                case 'mcu811':
                case 'bmp390':

                case 'aht20':
                case 'sht21':
                case 'ina226':

                case 'lps33':
                case '1_wire':
                case 'temperature':
                case 'temperature__i2c_':
                case 'tout':
                case 'tout__1_wire_':
                case 'humidity':
                case 'qfe':
                case 'qnh':
                case 'altitude_asl':
                case 'gas':
                case 'eco2':
                    $key = $key == 'temperature__i2c_' ? 'temperature' : $key;
                    $key = $key == 'tout__1_wire_' ? 'tout' : $key;

                    $wxArray[$key] = $value;
                    break;

                default:
                    // Fallback: speichern, wenn noch nicht gesetzt
                    if (!isset($wxArray[$key]))
                    {
                        $wxArray[$key] = $value;
                    }
                    break;
            }
        }
    }

    $arrayGetLoraInfo = getLoraInfo2($loraIp);

    if (isset($arrayGetLoraInfo['ina226']))
    {
        $wxArray = array_merge($wxArray, $arrayGetLoraInfo['ina226']);
    }

    if (count($wxArray) > 0)
    {
        setSensorData2($wxArray);
    }

    if (count($wxArray) == 0)
    {
        echo '<span class="failureHint">Keine Sensordaten gefunden.';
        echo '<br>Zeige zuletzt gespeicherte Werte, wenn vorhanden.</br></span>';
        return false;
    }

    if ($mode === 1)
    {
        return $wxArray;
    }

    return true;
}
function showSensorData(): bool
{
    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensordata.db';
    $dbFilenameRoot = 'database/sensordata.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $deviceIsMobile = isMobile();

    $db = new SQLite3($dbFilename, SQLITE3_OPEN_READONLY);
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

    $sql = "SELECT * 
              FROM sensordata
          ORDER BY sensorDataId DESC
             LIMIT 1;
          ";

    $logArray   = array();
    $logArray[] = "showSensorData: Database: $dbFilename";

    $result = safeDbRun($db, $sql, 'query', $logArray);

    if ($result === false)
    {
        #Close and write Back WAL
        $db->close();
        unset($db);

        return false;
    }

    $dsData = $result->fetchArray(SQLITE3_ASSOC);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if (empty($dsData) === false)
    {
        $timeStamp = $dsData['timestamps'];

        echo "<br>";
        echo "<br>";

        echo '<table class="table">';

        echo '<tr>';
        echo '<th colspan="13" class="thCenter">Letzte gespeicherte Sensordaten vom ' . $timeStamp . '</th>';
        echo '</tr>';
        echo '<tr>';
        echo '<th colspan="13" ><hr></th>';
        echo '</tr>';

        ###############################################
        #Common
        $bme280         = $dsData['bme280'];
        $bme680         = $dsData['bme680'];
        $mcu811         = $dsData['mcu811'];
        $lsp33          = $dsData['lsp33'];
        $oneWire        = $dsData['oneWire'];
        $temp           = $dsData['temp'];
        $tout           = $dsData['tout'];
        $hum            = $dsData['hum'];
        $qfe            = $dsData['qfe'];
        $qnh            = $dsData['qnh'];
        $altAsl         = $dsData['altAsl'];
        $gas            = $dsData['gas'];
        $eCo2           = $dsData['eCo2'];
        $ina226vBus     = $dsData['ina226vBus'];
        $ina226vShunt   = $dsData['ina226vShunt'];
        $ina226vCurrent = $dsData['ina226vCurrent'];
        $ina226vPower   = $dsData['ina226vPower'];

        echo '<tr>';
        echo '<th>BME(P)280</th>';
        echo '<th>BME680</th>';
        echo '<th>MCU811</th>';

        if ($deviceIsMobile === false)
        {
            echo '<th>LPS33</th>';
            echo '<th>ONEWIRE</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $bme280 . '</td>';
            echo '<td>' . $bme680 . '</td>';
            echo '<td>' . $mcu811 . '</td>';
            echo '<td>' . $lsp33 . '</td>';
            echo '<td>' . $oneWire . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>TEMP</th>';
            echo '<th>TOUT</th>';
            echo '<th>HUM</th>';
            echo '<th>QFE</th>';
            echo '<th>QNH</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $temp . '</td>';
            echo '<td>' . $tout . '</td>';
            echo '<td>' . $hum . '</td>';
            echo '<td>' . $qfe . '</td>';
            echo '<td>' . $qnh . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>ALT asl</th>';
            echo '<th>GAS</th>';
            echo '<th>eCO2</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $altAsl . '</td>';
            echo '<td>' . $gas . '</td>';
            echo '<td>' . $eCo2 . '</td>';
            echo '</tr>';

            if ($ina226vBus !== '')
            {
                echo '<tr>';
                echo '<th>INA226<br>vBus</th>';
                echo '<th>INA226<br>vShunt</th>';
                echo '<th>INA226<br>vCurrent</th>';
                echo '<th>INA226<br>vPower</th>';
                echo '</tr>';

                echo '<tr>';
                echo '<td>' . $ina226vBus . '</td>';
                echo '<td>' . $ina226vShunt . '</td>';
                echo '<td>' . $ina226vCurrent . '</td>';
                echo '<td>' . $ina226vPower . '</td>';
                echo '</tr>';
            }
        }
        else
        {
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $bme280 . '</td>';
            echo '<td>' . $bme680 . '</td>';
            echo '<td>' . $mcu811 . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>LPS33</th>';
            echo '<th>ONEWIRE</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $lsp33 . '</td>';
            echo '<td>' . $oneWire . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>TEMP</th>';
            echo '<th>TOUT</th>';
            echo '<th>HUM</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $temp . '</td>';
            echo '<td>' . $tout . '</td>';
            echo '<td>' . $hum . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>QFE</th>';
            echo '<th>QNH</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $qfe . '</td>';
            echo '<td>' . $qnh . '</td>';
            echo '</tr>';

            echo '<tr>';
            echo '<th>ALT asl</th>';
            echo '<th>GAS</th>';
            echo '<th>eCO2</th>';
            echo '</tr>';

            echo '<tr>';
            echo '<td>' . $altAsl . '</td>';
            echo '<td>' . $gas . '</td>';
            echo '<td>' . $eCo2 . '</td>';
            echo '</tr>';

            if ($ina226vBus !== '')
            {
                echo '<tr>';
                echo '<th>INA226<br>vBus</th>';
                echo '<th>INA226<br>vShunt</th>';
                echo '<th>INA226<br>vCurrent</th>';
                echo '</tr>';

                echo '<tr>';
                echo '<td>' . $ina226vBus . '</td>';
                echo '<td>' . $ina226vShunt . '</td>';
                echo '<td>' . $ina226vCurrent . '</td>';
                echo '</tr>';

                echo '<tr>';
                echo '<th>INA226<br>vPower</th>';
                echo '</tr>';

                echo '<tr>';
                echo '<td>' . $ina226vPower . '</td>';
                echo '</tr>';
            }
        }

        echo '<table>';
    }
    else
    {
        echo "<h3>Keine gespeicherten Daten vorhanden.";
    }

    return true;
}
function checkSensor($resGetSensorData): bool
{
    #Check what oS is running
    $osIssWindows = chkOsIsWindows();
    $debugFlag    = false;

    #Setze AlertCount zurück wenn letzte Meldung > 1h
    checkSensorAlertCount();

    #Prüfe ob INA226 vorhanden ist
    $hasIna226 = isset($resGetSensorData['vbus']);

    #Prüfe, ob irgendein Sensor aus den Gruppen aktiv ist
    $anyTemSensorAktive    = false;
    $anyIna226SensorActive = false;

    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensordata.db';
    $dbFilenameRoot = 'database/sensordata.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $mxSendAlertMsg = 2;//Max. 2 Nachrichten in einer Stunde senden

    $db = new SQLite3($dbFilename, SQLITE3_OPEN_READONLY);
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

    $sql = "SELECT * 
             FROM sensordata 
             WHERE sensorDataId = (SELECT MAX(sensorDataId) 
                                     FROM sensordata
                                  );
                        ";

    $logArray   = array();
    $logArray[] = "checkSensor: Database: $dbFilename";

    $result = safeDbRun($db, $sql, 'query', $logArray);

    if ($result === false)
    {
        #Close and write Back WAL
        $db->close();
        unset($db);

        return false;
    }

    $dsData = $result->fetchArray(SQLITE3_ASSOC);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if (empty($dsData) === false)
    {
        if ($debugFlag === true)
        {
            echo "<br>SensorData<br><pre>";
            print_r($dsData);
            echo "</pre>";
        }

        $tempValue = preg_replace('/[^0-9.]/', '', $dsData['temp']);
        $toutValue = preg_replace('/[^0-9.]/', '', $dsData['tout']);

        $ina226vBus     = preg_replace('/[^0-9.]/', '',$dsData['ina226vBus']);
        $ina226vShunt   = preg_replace('/[^0-9.]/', '',$dsData['ina226vShunt']);
        $ina226vCurrent = preg_replace('/[^0-9.]/', '',$dsData['ina226vCurrent']);
        $ina226vPower   = preg_replace('/[^0-9.]/', '',$dsData['ina226vPower']);

        #########################################
        ######### Check INA226
        #########################################
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basenameIna226       = pathinfo(getcwd())['basename'];
        $dbFilenameSubIna226  = '../database/sensor_th_ina226.db';
        $dbFilenameRootIna226 = 'database/sensor_th_ina226.db';
        $dbFilenameIna226     = $basenameIna226 == 'menu' ? $dbFilenameSubIna226 : $dbFilenameRootIna226;

        $dbIna226 = new SQLite3($dbFilenameIna226, SQLITE3_OPEN_READONLY);
        $dbIna226->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

        $sqlIna226 = "SELECT * 
                        FROM sensorThIna226;
                     ";

        $logArray   = array();
        $logArray[] = "checkSensor_ina226: Database: $dbFilenameIna226";

        $resultThSensor = safeDbRun($dbIna226, $sqlIna226, 'query', $logArray);

        if ($resultThSensor === false)
        {
            #Close and write Back WAL
            $dbIna226->close();
            unset($dbIna226);

            return false;
        }

        $dsDataIna226 = $resultThSensor->fetchArray(SQLITE3_ASSOC);

        #Close and write Back WAL
        $dbIna226->close();
        unset($dbIna226);

        if ($debugFlag === true)
        {
            echo "<br>INA226-Data<br><pre>";
            print_r($dsDataIna226);
            echo "</pre>";
        }

        if (!empty($dsDataIna226) === true)
        {
            $resGetThIna226Data = getThIna226Data();

            if ($resGetThIna226Data === false)
            {
                return false;
            }

            if ($dsDataIna226["sensorThIna226vBusEnabled"] == 1)
            {
                $sensorThIna226vBusMinValue = $dsDataIna226["sensorThIna226vBusMinValue"];
                $sensorThIna226vBusMaxValue = $dsDataIna226["sensorThIna226vBusMaxValue"];
                $sensorThIna226vBusAlertMsg = $dsDataIna226["sensorThIna226vBusAlertMsg"];
                $sensorThIna226vBusDmGrpId  = $dsDataIna226["sensorThIna226vBusDmGrpId"];
                $anyIna226SensorActive      = true;

                if ($ina226vBus < $sensorThIna226vBusMinValue && $sensorThIna226vBusMinValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vBusAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vBus');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vBusDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vBus]: (' . $ina226vBus . ' < ' . $sensorThIna226vBusMinValue . ') ' . $sensorThIna226vBusAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vBus]: (' . $ina226vBus . ' < ' . $sensorThIna226vBusMinValue .') ' . $sensorThIna226vBusAlertMsg;
                        echo "<br>vBus Count:" . $resGetThIna226Data['sensorThIna226vBusAlertCount'];
                    }
                }

                if ($ina226vBus > $sensorThIna226vBusMaxValue && $sensorThIna226vBusMaxValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vBusAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vBus');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vBusDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vBus]: (' . $ina226vBus . ' > ' . $sensorThIna226vBusMaxValue . ') ' . $sensorThIna226vBusAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vBus]: (' . $ina226vBus . ' > ' . $sensorThIna226vBusMaxValue .') ' . $sensorThIna226vBusAlertMsg;
                        echo "<br>vBus Count:" . $resGetThIna226Data['sensorThIna226vBusAlertCount'];
                    }
                }
            }

            if ($dsDataIna226["sensorThIna226vShuntEnabled"] == 1)
            {
                $sensorThIna226vShuntMinValue = $dsDataIna226["sensorThIna226vShuntMinValue"];
                $sensorThIna226vShuntMaxValue = $dsDataIna226["sensorThIna226vShuntMaxValue"];
                $sensorThIna226vShuntAlertMsg = $dsDataIna226["sensorThIna226vShuntAlertMsg"];
                $sensorThIna226vShuntDmGrpId  = $dsDataIna226["sensorThIna226vShuntDmGrpId"];
                $anyIna226SensorActive        = true;

                if ($ina226vShunt < $sensorThIna226vShuntMinValue && $sensorThIna226vShuntMinValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vShuntAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vShunt');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vShuntDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vShunt]: (' . $ina226vShunt . ' < ' . $sensorThIna226vShuntMinValue . ') ' . $sensorThIna226vShuntAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vShunt]: (' . $ina226vShunt . ' < ' . $sensorThIna226vShuntMinValue .') ' . $sensorThIna226vShuntAlertMsg;
                        echo "<br>vShunt Count:" . $resGetThIna226Data['sensorThIna226vShuntAlertCount'];
                    }
                }

                if ($ina226vShunt > $sensorThIna226vShuntMaxValue && $sensorThIna226vShuntMaxValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vShuntAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vShunt');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vShuntDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vShunt]: (' . $ina226vShunt . ' > ' . $sensorThIna226vShuntMaxValue . ') ' . $sensorThIna226vShuntAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vShunt]: (' . $ina226vShunt . ' > ' . $sensorThIna226vShuntMaxValue .') ' . $sensorThIna226vShuntAlertMsg;
                        echo "<br>vShunt Count:" . $resGetThIna226Data['sensorThIna226vShuntAlertCount'];
                    }
                }
            }

            if ($dsDataIna226["sensorThIna226vCurrentEnabled"] == 1)
            {
                $sensorThIna226vCurrentMinValue = $dsDataIna226["sensorThIna226vCurrentMinValue"];
                $sensorThIna226vCurrentMaxValue = $dsDataIna226["sensorThIna226vCurrentMaxValue"];
                $sensorThIna226vCurrentAlertMsg = $dsDataIna226["sensorThIna226vCurrentAlertMsg"];
                $sensorThIna226vCurrentDmGrpId  = $dsDataIna226["sensorThIna226vCurrentDmGrpId"];
                $anyIna226SensorActive          = true;

                if ($ina226vCurrent < $sensorThIna226vCurrentMinValue && $sensorThIna226vCurrentMinValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vCurrentAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vCurrent');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vCurrentDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vCurrent]: (' . $ina226vCurrent . ' < ' . $sensorThIna226vCurrentMinValue . ') ' . $sensorThIna226vCurrentAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vCurrent]: (' . $ina226vCurrent . ' < ' . $sensorThIna226vCurrentMinValue .') ' . $sensorThIna226vCurrentAlertMsg;
                        echo "<br>vCurrent Count:" . $resGetThIna226Data['sensorThIna226vCurrentAlertCount'];
                    }
                }

                if ($ina226vCurrent > $sensorThIna226vCurrentMaxValue && $sensorThIna226vCurrentMaxValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vCurrentAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vCurrent');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vCurrentDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vCurrent]: (' . $ina226vCurrent . ' > ' . $sensorThIna226vCurrentMaxValue . ') ' . $sensorThIna226vCurrentAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vCurrent]: (' . $ina226vCurrent . ' > ' . $sensorThIna226vCurrentMaxValue .') ' . $sensorThIna226vCurrentAlertMsg;
                        echo "<br>vCurrent Count:" . $resGetThIna226Data['sensorThIna226vCurrentAlertCount'];
                    }
                }
            }

            if ($dsDataIna226["sensorThIna226vPowerEnabled"] == 1)
            {
                $sensorThIna226vPowerMinValue = $dsDataIna226["sensorThIna226vPowerMinValue"];
                $sensorThIna226vPowerMaxValue = $dsDataIna226["sensorThIna226vPowerMaxValue"];
                $sensorThIna226vPowerAlertMsg = $dsDataIna226["sensorThIna226vPowerAlertMsg"];
                $sensorThIna226vPowerDmGrpId  = $dsDataIna226["sensorThIna226vPowerDmGrpId"];
                $anyIna226SensorActive        = true;

                if ($ina226vPower < $sensorThIna226vPowerMinValue && $sensorThIna226vPowerMinValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vPowerAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vPower');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vPowerDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vPower]: (' . $ina226vPower . ' < ' . $sensorThIna226vPowerMinValue . ') ' . $sensorThIna226vPowerAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vPower]: (' . $ina226vPower . ' < ' . $sensorThIna226vPowerMinValue .') ' . $sensorThIna226vPowerAlertMsg;
                        echo "<br>vPower Count:" . $resGetThIna226Data['sensorThIna226vPowerAlertCount'];
                    }
                }

                if ($ina226vPower > $sensorThIna226vPowerMaxValue && $sensorThIna226vPowerMaxValue != '')
                {
                    if ($resGetThIna226Data['sensorThIna226vPowerAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('ina226','vPower');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThIna226vPowerDmGrpId;
                        $txQueueData['txMsg']  = 'Ina226[vPower]: (' . $ina226vPower . ' > ' . $sensorThIna226vPowerMaxValue . ') ' . $sensorThIna226vPowerAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . 'Ina226[vPower]: (' . $ina226vPower . ' > ' . $sensorThIna226vPowerMaxValue .') ' . $sensorThIna226vPowerAlertMsg;
                        echo "<br>vPower Count:" . $resGetThIna226Data['sensorThIna226vPowerAlertCount'];
                    }
                }
            }
        }

        #########################################
        ######### Check Temp
        #########################################
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basenameTemp       = pathinfo(getcwd())['basename'];
        $dbFilenameSubTemp  = '../database/sensor_th_temp.db';
        $dbFilenameRootTemp = 'database/sensor_th_temp.db';
        $dbFilenameTemp     = $basenameTemp == 'menu' ? $dbFilenameSubTemp : $dbFilenameRootTemp;

        $dbTemp = new SQLite3($dbFilenameTemp, SQLITE3_OPEN_READONLY);
        $dbTemp->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

        $sqlTemp = "SELECT * 
                      FROM sensorThTemp;
                   ";

        $logArray   = array();
        $logArray[] = "checkSensor_Temp: Database: $dbFilenameTemp";

        $resultThTempSensor = safeDbRun($dbTemp, $sqlTemp, 'query', $logArray);

        if ($resultThTempSensor === false)
        {
            #Close and write Back WAL
            $dbTemp->close();
            unset($dbTemp);

            return false;
        }

        $dsDataThTemp = $resultThTempSensor->fetchArray(SQLITE3_ASSOC);

        #Close and write Back WAL
        $dbTemp->close();
        unset($dbTemp);

        if ($debugFlag === true)
        {
            echo "<br>#############################################";
            echo "<br>tempValue:$tempValue";
            echo "<br>toutValue:$toutValue";

            echo "<br>Temp/Tout<br><pre>";
            print_r($dsDataThTemp);
            echo "</pre>";
        }

        if (!empty($dsDataThTemp))
        {
            $resGetThTempData = getThTempData();

            if ($resGetThTempData === false)
            {
                return false;
            }

            if ($dsDataThTemp["sensorThTempEnabled"] == 1)
            {
                $sensorThTempMinValue = $dsDataThTemp["sensorThTempMinValue"];
                $sensorThTempMaxValue = $dsDataThTemp["sensorThTempMaxValue"];
                $sensorThTempAlertMsg = $dsDataThTemp["sensorThTempAlertMsg"];
                $sensorThTempDmGrpId  = $dsDataThTemp["sensorThTempDmGrpId"];
                $anyTemSensorAktive   = true;

                if ($tempValue < $sensorThTempMinValue && $sensorThTempMinValue != '')
                {
                    if ($resGetThTempData['sensorThTempAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('temp','Temp');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThTempDmGrpId;
                        $txQueueData['txMsg']  = '[Temp]: (' . $tempValue . ' < ' . $sensorThTempMinValue . ') ' . $sensorThTempAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . '[Temp]: (' . $tempValue . ' < ' . $sensorThTempMinValue .') ' . $sensorThTempAlertMsg;
                        echo "<br>Temp Count:" . $resGetThTempData['sensorThTempAlertCount'];
                    }
                }

                if ($tempValue > $sensorThTempMaxValue && $sensorThTempMaxValue != '')
                {
                    if ($resGetThTempData['sensorThTempAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('temp','Temp');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThTempDmGrpId;
                        $txQueueData['txMsg']  = '[Temp]: (' . $tempValue . ' > ' . $sensorThTempMaxValue . ') ' . $sensorThTempAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . '[Temp]: (' . $tempValue . ' > ' . $sensorThTempMaxValue .') ' . $sensorThTempAlertMsg;
                        echo "<br>Temp Count:" . $resGetThTempData['sensorThTempAlertCount'];
                    }
                }
            }

            if ($dsDataThTemp["sensorThToutEnabled"] == 1)
            {
                $sensorThToutMinValue = $dsDataThTemp["sensorThToutMinValue"];
                $sensorThToutMaxValue = $dsDataThTemp["sensorThToutMaxValue"];
                $sensorThToutAlertMsg = $dsDataThTemp["sensorThToutAlertMsg"];
                $sensorThToutDmGrpId  = $dsDataThTemp["sensorThToutDmGrpId"];
                $anyTemSensorAktive   = true;

                if ($toutValue < $sensorThToutMinValue && $sensorThToutMinValue != '')
                {
                    if ($resGetThTempData['sensorThToutAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('temp','Tout');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThToutDmGrpId;
                        $txQueueData['txMsg']  = '[Tout]: (' . $toutValue . ' < ' . $sensorThToutMinValue . ') ' . $sensorThToutAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . '[Tout]: (' . $toutValue . ' < ' . $sensorThToutMinValue .') ' . $sensorThToutAlertMsg;
                        echo "<br>Tout Count:" . $resGetThTempData['sensorThToutAlertCount'];
                    }
                }

                if ($toutValue > $sensorThToutMaxValue && $sensorThToutMaxValue != '')
                {
                    if ($resGetThTempData['sensorThToutAlertCount'] < $mxSendAlertMsg)
                    {
                        setSensorAlertCounter('temp','Tout');
                        $txQueueData['txType'] = 'msg';
                        $txQueueData['txDst']  = $sensorThToutDmGrpId;
                        $txQueueData['txMsg']  = '[Tout]: (' . $toutValue . ' > ' . $sensorThToutMaxValue . ') ' . $sensorThToutAlertMsg;
                        setTxQueue($txQueueData);
                    }

                    if ($debugFlag === true)
                    {
                        echo "<br>" . '[Tout]: (' . $toutValue . ' > ' . $sensorThToutMaxValue .') ' . $sensorThToutAlertMsg;
                        echo "<br>Tout Count:" . $resGetThTempData['sensorThToutAlertCount'];
                    }
                }
            }
        }

        if ($debugFlag === true)
        {
            echo "<br>hasIna226:";
            var_dump($hasIna226);

            echo "<br>anyIna226SensorActive:";
            var_dump($anyIna226SensorActive);

            echo "<br>anyTemSensorAktive:";
            var_dump($anyTemSensorAktive);
        }

        # Wenn kein Ina226 vorhanden aber InaSensor aktiv dann alle abschalten
        if ($hasIna226 === false && $anyIna226SensorActive === true)
        {
            #Schalte alle Ina266 Sensoren ab
            echo "<br>Schalte alle Ina266 Sensoren ab";
            disableAllIna226Sensors();
            $anyIna226SensorActive = false;
        }
    }

    return true;
}
function checkSensorAlertCount(): bool
{
    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basenameIna226       = pathinfo(getcwd())['basename'];
    $dbFilenameSubIna226  = '../database/sensor_th_ina226.db';
    $dbFilenameRootIna226 = 'database/sensor_th_ina226.db';
    $dbFilenameIna226     = $basenameIna226 == 'menu' ? $dbFilenameSubIna226 : $dbFilenameRootIna226;

    $dbIna226 = new SQLite3($dbFilenameIna226, SQLITE3_OPEN_READONLY);
    $dbIna226->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

    $queryIna226 = "SELECT strftime('%s', 'now', 
                                CASE 
                                    -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                    WHEN (
                                        -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                        (strftime('%m', 'now') = '03' 
                                         AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                         AND strftime('%H:%M', 'now') >= '02:00') 
                                        OR 
                                        -- Sommerzeit: Monate April bis September
                                        (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                        OR 
                                        -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                        (strftime('%m', 'now') = '10' 
                                         AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                END
                                ) - strftime('%s', sensorThIna226vBusAlertTimestamp) AS Ina226vBusTimeDiff,
                                                   sensorThIna226vBusAlertCount,
                            strftime('%s', 'now', 
                                 CASE 
                                        -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                        WHEN (
                                            -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                            (strftime('%m', 'now') = '03' 
                                             AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                             AND strftime('%H:%M', 'now') >= '02:00') 
                                            OR 
                                            -- Sommerzeit: Monate April bis September
                                            (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                            OR 
                                            -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                            (strftime('%m', 'now') = '10' 
                                             AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                 END
                                 ) - strftime('%s', sensorThIna226vShuntAlertTimestamp) AS Ina226vShuntTimeDiff,
                                                    sensorThIna226vShuntAlertCount,
                            strftime('%s', 'now', 
                                CASE 
                                        -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                        WHEN (
                                            -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                            (strftime('%m', 'now') = '03' 
                                             AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                             AND strftime('%H:%M', 'now') >= '02:00') 
                                            OR 
                                            -- Sommerzeit: Monate April bis September
                                            (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                            OR 
                                            -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                            (strftime('%m', 'now') = '10' 
                                             AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                 END
                                 ) - strftime('%s', sensorThIna226vCurrentAlertTimestamp) AS Ina226vCurrentTimeDiff,
                                                    sensorThIna226vCurrentAlertCount,
                            strftime('%s', 'now', 
                                CASE 
                                        -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                        WHEN (
                                            -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                            (strftime('%m', 'now') = '03' 
                                             AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                             AND strftime('%H:%M', 'now') >= '02:00') 
                                            OR 
                                            -- Sommerzeit: Monate April bis September
                                            (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                            OR 
                                            -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                            (strftime('%m', 'now') = '10' 
                                             AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                 END
                                 ) - strftime('%s', sensorThIna226vPowerAlertTimestamp) AS Ina226vPowerTimeDiff,
                                                    sensorThIna226vPowerAlertCount
                    FROM sensorThIna226;
    ";

    $logArray   = array();
    $logArray[] = "checkSensorAlertCount (INA226): Database: $dbFilenameIna226";

    $resultIna226 = safeDbRun($dbIna226, $queryIna226, 'query', $logArray);

    if ($resultIna226 === false)
    {
        #Close and write Back WAL
        $dbIna226->close();
        unset($dbIna226);

        return false;
    }

    $dsDataIna226 = $resultIna226->fetchArray(SQLITE3_ASSOC);

    #Close and write Back WAL
    $dbIna226->close();
    unset($dbIna226);

    #Nur wenn Daten vorhanden sind, dann auch Array auslesen
    if ($dsDataIna226 !== false)
    {
        $Ina226vBusTimeDiff           = $dsDataIna226['Ina226vBusTimeDiff'];
        $sensorThIna226vBusAlertCount = $dsDataIna226['sensorThIna226vBusAlertCount'];

        if ($sensorThIna226vBusAlertCount > 0 && $Ina226vBusTimeDiff >= 3600)
        {
            resetSensorAlertCounter('ina226', 'vBus');
        }

        $Ina226vShuntTimeDiff           = $dsDataIna226['Ina226vShuntTimeDiff'];
        $sensorThIna226vShuntAlertCount = $dsDataIna226['sensorThIna226vShuntAlertCount'];

        if ($sensorThIna226vShuntAlertCount > 0 && $Ina226vShuntTimeDiff >= 3600)
        {
            resetSensorAlertCounter('ina226', 'vShunt');
        }

        $Ina226vCurrentTimeDiff           = $dsDataIna226['Ina226vCurrentTimeDiff'];
        $sensorThIna226vCurrentAlertCount = $dsDataIna226['sensorThIna226vCurrentAlertCount'];

        if ($sensorThIna226vCurrentAlertCount > 0 && $Ina226vCurrentTimeDiff >= 3600)
        {
            resetSensorAlertCounter('ina226', 'vCurrent');
        }

        $Ina226vPowerTimeDiff           = $dsDataIna226['Ina226vPowerTimeDiff'];
        $sensorThIna226vPowerAlertCount = $dsDataIna226['sensorThIna226vPowerAlertCount'];

        if ($sensorThIna226vPowerAlertCount > 0 && $Ina226vPowerTimeDiff >= 3600)
        {
            resetSensorAlertCounter('ina226', 'vPower');
        }
    }

    ################ Temp

    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensor_th_temp.db';
    $dbFilenameRoot = 'database/sensor_th_temp.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;

    $dbTemp = new SQLite3($dbFilename, SQLITE3_OPEN_READONLY);
    $dbTemp->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in millisekunden

    $queryTemp = "SELECT strftime('%s', 'now', 
                                CASE 
                                        -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                        WHEN (
                                            -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                            (strftime('%m', 'now') = '03' 
                                             AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                             AND strftime('%H:%M', 'now') >= '02:00') 
                                            OR 
                                            -- Sommerzeit: Monate April bis September
                                            (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                            OR 
                                            -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                            (strftime('%m', 'now') = '10' 
                                             AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                END
                                ) - strftime('%s', sensorThTempAlertTimestamp) AS tempTimeDiff,
                                                   sensorThTempAlertCount,
                         strftime('%s', 'now', 
                                CASE 
                                        -- Sommerzeit (letzter Sonntag im März bis letzter Sonntag im Oktober)
                                        WHEN (
                                            -- Berechnung für Sommerzeitbeginn: letzter Sonntag im März
                                            (strftime('%m', 'now') = '03' 
                                             AND strftime('%d', 'now') >= strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0') 
                                             AND strftime('%H:%M', 'now') >= '02:00') 
                                            OR 
                                            -- Sommerzeit: Monate April bis September
                                            (strftime('%m', 'now') IN ('04', '05', '06', '07', '08', '09'))
                                            OR 
                                            -- Berechnung für Sommerzeitende: letzter Sonntag im Oktober
                                            (strftime('%m', 'now') = '10' 
                                             AND strftime('%d', 'now') < strftime('%d', 'now', 'start of month', '+1 month', '-7 days', 'weekday 0'))
                                        ) 
                                        THEN '+2 hours'  -- UTC → MESZ (+2h)
                                        ELSE '+1 hours'  -- UTC → MEZ (+1h)
                                END
                                ) - strftime('%s', sensorThToutAlertTimestamp) AS toutTimeDiff,
                                                   sensorThToutAlertCount
                    FROM sensorThTemp;
    ";

    $logArray   = array();
    $logArray[] = "checkSensorAlertCount (Temp): Database: $dbFilenameIna226";

    $resultTemp = safeDbRun($dbTemp, $queryTemp, 'query', $logArray);

    if ($resultTemp === false)
    {
        #Close and write Back WAL
        $dbTemp->close();
        unset($dbTemp);

        return false;
    }

    $dsDataTemp = $resultTemp->fetchArray(SQLITE3_ASSOC);

    #Close and write Back WAL
    $dbTemp->close();
    unset($dbTemp);

    #Nur wenn Daten vorhanden sind, dann auch Array auslesen
    if ($dsDataTemp !== false)
    {
        $tempTimeDiff           = $dsDataTemp['tempTimeDiff'];
        $sensorThTempAlertCount = $dsDataTemp['sensorThTempAlertCount'];

        if ($sensorThTempAlertCount > 0 && $tempTimeDiff >= 3600)
        {
            resetSensorAlertCounter('temp', 'temp');
        }

        $toutTimeDiff           = $dsDataTemp['toutTimeDiff'];
        $sensorThToutAlertCount = $dsDataTemp['sensorThToutAlertCount'];

        if ($sensorThToutAlertCount > 0 && $toutTimeDiff >= 3600)
        {
            resetSensorAlertCounter('temp', 'Tout');
        }
    }

    return true;
}

/** @noinspection SqlWithoutWhere
 * @noinspection SqlWithoutWhere
 * @noinspection SqlWithoutWhere
 */
function resetSensorAlertCounter($sensor, $sensorType): bool
{
    if ($sensor == 'temp')
    {
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basename       = pathinfo(getcwd())['basename'];
        $dbFilenameSub  = '../database/sensor_th_temp.db';
        $dbFilenameRoot = 'database/sensor_th_temp.db';
        $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
        $timeStamps     = date('Y-m-d H:i:s');

        $db = new SQLite3($dbFilename);
        $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden
        $db->exec('PRAGMA synchronous = NORMAL;');

        $queryTemp = " UPDATE sensorThTemp SET sensorThTempAlertCount = 0,
                                               sensorThTempAlertTimestamp = '$timeStamps';
                    ";

        if ($sensorType == 'Tout')
        {
            $queryTemp = " UPDATE sensorThTemp SET sensorThToutAlertCount = 0,
                                                   sensorThToutAlertTimestamp = '$timeStamps';
                         ";
        }

        $logArray   = array();
        $logArray[] = "resetSensorAlertCounter_temp: Database: $dbFilename";
        $logArray[] = "setSensorAlertCounter_temp: sensor: $sensor";
        $logArray[] = "setSensorAlertCounter_temp: sensorType: $sensorType";
        $logArray[] = "setSensorAlertCounter_temp: timeStamps: $timeStamps";

        $res = safeDbRun( $db,  $queryTemp, 'exec', $logArray);

        #Close and write Back WAL
        $db->close();
        unset($db);

        if ($res === false)
        {
            return false;
        }
    }

    if ($sensor == 'ina226')
    {
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basename       = pathinfo(getcwd())['basename'];
        $dbFilenameSub  = '../database/sensor_th_ina226.db';
        $dbFilenameRoot = 'database/sensor_th_ina226.db';
        $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
        $timeStamps     = date('Y-m-d H:i:s');

        $dbIna226 = new SQLite3($dbFilename);
        $dbIna226->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden
        $dbIna226->exec('PRAGMA synchronous = NORMAL;');

        $queryIna226vBus = " UPDATE sensorThIna226 SET sensorThIna226vBusAlertCount = 0,
                                                       sensorThIna226vBusAlertTimestamp = '$timeStamps';
                         ";

        if ($sensorType == 'vShunt')
        {
            $queryIna226vBus = " UPDATE sensorThIna226 SET sensorThIna226vShuntAlertCount = 0,
                                                           sensorThIna226vShuntAlertTimestamp = '$timeStamps';
                         ";
        }
        else if ($sensorType == 'vCurrent')
        {
            $queryIna226vBus = " UPDATE sensorThIna226 SET sensorThIna226vCurrentAlertCount = 0,
                                                           sensorThIna226vCurrentAlertTimestamp = '$timeStamps';
                         ";
        }
        else if ($sensorType == 'vPower')
        {
            $queryIna226vBus = " UPDATE sensorThIna226 SET sensorThIna226vPowerAlertCount = 0,
                                                           sensorThIna226vPowerAlertTimestamp = '$timeStamps';
                         ";
        }

        $logArray   = array();
        $logArray[] = "resetSensorAlertCounterIna226: Database: $dbFilename";
        $logArray[] = "setSensorAlertCounter_temp: sensor: $sensor";
        $logArray[] = "setSensorAlertCounter_temp: sensorType: $sensorType";
        $logArray[] = "setSensorAlertCounter_temp: timeStamps: $timeStamps";

        $resIna226 = safeDbRun( $dbIna226,  $queryIna226vBus, 'exec', $logArray);

        #Close and write Back WAL
        $dbIna226->close();
        unset($dbIna226);

        if ($resIna226 === false)
        {
            return false;
        }
    }

    return true;
}
function setSensorAlertCounter($sensor, $sensorType): bool
{
    if ($sensor == 'temp')
    {
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basename       = pathinfo(getcwd())['basename'];
        $dbFilenameSub  = '../database/sensor_th_temp.db';
        $dbFilenameRoot = 'database/sensor_th_temp.db';
        $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
        $timeStamps     = date('Y-m-d H:i:s');

        $db = new SQLite3($dbFilename);
        $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden
        $db->exec('PRAGMA synchronous = NORMAL;');

        $queryTemp = " UPDATE sensorThTemp SET sensorThTempAlertCount = sensorThTempAlertCount + 1,
                                               sensorThTempAlertTimestamp = '$timeStamps';
                    ";

        if ($sensorType == 'Tout')
        {
            $queryTemp = " UPDATE sensorThTemp SET sensorThToutAlertCount = sensorThToutAlertCount + 1,
                                                   sensorThToutAlertTimestamp = '$timeStamps';
                         ";
        }

        $logArray = array();
        $logArray[] = "setSensorAlertCounter_temp: Database: $dbFilename";
        $logArray[] = "setSensorAlertCounter_temp: sensor: $sensor";
        $logArray[] = "setSensorAlertCounter_temp: sensorType: $sensorType";
        $logArray[] = "setSensorAlertCounter_temp: timeStamps: $timeStamps";

        $res = safeDbRun( $db,  $queryTemp, 'exec', $logArray);

        #Close and write Back WAL
        $db->close();
        unset($db);

        if ($res === false)
        {
            return false;
        }
    }

    if ($sensor == 'ina226')
    {
        #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
        $basenameIna226       = pathinfo(getcwd())['basename'];
        $dbFilenameSubIna226  = '../database/sensor_th_ina226.db';
        $dbFilenameRootIna226 = 'database/sensor_th_ina226.db';
        $dbFilenameIna226     = $basenameIna226 == 'menu' ? $dbFilenameSubIna226 : $dbFilenameRootIna226;
        $timeStampIna226      = date('Y-m-d H:i:s');

        $dbIna266 = new SQLite3($dbFilenameIna226);
        $dbIna266->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden
        $dbIna266->exec('PRAGMA synchronous = NORMAL;');

        $queryIna226 = " UPDATE sensorThIna226 SET sensorThIna226vBusAlertCount = sensorThIna226vBusAlertCount + 1,
                                                   sensorThIna226vBusAlertTimestamp = '$timeStampIna226';
                         ";

        if ($sensorType == 'vShunt')
        {
            $queryIna226 = " UPDATE sensorThIna226 SET sensorThIna226vShuntAlertCount = sensorThIna226vShuntAlertCount + 1,
                                                       sensorThIna226vShuntAlertTimestamp = '$timeStampIna226';
                         ";
        }

        if ($sensorType == 'vCurrent')
        {
            $queryIna226 = " UPDATE sensorThIna226 SET sensorThIna226vCurrentAlertCount = sensorThIna226vCurrentAlertCount + 1,
                                                       sensorThIna226vCurrentAlertTimestamp = '$timeStampIna226';
                         ";
        }

        if ($sensorType == 'vPower')
        {
            $queryIna226 = " UPDATE sensorThIna226 SET sensorThIna226vPowerAlertCount = sensorThIna226vPowerAlertCount + 1,
                                                       sensorThIna226vPowerAlertTimestamp = '$timeStampIna226';
                         ";
        }

        $logArray = array();
        $logArray[] = "setSensorAlertCounter_ina266: Database: $dbFilenameIna226";
        $logArray[] = "setSensorAlertCounter_ina266: sensor: $sensor";
        $logArray[] = "setSensorAlertCounter_ina266: sensorType: $sensorType";
        $logArray[] = "setSensorAlertCounter_ina266: timeStamps: $timeStampIna226";

        $resIna266 = safeDbRun( $dbIna266,  $queryIna226, 'exec', $logArray);

        #Close and write Back WAL
        $dbIna266->close();
        unset($dbIna266);

        if ($resIna266 === false)
        {
            return false;
        }
    }

    return true;
}
function setSensorData2($sensorData): bool
{
    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensordata.db';
    $dbFilenameRoot = 'database/sensordata.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $timeStamps     = date('Y-m-d H:i:s');

    $db = new SQLite3($dbFilename);
    $db->exec('PRAGMA synchronous = NORMAL;');

    $bme280         = SQLite3::escapeString($sensorData['bme_p_280'] ?? '');
    $bme680         = SQLite3::escapeString($sensorData['bme680'] ?? '');
    $mcu811         = SQLite3::escapeString($sensorData['mcu811'] ?? '');
    $lsp33          = SQLite3::escapeString($sensorData['lps33'] ?? '');
    $oneWire        = SQLite3::escapeString($sensorData['1_wire'] ?? '');
    $tout           = SQLite3::escapeString($sensorData['tout'] ?? '');
    $temp           = SQLite3::escapeString($sensorData['temperature'] ?? '');
    $hum            = SQLite3::escapeString($sensorData['humidity'] ?? '');
    $qfe            = SQLite3::escapeString($sensorData['qfe'] ?? '');
    $qnh            = SQLite3::escapeString($sensorData['qnh'] ?? '');
    $altAsl         = SQLite3::escapeString($sensorData['altitude_asl'] ?? '');
    $gas            = SQLite3::escapeString($sensorData['gas'] ?? '');
    $eCo2           = SQLite3::escapeString($sensorData['eco2'] ?? '');
    $ina226vBus     = SQLite3::escapeString($sensorData['vbus'] ?? '');
    $ina226vShunt   = SQLite3::escapeString($sensorData['vshunt'] ?? '');
    $ina226vCurrent = SQLite3::escapeString($sensorData['vcurrent'] ?? '');
    $ina226vPower   = SQLite3::escapeString($sensorData['vpower'] ?? '');

    $sql = "REPLACE INTO sensordata (timestamps,
                                     bme280,
                                     bme680,
                                     mcu811,
                                     lsp33,
                                     oneWire,
                                     temp,
                                     tout,
                                     hum,
                                     qfe,
                                     qnh,
                                     altAsl,
                                     gas,
                                     eCo2,
                                     ina226vBus,
                                     ina226vShunt,
                                     ina226vCurrent,
                                     ina226vPower
                                    )
                             VALUES ('$timeStamps',
                                     '$bme280',
                                     '$bme680',
                                     '$mcu811',
                                     '$lsp33',
                                     '$oneWire',
                                     '$temp',
                                     '$tout',
                                     '$hum',
                                     '$qfe',
                                     '$qnh',
                                     '$altAsl',
                                     '$gas',
                                     '$eCo2',
                                     '$ina226vBus',
                                     '$ina226vShunt',
                                     '$ina226vCurrent',
                                     '$ina226vPower'
                                    );
                    ";

    $logArray   = array();
    $logArray[] = "setSensorData2: Database: $dbFilename";

    $res = safeDbRun( $db,  $sql, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}
function setSensorData($sensorData): bool
{
    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensordata.db';
    $dbFilenameRoot = 'database/sensordata.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $timeStamps     = date('Y-m-d H:i:s');

    $db = new SQLite3($dbFilename);
    $db->exec('PRAGMA synchronous = NORMAL;');

    $bme280         = SQLite3::escapeString($sensorData['BME(P)280'] ?? '');
    $bme680         = SQLite3::escapeString($sensorData['BME680'] ?? '');
    $mcu811         = SQLite3::escapeString($sensorData['MCU811'] ?? '');
    $lsp33          = SQLite3::escapeString($sensorData['LPS33'] ?? '');
    $oneWire        = SQLite3::escapeString($sensorData['ONEWIRE'] ?? '');
    $tout           = SQLite3::escapeString($sensorData['TOUT'] ?? '');
    $temp           = SQLite3::escapeString($sensorData['TEMP'] ?? '');
    $hum            = SQLite3::escapeString($sensorData['HUM'] ?? '');
    $qfe            = SQLite3::escapeString($sensorData['QFE'] ?? '');
    $qnh            = SQLite3::escapeString($sensorData['QNH'] ?? '');
    $altAsl         = SQLite3::escapeString($sensorData['ALT asl'] ?? '');
    $gas            = SQLite3::escapeString($sensorData['GAS'] ?? '');
    $eCo2           = SQLite3::escapeString($sensorData['eCO2'] ?? '');
    $ina226vBus     = SQLite3::escapeString($sensorData['vBUS'] ?? '');
    $ina226vShunt   = SQLite3::escapeString($sensorData['vSHUNT'] ?? '');
    $ina226vCurrent = SQLite3::escapeString($sensorData['vCURRENT'] ?? '');
    $ina226vPower   = SQLite3::escapeString($sensorData['vPOWER'] ?? '');

    $sql = "REPLACE INTO sensordata (timestamps,
                                     bme280,
                                     bme680,
                                     mcu811,
                                     lsp33,
                                     oneWire,
                                     temp,
                                     tout,
                                     hum,
                                     qfe,
                                     qnh,
                                     altAsl,
                                     gas,
                                     eCo2,
                                     ina226vBus,
                                     ina226vShunt,
                                     ina226vCurrent,
                                     ina226vPower
                                    )
                             VALUES ('$timeStamps',
                                     '$bme280',
                                     '$bme680',
                                     '$mcu811',
                                     '$lsp33',
                                     '$oneWire',
                                     '$temp',
                                     '$tout',
                                     '$hum',
                                     '$qfe',
                                     '$qnh',
                                     '$altAsl',
                                     '$gas',
                                     '$eCo2',
                                     '$ina226vBus',
                                     '$ina226vShunt',
                                     '$ina226vCurrent',
                                     '$ina226vPower'
                                    );
                    ";

    $logArray   = array();
    $logArray[] = "setSensorData: Database: $dbFilename";

    $res = safeDbRun( $db,  $sql, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}
function disableAllIna226Sensors(): bool
{
    #Ermittel Aufrufpfad, um Datenbankpfad korrekt zu setzten
    $basename       = pathinfo(getcwd())['basename'];
    $dbFilenameSub  = '../database/sensor_th_ina226.db';
    $dbFilenameRoot = 'database/sensor_th_ina226.db';
    $dbFilename     = $basename == 'menu' ? $dbFilenameSub : $dbFilenameRoot;
    $timeStamps     = date('Y-m-d H:i:s');

    $db = new SQLite3($dbFilename);
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden
    $db->exec('PRAGMA synchronous = NORMAL;');

    $sql = "REPLACE INTO sensorThIna226 (sensorThIna226Id,
                                         timeStamps,
                                         sensorThIna226vBusEnabled, 
                                         sensorThIna226vShuntEnabled, 
                                         sensorThIna226vCurrentEnabled, 
                                         sensorThIna226vPowerEnabled
                                        )
                                 VALUES ('1',
                                         '$timeStamps',
                                         '0',
                                         '0',
                                         '0', 
                                         '0'
                                         );
                    ";

    $logArray = array();
    $logArray[] = "disableAllIna226Sensors: Database: $dbFilename";

    $res = safeDbRun( $db,  $sql, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}