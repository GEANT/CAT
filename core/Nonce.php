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
 * This file contains the AbstractProfile class. It contains common methods for
 * both RADIUS/EAP profiles and SilverBullet profiles
 *
 * @author Stefan Winter <stefan.winter@restena.lu>
 * @author Tomasz Wolniewicz <twoln@umk.pl>
 *
 * @package Developer
 *
 */
namespace core;

/**
 * Random value generated to purpose of CSRF prevention
 */

final class Nonce {
    private static ?string $nonce = null;
    private static array $jsAlreadyLoaded = [];
    private static array $cssAlreadyLoaded = [];
    
    public static function nonce(): string {
        return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }
    
    public static function printJSheader() {
        $n =  self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        echo "<script nonce='".\core\Nonce::nonce()."'>";
    }
    
    public static function printJSsrc($src, $returnAsString = false, $addVersion = true) {
        $n =  self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        
        
        if ($addVersion) {
            $pathInfo = pathinfo($src);
            $version = \core\CAT::catVersion();
            $verSuffix = $version === '' ? '' : '-'.version;
            $src = $pathInfo['dirname'].'/'.$pathInfo['filename'].$verSuffix.'.'.$pathInfo['extension'];
        }
        if (isset(self::$jsAlreadyLoaded[$src])) {
            \core\common\Logging::debug_s(3, $src, "CSS already loaded: ", "\n");
            return '';
        }
        self::$jsAlreadyLoaded[$src] = true;     
        \core\common\Logging::debug_s(3, $src, "GOT script: ", "\n");
        $retval = "<script nonce='".\core\Nonce::nonce()."' src='".$src."'></script>";
        if ($returnAsString) {
            return $retval;
        } else {
            echo $retval;
        }        
    }
    
    public static function printCSSsrc($src, $returnAsString = false) {
        if (isset(self::$cssAlreadyLoaded[$src])) {
            \core\common\Logging::debug_s(3, $src, "CSS already loaded: ", "\n");
            return '';
        }
        self::$cssAlreadyLoaded[$src] = true;
        $retval = '<link type="text/css"  rel="stylesheet" href="'.$src.'"  media="all" />';       
        if ($returnAsString) {
            return $retval;
        } else {
            echo $retval;
        }        
    }
    
    private static function printJqueryPackageLinks($package) {
        $jqueryBase = \core\CAT::getRootUrlPath()."/external/jquery/";
        $jquerySources = [
            'base' => ['js' => [$jqueryBase."jquery.js"]],
            'ui' => [
                'js' => [$jqueryBase."jquery-ui.js"],
                'css' => [$jqueryBase."jquery-ui.css"]
                ],
            'timepicker' => [
                'js' => [
                    $jqueryBase."Timepicker/jquery-ui-timepicker-addon.js",
                    $jqueryBase."Timepicker/jquery-ui-sliderAccess.js"
                    ],
                'css' => [$jqueryBase."Timepicker/jquery-ui-timepicker-addon.css"]
                ],
            'datatables' => [
                'js' => [$jqueryBase."DataTables/datatables.js"],
                'css' => [$jqueryBase."DataTables/datatables.css"],
            ],
            ];
        $source = $jquerySources[$package];
        if (isset($source['js'])) {
            foreach ($source['js'] as $src) {
                $x = self::printJSsrc($src, true, false);
                $retval .= $x === '' ? '' :  $x."\n";
            }
        }
        if (isset($source['css'])) {
            foreach ($source['css'] as $src) {
                $x .= self::printCSSsrc($src, true);
                $retval .= $x === '' ? '' :  $x."\n";
            }
        }
        return $retval;
    }
    
    public static function printJqueryLinks($packages = 'ui', $returnAsString = false) {
        \core\common\Logging::debug_s(3, $packages, "printJqueryLinks: ", "\n");
        $retval = self::printJqueryPackageLinks('base');
        switch($packages) {
            case 'base':
                break;
            case 'timepicker':
                $retval .= self::printJqueryPackageLinks('ui');
                $retval .= self::printJqueryPackageLinks('timepicker');
                break;
            case 'datatables':
                $retval .= self::printJqueryPackageLinks('ui');
                $retval .= self::printJqueryPackageLinks('datatables');
                break;
            case 'ui':
            default:
                $retval .= self::printJqueryPackageLinks('ui');
                break;
        }
        
        \core\common\Logging::debug_s(3, $retval, "JQUERY11:\n", "\n");
        if ($returnAsString) {
            return $retval;
        } else {
            echo $retval;
        }
    }
}

