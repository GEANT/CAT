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

/**
 * This page displays the dashboard overview of an entire IdP.
 * 
 * @author Stefan Winter <stefan.winter@restena.lu>
 * @author Maja Górecka-Wolniewicz <mgw@umk.pl>
 * @author Tomasz Wolniewicz <twoln@umk.pl>
 */
?>
<?php
require_once dirname(dirname(dirname(__FILE__))) . "/config/_config.php";

function displaySilverbulletPropertyWidget(&$theProfile, $readonly, &$uiElements) {
    ?>
    <div style='padding-bottom:20px;'>
        <h2><?php echo $theProfile->name; ?></h2>
        <?php
        $maxusers = $theProfile->getAttributes("internal:silverbullet_maxusers");
        $completeness = $theProfile->isEapTypeDefinitionComplete(new core\common\EAP(core\common\EAP::INTEGER_SILVERBULLET));
        // do we have all info needed for showtime? particularly: support email
        if (is_array($completeness)) {
            ?>
            <div class='notacceptable'>
                <?php echo _("Information needed!"); ?>
                <ul style='margin:1px'>
                    <?php
                    foreach ($completeness as $missing_attrib) {
                        echo "<li>" . $uiElements->displayName($missing_attrib) . "</li>";
                    }
                    ?>
                </ul>
            </div>
            <?php
        } else {
            echo sprintf(_("You can create up to %d users."), $maxusers[0]['value']) . "<br/>" . sprintf(_("Their credentials will carry the name <strong>%s</strong>."), $theProfile->realm);
        }
        ?>
        <br/>
        <br/>
        <?php
        if ($readonly === FALSE) {
            ?>
            <form action='edit_silverbullet.php?inst_id=<?php echo $theProfile->institution; ?>&amp;profile_id=<?php echo $theProfile->identifier; ?>' method='POST'>
                <button <?php echo ( is_array($completeness) ? "disabled" : "" ); ?> type='submit' name='sb_action' value='sb_edit'><?php echo _("Manage User Base"); ?></button>
            <?php \core\Security::secureForm(); ?>
            </form>
            <?php
        }
        ?>
    </div>
    <?php
}

/**
 * display an infocard with overview data of a RADIUS profile
 * 
 * @param \core\Profile             $theProfile the profile we display
 * @param boolean                   $readonly     are we in readonly mode? No edit buttons then...
 * @param \web\lib\admin\UIElements $uiElements   some UI elements
 * @param string                    $editMode 'fullaccess', 'readonly'
 * @throws Exception
 */
function displayRadiusPropertyWidget(&$theProfile, $readonly, &$uiElements, $editMode) {
    ?>
    <div style='padding-bottom:20px;'>
        <?php $profile_name = $theProfile->name; ?>
        <div style='margin-bottom:10px; display:block;'>
            <h2 style='overflow:auto; display:inline; padding-bottom: 10px;'><?php printf(_("Profile: %s"), $profile_name); ?></h2>
        </div>
        <?php
        // see if there are any profile-level overrides
        $attribs = $theProfile->getAttributes();
        // write things into a buffer; we need some function calls to determine
        // readiness - but want to display it before!
        $has_overrides = FALSE;
        foreach ($attribs as $attrib) {
            if ($attrib['level'] == \core\Options::LEVEL_PROFILE && !preg_match("/^(internal:|profile:name|profile:description|profile:production|eap:)/", $attrib['name'])) {
                $has_overrides = TRUE;
            }
        }
        $buffer_eaptypediv = "<div style='margin-bottom:40px; float:left;'>" . _("<strong>EAP Types</strong> (in order of preference):") . "<br/>";
        $typelist = $theProfile->getEapMethodsinOrderOfPreference();
        $allcomplete = TRUE;
        foreach ($typelist as $eaptype) {
            $buffer_eaptypediv .= $eaptype->getPrintableRep();
            $completeness = $theProfile->isEapTypeDefinitionComplete($eaptype);
            if ($completeness === true) {
                $buffer_eaptypediv .= " <div class='acceptable'>" . _("OK") . "</div>";
            } else {
                $buffer_eaptypediv .= " <div class='notacceptable'>";
                $buffer_eaptypediv .= _("Information needed!");
                if (is_array($completeness)) {
                    $buffer_eaptypediv .= "<ul style='margin:1px'>";
                    foreach ($completeness as $missing_attrib) {
                        $buffer_eaptypediv .= "<li>" . $uiElements->displayName($missing_attrib) . "</li>";
                    }
                    $buffer_eaptypediv .= "</ul>";
                }
                $buffer_eaptypediv .= "</div>";
                $allcomplete = FALSE;
            }
            $attribs = $theProfile->getAttributes();
            $justOnce = FALSE;
            foreach ($attribs as $attrib) {
                if ($attrib['level'] == \core\Options::LEVEL_METHOD && !preg_match("/^internal:/", $attrib['name']) && !$justOnce) {
                    $justOnce = TRUE;
                    $iconData = $uiElements->iconData('EAP_OPTIONS_SET');
                    $buffer_eaptypediv .= $uiElements->catIcon(($iconData));
                }
            }
            $buffer_eaptypediv .= "<br/>";
        }
        $buffer_eaptypediv .= "</div>";

        $buffer_headline = "<div style='float:right;padding-left:10px'>";
        $readiness = $theProfile->readinessLevel();
        if ($has_overrides) {
            $buffer_headline .= $uiElements->boxRemark("", _("Option override on profile level is in effect."), TRUE);
        }
        $buffer_headline .= "<br/>";
        if (!$allcomplete) {
            $buffer_headline .= $uiElements->boxError("", _("The information in this profile is incomplete."), TRUE);
        }
        switch ($readiness) {
            case core\AbstractProfile::READINESS_LEVEL_SHOWTIME:
                $buffer_headline .= $uiElements->boxOkay("", _("This profile is shown on the user download interface."), TRUE);
                break;
            case core\AbstractProfile::READINESS_LEVEL_SUFFICIENTCONFIG:
                $buffer_headline .= $uiElements->boxWarning("", sprintf(_("This profile is NOT shown on the user download interface, even though we have enough information to show. To enable the profile, add the attribute \"%s\" and tick the corresponding box."), $uiElements->displayName("profile:production")), TRUE);
        }
        if ($theProfile->isRedirected()) {
            $iconData = $uiElements->iconData('PROFILES_REDIRECTED');
            $iconData['text'] = _("Profile redirected");
            $buffer_headline .= "<br/>" . $uiElements->catIcon(($iconData));
            
        }
        
        if ($theProfile->getAnonymousIDSupport() === 0) {
            $iconData = $uiElements->iconData('ANONYMOUS_NONE_PROFILE');
            $buffer_headline .= "<br/>" . $uiElements->catIcon(($iconData));
        }
       
        $certStatus = $theProfile->certificateStatus();
        switch ($certStatus) {
            case core\AbstractProfile::CERT_STATUS_OK:
                $iconData = $uiElements->iconData('CERT_STATUS_OK');
                $buffer_headline .= "<br/>" . $uiElements->catIcon(($iconData));
                break;
            case core\AbstractProfile::CERT_STATUS_WARN:
                $iconData = $uiElements->iconData('CERT_STATUS_WARN');
                $buffer_headline .= "<br/>" . $uiElements->catIcon(($iconData));                
                break;
            case core\AbstractProfile::CERT_STATUS_ERROR:
                $iconData = $uiElements->iconData('CERT_STATUS_ERROR');
                $buffer_headline .= "<br/>" . $uiElements->catIcon(($iconData));
                break;            
        }
        $buffer_headline .= "</div>";

        echo $buffer_headline;
        echo $buffer_eaptypediv;

        $has_eaptypes = count($theProfile->getEapMethodsInOrderOfPreference(1));
        $hasRealmArray = $theProfile->getAttributes("internal:realm");
        $hasRealm = $hasRealmArray[0]['value'];
        
        $testStateIcon = '';
        $testStatus = $theProfile->getTestStatusInfo();
        if ($testStatus !== \core\AbstractProfile::TEST_STATUS_NONE) {
            $iconData = $uiElements->iconData(\core\AbstractProfile::TEST_STATUS_INDEX[$testStatus]);
            $testStateIcon = $uiElements->catIcon(($iconData));
        }
                    
        $orStateIcon = '';
        $openRoamingReady = $theProfile->getOpenRoamingReadinessInfo();
        if ($openRoamingReady !== \core\AbstractProfile::OVERALL_OPENROAMING_LEVEL_NO) {
            $iconData = $uiElements->iconData(\core\AbstractProfile::OVERALL_OPENROAMING_INDEX[$openRoamingReady]);
            $orStateIcon = $uiElements->catIcon(($iconData));
        }
        
        // our own base location, to give to diag URLs
        if (isset($_SERVER['HTTPS'])) {
            $link = 'https://';
        } else {
            $link = 'http://';
        }
        $link .= $_SERVER['SERVER_NAME'];
        ?>
        <div class='profilemodulebuttons' style='float:right;'>
            <input type='hidden' name='profileid' value="<?php echo $theProfile->identifier?>">
            <?php
            if (\config\Master::FUNCTIONALITY_LOCATIONS['DIAGNOSTICS'] !== NULL) {
                if (\config\Master::FUNCTIONALITY_LOCATIONS['DIAGNOSTICS'] == "LOCAL") {
                    $diagUrl = "../diag/";
                } else {
                    $diagUrl = \config\Master::FUNCTIONALITY_LOCATIONS['DIAGNOSTICS'] . "/diag/";
                }
                ?>
                <form action='<?php echo $diagUrl . "action_realmcheck.php?inst_id=" . $theProfile->institution . "&profile_id=" . $theProfile->identifier ?>' method='post' accept-charset='UTF-8'>
                    <input type='hidden' name='comefrom' value='<?php echo htmlspecialchars($link . $_SERVER['SCRIPT_NAME']); ?>'/>
                    <button type='submit' name='profile_action' style='vertical-align: middle; height: 25px' value='check' <?php echo ($hasRealm ? "" : "disabled='disabled'"); ?> title='<?php echo _("The realm can only be checked if you configure the realm!"); ?>'>
                        <?php echo ($hasRealm ? $testStateIcon : '').'&nbsp;&nbsp;'._("Check realm reachability"); ?>
                    </button>
                <?php \core\Security::secureForm(); ?>
                </form>
                <?php
            }
            ?>
            <form action='overview_installers.php?inst_id=<?php echo $theProfile->institution; ?>&amp;profile_id=<?php echo $theProfile->identifier; ?>' method='post' accept-charset='UTF-8'>
                <button type='submit' name='profile_action' style='vertical-align: middle; height: 25px' value='check' <?php echo ($has_eaptypes ? "" : "disabled='disabled'"); ?> title='<?php echo _("You have not fully configured any supported EAP types!"); ?>'>
                    <?php echo _("Installer Fine-Tuning and Download"); ?>
                </button>
                <?php \core\Security::secureForm(); ?>
            </form>
            <?php if ($openRoamingReady !== \core\AbstractProfile::OVERALL_OPENROAMING_LEVEL_NO) { ?>
            <button type='submit' name='or_test' style='vertical-align: middle; height: 25px'><?php echo $orStateIcon.'&nbsp;&nbsp;'._("Verify OpenRoaming settings") ?></button>
            <?php } ?>
        </div>
        <div class='buttongroupprofilebox' style='clear:both; display: flex;'>
            <?php 
                if ($editMode == 'readonly') {
                    $editLabel = _("View");
                }
                if ($editMode == 'fullaccess') {
                    $editLabel = _("Edit");
                }
            if ($readonly === FALSE) { ?>
                <div style='margin-right: 200px; display: ruby'>
                    <form action='edit_profile.php?inst_id=<?php echo $theProfile->institution; ?>&amp;profile_id=<?php echo $theProfile->identifier; ?>' method='post' accept-charset='UTF-8'>
                        <hr/>
                        <button type='submit' name='profile_action' value='edit'><?php echo $editLabel; ?></button>
                        <?php \core\Security::secureForm(); ?>
                    </form>
                    <?php if ($editMode == 'fullaccess') { ?>
                    <form action='edit_profile_result.php?inst_id=<?php echo $theProfile->institution; ?>&amp;profile_id=<?php echo $theProfile->identifier; ?>' method='post' accept-charset='UTF-8'>
                        <input type='hidden' name='message_text' value='<?php echo sprintf(_("Do you really want to delete the profile %s?"), $profile_name); ?>'>
                        <button class='delete needs_confirm' type='submit' name='submitbutton' value='<?php echo web\lib\common\FormElements::BUTTON_DELETE; ?>'>
                            <?php echo _("Delete") ?>
                        </button>
                        <?php \core\Security::secureForm(); ?>
                    </form>
                    <form action='duplicate_profile.php?inst_id=<?php echo $theProfile->institution; ?>&amp;profile_id=<?php echo $theProfile->identifier; ?>' method='post' accept-charset='UTF-8'>
                        <button type='submit' name='profile_duplicate'>
                            <?php echo _("Duplicate this profile"); ?>
                        </button>
                        <?php \core\Security::secureForm(); ?>
                    </form>
                    <?php } ?>
                </div>
                <?php
            }
            if ($readiness == core\AbstractProfile::READINESS_LEVEL_SHOWTIME) {
                ?>
                <div style='display: flex;'>
                    <?php
                    $idpLevelUrl = $link . dirname(dirname($_SERVER['SCRIPT_NAME'])) . "?idp=" . $theProfile->institution;
                    $displayurl = $idpLevelUrl . "&amp;profile=" . $theProfile->identifier;
                    $QRurl = $idpLevelUrl . "&profile=" . $theProfile->identifier;
                    $qrCode = new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions([
                                'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
                                'eccLevel' => \chillerlan\QRCode\QRCode::ECC_H,
                                'scale' => web\lib\admin\UIElements::QRCODE_PIXELS_PER_SYMBOL,
                                'imageBase64' => false,
                    ]));
                    echo "<a href='$displayurl' style='white-space: nowrap; text-align: center;'>";
                    $rawQr = $qrCode->render($QRurl);
                    if (empty($rawQr)) {
                        throw new Exception("Something went seriously wrong during QR code generation!");
                    }
                    $uri = "data:image/png;base64," . base64_encode($uiElements->pngInjectConsortiumLogo($rawQr, web\lib\admin\UIElements::QRCODE_PIXELS_PER_SYMBOL));
                    $size = getimagesize($uri);
                    echo "<img width='" . ($size[0] / 4) . "' height='" . ($size[1] / 4) . "' src='$uri' alt='QR-code'/>";

                    //echo "<nobr>$displayurl</nobr></a>";
                    echo "<p>$displayurl</p></a>";
                    ?>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
    <?php
}


$deco = new \web\lib\admin\PageDecoration();
$validator = new \web\lib\common\InputValidation();
$uiElements = new web\lib\admin\UIElements();
$deco->defaultPagePrelude(sprintf(_("%s: %s Dashboard"), \config\Master::APPEARANCE['productname'], $uiElements->nomenclatureParticipant));

// let's check if the inst handle actually exists in the DB
[$my_inst, $editMode] = $validator->existingIdPInt($_GET['inst_id'], $_SESSION['user']);

$myfed = new \core\Federation($my_inst->federation);

// delete stored realm

if (isset($_SESSION['check_realm'])) {
    unset($_SESSION['check_realm']);
}
$mapCode = web\lib\admin\AbstractMap::instance($my_inst, TRUE);
echo $mapCode->htmlHeadCode();
\core\Nonce::printJqueryLinks('ui');
\core\Nonce::printJSsrc("js/popup_redirect.js");
?>
<link rel="stylesheet" type="text/css" href="css/wizard.css.php" />
<style>
    #yourBtn {
  width: 150px;
  padding: 10px;
  -webkit-border-radius: 0px;
  -moz-border-radius: 0px;
  border: 1px  solid #000;
  font-family: Arial;
  font-size: 13px;
  text-align: center;
  background-color: yellow;
}

</style>
<?php 
\core\Nonce::printJqueryLinks('datatables');
\core\Nonce::printJSheader();
?>

$(document).ready(function() {
    var orIcons = [];
    var curr_icon;
<?php
$or = [
    'OVERALL_OPENROAMING_LEVEL_GOOD',
    'OVERALL_OPENROAMING_LEVEL_NOTE',
    'OVERALL_OPENROAMING_LEVEL_WARN',
    'OVERALL_OPENROAMING_LEVEL_ERROR'
];

foreach ($or as $optIndex) {
    $iconData = $uiElements->iconData($optIndex);
    echo "orIcons['$optIndex']='".$iconData['img']."';\n";
}
?>
    
    $("img.cat-icon").tooltip();
    $("table.downloads").DataTable({
          "dom": 't',
          "pageLength": 100,
          "columnDefs": [
        { orderSequence: ['asc'], targets: [0] },
        { orderSequence: ['desc', 'asc'], targets: [1] },
        { orderSequence: ['desc', 'asc'], targets: [2] }
        ]
    });
    
    $("button[name='or_test']").on("click", function() {
        var instid = $("#instid").val();
        curr_icon = $(this).children("img:first-child");
        var profileid = $(this).siblings("input[name='profileid']").val();
        $.ajax({
            url: "../diag/openroaming_test.php",
            method: "GET",
            dataType: "json",
            data: {
                inst_id: instid,
                profile_id: profileid
            },
            statusCode: {
                200: function(data) {
                    curr_icon.attr('src', '../resources/images/icons/'+orIcons[data.state]);
                    $("#info_content").html(data.html);
                    $("div.profilebox").css('opacity', "0.5");
                    $("#info_overlay").show();
                }
            }
        });
    });
    $("#wizard_menu_close").on("click", function() {
        $("#info_content").html("");
        $("div.profilebox").css('opacity', "1");
        $("#info_overlay").hide();
    });
    
    $("#profile_autodetect_ca").on("submit", function(event) {
        event.preventDefault();
        popupRedirectWindow(this);
    });
});

</script>

<body <?php echo $mapCode->bodyTagCode(); ?>>
    <?php
    echo $deco->productheader("ADMIN-PARTICIPANT");

// Sanity check complete. Show what we know about this IdP.
    $idpoptions = $my_inst->getAttributes();
    if ($editMode == 'readonly') {
        $editLabel = _("View ...");
    }
    if ($editMode == 'fullaccess') {
        $editLabel = _("Edit ...");
    }
    ?>
    <div id="info_overlay">
            <img id="wizard_menu_close" class="close_button" src="../resources/images/icons/button_cancel.png" ALT="Close"/>    
        <div id="info_content"></div>
    </div>
    <h1><?php echo sprintf(_("%s Overview"), $uiElements->nomenclatureParticipant); ?></h1>
    <hr/>
    <div>
        <input type='hidden' id='instid' value="<?php echo $my_inst->identifier; ?>">
        <h2 style='display: flex;'><?php echo sprintf(_("%s general settings"), $uiElements->nomenclatureParticipant); ?>&nbsp;
            <form action='edit_participant.php?inst_id=<?php echo $my_inst->identifier; ?>' method='post' accept-charset='UTF-8'>
                <button type='submit' name='submitbutton' value='<?php echo \web\lib\common\FormElements::BUTTON_EDIT; ?>'><?php echo $editLabel; ?></button>
                <?php \core\Security::secureForm(); ?>
            </form>
        </h2>
        <?php
        echo $uiElements->instLevelInfoBoxes($my_inst);
        ?>
        <?php
        foreach ($idpoptions as $optionname => $optionvalue) {
            if ($optionvalue['name'] == "general:geo_coordinates") {
                echo '<div class="infobox">';
                echo $mapCode->htmlShowtime();
                echo '</div>';
                break;
            }
        }
        ?>

    </div>
    <hr/>
    <?php
    $readonly = \config\Master::DB['INST']['readonly'];
    if  ((\core\CAT::radiusProfilesEnabled() || \core\CAT::hostedIDPEnabled()) && preg_match("/IdP/", $my_inst->type)) {
        ?>
        <h2 style='display: flex;'><?php printf(_("%s: %s Deployment Details"), $uiElements->nomenclatureParticipant, $uiElements->nomenclatureIdP); ?>&nbsp;
            <?php
            $profiles_for_this_idp = $my_inst->listProfiles();
            if ($readonly === FALSE) {

                // the opportunity to add a new silverbullet profile is only shown if
                // a) there is no SB profile yet
                // b) federation wants this to happen
                // first find out if we already have SB profiles
                $sbProfileExists = FALSE;
                foreach ($profiles_for_this_idp as $profilecount => $profile_list) {
                    switch (get_class($profile_list)) {
                        case "core\ProfileSilverbullet":
                            $sbProfileExists = TRUE;
                            break;
                        default:
                    }
                }
                if (\core\CAT::hostedIDPEnabled() && count($myfed->getAttributes("fed:silverbullet")) > 0 && $sbProfileExists === FALSE) {
                    // the button is greyed out if there's no support email address configured...
                    $hasMail = count($my_inst->getAttributes("support:email"));
                    ?>
                    <form action='edit_silverbullet.php?inst_id=<?php echo $my_inst->identifier; ?>' method='post' accept-charset='UTF-8'>
                        <div>
                            <button type='submit' <?php echo ($hasMail > 0 ? "" : "disabled"); ?> name='profile_action' value='new'>
                                <?php echo sprintf(_("Add %s profile ..."), \core\ProfileSilverbullet::PRODUCTNAME); ?>
                            </button>
                        </div>
                        <?php \core\Security::secureForm(); ?>
                    </form>&nbsp;
                    <?php
                }
                ?>

                <?php
                // adding a normal profile is always possible if we're configured for it
                if (\core\CAT::radiusProfilesEnabled() && $editMode === 'fullaccess') {
                    ?>
                    <form action='edit_profile.php?inst_id=<?php echo $my_inst->identifier; ?>' method='post' accept-charset='UTF-8'>
                        <div>
                            <button type='submit' name='profile_action' value='new'>
                                <?php echo _("New RADIUS/EAP profile (manual setup) ..."); ?>
                            </button>
                        </div>
                        <?php \core\Security::secureForm(); ?>
                    </form>&nbsp;
                    <form method='post' id='profile_autodetect_ca' action='inc/profileAutodetectCA.inc.php?inst_id=<?php echo $my_inst->identifier; ?>' accept-charset='UTF-8'>
                        <div>
                            <button type='submit' name='profile_action' value='new'>
                                <?php echo _("New RADIUS/EAP profile (autodetect server details) ..."); ?>
                            </button>
                        </div>
                        <?php \core\Security::secureForm(); ?>
                    </form>
                    <?php
                }
            }
            ?>
        </h2>
        <?php if(count($profiles_for_this_idp) > 1 && $readonly === FALSE && $editMode === 'fullaccess') { ?>
                    <form method='post' action='sort_profiles.php?inst_id=<?php echo $my_inst->identifier; ?>' accept-charset='UTF-8'>
                        <div>
                            <button type='submit' name='profile_sorting'>
                                <?php echo _("Change the order of profiles"); ?>
                            </button>
                        </div>
                        <?php \core\Security::secureForm(); ?>
                    </form>  <p>
        <?php }
        if (count($profiles_for_this_idp) == 0) { // no profiles yet.
            printf(_("There are not yet any profiles for your %s."), $uiElements->nomenclatureIdP);
        }
        //print '<pre>'; print_r($profiles_for_this_idp); print '</pre>';
// if there is one profile and it is of type Silver Bullet, display a very
// simple widget with just a "Manage" button
        foreach ($profiles_for_this_idp as $profilecount => $profile_list) {
            ?>
            <div style='display: table-row_id; margin-bottom: 20px;'>
                <div class='profilebox' style='display: table-cell; min-width: 650px;'>
                    <?php
                    switch (get_class($profile_list)) {
                        case "core\ProfileSilverbullet":
                            displaySilverbulletPropertyWidget($profile_list, $readonly, $uiElements);
                            break;
                        case "core\ProfileRADIUS":
                            displayRadiusPropertyWidget($profile_list, $readonly, $uiElements, $editMode);
                            break;
                        default:
                            throw new Exception("We were asked to operate on something that is neither a RADIUS nor Silverbullet profile!");
                    }
                    ?>
                </div>
                <!-- dummy width to keep a little distance -->
                <div style='width:20px;'></div>
                <div style='display: table-cell; min-width:200px;'>
                    <p>
                        <strong><?php echo _("User Downloads"); ?></strong>
                    </p>
                    <table class="downloads" id="downloads_<?php echo $profilecount ?>">
                        <thead><tr>
                        <?php
                        echo "<th>"._("Device")."</th><th>"._("global")."</th><th>"._("this month")."</th></tr></thead><tbody>";
                        $stats = $profile_list->getUserDownloadStats();
                        \core\common\Logging::debug_s(3, $stats, "STATS:\n","\n");
                        foreach ($stats as $dev => $count) {
                            if (!isset($count['monthly'])) {
                                $count['monthly'] = 0;
                            }
                            if (!isset($count['current'])) {
                                $count['current'] = 0;
                            }
                                echo "<tr><td><strong>$dev</strong></td><td>".$count['current']."</td><td>".$count['monthly']."</td></tr>";
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- dummy div to keep a little distance-->
            <div style='height:20px'></div>
            <?php
        }
        ?>
        <hr/>
        <?php
    }
    $silverbulletFedAttr = $myfed->getAttributes("fed:silverbullet");
    if (\core\CAT::hostedSPEnabled() && count($silverbulletFedAttr) > 0 && preg_match("/SP/", $my_inst->type)) {
        switch ($silverbulletFedAttr[0]['value']) {
            case 'all':
                include "overview_sp_summary.php";
                break;
            case 'fedadmin-only':
                $user = new \core\User($_SESSION['user']);
                if ($user->isFederationAdmin($my_inst->federation)) {
                    include "overview_sp_summary.php";
                }
                break;
            default:
                break;
        }        
    }
    echo $deco->footer();
   
