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

require_once dirname(dirname(dirname(dirname(__FILE__)))) . "/config/_config.php";
session_name("CAT");
session_start();
\core\Security::verifySessionToken();
$auth = new \web\lib\admin\Authentication();
$optionParser = new \web\lib\admin\OptionParser();
$validator = new \web\lib\common\InputValidation();
$languageInstance = new \core\common\Language();
$uiElements = new \web\lib\admin\UIElements();
$auth->authenticate();
$languageInstance->setTextDomain("web_admin");

$attribs = [];

header("Content-Type:text/html;charset=utf-8");
[$my_inst, $editMode] = $validator->existingIdPInt($_POST['inst_id'], $_SESSION['user']);

if ($editMode == 'readonly') {
    print('<style>button.delete {visibility: hidden}</style>');
}

$my_profile = $validator->existingProfile($_POST['profile_id'], $my_inst->identifier);

if (!$my_profile instanceof \core\ProfileRADIUS) {
    throw new Exception("Redirect options can only be set for RADIUS profiles!");
}

$optionType = $_POST['optiontype'] ?? FALSE;
if ($optionType === 'eap-specific') {
    $optionValue = filter_input(INPUT_POST, 'optionvalue', FILTER_VALIDATE_INT);
    if (!is_numeric($optionValue)) {
        throw new Exception("POSTed EAP type value is not an integer!");
    }
    $eaptype = $eaptype = new \core\common\EAP((int) $optionValue);
} elseif ($optionType === 'device-specific') {
    $optionValue = htmlspecialchars($_POST['optionvalue']);
    $device_key = $validator->existingDevice($optionValue);
    $devices = \devices\Devices::listDevices();
    if (isset($devices[$device_key])) {
        // we now know that $device_key is valid as well
        $device = $devices[$device_key];
    } else {
        // unknown device, i.e. malformed input. Goodbye.
        throw new Exception("Tried to change device-level attributes, but the device is not known!");
    }
} else {
    throw new Exception("This page needs to be called either for EAP-Types OR for devices!");
}

if ($optionType === 'eap-specific') {
    foreach ($my_profile->getAttributes() as $attrib) {
        if (isset($attrib['eapmethod']) && $attrib['eapmethod'] == $eaptype->getArrayRep()) {
            $attribs[] = $attrib;
        }
    }    
    $captiontext = sprintf(_("EAP-Type <strong>%s</strong>"), $eaptype->getPrintableRep());
    $extrainput = "<input type='hidden' name='eap-specific' value='" . $eaptype->getIntegerRep() . "'>";
}

if ($optionType === 'device-specific') {
    foreach ($my_profile->getAttributes() as $attrib) {
        if (isset($attrib['device']) && $attrib['device'] == $device_key) {
            $attribs[] = $attrib;
        }
    }
    $captiontext = sprintf(_("device <strong>%s</strong>"), $device['display']);
    $extrainput = "<input type='hidden' name='device-specific' value='" . $device_key . "'/>";
    $interesting_attribs = [];
}

// see if we already have any attributes; if so, display these
    $interesting_attribs = [];
    foreach ($attribs as $attrib) {
        if ($attrib['level'] == \core\Options::LEVEL_METHOD && preg_match('/^' . $optionType . ':/', $attrib['name'])) {
            $interesting_attribs[] = $attrib;
        }
    }
    $optionDisplay = new \web\lib\admin\OptionDisplay($interesting_attribs, \core\Options::LEVEL_METHOD);

$out = '<fieldset class="option_container"  id="container" name="'.$optionType.'">
       <legend>'._("Fine-tuning options for ").$captiontext.'</legend>';
$out .= "<input type='hidden' name='optiontype' value='$optionType'>";
$out .= $optionDisplay->prefilledOptionTable($optionType, $my_inst->federation);
$out .= "<button type='button' class='newoption'>"._("Add new option")."</button></fieldset>";
echo $out;
        