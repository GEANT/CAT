<?php
/*
 * *****************************************************************************
 * Contributions to this work were made on behalf of the GÉANT project, a 
 * project that has received funding from the European Union’s Framework 
 * Programme 7 under Grant Agreements No. 238875 (GN3) and No. 605243 (GN3plus),
 * Horizon 2020 research and innovation programme under Grant Agreements No. 
 * 691567 (GN4-1) and No. 731122 (GN4-2).
 * On behalf of the aforementioned projects, GEANT Association is the sole owner
 * of the copyright in all material which was developed by a member of the GÉANT
 * project. GÉANT Vereniging (Association) is registered with the Chamber of 
 * Commerce in Amsterdam with registration number 40535155 and operates in the 
 * UK as a branch of GÉANT Vereniging.
 * 
 * Registered office: Hoekenrode 3, 1102BR Amsterdam, The Netherlands. 
 * UK branch address: City House, 126-130 Hills Road, Cambridge CB2 1PQ, UK
 *
 * License: see the web/copyright.inc.php file in the file structure or
 *          <base_url>/copyright.php after deploying the software
 */

require_once dirname(dirname(__DIR__)) . "/config/_config.php";

$deco = new \web\lib\admin\PageDecoration();
$validator = new \web\lib\common\InputValidation();

$deco->defaultPagePrelude(_("Device Compatibility matrix"));


\core\Nonce::printJqueryLinks('ui');
\core\Nonce::printJSsrc("js/popup_redirect.js");
\core\Nonce::printJSsrc("js/option_expand.js");
$csrfError = _("Ths action was blocked. One of the reasons could be that your CAT session was terminated.");
?>
<style>
    #download_box {
    display: none;
    background-color: #ddd;
    position: absolute;
    left: 100px;
    top: 150px;
    width: 70%;
    z-index: 100;
    padding:10px;
    font-size: 12px;
    }
    img.options_box_close {
        position: absolute;
        right: 5px;
        top: 7px;
        cursor: pointer;
     }
     #copy_link:hover {
        opacity: 0.5;
     }
      #copy_link:hover path{
         stroke: red;
         color: red;
         fill: red;
     }
     
     
     #copy_link {
         stroke: red;
         color: red;
         fill: red;         
     }
    
     
     #copy_link path {
         stroke: red;
         color: red;
         fill: red;         
     }
</style>

<script nonce="<?php echo \core\Nonce::nonce() ?>">
    var currentForm;
    $(function () {
        $("button.download").on("click", function(event){
            event.preventDefault();
            var boxTitle = $(this).html().replace('<br>', ' ');
            $("#download_box_text").html(boxTitle);
            currentForm = $(this).parent("form");
            $("#copy_link").tooltip({
                content: $("#copy_link").attr("title")
            });
            $("#download_box").show();
        });
        $("#download_box_close").on("click", function() {
            $("#copy_link").tooltip({
                content: $("#copy_link").attr("title")
            });
            $("#download_box").hide();
        });
        $("#download_installer").on("click", function() {
            currentForm.submit();
            $("#download_box").delay(1000).fadeOut(10);
        });
        
        $("#copy_link").tooltip();
        $("#copy_link").on("click", function() {
            navigator.clipboard.writeText(currentForm.attr("action"));
            $(this).tooltip({
                content: "<strong><?php echo _("Copied!") ?></strong>"
            });
            $(this).fadeOut(150).fadeIn(150);
        });
        $("button.deleteOption").on("click", deleteOption);
        $("button.openoptions").on("click", loadOptions);
        $("#overlay_box_hide").on('click', function() {$("#overlay1").hide(); });
        $("#overlay1").hide();       
    });
    
    function loadOptions() {
        optiontype = $(this).next("input").attr("name");
        optionvalue = $(this).next("input").val();
        $("#container").attr('name', optiontype);
        $("#optionvalue").val(optionvalue);
        $.ajax({
                url: "inc/load_fine_tuning.php",
                method: "POST",
                dataType: "html",
                data: {
                    inst_id: instid,
                    profile_id: profileid,
                    optiontype: optiontype,
                    optionvalue: optionvalue,
                    post_csrf_token: "<?php echo $_SESSION['csrf_token']; ?>"
                },
                statusCode: {
                    200: function(data) {
                        $("#container_box").html(data);
                        $("button.deleteOption").on("click", deleteOption);
                        $(".newoption").on("click", getXML);
                        $("#submitbutton").show();
                        $("#overlay1").show();
                    },
                    400: function() {
                        $("#container_box").html("<strong><?php echo $csrfError; ?></strong>");
                        $("#submitbutton").hide();
                        $("#overlay1").show();
                    },
                },
                error: {
                    function() {
                        alert("A problem");
                    }
                }
            });
    }
    
    function saveOptions() {
    }
</script>
</head>
<body>
    <?php echo $deco->productheader("ADMIN-IDP"); 
    $downloadBoxText = '<h2 id="download_box_text">MMM</h2>'._("Click the download button to download the installer or the clipboard copy icon to save the link.");
    
    $downloadBoxText .= "<p><button id='download_installer'>"._("Download").'</button>';
    $downloadBoxText .=  ' <img id="copy_link" src="../resources/images/icons/Tabler/copy.svg" title="'. _("Copy link to clipboard").'" >';
    
    ?>
    <div id="download_box"><img class="options_box_close" id="download_box_close" src="../resources/images/icons/button_cancel.png" ALT="Close"/><div><?php echo $downloadBoxText; ?></div></div>

        <?php
    [$my_inst, $editMode] = $validator->existingIdPInt($_GET['inst_id'], $_SESSION['user']);

    $my_profile = $validator->existingProfile($_GET['profile_id'], $my_inst->identifier);
    if (!$my_profile instanceof \core\ProfileRADIUS) {
        throw new Exception("Installer fine-tuning can only be called for RADIUS profiles!");
    }
    $inst_name = $my_inst->name;
    $profile_name = $my_profile->name;


    $preflist = $my_profile->getEapMethodsinOrderOfPreference();
    ?>
    <script nonce="<?php echo \core\Nonce::nonce() ?>">
        var instid = "<?php echo $my_inst->identifier ?>";
        var profileid = "<?php echo $my_profile->identifier ?>";
    </script>
    <input type="hidden" id="fedid"  value="<?php echo $my_inst->federation ?>">
    <div id="overlay1">
    <div id="overlay"></div>
    <div class="graybox" style="position: absolute; top: 50%; left: 50%; -ms-transform: translate(-50%, -50%); transform: translate(-50%, -50%); opacity: 1; z-index: 100">
        <img  class="options_box_close" id="overlay_box_hide" src="../resources/images/icons/button_cancel.png" ALT="Close"/>
        <form method='post' action="inc/save_fine_tuning.php">
            <input type="hidden" name="profile_id" value="<?php echo $my_profile->identifier ?>">
            <input type="hidden" name="inst_id" value="<?php echo $my_inst->identifier ?>">
            <input type="hidden" id="optionvalue" name="optionvalue" value="">
            <div id="container_box"></div>
            <button type='submit' name='submitbutton' id='submitbutton' value='<?php echo web\lib\common\FormElements::BUTTON_SAVE; ?>'><?php echo _("Save data"); ?></button>
            <?php \core\Security::secureForm(); ?>
        </form>
    </div>
    </div> 
        <?php
/*
        $options = [
            'level' => 'eap',
            'fed_id'=> $my_inst->federation
        ];

//        echo $wizard->displayHelp("eap", $options);
//        $optionDisplay = new \web\lib\admin\OptionDisplay($fed_options, \core\Options::LEVEL_METHOD);
//        echo $optionDisplay->prefilledOptionTable("eap-specific", $my_inst->federation);
 * 
 */
        ?>
   
    
    <h1><?php $tablecaption = sprintf(_("Device compatibility matrix for %s of %s "), $profile_name, $inst_name);
    echo $tablecaption; ?></h1>
    <table class="compatmatrix">
        <caption><?php echo $tablecaption; ?></caption>
        <tr>
            <th scope='col'></th>
            <th scope='col'><?php echo _("Device"); ?></th>

            <?php
            foreach ($preflist as $method) {
                $escapedMethod = $method->getIntegerRep();
                echo "<th  scope='col' style='min-width:200px'>" . $method->getPrintableRep() . "<br/>
                  <button class='openoptions'>". _("EAP-Type-specific options...") . "</button><input type='hidden' name='eap-specific' value='$escapedMethod'></th>";
            }
            ?>

        </tr>
        <?php
        // okay, input is valid. Now create a table: columns are the EAP types supported in the profile,
        // rows are known devices

        $distinctFootnotes = [];
        $num_footnotes = 0;

        foreach (\devices\Devices::listDevices() as $index => $description) {

            $factory = new \core\DeviceFactory($index);
            if (isset($factory->device->options['hidden']) && $factory->device->options['hidden'] === 2) {
                continue;
            }
            echo "<tr>";
            echo "<td align='center'><img src='../resources/images/vendorlogo/" . $description['group'] . ".png' alt='logo'></td><td>" . $description['display'] . "<br/>
                        <button class='openoptions'>"._("Device-specific options...")."</button><input type='hidden' name='device-specific' value='$index'>
                        </td>";
            $defaultisset = FALSE;
            foreach ($preflist as $method) {
                $footnotesForDevEapCombo = [];
                $display_footnote = FALSE;
                $langObject = new \core\common\Language();
                $downloadform = "<span style='display:ruby;'>";
                $formDiffs = ["" => sprintf(_("%s<br/>Installer"), config\ConfAssistant::CONSORTIUM['display_name'])];  /* eduroam */
                    if (sizeof($my_profile->getAttributes("media:openroaming")) > 0 && isset($factory->device->options['hs20']) && $factory->device->options['hs20'] == 1) {
                    $formDiffs["openroaming=1"] = sprintf(_("%s + OpenRoaming<br/>Installer"), config\ConfAssistant::CONSORTIUM['display_name']); /* eduroam + OpenRoaming */
                }
                $proto = "http://";
                if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on") {
                    $proto = "https://";
                }

                $formAction = $proto . $_SERVER['SERVER_NAME'] . \config\Master::PATHS['cat_base_url']. "user/API.php?action=downloadInstaller&profile=$my_profile->identifier&lang=" . $langObject->getLang() . "&device=$index";

                foreach ($formDiffs as $extraOption => $text) {
                    if ($extraOption !== "") {
                        $formAction .= '&'.$extraOption;
                    }
                    $downloadform .= "<form action='$formAction' method='post' accept-charset='UTF-8'>
                                       <input type='hidden' name='generatedfor', value='admin'>
                                       <button class='download'>$text</button>" .
                                        \core\Security::secureForm(true).
                                      "</form>";
                }
                $downloadform .= "</span>";
                // first of all: if redirected, indicate by colour

                $redirectAttribs = [];
                foreach ($my_profile->getAttributes("device-specific:redirect") as $oneRedirect) { //device-specific attributes have the array key 'device' set only if they pertain to an individual device, not if they apply profile-wide
                    if (isset($oneRedirect['device']) && $oneRedirect['device'] == $index) {
                        $redirectAttribs[] = $oneRedirect;
                    }
                }

                if (count($redirectAttribs) > 0) {
                    echo "<td class='compat_redirected'>";
                    if (in_array($method->getArrayRep(), $factory->device->supportedEapMethods) && $my_profile->isEapTypeDefinitionComplete($method) === true && ($method->getArrayRep() === $preflist[0] || $defaultisset === FALSE)) {
                        echo "$downloadform";
                        $defaultisset = TRUE;
                    }
                    echo "</td>";
                } elseif (in_array($method->getArrayRep(), $factory->device->supportedEapMethods)) {
                    if ($my_profile->isEapTypeDefinitionComplete($method) !== true) {
                        echo "<td class='compat_incomplete'></td>";
                    } elseif ($method->getArrayRep() === $preflist[0] || $defaultisset === FALSE) {
                        // see if we want to add a footnote - iterate through all available attributes and see if we have something in the buffer
                        $optionlist = core\Options::instance();
                        foreach ($optionlist->availableOptions() as $oneOption) {
                            $value = $my_profile->getAttributes($oneOption)[0] ?? FALSE;
                            if (
                            // next line: we DO want loose comparison; no matter if "" or FALSE or a 0 - if something's not set, don't add the footnote
                            // look for the attribute either in the Profile properties or in the device properties
                                    ($value != FALSE || isset($factory->device->attributes[$oneOption])) && isset($factory->device->specialities[$oneOption])
                            ) {
                                if (isset($factory->device->specialities[$oneOption][serialize($method->getArrayRep())])) {
                                    $footnotesForDevEapCombo[] = $factory->device->specialities[$oneOption][serialize($method->getArrayRep())];
                                } else if (!is_array($factory->device->specialities[$oneOption])) {
                                    $footnotesForDevEapCombo[] = $factory->device->specialities[$oneOption];
                                }
                            }
                        }
                        echo "<td class='compat_default'>$downloadform";
                        if (count($footnotesForDevEapCombo) > 0) {
                            foreach ($footnotesForDevEapCombo as $oneFootnote) {
                                // if that particular text is not already a numbered footnote, assign it a number
                                if (array_search($oneFootnote, $distinctFootnotes) === FALSE) {
                                    $num_footnotes = $num_footnotes + 1;
                                    $distinctFootnotes[$num_footnotes] = $oneFootnote;
                                }
                                $numberToDisplay = array_keys($distinctFootnotes, $oneFootnote);
                                echo "(" . $numberToDisplay[0] . ")";
                            }
                        }
                        echo "</td>";
                        $defaultisset = TRUE;
                    } else {
                        echo "<td class='compat_secondary'></td>";
                    }
                } else {
                    echo "<td class='compat_unsupported'></td>";
                }
            }
            echo "</tr>";
        }
        ?>
    </table>
    <p><strong><?php $tablecaption2 = _("Legend:");
        echo $tablecaption2; ?></strong></p>
    <table class="compatmatrix">
        <caption><?php echo $tablecaption2; ?></caption>
        <tr><th scope="col"><?php echo _("Colour"); ?></th><th scope='col'><?php echo _("Meaning"); ?></th></tr>
        <tr><td class="compat_redirected">&nbsp;&nbsp;&nbsp;</td> <td><?php echo _("redirection is set"); ?></td></tr>
        <tr><td class="compat_default">&nbsp;&nbsp;&nbsp;</td>    <td><?php echo _("will be offered on download site"); ?></td></tr>
        <tr><td class="compat_secondary">&nbsp;&nbsp;&nbsp;</td>  <td><?php echo _("configured, but not preferred EAP type"); ?></td></tr>
        <tr><td class="compat_incomplete">&nbsp;&nbsp;&nbsp;</td> <td><?php echo _("incomplete configuration"); ?></td></tr>
        <tr><td class="compat_unsupported">&nbsp;&nbsp;&nbsp;</td><td><?php echo _("not supported by CAT"); ?></td></tr>
    </table>
    <?php
    if (count($distinctFootnotes)) {
        echo "<p><strong>" . _("Footnotes:") . "</strong></p><table>";
        foreach ($distinctFootnotes as $number => $text) {
            echo "<tr><td>($number) - </td><td>$text</td></tr>";
        }
        echo "</table>";
    }
    ?>
    <form method='post' action='overview_org.php?inst_id=<?php echo $my_inst->identifier; ?>' accept-charset='UTF-8'>
        <button type='submit' name='submitbutton' value='<?php echo web\lib\common\FormElements::BUTTON_CLOSE; ?>'>
            <?php echo _("Return to dashboard"); ?>
        </button>
        <?php \core\Security::secureForm(); ?>
    </form>
    <?php
    echo $deco->footer();
    
