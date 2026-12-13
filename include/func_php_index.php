<?php

use JetBrains\PhpStorm\NoReturn;

function initDatabases(): bool
{
    #Ackn/MSGID
    if (!file_exists('database/ackn_data.db'))
    {
        initSQLiteDatabase('ackn_data');
    }
    else
    {
        checkDbIntegrity('ackn_data');
    }

    # Migrations.db muss als erstes erzeugt werden!
    if (!file_exists('database/db_migrations.db'))
    {
        initSQLiteDatabase('db_migrations');
    }
    else
    {
        checkDbIntegrity('db_migrations');
    }

    if (!file_exists('database/meshdash.db'))
    {
        initSQLiteDatabase('meshdash');
    }
    else
    {
        checkDbIntegrity('meshdash');
        checkDbUpgrade('meshdash');
    }

    if (!file_exists('database/parameter.db'))
    {
        initSQLiteDatabase('parameter');
    }
    else
    {
        checkDbIntegrity('parameter');
    }

    if (!file_exists('database/keywords.db'))
    {
        initSQLiteDatabase('keywords');
    }
    else
    {
        checkDbIntegrity('keywords');
        checkDbUpgrade('keywords');
    }

    if (!file_exists('database/sensordata.db'))
    {
        initSQLiteDatabase('sensordata');
    }
    else
    {
        checkDbIntegrity('sensordata');
        checkDbUpgrade('sensordata');
    }

    if (!file_exists('database/sensor_th_temp.db'))
    {
        initSQLiteDatabase('sensor_th_temp');
    }
    else
    {
        checkDbIntegrity('sensor_th_temp');
    }

    if (!file_exists('database/sensor_th_ina226.db'))
    {
        initSQLiteDatabase('sensor_th_ina226');
    }
    else
    {
        checkDbIntegrity('sensor_th_ina226');
    }

    if (!file_exists('database/mheard.db'))
    {
        initSQLiteDatabase('mheard');
    }
    else
    {
        checkDbIntegrity('mheard');
        checkDbUpgrade('mheard');
    }

    if (!file_exists('database/groups.db'))
    {
        initSQLiteDatabase('groups');
    }
    else
    {
        checkDbIntegrity('groups');
    }
    checkDbUpgrade('groups');

    if (!file_exists('database/tx_queue.db'))
    {
        initSQLiteDatabase('tx_queue');
    }
    else
    {
        checkDbIntegrity('tx_queue');
        checkDbUpgrade('tx_queue');
    }

    if (!file_exists('database/notification.db'))
    {
        initSQLiteDatabase('notification');
    }

    if (!file_exists('database/key_hooks.db'))
    {
        initSQLiteDatabase('key_hooks');
    }

    if (!file_exists('database/beacon.db'))
    {
        initSQLiteDatabase('beacon');
    }

    if (!file_exists('database/translation.db'))
    {
        initSQLiteDatabase('translation');
    }
    else
    {
        checkDbIntegrity('translation');
        checkDbUpgrade('translation');
    }

    if (!file_exists('database/call_notice.db'))
    {
        initSQLiteDatabase('call_notice');
    }

    if (!file_exists('database/send_cmd_favorites.db'))
    {
        initSQLiteDatabase('send_cmd_favorites');
    }

    if (!file_exists('database/write_mutex.db'))
    {
        initSQLiteDatabase('write_mutex');
    }
    else
    {
        checkDbUpgrade('write_mutex');
    }

    if (!file_exists('database/telemetrie_data.db'))
    {
        initSQLiteDatabase('telemetrie_data');
    }
    else
    {
        checkDbIntegrity('telemetrie_data');
    }



    return true;
}
function initSQLiteDatabase($database): bool
{
    $osIsWindows = chkOsIsWindows();

    if ($database == 'meshdash')
    {
        #Open Database
        $db = new SQLite3('database/meshdash.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS meshdash 
                                (
                                  msg_id TEXT NOT NULL UNIQUE,              
                                  timestamps TEXT NOT NULL,
                                  msg TEXT,
                                  src_type TEXT,
                                  type TEXT,
                                  src TEXT,
                                  latitude REAL,
                                  lat_dir TEXT,
                                  longitude REAL,
                                  long_dir TEXT,
                                  aprs_symbol TEXT,
                                  aprs_symbol_group TEXT,
                                  hw_id INTEGER,
                                  altitude INTEGER,
                                  batt INTEGER,
                                  dst TEXT,
                                  ackReq INTEGER,
                                  ack INTEGER,
                                  mhSend INTEGER DEFAULT 0,
                                  beaconEnabledStatusSend INTEGER DEFAULT 0,
                                  alertExecutedSrc INTEGER DEFAULT 0,
                                  alertExecutedDst INTEGER DEFAULT 0,
                                  msgIsTimeSync INTEGER DEFAULT 0,
                                  msgIsAck INTEGER DEFAULT 0,
                                  firmware TEXT,
                                  fw_sub TEXT,
                                  PRIMARY KEY(msg_id)
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);

        #Set Index
        addIndex('meshdash', 'meshdash','idx_ack_type_ts', 'msgIsAck, type, timestamps DESC');
        addIndex('meshdash', 'meshdash','idx_check_msg', 'type, dst, timestamps');
        addIndex('meshdash', 'meshdash','idx_ack_ts', 'msgIsAck, timestamps DESC');
        addIndex('meshdash', 'meshdash','idx_ack_dst_ts', 'msgIsAck, dst, timestamps DESC');
        addIndex('meshdash', 'meshdash','idx_meshdash_src_type_ts_desc', 'src, type, timestamps DESC');
    }
    elseif ($database == 'parameter')
    {
        #Open Database
        $db = new SQLite3('database/parameter.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS parameter 
                                (
                                  param_key TEXT NOT NULL UNIQUE,              
                                  param_value INTEGER,
                                  param_text TEXT,
                                  PRIMARY KEY(param_key)
                                )
                        ");

        $version = VERSION;
        $db->exec("REPLACE INTO parameter (
                                          param_key, 
                                          param_value, 
                                          param_text
                                       ) VALUES 
                                       ('version', '', '$version'),
                                       ('loraIp', '', '0.0.0.0'),
                                       ('callSign', '', ''),
                                       ('noPosData', '0', ''),
                                       ('noDmAlertGlobal', '0', ''),
                                       ('noTimeSyncMsg', 0 , ''),
                                       ('maxScrollBackRows', 60 , ''),
                                       ('doLogEnable',1 , ''),
                                       ('doNotBackupDb', 0, ''),
                                       ('clickOnCall', 0, ''),
                                       ('chronLogEnable', 0, ''),
                                       ('retentionDays', 7, ''),
                                       ('chronMode', '', 'zip'),
                                       ('strictCallEnable', 0, ''),
                                       ('timeZone', '', 'Europe/Berlin'),
                                       ('sendQueueInterval', '30', ''),
                                       ('cronLoopPid', '', ''),
                                       ('cronLoopTs', '', ''),
                                       ('cronBeaconLoopPid', '', ''),
                                       ('cronLoopBeaconTs', '', ''),
                                       ('sendQueueMode', 0, ''),
                                       ('soundFileNewMsg', '', 'new_message.wav'),
                                       ('mheardGroup', 0, ''),
                                       ('openStreeTileServerUrl', '', 'tile.openstreetmap.org'),
                                       ('bubbleStyleView', 1, ''),
                                       ('bubbleMaxWidth', 40, ''),
                                       ('enableMsgPurge', 0, ''),
                                       ('enableMsgPurge', 0, ''),
                                       ('daysMsgPurge', 30, ''),
                                       ('daysSensorPurge', 30, ''),
                                       ('language', '', 'de'),
                                       ('darkMode', 0, ''),
                                       ('mheardCronEnable', 0, ''),
                                       ('mheardCronIntervall', 1, ''),
                                       ('cronLoopMheardPid', '', ''),
                                       ('cronLoopMheardPidTs', '', ''),
                                       ('cronLoopGetSensorDataPid', '', ''),
                                       ('cronLoopGetSensorDataPidTs', '', ''),
                                       ('getSensorDataIntervallMin', '5', ''),
                                       ('sensorPollingIntervalEnabled', '0', ''),
                                       ('festiveModeEnable', '1', '')
           ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'keywords')
    {
        #Open Database
        $db = new SQLite3('database/keywords.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS keywords 
                                (
                                  msg_id TEXT NOT NULL UNIQUE,              
                                  executed INTEGER,
                                  errCode INTEGER,
                                  errText TEXT,
                                  execScript TEXT,
                                  execTimestamp TEXT,
                                  execTrigger TEXT,
                                  execReturnMsg TEXT,
                                  execGroup INTEGER,
                                  execMsgSend INTEGER DEFAULT 0,
                                  execMsgSendTimestamp TEXT DEFAULT '0000-00-00 00:00:00',
                                  PRIMARY KEY(msg_id)
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'sensordata')
    {
        #Open Database
        $db = new SQLite3('database/sensordata.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS sensordata 
                                (
                                  sensorDataId INTEGER PRIMARY KEY AUTOINCREMENT,              
                                  timestamps TEXT NOT NULL,
                                  bme280 TEXT,
                                  bme680 TEXT,
                                  mcu811 TEXT,
                                  lsp33 TEXT,
                                  oneWire TEXT,
                                  temp TEXT,
                                  tout TEXT,
                                  hum TEXT,
                                  qfe TEXT,
                                  qnh TEXT,
                                  altAsl TEXT,
                                  gas TEXT,
                                  eCo2 TEXT,
                                  ina226vBus TEXT,
                                  ina226vShunt TEXT,
                                  ina226vCurrent TEXT,
                                  ina226vPower TEXT
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'sensor_th_temp')
    {
        #Open Database
        $db = new SQLite3('database/sensor_th_temp.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS sensorThTemp 
                                (
                                  sensorThTempId INTEGER PRIMARY KEY AUTOINCREMENT,             
                                  timestamps TEXT NOT NULL,
                                  sensorThTempIntervallMin INTEGER DEFAULT 1,
                                  sensorThTempEnabled INTEGER DEFAULT 0,
                                  sensorThTempMinValue TEXT,
                                  sensorThTempMaxValue TEXT,
                                  sensorThTempAlertMsg TEXT,
                                  sensorThTempAlertCount INTEGER DEFAULT 0,
                                  sensorThTempAlertTimestamp TEXT,
                                  sensorThTempDmGrpId INTEGER DEFAULT 999,
                                  
                                  sensorThToutEnabled INTEGER DEFAULT 0,
                                  sensorThToutMinValue TEXT,
                                  sensorThToutMaxValue TEXT,
                                  sensorThToutAlertMsg TEXT,
                                  sensorThToutAlertCount INTEGER DEFAULT 0,
                                  sensorThToutAlertTimestamp TEXT,
                                  sensorThToutDmGrpId INTEGER DEFAULT 999
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'sensor_th_ina226')
    {
        #Open Database
        $db = new SQLite3('database/sensor_th_ina226.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS sensorThIna226 
                                (
                                  sensorThIna226Id INTEGER PRIMARY KEY AUTOINCREMENT,             
                                  timestamps TEXT NOT NULL,
                                  sensorThIna226IntervallMin INTEGER DEFAULT 1,
                                  sensorThIna226vBusEnabled INTEGER DEFAULT 0,
                                  sensorThIna226vBusMinValue TEXT,
                                  sensorThIna226vBusMaxValue TEXT,
                                  sensorThIna226vBusAlertMsg TEXT,
                                  sensorThIna226vBusAlertCount INTEGER DEFAULT 0,
                                  sensorThIna226vBusAlertTimestamp TEXT,
                                  sensorThIna226vBusDmGrpId INTEGER DEFAULT 999,
                                  
                                  sensorThIna226vShuntEnabled INTEGER DEFAULT 0,
                                  sensorThIna226vShuntMinValue TEXT,
                                  sensorThIna226vShuntMaxValue TEXT,
                                  sensorThIna226vShuntAlertMsg TEXT,
                                  sensorThIna226vShuntAlertCount INTEGER DEFAULT 0,
                                  sensorThIna226vShuntAlertTimestamp TEXT,
                                  sensorThIna226vShuntDmGrpId INTEGER DEFAULT 999,
                                  
                                  sensorThIna226vCurrentEnabled INTEGER DEFAULT 0,
                                  sensorThIna226vCurrentMinValue TEXT,
                                  sensorThIna226vCurrentMaxValue TEXT,
                                  sensorThIna226vCurrentAlertMsg TEXT,
                                  sensorThIna226vCurrentAlertCount INTEGER DEFAULT 0,
                                  sensorThIna226vCurrentAlertTimestamp TEXT,
                                  sensorThIna226vCurrentDmGrpId INTEGER DEFAULT 999,
                                  
                                  sensorThIna226vPowerEnabled INTEGER DEFAULT 0,
                                  sensorThIna226vPowerMinValue TEXT,
                                  sensorThIna226vPowerMaxValue TEXT,
                                  sensorThIna226vPowerAlertMsg TEXT,
                                  sensorThIna226vPowerAlertCount INTEGER DEFAULT 0,
                                  sensorThIna226vPowerAlertTimestamp TEXT,
                                  sensorThIna226vPowerDmGrpId INTEGER DEFAULT 999
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'mheard')
    {
        #Open Database
        $db = new SQLite3('database/mheard.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS mheard 
                                (
                                  mheardId INTEGER PRIMARY KEY AUTOINCREMENT,              
                                  timestamps TEXT NOT NULL,
                                  mhCallSign TEXT,
                                  mhDate TEXT,
                                  mhTime TEXT,
                                  mhType TEXT,
                                  mhHardware TEXT,
                                  mhMod INTEGER,
                                  mhRssi INTEGER,
                                  mhSnr INTEGER,
                                  mhDist REAL,
                                  mhPl INTEGER,
                                  mhM INTEGER,
                                  lastHeard TEXT,
                                  hearsMe TEXT,
                                  relayRole TEXT,
                                  onlyItHears TEXT,
                                  itHears TEXT,
                                  itReports TEXT,
                                  gateway TEXT,
                                  lastFrame TEXT
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);

        #Set Index
        addIndex('mheard', 'mheard','idx_timestamps', 'timestamps, mhTime DESC');
    }
    elseif ($database == 'groups')
    {
        #0: OFF – SQLite führt keine Synchronisierung durch (geringe Sicherheit, aber schnellere Schreiboperationen).
        #1: NORMAL – Standardmodus, SQLite führt eine Synchronisierung durch, aber nicht für alle Schreibvorgänge (bessere Sicherheit, aber etwas langsamer).
        #2: FULL – höchste Sicherheit, bei dem alle Schreibvorgänge synchronisiert werden (höchste Sicherheit, aber auch langsamer).

        #Open Database
        $db = new SQLite3('database/groups.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS groups 
                                (
                                  groupId INTEGER PRIMARY KEY,              
                                  groupNumber INTEGER NOT NULL,
                                  groupEnabled INTEGER NOT NULL,
                                  groupSound INTEGER NOT NULL
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'tx_queue')
    {
        #0: OFF – SQLite führt keine Synchronisierung durch (geringe Sicherheit, aber schnellere Schreiboperationen).
        #1: NORMAL – Standardmodus, SQLite führt eine Synchronisierung durch, aber nicht für alle Schreibvorgänge (bessere Sicherheit, aber etwas langsamer).
        #2: FULL – höchste Sicherheit, bei dem alle Schreibvorgänge synchronisiert werden (höchste Sicherheit, aber auch langsamer).

        #Open Database
        $db = new SQLite3('database/tx_queue.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS txQueue 
                                (
                                  txQueueId  INTEGER PRIMARY KEY AUTOINCREMENT, 
                                  insertTimestamp TEXT NOT NULL,              
                                  txTimestamp INTEGER NOT NULL,
                                  txType TEXT DEFAULT 'msg',
                                  txDst TEXT,
                                  txMsg TEXT,
                                  txFlag INTEGER DEFAULT 0
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);

        #Set Index
        addIndex('tx_queue', 'txQueue','idx_txFlag_qid', 'txFlag, txQueueId');
    }
    elseif ($database == 'notification')
    {
        #Open Database
        $db = new SQLite3('database/notification.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS notification 
                                (
                                  notifyId INTEGER PRIMARY KEY AUTOINCREMENT,       
                                  notifyCallSign TEXT,
                                  notifySoundFile TEXT,
                                  notifySrcDst INTEGER,
                                  notifyEnabled INTEGER
                                )
                ");

        $db->exec("INSERT INTO notification (
                                          notifyCallSign, 
                                          notifySoundFile, 
                                          notifySrcDst,
                                          notifyEnabled
                                       ) VALUES 
                                       ('DB0ABC-12', 'callsign_src_alert.wav', 0, 0),
                                       ('DB0XYZ-11', 'callsign_dst_alert.wav', 1, 0);
           ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'key_hooks')
    {
        #Open Database
        $db = new SQLite3('database/key_hooks.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS keyHooks 
                                (
                                  keyHookId INTEGER PRIMARY KEY AUTOINCREMENT,       
                                  keyHookExecute TEXT,
                                  keyHookTrigger TEXT,
                                  keyHookReturnMsg TEXT,
                                  keyHookDmGrpId TEXT,
                                  keyHookEnabled INTEGER
                                )
                         ");

        if ($osIsWindows === true)
        {
            $db->exec(
                "INSERT INTO keyHooks (
                                          keyHookExecute, 
                                          keyHookTrigger, 
                                          keyHookReturnMsg,
                                          keyHookDmGrpId,
                                          keyHookEnabled
                                       ) VALUES 
                                       ('test1.cmd', 'led-on', 'LED ist ON led AN', 999, 0),
                                       ('test2.cmd', 'led-off', 'LED ist OFF led AUS', 999, 0);
                      ");
        }
        else
        {
            $db->exec(
                "INSERT INTO keyHooks (
                                          keyHookExecute, 
                                          keyHookTrigger, 
                                          keyHookReturnMsg,
                                          keyHookDmGrpId,
                                          keyHookEnabled
                                       ) VALUES 
                                       ('led_on.sh', 'led-on', 'LED ist ON led AN', 999, 0),
                                       ('led_off.sh', 'led-off', 'LED ist OFF led AUS', 999, 0);
                      ");
        }

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'beacon')
    {
        #Open Database
        $db = new SQLite3('database/beacon.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS beacon 
                                (
                                  param_key TEXT NOT NULL UNIQUE,              
                                  param_value INTEGER,
                                  param_text TEXT,
                                  PRIMARY KEY(param_key)
                                )
                        ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'translation')
    {
        #Open Database
        $db = new SQLite3('database/translation.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS translation 
                                (
                                  key TEXT NOT NULL UNIQUE,              
                                  de TEXT NOT NULL,
                                  en TEXT,
                                  fr TEXT,
                                  es TEXT,
                                  it TEXT,
                                  nl TEXT,
                                  PRIMARY KEY(key)
                                )
                        ");

        $db->exec("REPLACE INTO translation (
                                          key, 
                                          de, 
                                          en,
                                          fr,
                                          es,
                                          it,
                                          nl
                                       ) VALUES 
                                       ('menu.einstellung', 'Einstellung', 'Settings', 'Paramètres', 'Configuración', 'Impostazioni', 'Instellingen'),
                                       ('menu.allgemein', 'Allgemein', 'General', 'Général', 'General', 'Generale', 'Algemeen'),
                                       ('menu.send-queue', 'Send-Queue', 'Send Queue', 'File d''envoi', 'Cola de envío', 'Coda di invio', 'Verzendwachtrij'),
                                       ('menu.notification', 'Notification', 'Notifications', 'Notifications', 'Notification', 'Notifiche', 'Meldingen'),
                                       ('menu.keyword', 'Keyword', 'Keyword', 'Mot-clé', 'Palabra clave', 'Parole chiave', 'Trefoil'),
                                       ('menu.update', 'Update', 'Update', 'Mise à jour', 'Actualization', 'Aggiornamento', 'Update'),
                                       ('menu.restore', 'Restore', 'Restore', 'Restauration', 'Restaurar', 'Ripristina', 'Herstellen'),
                                       ('menu.lora-info', 'Lora-Info', 'LoRa Info', 'Infos LoRa', 'Information LoRa', 'Info LoRa', 'LoRa-info'),
                                       ('menu.ping-lora', 'Ping Lora', 'Ping LoRa', 'Ping LoRa', 'Ping LoRa', 'Ping LoRa', 'Ping LoRa'),
                                       ('menu.debug-info', 'Debug-Info', 'Debug Info', 'Infos de baggage', 'Information de degeneracies', 'Information di debug', 'Debug-info'),
                                       ('menu.edit_translation', 'Lang-Editor', 'Language Editor', 'editor de langue', 'Editor de idioma', 'Editor lingua', 'Metalworker'),
                                       
                                       ('menu.gruppen', 'Gruppen', 'Groups', 'Groupes', 'Groups', 'Gruppi', 'Groepen'),
                                       ('menu.gruppenfilter', 'Gruppenfilter', 'Group Filter', 'Filtre de groupes', 'Filtro de groups', 'Filtro group', 'Crossfilter'),
                                        
                                       ('menu.sensoren', 'Sensoren', 'Sensors', 'Captures', 'Sensors', 'Sensori', 'Sensoren'),
                                       ('menu.sensordaten', 'Sensordaten', 'Sensor Data', 'Données captures', 'Dates de sensors', 'Dati sensore', 'Sensorimotor'),
                                       ('menu.schwellwerte', 'Schwellwerte', 'Thresholds', 'Seils', 'Umbrages', 'Soglie', 'Drempels'),
                                       ('menu.plot', 'Auswertung', 'Analysis', 'Analyse', 'Evaluación', 'Valutazione', 'Analyse'),
                                       ('menu.gps-info', 'GPS-Info', 'GPS Info', 'Infos GPS', 'Info GPS', 'Info GPS', 'GPS-info'),
                                        
                                       ('menu.mheard', 'MHeard', 'MHeard', 'MHeard', 'MHeard', 'MHeard', 'MHeard'),
                                       ('menu.mheard-Lokal', 'MHeard-Lokal', 'MHeard Local', 'MHeard local', 'MHeard local', 'MHeard locale', 'MHeard local'),
                                       ('menu.mheard-Map', 'MHeard-Map', 'MHeard Map', 'Carte MHeard', 'Map MHeard', 'Map MHeard', 'MHeard-kaart'),
                                        
                                       ('menu.data-purge', 'Data-Purge', 'Data Purge', 'Purge de données', 'Purgation de dates', 'Elimination dati', 'Gegevensopschoning'),
                                       ('menu.purge-manuell', 'Purge Manuell', 'Manual Purge', 'Purge manuelle', 'Purgation manual', 'Elimination manuale', 'Handmatige opschoning'),
                                       ('menu.purge-auto', 'Purge Auto', 'Automatic Purge', 'Purge automatic', 'Purgation automatic', 'Elimination automatica', 'Automatische opschoning'),
                                        
                                       ('menu.bake', 'Bake', 'Bake', 'Bake', 'Bake', 'Bake', 'Bake'),
                                       
                                       ('menu.sende-befehl', 'Sende Befehl', 'Send Command', 'Envoyer commande', 'Enviable comando', 'Invia comando', 'Commando verzenden'),
                                        
                                       ('menu.message', 'Message', 'Message', 'Message', 'Mensaje', 'Messaging', 'Bericht'),
                                       ('menu.about', 'About', 'About', 'À propos', 'Acer de', 'Information', 'Over'),
                                     
                                       ('submenu.config_generally.lbl.title', 'Basiseinstellungen', 'Config-Generally', 'Paramètres de base', 'Configuración basic', 'Impostazioni di base', 'Intelligentsia'),
                                       ('submenu.config_generally.lbl.architecture', 'Architektur', 'Architecture', 'Architecture', 'Arquitectura', 'Architettura', 'Architectuur'),
                                       ('submenu.config_generally.lbl.pos-msg', 'POS-Meldungen &#10140;[AUS]', 'POS-Message &#10140;[OFF]', 'Message POS &#10140;[OFF]', 'Mensaje POS &#10140;[OFF]', 'Messaging POS &#10140;[OFF]', 'POS-bericht &#10140;[OFF]'),
                                       ('submenu.config_generally.lbl.dm-alert-global', 'DM-Alert global &#10140;[AUS]', 'DM-Alert global &#10140;[OFF]', 'Alerte DM globale &#10140;[OFF]', 'Alerta DM global &#10140;[OFF]', 'Allerta DM globale &#10140;[OFF]', 'DM-Schwinger global &#10140;[OFF]'),
                                       ('submenu.config_generally.lbl.time-sync-msg', 'Time Sync-Meldung &#10140;[AUS]', 'Time Sync-Message &#10140;[OFF]', 'Message de synchronisation horsehair &#10140;[OFF]', 'Mensaje de synchronization de tiempo &#10140;[OFF]', 'Messaging di resynchronization oraria &#10140;[OFF]', 'dsync-bericht &#10140;[OFF]'),
                                       ('submenu.config_generally.lbl.db-backup', 'DB-Backup &#10140;[AUS]', 'DB-Backup &#10140;[OFF]', 'Unregarded BD &#10140;[OFF]', 'Copia de regularised BD &#10140;[OFF]', 'Backup DB &#10140;[OFF]', 'DB-back-up &#10140;[OFF]'),
                                       ('submenu.config_generally.lbl.bubble-style', 'Bubble-Style &#10140;[AN]', 'Bubble-Style &#10140;[ON]', 'Style bulle &#10140;[ON]', 'Estilo burbs &#10140;[ON]', 'Stile bolla &#10140;[ON]', 'Bubblegum &#10140;[ON]'),
                                       ('submenu.config_generally.lbl.bubble-max-width', 'Bubble Max-Breite (40-100%)', 'Bubble Max-Width (40-100%)', 'Largeur max bulle (40-100%)', 'Ancho máx burbs (40-100%)', 'Gholamreza max bolla (40-100%)', 'Max. interbreed (40-100%)'),
                                       ('submenu.config_generally.lbl.timezone-dst', 'Zeitzone (DST)', 'Timezone (DST)', 'Fuse horsehair (DST)', 'Zona horaria (DST)', 'Fuse orario (DST)', 'Tijdzone (DST)'),
                                       ('submenu.config_generally.lbl.log-mode', 'Logfile-Erstellung &#10140;[AN]', 'Logfile-Creation &#10140;[ON]', 'Création de journal &#10140;[ON]', 'Creatine de registro &#10140;[ON]', 'Creation log &#10140;[ON]', 'Logbestand creatie &#10140;[ON]'),
                                       ('submenu.config_generally.lbl.log-rotation', 'Log-Rotation &#10140;[AN]', 'Log-Rotation &#10140;[ON]', 'Rotation de journal &#10140;[ON]', 'Rotation de registro &#10140;[ON]', 'Rotation log &#10140;[ON]', 'Logrotatie &#10140;[ON]'),
                                       ('submenu.config_generally.lbl.max-hold-days', 'Aufbewahrungstage', 'Retention days', 'Jours de conservation', 'Días de retención', 'Giorgio di conservation', 'Be heartwarming (dagen)'),
                                       ('submenu.config_generally.lbl.log-rotate-mode', 'Log-Rotation Modus', 'Log-Rotation Mode', 'Mode de rotation du journal', 'Modo de rotation del registro', 'Modality rotation log', 'Logrotatie modus'),
                                       ('submenu.config_generally.lbl.save-zip-archive', 'in Zip-Archiv speichern', 'save in Zip-Archiv', 'enregistrer dans une archive Zip', 'guarder en archive Zip', 'salva in archivio Zip', 'plain in Zip-archief'),
                                       ('submenu.config_generally.lbl.del-log-now', 'sofort löschen', 'delete immediately', 'supprimer immediateness', 'eliminar in immediateness', 'eliminate subito', 'on middleint overwinter'),
                                       ('submenu.config_generally.lbl.filter-strict-call', 'Filter Strict-Call &#10140;[AN]', 'Filter Strict-Call &#10140;[ON]', 'Filtre Strict-Call &#10140;[ON]', 'Filtro Strict-Call &#10140;[ON]', 'Filtro Strict-Call &#10140;[ON]', 'Filter Strict-Call &#10140;[ON]'),
                                       ('submenu.config_generally.lbl.click-on-call', 'Klick auf Call', 'Click on Call', 'Click sur Call', 'Click en Call', 'Click su Call', 'Klik op Call'),
                                       ('submenu.config_generally.lbl.dm-call-click', 'Setzt Call in DM-Feld', 'Set Call into DM-Feld', 'Insurer Call dans champ DM', 'Insertar Call en campo DM', 'Inserisci Call nel campo DM', 'Zet Call in DM-veld'),
                                       ('submenu.config_generally.lbl.open-qrz-on-click', 'Öffnet QRZ.com', 'Open QRZ.com', 'Souvenir QRZ.com', 'Abrir QRZ.com', 'Apri QRZ.com', 'Open QRZ.com'),
                                       ('submenu.config_generally.lbl.at-call-on-click', 'Setzt @Call in Msg-Feld', 'Set @Call into Msg-Feld', 'Insurer @Call dans champ Msg', 'Insertar @Call en campo Msg', 'Inserisci @Call nel campo Msg', 'Zet @Call in Msg-veld'),
                                       ('submenu.config_generally.lbl.called-mh-grp', 'Anfrage Mheard-Gruppe', 'Called Mheard-Group', 'Demande groupe Mheard', 'Solicitud group Mheard', 'Rich test group Mheard', 'Saraann Mheard-groep'),
                                       ('submenu.config_generally.lbl.max-scroll-back', 'Max. Scroll-Back ###REPLACE###Reihen (30-200)', 'Max. Scroll-Back ###REPLACE###Rows (30-200)', 'Défilement max. ###REPLACE###lignes (30-200)', 'Máx. retroceso ###REPLACE###filas (30-200)', 'Max. retro ###REPLACE###right (30-200)', 'Max. microcontroller ###REPLACE###rijen (30-200)'),
                                       ('submenu.config_generally.lbl.lora-ip-mdns', 'LoraIP/mDNS', 'LoraIP/mDNS', 'LoraIP/mDNS', 'LoraIP/mDNS', 'LoraIP/mDNS', 'LoraIP/mDNS'),
                                       ('submenu.config_generally.lbl.call-ssid', 'Rufzeichen mit SSID', 'Call-Sign with SSID', 'Indicatif avec SSID', 'Indicative con SSID', 'Call-Sign con SSID', 'Letterer met SSID'),
                                       ('submenu.config_generally.lbl.background-color-new-msg', 'Hintergrundfarbe ###REPLACE###<b>New MessagesNeue Nachrichten</b>', 'Background-Color ###REPLACE###<b>New Messages</b>', 'Couleur de fond ###REPLACE###<b>Nouveaux messages</b>', 'Color de fondo ###REPLACE###<b>Nuevos mensajes</b>', 'Colore di sfondo ###REPLACE###<b>Nuovi message</b>', 'Achtergrondkleur ###REPLACE###<b>Nieuwe berichten</b>'),
                                       ('submenu.config_generally.lbl.osm-tile-url', 'OpenStreet Tile-Url', 'OpenStreet Tile-Url', 'OpenStreet Tile-Url', 'OpenStreet Tile-Url', 'OpenStreet Tile-Url', 'OpenStreet Tile-Url'),
                                       ('submenu.config_generally.lbl.speech', 'Sprache', 'Language', 'Langue', 'Idioma', 'Lingua', 'Taal'),
                                       ('submenu.config_generally.lbl.call-hint', 'Das Rufzeichen muss mit der Angabe<br>im Lora übereinstimmen!', 'The call sign must match<br>the information in the Lora!', 'Indication doit correspond<br>aux information dans le Lora !', 'El indicative debe coincide<br>con la information en el Lora!', 'Il nominative dev corrispondere<br>alle information nel Lora!', 'Het letterer moet overeenkomen<br>met de informatie in de Lora!'),
                                       ('submenu.config_generally.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer parametrises', 'Guarder configuration', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.config_generally.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Configuración guardada con exit!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.config_generally.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'error lors de incrementalist des parametrises !', '¡Error al guarder la configuration!', 'Errore Durante il salvation delle imposition!', 'Fout bij het plain van de instellingen!'),

                                       ('submenu.send_queue.lbl.title', 'Sende-Queue', 'Transmission-Queue', 'File d''attente de transmission', 'Cola de transmission', 'Coda di trasmissione', 'Neurotransmission'),
                                       ('submenu.send_queue.lbl.send-intervall', 'Sendeintervall (Sek.)', 'Transmission interval (sec.)', 'Intervalle de transmission (sec.)', 'Intervalo de transmission (seg.)', 'Interval di trasmissione (sec.)', 'Transmissie-interval (sec.)'),
                                       ('submenu.send_queue.lbl.queue-enabled', 'Sende-Queue enabled', 'Transmission-Queue enabled', 'File d''attente active', 'Cola de transmission habilitate', 'Coda di trasmissione habilitate', 'Neurotransmission in discharged'),
                                       ('submenu.send_queue.lbl.send-cron-status', 'Sende-Cron Status', 'Transmission-Cron Status', 'Statut du Cron de transmission', 'Estado del Cron de transmission', 'Stato del Cron di trasmissione', 'Status van de transmission-Cron'),
                                       ('submenu.send_queue.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder justes', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.send_queue.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Ajustes guardrooms correct agent!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.send_queue.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error est supervene lors de l''mistreatment des parametrises !', '¡Se produce un error al guarder los justes!', 'Si è verification un errore Durante il salvation delle imposition!', 'Fout bij het plain van de instellingen!'),
                                        
                                       ('submenu.config_alerting.lbl.title', 'Benachrichtigung', 'Notification', 'Notification', 'Notification', 'Notification', 'Melding'),
                                       ('submenu.config_alerting.lbl.snd-file', 'Snd-File', 'Snd-File', 'Fishier Snd', 'Archive Snd', 'File Snd', 'Snd-bestand'),
                                       ('submenu.config_alerting.lbl.callsign', 'Rufzeichen', 'CallSign', 'Indicatif', 'Indicative', 'Indicative', 'Rufsignal'),
                                       ('submenu.config_alerting.lbl.src-dst', 'Src/Dst', 'Src/Dst', 'Src/Dst', 'Src/Dst', 'Src/Dst', 'Src/Dst'),
                                       ('submenu.config_alerting.btn.new-item', 'Neuer Eintrag', 'New Item', 'Novel élément', 'Nuevo elemento', 'Nuovo elemento', 'Nieuw item'),
                                       ('submenu.config_alerting.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder justes', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.config_alerting.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Ajustes guardrooms correct agent!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.config_alerting.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error est supervene lors de l''mistreatment des parametrises !', '¡Se produce un error al guarder los justes!', 'Si è verification un errore Durante il salvation delle imposition!', 'Fout bij het plain van de instellingen!'),
                                        
                                       ('submenu.config_keyword.lbl.title', 'Keyword-Definition', 'Keyword-Definition', 'Définition du mot-clé', 'Definition de palabra clave', 'Definition parole chiave', 'Definitiveness's'),
                                       ('submenu.config_keyword.lbl.keyword', 'Keyword', 'Keyword', 'Mot-clé', 'Palabra clave', 'Parole chiave', 'Trefoil'),
                                       ('submenu.config_keyword.lbl.start-script', 'Start-Skript', 'Start-Script', 'Script de démarrage', 'Script de inicio', 'Script di avvio', 'Startscript'),
                                       ('submenu.config_keyword.lbl.status-feedback-msg', 'Statusrückmeldung', 'Status-Feedback', 'Retour d''état', 'Re environmentalism de estado', 'Feedback di stato', 'Statusfeedback'),
                                       ('submenu.config_keyword.lbl.dm-group-rx-tx', 'DM-Gruppe: RX/TX', 'DM-Group: RX/TX', 'Groupe DM : RX/TX', 'Group DM: RX/TX', 'Gruppo DM: RX/TX', 'DM-Groep: RX/TX'),
                                       ('submenu.config_keyword.btn.new-item', 'Neuer Eintrag', 'New Item', 'Novel élément', 'Nuevo elemento', 'Nuovo elemento', 'Nieuw item'),
                                       ('submenu.config_keyword.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder justes', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.config_keyword.btn.upload-file', 'Datei hochladen', 'Upload File', 'Téléverser le fishier', 'Subir archive', 'Carica file', 'Bestand uploaden'),
                                       ('submenu.config_keyword.lbl.add-script', 'Skript hinzufügen', 'Add Script', 'router un script', 'Agregar script', 'Aggiungi script', 'Script Voevodin'),
                                       ('submenu.config_keyword.lbl.upload-script', 'Skript hochladen', 'Upload Script', 'Téléverser le script', 'Subir script', 'Carica script', 'Script uploaden'),
                                       ('submenu.config_keyword.lbl.date', 'Datum', 'Date', 'Date', 'Fecha', 'Data', 'Datum'),
                                       ('submenu.config_keyword.lbl.time', 'Uhrzeit', 'Time', 'Heure', 'Hora', 'Ora', 'Tied'),
                                       ('submenu.config_keyword.lbl.script-file', 'Skript-Datei', 'Script-File', 'Fishier script', 'Archive de script', 'File script', 'Scriptbestand'),
                                       ('submenu.config_keyword.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Ajustes guardrooms correct agent!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.config_keyword.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error est supervene lors de l''mistreatment des parametrises !', '¡Se produce un error al guarder los justes!', 'Si è verification un errore Durante il salvation delle imposition!', 'Fout bij het plain van de instellingen!'),
                                        
                                       ('submenu.config_update.lbl.title', 'MeshDash-SQL Update', 'MeshDash-SQL Update', 'Mise à jour MeshDash-SQL', 'Actualization de MeshDash-SQL', 'Aggiornamento MeshDash-SQL', 'MeshDash-SQL Update'),
                                       ('submenu.config_update.lbl.subtitle', '(Update-Datei muss im MeshDash-SQL Format ###REPLACE###als Zip vorliegen.)', '(Update-File must be in MeshDash-SQL Format ###REPLACE###as Zip-File.)', '(Le fishier de mise à jour doit tree au format MeshDash-SQL ###REPLACE###en tant que fishier zip.)', '(El archive de actualization debe estar en formato MeshDash-SQL ###REPLACE###como archive zip.)', '(Il file di aggiornamento dev essere nel formato MeshDash-SQL ###REPLACE###come file zip.)', '(Update-bestand moet in MeshDash-SQL-formaat ###REPLACE###als zip-bestand liggen.)'),
                                       ('submenu.config_update.lbl.choose-zip-file', 'Wähle das Update (Zip-Datei)', 'Select the update (zip file)', 'Connectionless la mise à jour (fishier zip)', 'Selection la actualization (archive zip)', 'Selection l''aggiornamento (file zip)', 'Selector de update (zip-bestand)'),
                                       ('submenu.config_update.lbl.load-latest-release', 'Lade aktuelles Release von GitHub herunter', 'Download the latest release from GitHub', 'Turbocharger la dernier version deps GitHub', 'Descartes la última versión desde GitHub', 'Scarica l''ultima release da GitHub', 'Download de laatste release van GitHub'),
                                       ('submenu.config_update.lbl.show-release-info', 'Zeige Changelog zur aktuellen Release-Version', 'Show changelog for the current release version', 'Trafficker le changelog pour la version actuelle', 'Mostrar changelog de la versión actual', 'Mostra changelog della versione corrente', 'Toon changelog voor de huldige releaseverse'),
                                       ('submenu.config_update.btn.load-latest-release', 'Lade letzte Release-Version', 'Download latest release version', 'Turbocharger la dernier version', 'Descartes la última versión', 'Scarica l''ultima release', 'Download laatste release verse'),
                                       ('submenu.config_update.btn.view-changelog', 'Release Changelog anzeigen', 'View release changelog', 'Trafficker le changelog de la release', 'Ver changelog de la release', 'Mostra changelog della release', 'Bekijk release changelog'),
                                       ('submenu.config_update.btn.backup-only', 'Nur Backup anlegen', 'Create backup only', 'Crier uniqueness une unregarded', 'Crear solo copia de regularised', 'Crea solo backup', 'Alleen backup nmake'),
                                       ('submenu.config_update.btn.upload-update', 'Update Hochladen', 'Upload Update', 'Téléverser la mise à jour', 'Subir actualization', 'Carica aggiornamento', 'Update uploaden'),
                                       ('submenu.config_update.lbl.date', 'Datum', 'Date', 'Date', 'Fecha', 'Data', 'Datum'),
                                       ('submenu.config_update.lbl.time', 'Uhrzeit', 'Time', 'Heure', 'Hora', 'Ora', 'Tied'),
                                       ('submenu.config_update.lbl.backup-file', 'Backup-Datei', 'Backup-File', 'Fishier de unregarded', 'Archive de respawned', 'File di backup', 'Backup-bestand'),
                                       ('submenu.config_update.lbl.reload', 'MeshDash hier neu laden!', 'Reload MeshDash now!', 'Recharger MeshDash maintenance !', '¡Recargar MeshDash hora!', 'Ricarica MeshDash ora!', 'MeshDash nu herladen!'),

                                       ('submenu.config_restore.lbl.title', 'MeshDash-SQL Restore', 'MeshDash-SQL Restore', 'Restauration MeshDash-SQL', 'Restauración MeshDash-SQL', 'Pristine MeshDash-SQL', 'MeshDash-SQL herstel'),
                                       ('submenu.config_restore.lbl.subtitle', '(Restore-Datei muss im MeshDash-SQL Format ###REPLACE###als Zip vorliegen.)', '(Restore-File must be in MeshDash-SQL Format ###REPLACE###as Zip-File.)', '(Le fishier de restauration doit tree au format MeshDash-SQL ###REPLACE###en tant que fishier zip.)', '(El archive de restaurant debe estar en formato MeshDash-SQL ###REPLACE###como archive zip.)', '(Il file di restore dev essere nel formato MeshDash-SQL ###REPLACE###come file zip.)', '(Restore-bestand moet in MeshDash-SQL-formaat ###REPLACE###als zip-bestand liggen.)'),
                                       ('submenu.config_restore.lbl.choose-zip-file', 'Wähle die Restore (Zip-Datei)', 'Select the restore (zip file)', 'Connectionless la restauration (fishier zip)', 'Selection la restaurant (archive zip)', 'Selection il restore (file zip)', 'Selector de restore (zip-bestand)'),
                                       ('submenu.config_restore.lbl.reload', 'MeshDash hier neu laden!', 'Reload MeshDash now!', 'Recharger MeshDash maintenance !', '¡Recargar MeshDash hora!', 'Ricarica MeshDash ora!', 'MeshDash nu herladen!'),
                                       ('submenu.config_restore.btn.upload-restore', 'Restore Hochladen', 'Upload Restore', 'Téléverser la restauration', 'Subir restaurant', 'Carica restore', 'Restore uploaden'),
                                        
                                       ('submenu.lora_info.lbl.title', 'Lora-Infoseite', 'Lora Info-Page', 'Page d''info Lora', 'Página de info Lora', 'Pagina info Lora', 'Lora-in preformatting'),
                                       ('submenu.lora_info.lbl.load-page', 'Infoseite laden', 'Load Info-Page', 'Charger la page d''info', 'Cargar página de info', 'Carica pagina info', 'Laad informatiepagina'),
                                       ('submenu.lora_info.lbl.load-page-new', 'Infoseite neu laden', 'Load Info-Page again', 'Recharger la page d''info', 'Recargar página de info', 'Ricarica unlamented la pagina info', 'Laad informatiepagina opening'),
                                        
                                       ('submenu.ping_lora.lbl.title', 'Ping Lora', 'Ping Lora', 'Ping Lora', 'Ping Lora', 'Ping Lora', 'Ping Lora'),
                                       ('submenu.ping_lora.btn.ping', 'Ping jetzt ausführen', 'Execute Ping now', 'Exécuter le ping maintenance', 'Ejecta ping hora', 'Seguin ping ora', 'Voer ping nu uit'),
                                        
                                       ('submenu.debug_info.lbl.title', 'Debug-Info zu MeshDash-SQL', 'Debug-Info zu MeshDash-SQL', 'Info de baggage MeshDash-SQL', 'Info de degeneracies MeshDash-SQL', 'Info di debug MeshDash-SQL', 'Debug-info MeshDash-SQL'),
                                       ('submenu.debug_info.lbl.os', 'OS', 'OS', 'OS', 'SO', 'SO', 'OS'),
                                       ('submenu.debug_info.lbl.architecture', 'Architektur', 'Architecture', 'Architecture', 'Arquitectura', 'Architettura', 'Architectuur'),
                                       ('submenu.debug_info.lbl.release', 'Release', 'Release', 'Release', 'Versión', 'Release', 'Release'),
                                       ('submenu.debug_info.lbl.hardware', 'Hardware', 'Hardware', 'Matériel', 'Hardware', 'Hardware', 'Hardware'),
                                       ('submenu.debug_info.lbl.tx-interval', 'Sendeintervall (Sek.)', 'Transmitting Interval (Sec.)', 'Intervalle d''envoi (sec.)', 'Intervalo de transmission (seg.)', 'Interval di trasmissione (sec.)', 'Transmissie-interval (sec.)'),
                                       ('submenu.debug_info.lbl.queue-status', 'Send-Queue Status', 'Transmitting-Queue Status', 'Statut de la file d''attente', 'Estado de la cola de transmission', 'Stato della coda di trasmissione', 'Status van de neurotransmission'),
                                       ('submenu.debug_info.lbl.php-version', 'Aktuelle PHP-Version', 'Current PHP-Version', 'Version PHP actuelle', 'Versión PHP actual', 'Versione PHP corrente', 'Huldige PHP-verse'),
                                       ('submenu.debug_info.lbl.pdo-sqlite', 'PHP-Extension <b>pdo_sqlite</b> geladen', 'PHP-Extension <b>pdo_sqlite</b> loaded', 'Extension PHP <b>pdo_sqlite</b> chargée', 'Extensión PHP <b>pdo_sqlite</b> cardigan', 'Estensione PHP <b>pdo_sqlite</b> caricature', 'PHP-extensie <b>pdo_sqlite</b> geladen'),
                                       ('submenu.debug_info.lbl.sqlite', 'PHP-Extension <b>sqlite3</b> geladen', 'PHP-Extension <b>sqlite3</b> loaded', 'Extension PHP <b>sqlite3</b> chargée', 'Extensión PHP <b>sqlite3</b> cardigan', 'Estensione PHP <b>sqlite3</b> caricature', 'PHP-extensie <b>sqlite3</b> geladen'),
                                       ('submenu.debug_info.lbl.webserver', 'Webserver', 'Webserver', 'Server web', 'Servitor web', 'Webserver', 'Webserver'),
                                       ('submenu.debug_info.lbl.uptime', 'System Uptime', 'System Uptime', 'Temps de fonctionnement du système', 'Tempo de Natividad del sistema', 'Uptime del sistema', 'System uptime'),
                                       ('submenu.debug_info.lbl.cpu-load', 'Rechnerauslastung', 'CPU-Load', 'Charge CPU', 'Carga de CPU', 'Carico CPU', 'CPU-belasting'),
                                       ('submenu.debug_info.lbl.node-firmware', 'Lora-Node GUI-Status', 'Lora-Node GUI-Status', 'État GUI du nœud Lora', 'Estado GUI del nodo Lora', 'Stato GUI del nodo Lora', 'Lora-Node GUI-status'),
                                       ('submenu.debug_info.lbl.udp-bg-status', 'UDP-Receiver BG-Status', 'UDP-Receiver BG-Status', 'Statut BG du repetiteur UDP', 'Estado BG del receptor UDP', 'Stato BG del ricevitore UDP', 'UDP-Receiver BG-status'),
                                       ('submenu.debug_info.lbl.udp-bg-task', 'UDP-Receiver BG-Task', 'UDP-Receiver BG-Task', 'Tâche BG du repetiteur UDP', 'Tarea BG del receptor UDP', 'Task BG del ricevitore UDP', 'UDP-Receiver BG-task'),
                                       ('submenu.debug_info.lbl.udp-bg-timestamp', 'UDP-Receiver BG-Timestamp', 'UDP-Receiver BG-Timestamp', 'Timestamp BG du repetiteur UDP', 'Marca de tiempo BG del receptor UDP', 'Timestamp BG del ricevitore UDP', 'UDP-Receiver BG-timestamp'),
                                       ('submenu.debug_info.lbl.cron-bg-status', 'Cron-Loop BG-Status', 'Cron-Loop BG-Status', 'Statut BG du Cron-Loop', 'Estado BG del bucle Cron', 'Stato BG del Cron-Loop', 'Cron-Loop BG-status'),
                                       ('submenu.debug_info.lbl.cron-bg-task', 'Cron-Loop BG-Task', 'Cron-Loop BG-Task', 'Tâche BG du Cron-Loop', 'Tarea BG del bucle Cron', 'Task BG del Cron-Loop', 'Cron-Loop BG-task'),
                                       ('submenu.debug_info.lbl.cron-bg-timestamp', 'Cron-Loop BG-Timestamp', 'Cron-Loop BG-Timestamp', 'Timestamp BG du Cron-Loop', 'Marca de tiempo BG del bucle Cron', 'Timestamp BG del Cron-Loop', 'Cron-Loop BG-timestamp'),
                                       ('submenu.debug_info.lbl.php-value', 'PHP-Values', 'PHP-Values', 'Valeurs PHP', 'Valor's PHP', 'Valor PHP', 'PHP-warden'),
                                       ('submenu.debug_info.lbl.dir-writeable', 'Schreibstatus Directory', 'Directory Write-Status', 'État d''scripture du répertoire', 'Estado de escritoire del directorio', 'Stato di scriptural della directory', 'Directory schrijfstatus'),

                                       
                                       ('submenu.debug_info.lbl.databases', 'Datenbanken', 'Databases', 'Bases de données', 'Bases de dates', 'Database', 'Databases'),
                                       ('submenu.debug_info.lbl.dir-status-writable', 'Beschreibbar', 'Writable', 'Scripture possible', 'Describable', 'Scribble', 'Schrieffer'),
                                       ('submenu.debug_info.lbl.dir-status-readonly', 'Nur lesend', 'Read-Only', 'Lecture seule', 'Solo lectura', 'Sola lettura', 'Alleen-lessen'),
                                       ('submenu.debug_info.lbl.last-access', 'Letzter Zugriff', 'Last access', 'Dernier access', 'Último access', 'Ultimo access', 'Laatste toegang'),
                                       ('submenu.debug_info.lbl.date', 'Datum', 'Date', 'Date', 'Fecha', 'Data', 'Datum'),
                                       ('submenu.debug_info.lbl.time', 'Uhrzeit', 'Time', 'Heure', 'Hora', 'Ora', 'Tied'),
                                       ('submenu.debug_info.lbl.log-file', 'Log-Datei', 'Log-File', 'Fishier journal', 'Archive de registro', 'File di log', 'Log-bestand'),
                                        
                                       ('submenu.grp_definition.lbl.title', 'Gruppendefinition', 'Group-Definition', 'Définition du groupe', 'Definition del group', 'Definition group', 'Redefinitions'),
                                       ('submenu.grp_definition.lbl.sub-title', 'Hinweis: Reload nötig für Anzeige!', 'Hint: Reload required for display!', 'Remarque : Rechargement nécessaire pour l''which age !', 'Aviso: ¡Recargo requester para mostrar!', 'Nota: Ricarica necessaria per la visualization!', 'Tip: herladen vereist voor weergave!'),
                                       ('submenu.grp_definition.lbl.group', 'Gruppe', 'Group', 'Groupe', 'Group', 'Gruppo', 'Groep'),
                                       ('submenu.grp_definition.lbl.grp-own-call', 'Eigenes-Call', 'Own-Call', 'Appel propre', 'Propio-Call', 'Chimamanda propria', 'Eigen-Call'),
                                       ('submenu.grp_definition.lbl.grp-no-filter', 'Kein Filter', 'No Filter', 'Pas de filtre', 'Sin filtro', 'Nessun filtro', 'Geen filter'),
                                       ('submenu.grp_definition.lbl.grp-pos-filter', 'POS-Filter', 'POS-Filter', 'Filtre POS', 'Filtro POS', 'Filtro POS', 'POS-filter'),
                                       ('submenu.grp_definition.lbl.grp-cet-filter', 'CET-Filter', 'CET-Filter', 'Filtre CET', 'Filtro CET', 'Filtro CET', 'CET-filter'),
                                       ('submenu.grp_definition.lbl.emergency-group', 'Notfall-Gruppe', 'Emergency-Group', 'Groupe d''urgency', 'Group de emergencia', 'Gruppo di emergence', 'Nodegroup'),
                                       ('submenu.grp_definition.lbl.html-export-group', 'HTML-Export-Gruppe', 'HTML-Export-Group', 'Groupe d''export HTML', 'Group de exportation HTML', 'Gruppo di sportiness one HTML', 'HTML-exporter'),
                                       ('submenu.grp_definition.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder configuration', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.grp_definition.btn.reload', 'MeshDash-Seite neu laden', 'Reload MeshDash-Page', 'Recharger la page MeshDash', 'Recargar página MeshDash', 'Ricarica pagina MeshDash', 'MeshDash-pagina herladen'),
                                       ('submenu.grp_definition.lbl.add-sound', 'Sound hinzufügen', 'Add Sound', 'router son', 'Agadir sonido', 'Aggiungi suono', 'Gelid Voevodin'),
                                       ('submenu.grp_definition.lbl.upload-sound', 'Sound hochladen', 'Upload Sound', 'Téléverser son', 'Subir sonido', 'Carica suono', 'Upload gelid'),
                                       ('submenu.grp_definition.btn.file-upload', 'Date hochladen', 'Upload File', 'Téléverser fishier', 'Subir archive', 'Carica file', 'Upload bestand'),
                                       ('submenu.grp_definition.lbl.date', 'Datum', 'Date', 'Date', 'Fecha', 'Data', 'Datum'),
                                       ('submenu.grp_definition.lbl.time', 'Uhrzeit', 'Time', 'Heure', 'Hora', 'Ora', 'Tied'),
                                       ('submenu.grp_definition.lbl.media-file', 'Sound-Datei', 'Media-File', 'Fishier média', 'Archive multimedia', 'File multimediale', 'Media-bestand'),
                                        
                                       ('submenu.sensor_data.lbl.title', 'Lokale Sensordaten', 'Local Sensordata', 'Données captures locales', 'Dates de sensors locales', 'Dati sensori locali', 'Lokale sensorimotor'),
                                       ('submenu.sensor_data.lbl.header-text', 'Lokale Sensordaten von IP', 'Local Sensordata from IP', 'Données captures locales deps IP', 'Dates de sensors locales desde IP', 'Dati sensori locali da IP', 'Lokale sensorimotor van IP'),
                                       ('submenu.sensor_data.btn.get-sensor-data', 'Lokale Sensordaten abfragen', 'Request Sensor-Data', 'Recuperate les données captures locales', 'Solicitor dates de sensors locales', 'Richie dati sensore locali', 'Vraag lokale sensorimotor op'),
                                        
                                       ('submenu.sensor_threshold.lbl.title', 'Sensorschwellwert', 'Sensor-Threshold', 'Seuil capture', 'Umbral del sensor', 'Somalia sensore', 'Sensor-drempel'),
                                       ('submenu.sensor_threshold.lbl.header-text', 'Sensor-Meldungen', 'Sensor messages', 'Messages du capture', 'Mensajes del sensor', 'Message del sensore', 'Sensor­meldingen'),
                                       ('submenu.sensor_threshold.lbl.tx-interval', 'Abfrage-Intervall', 'Abfrage-Intervall', 'Intervalle de requête', 'Intervalo de consulta', 'Interval di interrogazione', 'Query-interval'),
                                       ('submenu.sensor_threshold.lbl.temp-min-max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max'),
                                       ('submenu.sensor_threshold.lbl.temp-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'),
                                       ('submenu.sensor_threshold.lbl.temp-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'),
                                       ('submenu.sensor_threshold.lbl.temp-status', 'Temp', 'Temp', 'Temp', 'Temp', 'Temp', 'Temp'),
                                       ('submenu.sensor_threshold.lbl.tout-status', 'Tout', 'Tout', 'Tout', 'Tout', 'Tout', 'Tout'),

                                       
                                       ('submenu.sensor_threshold.lbl.tout-min-max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max', 'Min/Max'),
                                       ('submenu.sensor_threshold.lbl.tout-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'),
                                       ('submenu.sensor_threshold.lbl.tout-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'),
                                       ('submenu.sensor_threshold.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder configuration', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.sensor_threshold.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Configuración guardada con exit!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.sensor_threshold.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error s''est productive lors de l''mistreatment des parametrises !', '¡Hub un error al guarder la configuration!', 'Si è verification un errore Durante il salvation delle imposition!', 'Er trad zich een fout op bij het plain van instellingen!'),
                                        
                                       ('submenu.sensor_threshold.lbl.ina226vbus-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'),
                                       ('submenu.sensor_threshold.lbl.ina226vshunt-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'),
                                       ('submenu.sensor_threshold.lbl.ina226vcurrent-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'),
                                       ('submenu.sensor_threshold.lbl.ina226vpower-alert-msg', 'Alarm-Meldung', 'Alert-Message', 'Message d''alerte', 'Mensaje de alerta', 'Messaging di allerta', 'Schwinger bericht'), 
                                        
                                       ('submenu.sensor_threshold.lbl.ina226vbus-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'),
                                       ('submenu.sensor_threshold.lbl.ina226vshunt-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'),
                                       ('submenu.sensor_threshold.lbl.ina226vcurrent-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'),
                                       ('submenu.sensor_threshold.lbl.ina226vpower-dm-group', 'DM-Gruppe/Call', 'DM-Group/Call', 'Groupe DM/Appel', 'Group DM/Llamada', 'Gruppo DM/Chiamata', 'DM-groep/Call'), 
                                        
                                       ('submenu.gps_info.lbl.title', 'GPS-Infoseite', 'GPS Info-Page', 'Page d''info GPS', 'Página de info GPS', 'Pagina info GPS', 'GPS-info pagina'),
                                       ('submenu.gps_info.lbl.load-page', 'GPS-Infoseite laden', 'Load GPS-Page', 'Charger la page GPS', 'Cargar página GPS', 'Carica pagina GPS', 'Laad GPS-pagina'),
                                       ('submenu.gps_info.lbl.load-page-new', 'GPS-Infoseite neu laden', 'Load GPS-Page again', 'Recharger la page GPS', 'Recargar página GPS', 'Ricarica pagina GPS unlamented', 'Laad GPS-pagina opening'),
                                    
                                       
                                       ('submenu.config_beacon.lbl.title', 'Baken Einstellungen', 'Beacon settings', 'Paramètres du beacon', 'Ajustes de beacon', 'Impostazioni beacon', 'Beacon-instellingen'),             
                                       ('submenu.config_beacon.lbl.beacon-interval', 'Intervall in Min.', 'Interval in Min.', 'Intervalle en min.', 'Intervalo en min.', 'Interval in min.', 'Interval in min.'),
                                       ('submenu.config_beacon.lbl.beacon-stop-counts', 'Stop-Counts (100)', 'Stop-Counts (100)', 'Computers array (100)', 'Conteos de parade (100)', 'Conteggio stop (100)', 'Stop-telling (100)'),
                                       ('submenu.config_beacon.lbl.beacon-text', 'Baken-Text', 'Beacon-Text', 'Texte du beacon', 'Texto del beacon', 'Testo beacon', 'Beacon-test'),
                                       ('submenu.config_beacon.lbl.beacon-group', 'Baken-Gruppe', 'Beacon-Group', 'Groupe beacon', 'Group beacon', 'Gruppo beacon', 'Beacon-groep'),
                                       ('submenu.config_beacon.lbl.beacon-task-status', 'Task enabled', 'Task enabled', 'Tâche active', 'Tarea habilitate', 'Task Habilitation', 'Taak in discharged'),
                                       ('submenu.config_beacon.lbl.beacon-init-sent', 'Startzeit', 'Start time', 'Heure de début', 'Hora de inicio', 'Ora di inizio', 'Starttijd'),
                                       ('submenu.config_beacon.lbl.beacon-last-sent', 'Zuletzt gesendet', 'Last sent', 'Dernier envoi', 'Último enviado', 'Ultimo inviato', 'Latest verzonden'),
                                       ('submenu.config_beacon.lbl.beacon-current-count', 'Aktueller Zähler', 'Current Count', 'Computer actual', 'Contador actual', 'Contatore corrente', 'Huldige teller'),
                                       ('submenu.config_beacon.lbl.beacon-hint', 'Eine autom. Abschaltung erfolgt wenn:<br>Laufzeit größer als 8h.<br>Stop-Count Ziel erreicht.', 'An automatic shutdown occurs when:<br>Running time greater than 8h.<br>Stop count target reached.', 'Arrest automatic si :<br>Durée > 8h.<br>Objectif Stop-count atteint.', 'Galapagos automatic si:<br>Tempo de ejection > 8h.<br>Objective Stop-count alcanzado.', 'Risorgimento automatico se:<br>Tempo di sechzig one > 8h.<br>Olivetti stop-count ragging.', 'Automatisch charitableness als:<br>LoopNet > 8h.<br>Stop-count doel bereikt.'),
                                       ('submenu.config_beacon.btn.save-settings', 'Settings speichern', 'Save Settings', 'Enregistrer les parametrises', 'Guarder configuration', 'Salva imposition', 'Instellingen plain'),
                                       ('submenu.config_beacon.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Configuración guardada con exit!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.config_beacon.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error s''est productive lors de l''mistreatment des parametrises !', '¡Hub un error al guarder la configuration!', 'Si è verification un errore Durante il salvation delle imposition!', 'Er trad zich een fout op bij het plain van instellingen!'),
                                        
                                       ('submenu.send_command.lbl.title', 'Befehl an Lora senden', 'Send command to Lora', 'Envoyer commande à Lora', 'Enviable comando a Lora', 'Invia comando a Lora', 'Verstuur commando near Lora'),             
                                       ('submenu.send_command.lbl.command-line', 'Befehlszeile', 'Command line', 'Ligne de commande', 'Línea de comando', 'Linea di comando', 'Peachtree'),
                                       ('submenu.send_command.lbl.set-upd-ip', 'Setzte UDP Ziel-Ip', 'Set UDP Target-Ip', 'Definiere IP cible UDP', 'Establecer IP destino UDP', 'Imposta IP target UDP', 'Stel UDP doel-IP in'),
                                       ('submenu.send_command.lbl.activate-upd', 'Aktiviere UDP', 'Enable UDP', 'Activer UDP', 'Activator UDP', 'Ability UDP', 'Active UDP'),
                                       ('submenu.send_command.lbl.deactivate-upd', 'Deaktiviere UDP', 'Disable UDP', 'ActiveRecord UDP', 'Deactivate UDP', 'Disability UDP', 'Deactivate UDP'),
                                       ('submenu.send_command.lbl.reboot-node', 'Reboot Lora', 'Reboot Lora', 'Marred Lora', 'Re minifier Lora', 'Vivaria Lora', 'Herstart Lora'),
                                       ('submenu.send_command.lbl.ota-update', 'OTA-Update', 'OTA-Update', 'Mise à jour OTA', 'Actualization OTA', 'Aggiornamento OTA', 'OTA-update'),
                                       ('submenu.send_command.lbl.gateway-on', 'Gateway ON', 'Gateway ON', 'Passerelle ON', 'Gateway ON', 'Gateway ON', 'Gateway ON'),
                                       ('submenu.send_command.lbl.gateway-off', 'Gateway OFF', 'Gateway OFF', 'Passerelle OFF', 'Gateway OFF', 'Gateway OFF', 'Gateway OFF'),
                                       ('submenu.send_command.lbl.hint', 'Bei der erstmaligen UDP-Aktivierung,<br>muss einmalig ein Reboot ausgeführt werden!', 'When activating UDP for the first time,<br>a reboot must be performed once!', 'Lors de l''activation initiale de l''UDP,<br>un redémarrage doit être effectué !', 'Al activar UDP por primera vez,<br>se debe realize un reinforce!', 'Alla prima attivazione dell''UDP,<br>dev essere mosquitoes un ravioli!', 'Bij de eerste activating van UDP,<br>moet een herstart worden uitgevoerd!'),
                                       ('submenu.send_command.btn.send-command', 'Sende Befehl', 'Send command', 'Envoyer commande', 'Enviable comando', 'Invia comando', 'Verstuur commando'),
                                       ('submenu.send_command.msg.save-settings-success', 'Settings wurden erfolgreich abgespeichert!', 'Settings saved successfully!', 'Paramètres registrants avec success !', '¡Configuración guardada con exit!', 'Impostazioni salvate con successo!', 'Instellingen successful Copenhagen!'),
                                       ('submenu.send_command.msg.save-settings-failed', 'Es gab einen Fehler beim Abspeichern der Settings!', 'There was an error saving the settings!', 'Une error s''est productive lors de l''mistreatment des parametrises !', '¡Hub un error al guarder la configuration!', 'Si è verification un errore Durante il salvation delle imposition!', 'Er trad zich een fout op bij het plain van instellingen!');
           ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'call_notice')
    {
        #Open Database
        $db = new SQLite3('database/call_notice.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS callNotice 
                                (
                                  callSign TEXT NOT NULL UNIQUE,              
                                  callNotice TEXT,
                                  lastHeard TEXT NOT NULL,
                                  timestamps TEXT NOT NULL,
                                  PRIMARY KEY(callSign)
                                )
                        ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'send_cmd_favorites')
    {
        #Open Database
        $db = new SQLite3('database/send_cmd_favorites.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS sendCmdFavorites 
                                (
                                  cmd TEXT NOT NULL UNIQUE,              
                                  cmdDesc TEXT,
                                  PRIMARY KEY(cmd)
                                )
                        ");

        $db->exec("REPLACE INTO sendCmdFavorites (
                                          cmd, 
                                          cmdDesc
                                       ) VALUES 
                                       ('--extudp on', 'Aktiviere UDP'),
                                       ('--extudp off', 'Deaktiviere UDP'),
                                       ('--gateway on', 'Gateway ON'),
                                       ('--gateway off', 'Gateway OFF'),
                                       ('--reboot', 'Reboot Node')
           ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'write_mutex')
    {
        #Open Database an Insert Write-Mutex Table for MeshDash
        #Used for AutoPurge
        $db = new SQLite3('database/write_mutex.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        #name          -- z.B. 'meshdash' oder 'sensordata'
        #is_locked     -- 0 = frei, 1 = gerade purgen
        #last_purge_ts -- Unix Timestamp des letzten erfolgreichen Purges

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS purge_lock (
                            name TEXT PRIMARY KEY,       
                            is_locked INTEGER,
                            last_purge_ts INTEGER,
                            proc_name TEXT        
                        ); 
                           ");
        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'db_migrations')
    {
        #0: OFF – SQLite führt keine Synchronisierung durch (geringe Sicherheit, aber schnellere Schreiboperationen).
        #1: NORMAL – Standardmodus, SQLite führt eine Synchronisierung durch, aber nicht für alle Schreibvorgänge (bessere Sicherheit, aber etwas langsamer).
        #2: FULL – höchste Sicherheit, bei dem alle Schreibvorgänge synchronisiert werden (höchste Sicherheit, aber auch langsamer).

        #Open Database
        $db = new SQLite3('database/db_migrations.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS db_migrations 
                                (
                                  migration_key TEXT PRIMARY KEY,
                                  migration_counter INTEGER, 
                                  applied_at  DATETIME DEFAULT CURRENT_TIMESTAMP
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);
    }
    elseif ($database == 'telemetrie_data')
    {
        #0: OFF – SQLite führt keine Synchronisierung durch (geringe Sicherheit, aber schnellere Schreiboperationen).
        #1: NORMAL – Standardmodus, SQLite führt eine Synchronisierung durch, aber nicht für alle Schreibvorgänge (bessere Sicherheit, aber etwas langsamer).
        #2: FULL – höchste Sicherheit, bei dem alle Schreibvorgänge synchronisiert werden (höchste Sicherheit, aber auch langsamer).

        #Open Database
        $db = new SQLite3('database/telemetrie_data.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS telemetrie_data 
                                (
                                  telemetrieId INTEGER PRIMARY KEY AUTOINCREMENT,              
                                  timestamps DATETIME DEFAULT CURRENT_TIMESTAMP,
                                  src_type TEXT,
                                  type TEXT,
                                  src TEXT,
                                  via TEXT,
                                  temp1 REAL,
                                  temp2 REAL,
                                  hum REAL,
                                  qfe REAL,
                                  qnh REAL,
                                  gas REAL,
                                  co2 REAL
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);

        #Set Index
        addIndex('telemetrie_data', 'telemetrie_data','idx_timestamps', 'timestamps');
        addIndex('telemetrie_data', 'telemetrie_data','idx_src', 'src');
        addIndex('telemetrie_data', 'telemetrie_data','idx_src_ts', 'src, timestamps');
    }
    elseif ($database == 'ackn_data')
    {
        #0: OFF – SQLite führt keine Synchronisierung durch (geringe Sicherheit, aber schnellere Schreiboperationen).
        #1: NORMAL – Standardmodus, SQLite führt eine Synchronisierung durch, aber nicht für alle Schreibvorgänge (bessere Sicherheit, aber etwas langsamer).
        #2: FULL – höchste Sicherheit, bei dem alle Schreibvorgänge synchronisiert werden (höchste Sicherheit, aber auch langsamer).

        #Open Database
        $db = new SQLite3('database/ackn_data.db');
        $db->exec('PRAGMA journal_mode = wal;');
        $db->exec('PRAGMA synchronous = NORMAL;');

        // Tabelle erstellen wenn nicht vorhanden
        $db->exec("CREATE TABLE IF NOT EXISTS ackn_data 
                                (
                                  acknId INTEGER PRIMARY KEY AUTOINCREMENT,              
                                  timestamps DATETIME DEFAULT CURRENT_TIMESTAMP,
                                  type TEXT,
                                  msgId TEXT,
                                  dst INTEGER,
                                  statusId INTEGER,
                                  fromCall TEXT,
                                  via TEXT
                                )
                ");

        #Close and write Back WAL
        $db->close();
        unset($db);

        #Set Index
        addIndex('ackn_data', 'ackn_data','idx_timestamps', 'timestamps');
        addIndex('ackn_data', 'ackn_data','idx_msgId', 'msgId');
        addIndex('ackn_data', 'ackn_data','idx_src_ts', 'msgId, timestamps');
    }

    return true;
}

/**
 * @throws Exception
 */
function checkDbUpgrade($database): void
{
    $doRestartBgProcess = false;
    $debugFlag          = false;

    #Update Datenbank meshdash mit Tabelle Firmware ab > V 1.10.02
    if (checkVersion(VERSION,'1.10.02','>'))
    {
        $migrationKey = '1.10.02_db_upgrade';

        if (!upgradeApplied($migrationKey, 6))
        {
            if ($debugFlag === true)
            {
                echo "<br>'1.10.02' ist kleiner oder gleich " . VERSION;
            }

            if ($database == 'meshdash')
            {
                // SQLite3-Datenbank prüfen, ob in Datenbank meshdash die Tabelle firmware existiert
                if (!columnExists($database, 'meshdash', 'firmware') && $database === 'meshdash')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'meshdash', 'firmware');

                    $doRestartBgProcess = true;
                }

                if (!columnExists($database, 'meshdash', 'fw_sub') && $database === 'meshdash')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'meshdash', 'fw_sub');
                    $doRestartBgProcess = true;
                }

                if (!columnExists($database, 'meshdash', 'beaconEnabledStatusSend') && $database === 'meshdash')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'meshdash', 'beaconEnabledStatusSend', 'INTEGER', 0);
                    $doRestartBgProcess = true;
                }

                #Setzte diverse Indizes auf den Datenbanken
                #addIndex('meshdash', 'meshdash','idx_timestamps', 'timestamps'); // Wird nicht benötigt
                delIndex('meshdash', 'idx_timestamps'); // lösche alten indizes

                #addIndex('meshdash', 'meshdash','idx_dst', 'dst'); // wird nicht benötigt
                delIndex('meshdash', 'idx_dst'); // lösche alten indizes

                #addIndex('meshdash', 'meshdash','idx_type', 'type'); // Wird nicht benötigt
                delIndex('meshdash', 'idx_type'); // lösche alten indizes

                addIndex('meshdash', 'meshdash', 'idx_ack_type_ts', 'msgIsAck, type, timestamps DESC');
                addIndex('meshdash', 'meshdash', 'idx_check_msg', 'type, dst, timestamps');
                addIndex('meshdash', 'meshdash', 'idx_ack_ts', 'msgIsAck, timestamps DESC');
                addIndex('meshdash', 'meshdash', 'idx_ack_dst_ts', 'msgIsAck, dst, timestamps DESC');

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }

            if ($database == 'sensordata')
            {
                if (!columnExists($database, 'sensordata', 'ina226vBus') && $database === 'sensordata')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'sensordata', 'ina226vBus');
                    addColumn($database, 'sensordata', 'ina226vShunt');
                    addColumn($database, 'sensordata', 'ina226vCurrent');
                    addColumn($database, 'sensordata', 'ina226vPower');
                }

                #addIndex('sensordata', 'sensordata','idx_timestamps', 'timestamps'); // Kein Index nötig. SQL optimiert.
                delIndex('sensordata', 'idx_timestamps'); // lösche alten indizes


                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }

            if ($database == 'mheard')
            {
                if (!columnExists($database, 'mheard', 'mhType') && $database === 'mheard')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'mheard', 'mhType');
                }

                delIndex('mheard', 'idx_timestamps'); // Neuer Index ist optimiert
                addIndex('mheard', 'mheard', 'idx_timestamps', 'timestamps, mhTime DESC');

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }

            if ($database == 'groups')
            {
                if (!columnExists($database, 'groups', 'groupSound') && $database === 'groups')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'groups', 'groupSound');
                }


                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }

            if ($database == 'keywords')
            {
                if (!columnExists($database, 'keywords', 'execScript') && $database === 'keywords')
                {
                    // Spalte hinzufügen
                    addColumn($database, 'keywords', 'execScript');
                    addColumn($database, 'keywords', 'execTimestamp');
                    addColumn($database, 'keywords', 'execTrigger');
                    addColumn($database, 'keywords', 'execReturnMsg');
                    addColumn($database, 'keywords', 'execGroup');
                    addColumn($database, 'keywords', 'execMsgSend', 'INTEGER', 0);
                    addColumn($database, 'keywords', 'execMsgSendTimestamp', 'TEXT', '0000-00-00 00:00:00');
                    $doRestartBgProcess = true;
                }

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }

            #Setzte diverse Indizes auf den Datenbanken
            if ($database === 'tx_queue')
            {
                #txQueue
                delIndex('tx_queue', 'idx_txInsertTimestamp'); // Neuer Index ist optimiert
                addIndex('tx_queue', 'txQueue', 'idx_txFlag_qid', 'txFlag, txQueueId');


                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }
        }
    }

    if (checkVersion(VERSION,'1.10.40','>='))
    {
        $migrationKey = '1.10.40_db_upgrade';

        if (!upgradeApplied($migrationKey))
        {
            if ($debugFlag === true)
            {
                echo "<br>'1.10.40' ist kleiner oder gleich " . VERSION;
            }

            // Enable bubble-style view if not specified. As of V1.10.40
            if (getParamData('bubbleStyleView') === '')
            {
                setParamData('bubbleStyleView', 1);
            }

            #Markieren als ausgeführt
            markUpgradeApplied($migrationKey);
        }
    }

    if (checkVersion(VERSION, '1.10.72', '>='))
    {
        if ($database == 'translation')
        {
            $migrationKey = '1.10.72_db_upgrade';

            if (!upgradeApplied($migrationKey))
            {
                if ($debugFlag === true)
                {
                    echo "<br>'1.10.72' ist kleiner oder gleich " . VERSION;
                }

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'menu.plot',
                        'de'  => 'Auswertung',
                        'en'  => 'Evaluation',
                        'fr'  => 'Analyse',
                        'es'  => 'Evaluación',
                        'it'  => 'Valutazione',
                        'nl'  => 'Analyse'
                    ],
                    'key',
                    'insert'
                );

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }
        }
    }

    if (checkVersion(VERSION, '1.10.78', '>='))
    {
        if ($database == 'write_mutex')
        {
            $migrationKey = '1.10.78_db_upgrade';

            if (!upgradeApplied($migrationKey))
            {
                if ($debugFlag === true)
                {
                    echo "<br>'1.10.78' ist kleiner oder gleich " . VERSION;
                }

                if (!columnExists($database, 'purge_lock', 'proc_name'))
                {
                    // Spalte hinzufügen
                    addColumn('write_mutex', 'purge_lock', 'proc_name');
                }

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }
        }
    }

    if (checkVersion(VERSION, '1.10.82', '>='))
    {
        if ($database == 'translation')
        {
            $migrationKey = '1.10.82_db_upgrade';

            if (!upgradeApplied($migrationKey))
            {
                if ($debugFlag === true)
                {
                    echo "<br>'1.10.82' ist kleiner oder gleich " . VERSION;
                }

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.tx-interval',
                        'de'  => 'Intervall (1-1439 min)',
                        'en'  => 'Interval (1-1439 min)',
                        'fr'  => 'Intervalle (1-1439 min)',
                        'es'  => 'Intervalo (1-1439 min)',
                        'it'  => 'Interval (1-1439 min)',
                        'nl'  => 'Interval (1-1439 min)',
                    ],
                    'key',
                    'update'
                );

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.header-text',
                        'de'  => 'Sensor-Meldungen',
                        'en'  => 'Sensor messages',
                        'fr'  => 'Messages du capture',
                        'es'  => 'Mensajes del sensor',
                        'it'  => 'Message del sensore',
                        'nl'  => 'Sensormeldingen',
                    ],
                    'key',
                    'update'
                );

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.temp-status',
                        'de'  => 'Temp',
                        'en'  => 'Temp',
                        'fr'  => 'Temp',
                        'es'  => 'Temp',
                        'it'  => 'Temp',
                        'nl'  => 'Temp',
                    ],
                    'key',
                    'update'
                );

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.tout-status',
                        'de'  => 'Tout',
                        'en'  => 'Tout',
                        'fr'  => 'Tout',
                        'es'  => 'Tout',
                        'it'  => 'Tout',
                        'nl'  => 'Tout',
                    ],
                    'key',
                    'update'
                );

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.temp-alert-msg',
                        'de'  => 'Alarm-Meldung',
                    ],
                    'key',
                    'update'
                );

                insertUpdateRow(
                    'translation',
                    'translation',
                    [
                        'key' => 'submenu.sensor_threshold.lbl.tout-alert-msg',
                        'de'  => 'Alarm-Meldung',
                    ],
                    'key',
                    'update'
                );

                $arrayIna226TranslateAlert = [
                    'submenu.sensor_threshold.lbl.ina226vbus-alert-msg',
                    'submenu.sensor_threshold.lbl.ina226vshunt-alert-msg',
                    'submenu.sensor_threshold.lbl.ina226vcurrent-alert-msg',
                    'submenu.sensor_threshold.lbl.ina226vpower-alert-msg',
                ];

                foreach ($arrayIna226TranslateAlert as $pkeyValue)
                {
                    insertUpdateRow(
                        'translation',
                        'translation',
                        [
                            'key' => $pkeyValue,
                            'de'  => 'Alarm-Meldung',
                            'en'  => 'Alert-Message',
                            'fr'  => "Message d''alerte",
                            'es'  => 'Mensaje de alerta',
                            'it'  => 'Messaging di allerta',
                            'nl'  => 'Schwinger bericht',
                        ],
                        'key',
                        'insert'
                    );
                }

                $arrayIna226TranslateGroup = [
                    'submenu.sensor_threshold.lbl.ina226vbus-dm-group',
                    'submenu.sensor_threshold.lbl.ina226vshunt-dm-group',
                    'submenu.sensor_threshold.lbl.ina226vcurrent-dm-group',
                    'submenu.sensor_threshold.lbl.ina226vpower-dm-group',
                ];

                foreach ($arrayIna226TranslateGroup as $pkeyValue)
                {
                    insertUpdateRow(
                        'translation',
                        'translation',
                        [
                            'key' => $pkeyValue,
                            'de'  => 'DM-Gruppe/Call',
                            'en'  => 'DM-Group/Call',
                            'fr'  => 'Groupe DM/Appel',
                            'es'  => 'Group DM/Llamada',
                            'it'  => 'Gruppo DM/Chiamata',
                            'nl'  => 'DM-groep/Call',
                        ],
                        'key',
                        'insert'
                    );
                }

                // Enable festiveModeEnable if not specified. As of V1.10.82
                if (getParamData('festiveModeEnable') === '')
                {
                    setParamData('festiveModeEnable', 1);
                }

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }
        }
    }

    if (checkVersion(VERSION, '1.10.88', '>='))
    {
        $migrationKey = '1.10.88_db_upgrade';

        if (!upgradeApplied($migrationKey))
        {
            ensureColumnIsReal('meshdash', 'meshdash', 'latitude');
            ensureColumnIsReal('meshdash', 'meshdash', 'longitude');
            ensureColumnIsReal('mheard', 'mheard', 'mhDist');

            #Markieren als ausgeführt
            markUpgradeApplied($migrationKey);
        }
    }

    if (checkVersion(VERSION, '1.11.06', '>='))
    {
        if ($database == 'mheard')
        {
            #Mheard FW >= 4.40 implementiert
            $migrationKey = '1.11.06_db_upgrade';

            if (!upgradeApplied($migrationKey))
            {
                if (!columnExists($database, 'mheard', 'hearsMe'))
                {
                    // Spalte hinzufügen
                    addColumn($database, 'mheard', 'lastHeard');
                    addColumn($database, 'mheard', 'hearsMe');
                    addColumn($database, 'mheard', 'relayRole');
                    addColumn($database, 'mheard', 'onlyItHears');
                    addColumn($database, 'mheard', 'itHears');
                    addColumn($database, 'mheard', 'itReports');
                    addColumn($database, 'mheard', 'gateway');
                    addColumn($database, 'mheard', 'lastFrame');
                }

                #Markieren als ausgeführt
                markUpgradeApplied($migrationKey);
            }
        }
    }

    if ($doRestartBgProcess === true)
    {
        ## Prozess neu laden damit Feld befüllt wird
        # Stop BG-Process
        $paramBgProcess['task'] = 'udp';
        stopBgProcess($paramBgProcess);

        ##start BG-Process
        $paramStartBgProcess['task'] = 'udp';
        startBgProcess($paramStartBgProcess);
    }

    if ($database === 'groups')
    {
        migrateEmergencyGroupId();
    }
}

function emergencyGroupMigrationApplied(string $migrationDbFilename, string $migrationKey): bool
{
    if (!is_file($migrationDbFilename))
    {
        throw new RuntimeException('Die MeshDash-Migrationsdatenbank fehlt; EmergencyGroup-Migration wurde nicht ausgeführt.');
    }

    $migrationDb = new SQLite3($migrationDbFilename, SQLITE3_OPEN_READONLY);
    $migrationDb->busyTimeout(defined('SQLITE3_BUSY_TIMEOUT') ? SQLITE3_BUSY_TIMEOUT : 5000);

    try
    {
        $result = $migrationDb->querySingle(
            "SELECT migration_counter FROM db_migrations WHERE migration_key = '" . SQLite3::escapeString($migrationKey) . "'",
            true
        );
    }
    catch (Throwable $exception)
    {
        $migrationDb->close();
        throw new RuntimeException('Der Migrationsstatus für EmergencyGroup konnte nicht gelesen werden.', 0, $exception);
    }

    $migrationDb->close();

    return is_array($result) && (int) ($result['migration_counter'] ?? 0) >= 1;
}

function migrateEmergencyGroupId(
    string $groupDbFilename = 'database/groups.db',
    string $migrationDbFilename = 'database/db_migrations.db'
): bool
{
    $migrationKey = 'b1_emergency_group_id_minus112';

    if (emergencyGroupMigrationApplied($migrationDbFilename, $migrationKey))
    {
        return true;
    }

    $groupDb             = null;
    $groupTransaction    = false;
    $migrationDb         = null;
    $migrationTransaction = false;

    try
    {
        $groupDb = new SQLite3($groupDbFilename, SQLITE3_OPEN_READWRITE);
        $groupDb->busyTimeout(defined('SQLITE3_BUSY_TIMEOUT') ? SQLITE3_BUSY_TIMEOUT : 5000);

        if (!$groupDb->exec('BEGIN IMMEDIATE TRANSACTION'))
        {
            throw new RuntimeException('Die Gruppen-Datenbank ist für die EmergencyGroup-Migration gesperrt.');
        }
        $groupTransaction = true;

        // Ein anderer Request kann die Migration abgeschlossen haben, während dieser Request auf die DB-Sperre wartete.
        if (emergencyGroupMigrationApplied($migrationDbFilename, $migrationKey))
        {
            $groupDb->exec('ROLLBACK');
            $groupTransaction = false;
            return true;
        }

        $result = $groupDb->query('SELECT groupId, groupNumber, groupEnabled, groupSound FROM groups WHERE groupId IN (6, -112)');
        if (!$result instanceof SQLite3Result)
        {
            throw new RuntimeException('Die EmergencyGroup-Zeilen konnten nicht geprüft werden.');
        }

        $legacyEmergency  = null;
        $currentEmergency = null;
        while ($row = $result->fetchArray(SQLITE3_ASSOC))
        {
            if ((int) $row['groupId'] === 6)
            {
                $legacyEmergency = $row;
            }
            elseif ((int) $row['groupId'] === -112)
            {
                $currentEmergency = $row;
            }
        }
        $result->finalize();

        if ($legacyEmergency !== null && $currentEmergency !== null)
        {
            throw new DomainException('Konflikt: `groupId` 6 und -112 sind beide belegt. Beide Zeilen blieben unverändert; die Migration wurde nicht markiert.');
        }

        if ($legacyEmergency !== null)
        {
            $moveStatement = $groupDb->prepare('UPDATE groups SET groupId = :emergencyId WHERE groupId = :legacyId');
            if (!$moveStatement instanceof SQLite3Stmt
                || !$moveStatement->bindValue(':emergencyId', -112, SQLITE3_INTEGER)
                || !$moveStatement->bindValue(':legacyId', 6, SQLITE3_INTEGER))
            {
                throw new RuntimeException('Die EmergencyGroup-ID konnte nicht vorbereitet werden.');
            }

            $moveResult = $moveStatement->execute();
            if (!$moveResult instanceof SQLite3Result || $groupDb->changes() !== 1)
            {
                if ($moveResult instanceof SQLite3Result)
                {
                    $moveResult->finalize();
                }
                throw new RuntimeException('Die bisherige EmergencyGroup-ID konnte nicht übertragen werden.');
            }
            $moveResult->finalize();
            $moveStatement->close();

            $verifiedRow = $groupDb->querySingle('SELECT groupNumber, groupEnabled, groupSound FROM groups WHERE groupId = -112', true);
            foreach (array('groupNumber', 'groupEnabled', 'groupSound') as $column)
            {
                if (!is_array($verifiedRow) || (int) $verifiedRow[$column] !== (int) $legacyEmergency[$column])
                {
                    throw new RuntimeException('Die EmergencyGroup-Werte wurden bei der Migration nicht unverändert bestätigt.');
                }
            }
        }

        if (!$groupDb->exec('COMMIT'))
        {
            throw new RuntimeException('Die EmergencyGroup-Transaktion konnte nicht bestätigt werden.');
        }
        $groupTransaction = false;
        $groupDb->close();
        $groupDb = null;

        // Der Marker folgt erst nach dem Gruppen-Commit. INSERT OR IGNORE macht parallele Wiederholungen idempotent.
        $migrationDb = new SQLite3($migrationDbFilename, SQLITE3_OPEN_READWRITE);
        $migrationDb->busyTimeout(defined('SQLITE3_BUSY_TIMEOUT') ? SQLITE3_BUSY_TIMEOUT : 5000);
        if (!$migrationDb->exec('BEGIN IMMEDIATE TRANSACTION'))
        {
            throw new RuntimeException('Die Migrationsdatenbank konnte nicht für den EmergencyGroup-Marker gesperrt werden.');
        }
        $migrationTransaction = true;

        $markerStatement = $migrationDb->prepare('INSERT OR IGNORE INTO db_migrations (migration_key, migration_counter) VALUES (:key, 1)');
        if (!$markerStatement instanceof SQLite3Stmt
            || !$markerStatement->bindValue(':key', $migrationKey, SQLITE3_TEXT))
        {
            throw new RuntimeException('Der EmergencyGroup-Migrationsmarker konnte nicht vorbereitet werden.');
        }
        $markerResult = $markerStatement->execute();
        if (!$markerResult instanceof SQLite3Result)
        {
            throw new RuntimeException('Der EmergencyGroup-Migrationsmarker konnte nicht geschrieben werden.');
        }
        $markerResult->finalize();
        $markerStatement->close();

        $counterStatement = $migrationDb->prepare('UPDATE db_migrations SET migration_counter = 1 WHERE migration_key = :key AND (migration_counter IS NULL OR migration_counter < 1)');
        if (!$counterStatement instanceof SQLite3Stmt
            || !$counterStatement->bindValue(':key', $migrationKey, SQLITE3_TEXT))
        {
            throw new RuntimeException('Der EmergencyGroup-Migrationsmarker konnte nicht bestätigt werden.');
        }
        $counterResult = $counterStatement->execute();
        if (!$counterResult instanceof SQLite3Result)
        {
            throw new RuntimeException('Der EmergencyGroup-Migrationsmarker konnte nicht bestätigt werden.');
        }
        $counterResult->finalize();
        $counterStatement->close();

        if (!$migrationDb->exec('COMMIT'))
        {
            throw new RuntimeException('Der EmergencyGroup-Migrationsmarker konnte nicht bestätigt werden.');
        }
        $migrationTransaction = false;
        $migrationDb->close();
        $migrationDb = null;

        return true;
    }
    catch (Throwable $exception)
    {
        if ($groupDb instanceof SQLite3 && $groupTransaction)
        {
            $groupDb->exec('ROLLBACK');
        }
        if ($migrationDb instanceof SQLite3 && $migrationTransaction)
        {
            $migrationDb->exec('ROLLBACK');
        }

        error_log('EmergencyGroup migration: ' . $exception->getMessage());
        throw $exception;
    }
    finally
    {
        if ($groupDb instanceof SQLite3)
        {
            $groupDb->close();
        }
        if ($migrationDb instanceof SQLite3)
        {
            $migrationDb->close();
        }
    }
}
function showMenuIcons(): void
{
    $isNewMheardGui = (int) getParamdata('isNewMheardGui');

    echo '<div id="menu-icon" class="topMenu">&#9776;</div>';
    echo '<div id="menu">';
    echo '<ul>';

    echo '<li class="menuitem with-arrow">'
         . '<span class="menu-left">' . getStatusIcon('configuration', true) . '</span>'
         . '<span class="menu-right">' . getStatusIcon('right_triangle') . '</span>';

         echo '<ul class="submenuIcon">';
                echo '<li class="menuitem" data-action="config_generally">' . getStatusIcon('generally', true) . '</li>';
                echo '<li data-action="config_send_queue">' . getStatusIcon('interval', true) . '</li>';
                echo '<li data-action="config_alerting">' . getStatusIcon('notification', true) . '</li>';
                echo '<li data-action="config_keyword">' . getStatusIcon('keyword', true) . '</li>';
                echo '<li data-action="config_update">' . getStatusIcon('update', true) . '</li>';
                echo '<li data-action="config_restore">' . getStatusIcon('restore', true) . '</li>';
                echo '<li data-action="lora_info">' . getStatusIcon('lora-info', true) . '</li>';
                echo '<li data-action="config_ping_lora">' . getStatusIcon('ping-lora', true) . '</li>';
                echo '<li data-action="debug_info">' . getStatusIcon('debug-info', true) . '</li>';
                echo '<li data-action="edit_translation">' . getStatusIcon('edit_translation', true) . '</li>';
            echo '</ul>';
         echo '</li>';

        echo '<li class="menuitem with-arrow">'
            . '<span class="menu-left">' . getStatusIcon('groups', true) . '</span>'
            . '<span class="menu-right">' . getStatusIcon('right_triangle') . '</span>';

            echo '<ul class="submenuIcon">';
                echo '<li data-action="grp_definition">' . getStatusIcon('groups_define', true) . '</li>';
            echo '</ul>';
        echo '</li>';

        echo '<li class="menuitem with-arrow">'
            . '<span class="menu-left">' . getStatusIcon('sensors', true) . '</span>'
            . '<span class="menu-right">' . getStatusIcon('right_triangle') . '</span>';

            echo '<ul class="submenuIcon">';
                echo '<li data-action="sensor_data">' . getStatusIcon('sensordata', true) . '</li>';
                echo '<li data-action="sensor_threshold">' . getStatusIcon('threshold', true) . '</li>';
                echo '<li data-action="sensor_plot">' . getStatusIcon('plot', true) . '</li>';
                echo '<li data-action="gps_info">' . getStatusIcon('gps', true) . '</li>';
            echo '</ul>';
        echo '</li>';

        echo '<li class="menuitem with-arrow">'
            . '<span class="menu-left">' . getStatusIcon('mheard', true) . '</span>'
            . '<span class="menu-right">' . getStatusIcon('right_triangle') . '</span>';

            echo '<ul class="submenuIcon">';
                echo '<li class="menuitem" data-action="mHeard">' . getStatusIcon('mheard-page', true) . '</li>';
                echo '<li data-action="mHeard-osm">' . getStatusIcon('mheard-osm', true) . '</li>';
                echo '<li data-action="mHeard-osm-full">' . getStatusIcon('mheard-osm-full', true) . '</li>';

                if ($isNewMheardGui === 1)
                {
                    echo '<li data-action="mHeard-neighbours">' . getStatusIcon('mHeard-neighbours', true) . '</li>';
                }

            echo '</ul>';
        echo '</li>';

        echo '<li class="menuitem with-arrow">'
            . '<span class="menu-left">' . getStatusIcon('data-purge', true) . '</span>'
            . '<span class="menu-right">' . getStatusIcon('right_triangle') . '</span>';

            echo '<ul class="submenuIcon">';
                echo '<li data-action="config_data_purge_manuell">' . getStatusIcon('data-purge-manuell', true) . '</li>';
                echo '<li data-action="config_data_purge_auto">' . getStatusIcon('data-purge-auto', true) . '</li>';
            echo '</ul>';
        echo '</li>';

        echo '<li class="menuitem" data-action="nina_info">' . getStatusIcon('nina-info', true) . '</li>';
        echo '<li class="menuitem" data-action="beacon">' . getStatusIcon('beacon', true) . '</li>';


    if (function_exists('curl_version'))
    {
        echo '<li class="menuitem" data-action="send_command">' . getStatusIcon('send-cmd', true) . '</li>';
    }

        echo '<li class="menuitem" data-action="message">' . getStatusIcon('message', true) . '</li>';
        echo '<li class="menuitem" data-action="about">' . getStatusIcon('about', true) . '</li>';
    echo '</ul>';
    echo '</div>';
}
#[NoReturn]
function initSetBaseParam(): void
{
    $loraIp   = trim($_REQUEST['paramSetLoraIp'] ?? '0.0.0.0');
    $callSign = strtoupper(trim($_REQUEST['inputParamCallSign'] ?? 'DB0ABC-99'));

    setParamData('loraIp', $loraIp,'txt');
    setParamData('callSign', $callSign,'txt');

    echo '<span class="unsetDisplayFlex">'
    . '<br><br><b>Setze Ip des Lora Gerätes auf IP: <mark>' . $loraIp . '</mark>'
    . '<br><br>Setze Call in auf : <mark>' . $callSign . '</mark></b>'
    . '<br><br>'
    . '<form id="frmParamIp" method="post" action="' . $_SERVER['REQUEST_URI'] . '">'
    . '<input type="hidden" name="sendData" id="sendData" value="0" />'
    . '<input type="button" class="submitParamLoraIp" id="btnParamReload" value="MeshDash jetzt einmal neu laden"  />'
    . '</form>'
    . '</span>';
    exit();
}
function checkBaseParam($param)
{
    $loraIP    = getParamData('loraIp');
    $callSign  = getParamData('callSign');
    $debugFlag = $param['debugFlag'] ?? false;

    if (trim($loraIP) == '0.0.0.0' || trim($callSign) == '')
    {
        if ($debugFlag === true)
        {
            $errorText = date('Y-m-d H:i:s') . ' doCheckLoraIp. In Database Inhalt mit 0.0.0.0 gefunden' . "\n";
            file_put_contents('log/debug.log', $errorText, FILE_APPEND);
        }

        echo '<form id="frmParamIp" method="post"  action="' . $_SERVER['REQUEST_URI'] . '">';
        echo '<input type="hidden" name="sendData" id="sendData" value="0" />';

        if (trim($loraIP == '0.0.0.0'))
        {
            echo '<br><br><u><b>Die Lora-Ip/mDNS wurde noch nicht gesetzt.</b></u>';
            echo '<br><br>Bitte jetzt die IP oder mDNS angeben:</b>';
            echo '&nbsp;&nbsp;&nbsp;<input type="text" class="inputParamLoraIp" name="paramSetLoraIp" id="paramSetLoraIp" value="" required placeholder="Ip im IPv4 Format" />';
        }

        if (trim($callSign == ''))
        {
            echo '<br><br><u><b>Das Rufzeichen mit SSID wurde noch nicht gesetzt.</b></u>';
            echo '<br><br>Bitte jetzt das Rufzeichen mit der SSID angeben, wie im Lora hinterlegt:';
            echo '&nbsp;&nbsp;&nbsp;<input type="text" class="inputParamLoraIp" name="inputParamCallSign" id="inputParamCallSign" value="" required placeholder="DB0ABC-99" />';
        }

        echo '<br><br><input type="button" class="submitParamLoraIp" id="btnSetParamLoraIp" value="Parameter jetzt setzen"  />';

        echo '</form>';

        exit();
    }
    else
    {
        if ($debugFlag === true)
        {
            $errorText = date('Y-m-d H:i:s') . ' doCheckLoraIp. In DB Inhalt ' . $loraIP . ' gefunden' . "\n";
            file_put_contents('log/debug.log', $errorText, FILE_APPEND);
        }

        return false;
    }
}
#[NoReturn]
function checkExtension($param): void
{
    $debugFlag     = $param['debugFlag'] ?? false;
    $chkExtension1 = $param['chkExtension1'] ?? false;
    $chkExtension2 = $param['chkExtension2'] ?? false;
    $osIssWindows  = $param['osIssWindows'] ?? false;

    $phpIniPath = php_ini_loaded_file();

    if ($debugFlag === true)
    {
        $errorText = date('Y-m-d H:i:s') . ' PHP.ini Path on ext1/2 false :' . $phpIniPath . "\n";
        file_put_contents('log/debug.log', $errorText, FILE_APPEND);
    }

    echo '<span class="unsetDisplayFlex">';
    echo "<br>";

    echo '<h2>';
    if ($chkExtension1 === false)
    {
        echo '<br>Bitte vorher die Extension <b><u>pdo_sqlite</u></b> in der php.ini aktivieren';
    }

    if ($chkExtension2 === false)
    {
        echo '<br>Bitte vorher die Extension <b><u>sqlite3</u></b> in der php.ini aktivieren';
    }
    echo '</h2>';

    echo '<br><br><b>';
    echo '<h4><u>Vorgehensweise:</u></h4>';

    if ($osIssWindows === true)
    {
        echo 'In der <b><mark>php.ini</mark></b> die Zeilen <b><mark>extension=php_pdo_sqlite.dll</mark></b> / <b><mark>extension=php_sqlite3.dll</mark></b> suchen.';
        echo '<br>Hier dann das <b><mark>Semikolon davor entfernen</mark></b>';
        echo '<br><br>Nun den Apache/Wamp Dienst zum <b><mark>WebServer neu zu starten</mark></b>.';

        echo '<br><br>Ihre <mark><b>php.ini</b></mark> f&uuml;r findet sie hier:';
        echo '<br><b><mark>' . $phpIniPath . '</mark></b>';

        echo '<br><br><u>Windows-IST:</u><br><mark>;</mark>extension=php_pdo_sqlite.dll<br><mark>;</mark>extension=php_sqlite3.dll';
        echo '<br><br><u>Windows-SOLL:</u><br>extension=php_pdo_sqlite.dll<br>extension=php_sqlite3.dll';
    }
    else
    {
        echo 'Sicherstellen das php mit der "sqlite3" Option installiert ist.';
        echo '<br><b><u>Kommando:</u></b>';
        echo '<br><b><mark><i>sudo apt install php-sqlite3</i></mark></b>';

        echo '<br><br>Ihre <mark><b>php.ini</b></mark> f&uuml;r findet sie hier:';
        echo '<br><b><mark>' . $phpIniPath . '</mark></b>';

        echo '<br><br>In der <b><mark>php.ini</mark></b> die Zeilen <b><mark>extension=pdo_sqlite</mark></b> / <b><mark>extension=sqlite3</mark></b> suchen.';
        echo '<br>Hier dann das <b><mark>Semikolon davor entfernen</mark></b>.';

        echo '<br><br><u>IST:</u><br><mark>;</mark>extension=pdo_sqlite<br><mark>;</mark>extension=php_sqlite3.dll';
        echo '<br><br><u>SOLL:</u><br>extension=php_pdo_sqlite.dll<br>extension=sqlite3';
    }

    echo '</b>';
    echo "<br><br>";

    if ($phpIniPath)
    {
        $fileContent = file($phpIniPath);

        foreach ($fileContent as $lineNumber => $lineContent)
        {
            $trimmedLine = trim($lineContent);

            if ($trimmedLine == ";extension=sqlite3" || $trimmedLine == ";extension=php_sqlite3.dll")
            {
                echo '<br><b><mark>' .  htmlspecialchars($lineContent) . '</mark> gefunden in Zeile <mark>' . $lineNumber . '</mark>. Diesen bitte auskommentieren.</b>';

                if ($debugFlag === true)
                {
                    $errorText = date('Y-m-d H:i:s') . ' Check Extension in PHP.ini Path on ext1/2 false Ext(sqlite3) is inactive: Line' . $lineNumber . ' LineContent' . $lineContent . "\n";
                    file_put_contents('log/debug.log', $errorText, FILE_APPEND);
                }
            }
            else if ($trimmedLine == "extension=sqlite3" || $trimmedLine == "extension=php_sqlite3.dll")
            {
                echo '<br><b><mark>' .  htmlspecialchars($lineContent) . '</mark> gefunden in Zeile <mark>' . $lineNumber . '</mark> keine &Auml;nderung n&ouml;tig.</b>';

                if ($debugFlag === true)
                {
                    $errorText = date('Y-m-d H:i:s') . ' Check Extension in PHP.ini Path on ext1/2 false Ext(sqlite3) is active: Line' . $lineNumber . ' LineContent' . $lineContent . "\n";
                    file_put_contents('log/debug.log', $errorText, FILE_APPEND);
                }
            }

            if ($trimmedLine == ";extension=pdo_sqlite" || $trimmedLine == ";extension=php_pdo_sqlite.dll")
            {
                echo '<br><b><mark>' .  htmlspecialchars($lineContent) . '</mark> gefunden in Zeile <mark>' . $lineNumber . '</mark>. Diesen bitte auskommentieren.</b>';

                if ($debugFlag === true)
                {
                    $errorText = date('Y-m-d H:i:s') . ' Check Extension in PHP.ini Path on ext1/2 false Ext(pdo_sqlite) is inactive: Line' . $lineNumber . ' LineContent' . $lineContent . "\n";
                    file_put_contents('log/debug.log', $errorText, FILE_APPEND);
                }
            }
            else if ($trimmedLine == "extension=pdo_sqlite" || $trimmedLine == "extension=php_pdo_sqlite.dll")
            {
                echo '<br><b><mark>' .  htmlspecialchars($lineContent) . '</mark> gefunden in Zeile <mark>' . $lineNumber . '</mark> keine &Auml;nderung n&ouml;tig.</b>';

                if ($debugFlag === true)
                {
                    $errorText = date('Y-m-d H:i:s') . ' Check Extension in PHP.ini Path on ext1/2 false Ext(pdo_sqlite) is active: Line' . $lineNumber . ' LineContent' . $lineContent . "\n";
                    file_put_contents('log/debug.log', $errorText, FILE_APPEND);
                }
            }
        }
    }

    echo '</span>';

    exit();
}
function setNewMsgBgColor(): void
{
    $newMsgBgColor = getParamData('newMsgBgColor');
    $newMsgBgColor = $newMsgBgColor === '' ? '#FFFFFF' : $newMsgBgColor;

    echo '<style>
            .new-message-indicator {
                background-color: ' . $newMsgBgColor . ' !important;
            }
           </style>';
}
function setNewMsgAudioItems(): bool
{
    $resGetGroupParameter = getGroupParameter();
    $groupSoundFile       = getParamData('groupSoundFile');
    $audioIds             = array();

    if ($groupSoundFile == '')
    {
        return false;
    }

    foreach ($resGetGroupParameter as $groupParameter=>$groupParameterValue)
    {
        if ($groupParameterValue['groupEnabled'] == 1 && $groupParameterValue['groupSound'] == 1)
        {
            $groupId = $groupParameterValue['groupNumber'];
            $audioId = 'beep_' . $groupId;
            if (!isset($audioIds[$audioId]))
            {
                echo '<audio id="' . $audioId . '" src="sound/' . $groupSoundFile . '" preload="auto"></audio>';
                $audioIds[$audioId] = true;
            }
        }

        if (in_array((int) $groupParameter, array(-1, -2, -3, -4), true) && $groupParameterValue['groupSound'] == 1)
        {
            $audioId = 'beep_' . $groupParameter;
            if (!isset($audioIds[$audioId]))
            {
                echo '<audio id="' . $audioId . '" src="sound/' . $groupSoundFile . '" preload="auto"></audio>';
                $audioIds[$audioId] = true;
            }
        }
    }

    return true;
}
function checkVersion($currentVersion, $targetVersion, $operator): bool|int
{
    $currentVersion = preg_replace('/[^0-9.]/', '', $currentVersion);
    $targetVersion  = preg_replace('/[^0-9.]/', '', $targetVersion);

    return version_compare($currentVersion, $targetVersion, $operator);
}
function columnExists($database, $tabelle, $spalte): bool
{
    if (!file_exists('database/' . $database . '.db'))
    {
        return false;
    }

    // SQLite3-Datenbank öffnen
    $db = new SQLite3('database/' . $database . '.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden

    $query  = "PRAGMA table_info('$tabelle')";

    $logArray   = array();
    $logArray[] = "columnExists: Database: $database";
    $logArray[] = "columnExists: tabelle: $tabelle";

    $result = safeDbRun( $db,  $query, 'query', $logArray);

    if ($result === false)
    {
        #Close and write Back WAL
        $db->close();
        unset($db);

        return false;
    }

    while ($row = $result->fetchArray(SQLITE3_ASSOC))
    {
        if ($row['name'] === $spalte)
        {
            $db->close();
            unset($db);
            return true; // Spalte existiert
        }
    }

    #Close and write Back WAL
    $db->close();
    unset($db);

    return false; // Spalte existiert nicht
}
function addColumn($database, $tabelle, $spalte, $typ = 'TEXT', $default = null): bool
{
    // Den Standardwert hinzufügen, wenn er angegeben wurde
    $defaultSql = '';

    // SQLite3-Datenbank öffnen
    $db = new SQLite3('database/' . $database . '.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden

    // Sicherstellen, dass der Typ gültig ist
    if (empty($typ))
    {
        $typ = 'TEXT';  // Standardwert verwenden, wenn kein Typ angegeben ist
    }

    if ($default !== null)
    {
        // Wenn ein Standardwert übergeben wurde, wird dieser hinzugefügt
        $defaultSql = " DEFAULT '" . SQLite3::escapeString($default) . "'";

        if ($typ == 'INTEGER')
        {
            $defaultSql = " DEFAULT " . (int) $default;
        }
    }

    // SQL Befehl zum Hinzufügen der Spalte mit Typ und optionalem Standardwert
    $query = "ALTER TABLE $tabelle ADD COLUMN $spalte $typ" . $defaultSql;

    $logArray   = array();
    $logArray[] = "addColumn: database: $database";
    $logArray[] = "addColumn: spalte: $spalte";
    $logArray[] = "addColumn: tabelle: $tabelle";

    $res = safeDbRun( $db,  $query, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}
function addIndex($database, $tabelle, $IndexName, $indexField): bool
{
    // SQLite3-Datenbank öffnen
    $db = new SQLite3('database/' . $database . '.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden

    // SQL Befehl zum Hinzufügen des Index
    $indexFields = implode(',', array_map('trim', explode(',', $indexField)));

    $query = "CREATE INDEX IF NOT EXISTS '$IndexName' ON '$tabelle' ($indexFields);";

    $logArray   = array();
    $logArray[] = "addColumn: database: $database";
    $logArray[] = "addColumn: IndexName: $IndexName";
    $logArray[] = "addColumn: indexField: $indexField";

    $res = safeDbRun( $db,  $query, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}
function delIndex($database, $IndexName): bool
{
    // SQLite3-Datenbank öffnen
    $db = new SQLite3('database/' . $database . '.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT); // warte wenn busy in Millisekunden

    // SQL Befehl zum Löschen des Index
    $query = "DROP INDEX IF EXISTS '$IndexName';";

    $logArray   = array();
    $logArray[] = "addColumn: database: $database";
    $logArray[] = "addColumn: IndexName: $IndexName";

    $res = safeDbRun( $db,  $query, 'exec', $logArray);

    #Close and write Back WAL
    $db->close();
    unset($db);

    if ($res === false)
    {
        return false;
    }

    return true;
}

/**
 * Fügt einen Datensatz ein oder updated ihn anhand des Primärschlüssels
 *
 * @param string $database Datenbankname ohne .db
 * @param string $table Tabellenname
 * @param array  $data Assoziatives Array Feld => Wert
 *
 * @param string $pkeyFieldName Primärschlüssel NULL = Insert
 * @param string $mode insert|update
 *
 * @return bool
 */
function insertUpdateRow(string $database, string $table, array $data, string $pkeyFieldName, string $mode): bool
{
    # Wenn keine Daten im Array, dann false
    if (empty($data))
    {
        return false;
    }

    $db = new SQLite3('database/' . $database . '.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT);

    // UPDATE-Part
    if ($mode === 'update')
    {
        # PKeyFieldName muss im Array sein, wenn nicht → false
        if (!isset($data[$pkeyFieldName]))
        {
            $db->close();
            unset($db);
            return false;
        }

        # Merke mir Wert in PKeyFieldName für WHERE-Clause
        $pkValue = $data[$pkeyFieldName];
        unset($data[$pkeyFieldName]);

        # Prüfe ob PKeyFieldName das einzige Element im Array war.
        # Wenn ja → false
        if (empty($data))
        {
            $db->close();
            unset($db);
            return false;
        }

        # Lese Daten-Array für Update-SET
        $setParts = [];
        foreach ($data as $field => $value)
        {
            $setParts[] = "$field = :" . $field;
        }

        $sql  = "UPDATE $table SET " . implode(', ', $setParts) . " WHERE $pkeyFieldName = :pk";
        $stmt = $db->prepare($sql);

        foreach ($data as $field => $value)
        {
            $stmt->bindValue(':' . $field, $value);
        }

        $stmt->bindValue(':pk', $pkValue);
    }
    elseif ($mode === 'insert')
    {
        // INSERT-Part

        # PK-Feld muss im Array sein
        if (!isset($data[$pkeyFieldName]))
        {
            $db->close();
            unset($db);
            return false;
        }

        # Optional: Prüfen, ob Datensatz schon existiert
        $exists = $db->querySingle(
            "SELECT 1 FROM $table WHERE $pkeyFieldName = '" . SQLite3::escapeString($data[$pkeyFieldName]) . "'"
        );

        if ($exists)
        {
            $db->close();
            unset($db);
            return false; // Datensatz existiert schon
        }

        $fields       = array_keys($data);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);

        $sql  = "INSERT INTO $table (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $db->prepare($sql);

        foreach ($data as $field => $value)
        {
            $stmt->bindValue(':' . $field, $value);
        }
    }
    else
    {
        // Ungültiger Modus
        $db->close();
        unset($db);
        return false;
    }

    $res = $stmt->execute();
    $stmt->close();

    $db->close();
    unset($db);

    return $res !== false;
}
function checkDbIntegrity($database): void
{
    $realDatabasePath   = 'database/' . $database . '.db';
    $fileDbIntegrityLog = 'log/db_integrity_error_' . date('Ymd') . '.log';

    $dbFileSize = is_readable($realDatabasePath) ? filesize($realDatabasePath) : -1; // Prevents if File is locked
    $sizeKB     = round($dbFileSize / 1024, 1);

    if ($sizeKB == 0)
    {
        @unlink($realDatabasePath);
        initSQLiteDatabase($database);

        $errorText = date('Y-m-d H:i:s') . ' Database: ' . $database . ' faulty integration. Reinitialize' . "\n";
        file_put_contents($fileDbIntegrityLog, $errorText, FILE_APPEND);
    }
}
function deleteOldCron(): bool
{
    $osIssWindows  = chkOsIsWindows();

    #Prüfe ob Alter Cron noch existiert und lösche ihn
    if ($osIssWindows === false)
    {
        // Eingabewerte
        $skriptPfad = '/usr/bin/wget -q -O /dev/null ' . BASE_PATH_URL . 'cron_loop.php';

        // Die Crontab auslesen
        exec('crontab -l 2>/dev/null', $cronJobs);

        // Prüfen, ob der alte Cronjob noch existiert und lösche ihn
        foreach ($cronJobs as $index => $existingJob)
        {
            if (strpos($existingJob, $skriptPfad) !== false)
            {
                unset($cronJobs[$index]);

                // Crontab aktualisieren
                file_put_contents('/tmp/crontab_loop.txt', implode("\n", $cronJobs) . "\n");
                exec('crontab /tmp/crontab_loop.txt');
            }
        }
    }

    if (file_exists('log/cron_loop.lock'))
    {
        @unlink('log/cron_loop.lock');
    }

    return true;
}
function deleteAllSensorDataCronItems(): bool
{
    $osIssWindows  = chkOsIsWindows();

    #Prüfe ob Alter Cron noch existiert und lösche ihn
    if ($osIssWindows === false)
    {
        // Eingabewerte
        $skriptPfad = '/usr/bin/wget -q -O /dev/null ' . BASE_PATH_URL . 'get_sensor_data.php';

        // Die Crontab auslesen
        exec('crontab -l 2>/dev/null', $cronJobs);

        // Prüfen, ob der alte Cronjob noch existiert und lösche ihn
        foreach ($cronJobs as $index => $existingJob)
        {
            if (strpos($existingJob, $skriptPfad) !== false)
            {
                unset($cronJobs[$index]);

                // Crontab aktualisieren
                file_put_contents('/tmp/crontab_loop.txt', implode("\n", $cronJobs) . "\n");
                exec('crontab /tmp/crontab_loop.txt');
            }
        }
    }

    return true;
}
function upgradeApplied(string $migration_key, int $migration_counter = 1): bool
{
    $db = new SQLite3('database/db_migrations.db', SQLITE3_OPEN_READONLY);
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT);

    $sql = "SELECT 1 
              FROM  db_migrations 
             WHERE migration_key = '" . SQLite3::escapeString($migration_key) . "'
             AND migration_counter = '$migration_counter'
           ";

    $exists = $db->querySingle($sql);

    $db->close();
    unset($db);

    return (bool) $exists;
}
function markUpgradeApplied(string $migration_key): void
{
    $db = new SQLite3('database/db_migrations.db');
    $db->busyTimeout(SQLITE3_BUSY_TIMEOUT);

    // 1) Existiert der Key schon?
    $sqlCheck = "SELECT migration_counter FROM db_migrations WHERE migration_key = :migration_key";
    $stmtCheck = $db->prepare($sqlCheck);
    $stmtCheck->bindValue(':migration_key', $migration_key, SQLITE3_TEXT);
    $current = $stmtCheck->execute()->fetchArray(SQLITE3_ASSOC);
    $stmtCheck->close();

    if ($current === false) {
        // Key existiert nicht → Insert mit Counter = increment
        $sqlInsert = "INSERT INTO db_migrations (migration_key, migration_counter) VALUES (:migration_key, :counter)";
        $stmtInsert = $db->prepare($sqlInsert);
        $stmtInsert->bindValue(':migration_key', $migration_key, SQLITE3_TEXT);
        $stmtInsert->bindValue(':counter', 1, SQLITE3_INTEGER);
        $stmtInsert->execute();
        $stmtInsert->close();
    } else {
        // Key existiert → Counter erhöhen
        $new_counter = $current['migration_counter'] + 1;
        $sqlUpdate = "UPDATE db_migrations SET migration_counter = :counter WHERE migration_key = :migration_key";
        $stmtUpdate = $db->prepare($sqlUpdate);
        $stmtUpdate->bindValue(':counter', $new_counter, SQLITE3_INTEGER);
        $stmtUpdate->bindValue(':migration_key', $migration_key, SQLITE3_TEXT);
        $stmtUpdate->execute();
        $stmtUpdate->close();
    }

    $db->close();
    unset($db);
}
function getFestiveTitle(string $baseTitle, int $festiveModeEnable): string
{
    $now               = new DateTime();

    // Testdatum setzen
    //$now = new DateTime('2026-5-24'); // Ostersonntag

    $year     = (int) $now->format('Y');
    $month    = (int) $now->format('m');
    $day      = (int) $now->format('d');
    $isMobile = isMobile();

    if ($isMobile === true || $festiveModeEnable == 0)
    {
        return $baseTitle;
    }

    $prefix = $suffix = '';

    // Weitere Feste können hier ergänzt werden, z.B. Silvester, Valentinstag, etc.

    // Berechne variable Feiertage
    $easter    = getEasterDate($year);
    $pfingsten = getPentecostDate($year);
    $carnival  = getCarnivalMonday($year);

    // Neujahr: 1. Januar
    if ($month === 1 && $day === 1) {
        $prefix = $suffix = '&#127878;&#10024;'; // 🎆✨
    }

    // Valentinstag: 14. Februar
    if ($month === 2 && $day === 14) {
        $prefix = $suffix = '&#10084;&#65039;&#128140;'; // ❤️💌
    }

    // Fasching / Karneval (Rosenmontag)
    if ($now->format('Y-m-d') == $carnival->format('Y-m-d')) {
        $prefix = $suffix = '&#127917;&#129313;'; // 🎭🤡
    }

    // Ostern (z.B. 3 Tage rund um Ostersonntag)
    if ($now >= (clone $easter)->modify('-1 day') && $now <= (clone $easter)->modify('+1 day')) {
        $prefix = $suffix = '&#128007;&#127799;&#129370;'; // 🐇🌷🥚
    }

    // Tag der Arbeit: 1. Mai
    if ($month === 5 && $day === 1) {
        $prefix = $suffix = '&#128736;&#65039;&#127801;'; // 🛠️🌹
    }

    // Muttertag: 2. Sonntag im Mai
    $secondSundayMay = (new DateTime('second Sunday of May ' . $now->format('Y')))->format('d');
    if ($month === 5 && $day == $secondSundayMay) {
        $prefix = $suffix = '&#128144;&#10084;&#65039;'; // 💐❤️
    }

    // Pfingsten (Sonntag)
    if ($now->format('Y-m-d') == $pfingsten->format('Y-m-d')) {
        $prefix = $suffix = '&#128276;&#127807;'; // 🔔🌿
    }

    // Halloween: 31. Oktober
    if ($month === 10 && $day === 31) {
        $prefix = $suffix = '&#127875;&#128123;'; // 🎃👻
    }

    // Reformationstag: 31. Oktober
    if ($month === 10 && $day === 31) {
        $prefix = $suffix = '&#10013;&#65039;&#128214;'; // ✝️📖
    }

    // Allerheiligen: 1. November
    if ($month === 11 && $day === 1) {
        $prefix = $suffix = '&#128367;&#65039;&#9962;'; // 🕯️⛪
    }

    // Nikolaus: 6. Dezember
    if ($month === 12 && $day === 6) {
        $prefix = $suffix = '&#127877;&#128066;'; // 🎅👢
    }

    // Weihnachten: 24.–26. Dezember
    if ($month === 12 && $day >= 24 && $day <= 26) {
        $prefix = '&#127876;&#10052;&#127873;'; // 🎄❄️🎁
        $suffix = '&#127876;&#10052;&#127873;'; // 🎄❄️🎁
    }

    // Silvester: 31. Dezember
    if ($month === 12 && $day === 31) {
        $prefix = $suffix = '&#127878;&#129346;'; // 🎆🥂
    }

    return $prefix . ' ' . $baseTitle . ' ' . $suffix;
}
// Berechnet das Osterdatum für ein bestimmtes Jahr
function getEasterDate(int $year): DateTime {
    $easter = new DateTime();
    $easter->setTimestamp(easter_date($year)); // PHP eingebaute Funktion
    return $easter;
}
// Gibt die Pfingstsonntage zurück (50 Tage nach Ostern)
function getPentecostDate(int $year): DateTime {
    $easter = getEasterDate($year);
    $pfingsten = clone $easter;
    $pfingsten->modify('+49 days'); // 50 Tage inklusive Ostersonntag = 49 Tage dazwischen
    return $pfingsten;
}
// Fasching: Rosenmontag = 48 Tage vor Ostern
function getCarnivalMonday(int $year): DateTime {
    $easter = getEasterDate($year);
    $carnival = clone $easter;
    $carnival->modify('-48 days'); // Rosenmontag
    return $carnival;
}

function importNinaArs()
{
    $dbFile = 'database/nina_ars.db';

    if (file_exists($dbFile)) {
        return false;
    }

    // SQLite Verbindung (DB wird automatisch erstellt)
    $db = new PDO('sqlite:' . $dbFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Tabelle erstellen (falls nicht existiert)
    $db->exec("
    CREATE TABLE IF NOT EXISTS nina_ars (
        arsId TEXT PRIMARY KEY,
        stadt TEXT,
        info TEXT
    )
");

    // JSON laden
    $json = file_get_contents('nina_ars.json');
    $json = preg_replace('/^\xEF\xBB\xBF/', '', $json);
    $data = json_decode($json, true);

    // Sicherheitscheck
    if (!is_array($data)) {
        die("Ungültiges JSON Format");
    }

    // Performance-Boost
    $db->exec("PRAGMA journal_mode = MEMORY");
    $db->exec("PRAGMA synchronous = OFF");

    // Transaction für Speed
    $db->beginTransaction();

    $stmt = $db->prepare(
        "INSERT OR REPLACE INTO nina_ars (arsId, stadt, info)
                                VALUES (?, ?, ?)
               ");

    foreach ($data as $row) {
        $stmt->execute([
            $row[0], // arsId
            $row[1], // stadt
            $row[2]  // info
        ]);
    }

    $db->commit();

    echo "NINA-ARS DB-Import fertig\n";
}




