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
 * This file contains the Nonce class.
 * 
 * It contains methods for preventing CSRF attacks
 * 
 * Methods printJSsrc and printCSSsrc additionally provide a mechanism for 
 * allowing multuple calls to the same server-side file by making sure that only
 * one call will be present in the resulting HTTP file
 * 
 * @author Tomasz Wolniewicz <twoln@umk.pl>
 *
 * @package Developer
 *
 */
namespace core;
use Exception;

/**
 * CSRF protection
 * 
 */

final class Security {
    
    /**
     * Add an input element containing the session token to the form
     * 
     * @param type $returnAsString
     * @return String or nothing
     */
    public static function secureForm($returnAsString = false) {
        $n = $_SESSION['csrf_token'];
        $retval = "<input type='hidden' name='post_csrf_token' value='$n'>";
        if ($returnAsString) {
            return $retval;
        } else {
            echo $retval;
        }        
    }
    
    /**
     * Verify that the token passed in POST agrees with the one in the session
     * 
     * @return nothing or exit on error
     */

    public static function verifySessionToken() {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            return;
        }
        if (isset($_SESSION['csrf_token']) && isset($_POST['post_csrf_token']) && (hash_equals($_SESSION['csrf_token'], $_POST['post_csrf_token']))) {
            return;
        }
        error_log("verifySessionToken fail");
        http_response_code(400);
        print "<h1>Error!</h1>"
            ._("This action could not be executed. Perhaps you have used a direct link from outside of CAT or your CAT session has terminated.")
            ."<p>".sprintf(_("Go to the main %s admin profile page.","<a href='".\config\Master::PATHS['cat_base_url']."/admin'>")."</a>") ;
        exit;
    }
}

