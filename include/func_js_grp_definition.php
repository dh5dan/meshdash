<script>
    $(function ($) {

        const maxMainGroups = 50;
        const deletedMainGroupIds = [];
        const groupNumberPattern = /^(?:[1-9][0-9]{0,4})$/;

        function renumberMainGroups()
        {
            $("#mainGroupRows .mainGroupRow").each(function (index)
            {
                $(this).find('.visibleGroupNumber').text(index + 1);
            });

            $("#btnAddMainGroup").prop('disabled', $("#mainGroupRows .mainGroupRow").length >= maxMainGroups);
        }

        $("#btnAddMainGroup").on("click", function ()
        {
            if ($("#mainGroupRows .mainGroupRow").length >= maxMainGroups)
            {
                return false;
            }

            const row = $('<tr class="mainGroupRow" data-group-id="">'
                + '<td><span data-i18n="submenu.grp_definition.lbl.group">Gruppe</span> <span class="visibleGroupNumber"></span>:'
                + ' <button type="button" class="removeMainGroup" aria-label="Gruppe entfernen" title="Gruppe entfernen">&times;</button></td>'
                + '<td><input type="text" class="groupIdField mainGroupNumber" value="" placeholder="1-99999" /></td>'
                + '<td class="tdCenter"><input type="checkbox" class="mainGroupEnabled" value="1" /></td>'
                + '<td class="tdCenter"><input type="checkbox" class="mainGroupSound" value="1" /></td></tr>');

            $("#mainGroupRows").append(row);
            renumberMainGroups();
            return false;
        });

        $(document).on("click", ".removeMainGroup", function ()
        {
            const row = $(this).closest('.mainGroupRow');
            const groupId = row.attr('data-group-id');

            if (groupId !== '')
            {
                deletedMainGroupIds.push(String(groupId));
            }

            row.remove();
            renumberMainGroups();
            return false;
        });

        $("#frmGrpDefinition").on("submit", function ()
        {
            if ($("#sendData").val() !== '1')
            {
                return true;
            }

            const originalIds = JSON.parse($("#mainGroupRows").attr('data-original-ids') || '[]');
            const rows = [];

            $("#mainGroupRows .mainGroupRow").each(function ()
            {
                const row = $(this);
                const groupId = row.attr('data-group-id');
                rows.push({
                    id: groupId === '' ? null : String(groupId),
                    number: String(row.find('.mainGroupNumber').val() || ''),
                    enabled: row.find('.mainGroupEnabled').is(':checked'),
                    sound: row.find('.mainGroupSound').is(':checked')
                });
            });

            $("#groupsPayload").val(JSON.stringify({
                version: 1,
                originalIds: originalIds,
                rows: rows,
                deletedIds: deletedMainGroupIds
            }));
        });

        $("#btnSaveGrpDefinition").on("click", function ()
        {
            let titleMsg = 'Hinweis';
            let outputMsg = '';
            let width = 500;
            const rows = $("#mainGroupRows .mainGroupRow");

            if (rows.length > maxMainGroups)
            {
                outputMsg = 'Es sind höchstens 50 Hauptgruppen zulässig.';
                dialog(outputMsg, titleMsg, width);
                return false;
            }

            const activeNumbers = [];
            let validationError = '';
            rows.each(function ()
            {
                const row = $(this);
                const number = String(row.find('.mainGroupNumber').val() || '').trim();
                const enabled = row.find('.mainGroupEnabled').is(':checked');

                if (enabled && !groupNumberPattern.test(number))
                {
                    validationError = 'Aktive Hauptgruppen benötigen eine Gruppennummer von 1 bis 99999.';
                    return false;
                }

                if (enabled && activeNumbers.includes(number))
                {
                    validationError = 'Aktive Hauptgruppen dürfen keine doppelten Gruppennummern besitzen.';
                    return false;
                }

                if (enabled)
                {
                    activeNumbers.push(number);
                }
            });

            if (validationError !== '')
            {
                dialog(validationError, titleMsg, 600);
                return false;
            }

            const emergencyNumber = $("#groupNumberEmergency").val();
            const emergencyEnabled = $("#groupEnabledEmergency").is(":checked");
            if (emergencyEnabled && !groupNumberPattern.test(emergencyNumber))
            {
                outputMsg = 'Der Wert der Notfall-Gruppe muss zwischen 1 und 99999 liegen.';
                dialog(outputMsg, titleMsg, 600);
                return false;
            }

            let msgExportGroup = $("#msgExportGroup").val().trim();
            let msgExportEnable = $("#msgExportEnable").is(":checked");
            let numberPattern = /^\d+$/;
            let callSignPattern = /^[A-Z0-9]{1,2}[0-9][A-Z0-9]{1,4}$/i;

            if (msgExportEnable === true && msgExportGroup === '')
            {
                width = 600;
                outputMsg = 'Der eingegebene Wert für die Export-Gruppe ist leer.';
                dialog(outputMsg, titleMsg, width);
                return false;
            }
            else if (msgExportEnable === true && msgExportGroup === '0')
            {
                width = 600;
                outputMsg = 'Der Werte 0 für eine Gruppe ist nicht zulässig.';
                dialog(outputMsg, titleMsg, width);
                return false;
            }
            else if (msgExportEnable === true && !numberPattern.test(msgExportGroup))
            {
                if (!callSignPattern.test(msgExportGroup))
                {
                    if (msgExportGroup !== '*')
                    {
                        width = 600;
                        outputMsg = 'Der Werte ist weder ein Rufzeichen noch ein * für die ALL-Gruppe.';
                        dialog(outputMsg, titleMsg, width);
                        return false;
                    }
                }
                else if (callSignPattern.test(msgExportGroup) && msgExportGroup.length > 6)
                {
                    width = 600;
                    outputMsg = 'Der Werte ist ein Rufzeichen aber es darf keine SSID angeben werden.';
                    dialog(outputMsg, titleMsg, width);
                    return false;
                }
            }

            $("#sendData").val(1);
            $("#frmGrpDefinition").trigger('submit');
            return false;
        });

        renumberMainGroups();

        $("#btnGrpDefinitionReload").on("click", function ()
        {
            // Ermittelt die Base-URL dynamisch und führe reload aus.
            window.top.location.href = window.location.origin + window.location.pathname.replace(/\/[^\/]+\/[^\/]+\/?$/, '');
        });

        $("#btnUploadSoundFile").on("click", function ()
        {
            let titleMsg  = 'Hinweis';
            let width     = 750;
            let sendData  = 6;
            let fileInput = $('#uploadSoundFile');

            // Extrahiere den Dateinamen (unter Windows ggf. den Pfad trennen)
            let fileName = fileInput.val().split('\\').pop();

            // Regex: Dateiname  ".mp3 | .wav" enden (case-insensitive)
            let pattern = /^[a-zA-Z0-9_-]+\.(wav|mp3)$/i;

            let outputMsg = 'Sound-File: ' + fileName + " hochladen?";

            if (!fileInput.val())
            {
                width = 350;
                outputMsg = 'Bitte wählen Sie eine Datei aus.';
                dialog(outputMsg, titleMsg, width);
                return false;
            }

            if (!pattern.test(fileName))
            {
                width = 650;
                outputMsg = 'Die Datei darf ausser "_-" keine Sonder oder Leerzeichen enthalten.';
                outputMsg += 'Es sind nur Dateien mit der Endung wav oder mp3 erlaubt.';
                dialog(outputMsg, titleMsg, width);
                return false;
            }

            dialogConfirmUpload(outputMsg, titleMsg, width, sendData)

            return false;
        });

        $(".imageDelete").on("click", function ()
        {
            let titleMsg  = 'Hinweis';
            let outputMsg;
            let width     = 750;
            let sendData  = 3;
            let soundFile = $(this).data('delete');

            $("#deleteFileImage").val(soundFile);

            outputMsg = 'Soll die Sound_Datei: ' + soundFile + ' wirklich gelöscht werden?';

            dialogConfirmUpload(outputMsg, titleMsg, width, sendData)

            return false;
        });

        function dialogConfirmUpload(output_msg, title_msg, width, sendData) {
            width      = !width ? 300 : width;
            title_msg  = !title_msg ? '' : title_msg;
            output_msg = !output_msg ? '' : output_msg;
            sendData   = !sendData ? 0 : sendData;

            $("<div></div>").html(output_msg).dialog({
                title: title_msg,
                resizable: true,
                modal: true,
                width: width,
                buttons: {
                    'OK': function () {
                        $("#sendDataUpload").val(sendData);
                        $("#frmUploadSoundFile").trigger('submit');
                        $("#pageLoading").show();
                        $(this).dialog('close');
                    }, 'Abbruch': function () {
                        $(this).dialog("close");
                    }
                }
            }).prev(".ui-dialog-titlebar").css("background", "red");
        }

        function dialogConfirm(output_msg, title_msg, width, sendData) {
            width      = !width ? 300 : width;
            title_msg  = !title_msg ? '' : title_msg;
            output_msg = !output_msg ? '' : output_msg;
            sendData   = !sendData ? 0 : sendData;

            $("<div></div>").html(output_msg).dialog({
                title: title_msg,
                resizable: true,
                modal: true,
                width: width,
                buttons: {
                    'OK': function () {
                        $("#sendData").val(sendData);
                        $("#frmGrpDefinition").trigger('submit');
                        $("#pageLoading").show();
                        $(this).dialog('close');
                    }, 'Abbruch': function () {
                        $(this).dialog("close");
                    }
                }
            }).prev(".ui-dialog-titlebar").css("background", "red");
        }

        function dialog(outputMsg, titleMsg, width) {
            width     = !width ? 300 : width;
            titleMsg  = !titleMsg ? '' : titleMsg;
            outputMsg = !outputMsg ? '' : outputMsg;

            $("<div></div>").html(outputMsg).dialog({
                title: titleMsg,
                resizable: true,
                modal: true,
                width: width,
                buttons: {
                    'Hinweis schliessen': function () {
                        $(this).dialog("close");
                    }
                }
            }).prev(".ui-dialog-titlebar").css("background", "red");
        }

    });
</script>
