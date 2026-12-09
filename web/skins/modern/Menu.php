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
namespace web\skins\modern;

/**
 * Menu class helps to define the menu on the main page
 */
class Menu {

    /**
     * the constructor takes an array argument defining menu items.
     * the array must be indexed by strings which will be passed to user/cat_info.php a the page argument
     * the values of the array can be either a simple string which is passed to user/cat_info.php
     * as the title argument or an two element array - the first element of this array will be
     * the title and the second is a style specification applied to the given menu item
     * 
     * @param string $visibility   which parts of the menu should be visible
     * @param string $selectedLang language to display menu in
     * @return void
     */
    public function __construct($visibility = 'all', $selectedLang = '') {
        $langsArray = [];
        foreach (\config\Master::LANGUAGES as $lang => $value) {
            if ($lang == $selectedLang) {
                $langsArray[] = ['text'=>$value['display'], 'id'=>'lang:'.$lang, 'class'=>'selected-lang'];
            } else {
                $langsArray[] = ['text'=>$value['display'], 'id'=>'lang:'.$lang];
            }
        }
        $this->menu = [
            [
                'id' => 'start',
                'text' => _("Start page"),
                'link' => '/',
                'visibility' => 'index'
            ],
            [
                'id' => 'about',
                'text' => _("About"),
                'link' => '',
                'submenu' => [
                    [
                        'text' => sprintf(_("About %s"), \config\Master::APPEARANCE['productname']),
                        'catInfo' => ['about_cat', sprintf(_("About %s"), \config\Master::APPEARANCE['productname'])]
                    ],
                    [
                        'text' => sprintf(_("About %s"), \config\ConfAssistant::CONSORTIUM['display_name']),
                        'link' => \config\ConfAssistant::CONSORTIUM['homepage']
                    ],
                ]
            ],
            [
                'id' => 'changelang',
                'text' => _("Language"),
                'submenu' => $langsArray,
            ],
            [
                'id' => 'help',
                'text' => _("Help"),
                'submenu' => [
                    [
                        'text' => _("My institution is not listed"),
                        'catInfo' => ['idp_not_listed', _("FAQ")],
                        'visibility' => 'index'
                    ],
                    [
                        'text' => _("My device is not listed"),
                        'catInfo' => ['device_not_listed', _("FAQ")],
                        'visibility' => 'index'
                    ],
                    [
                        'text' => \core\ProfileSilverbullet::PRODUCTNAME._("Help"),
                        'visibility' => 'sb',
                        'link'=> \config\ConfAssistant::SILVERBULLET['documentation']
                    ],
                    [
                        'text' => _("What is eduroam"),
                        'catInfo' => ['what_is_eduroam', _("FAQ")]
                    ],
                    [
                        'text' => _("FAQ"),
                        'catInfo' => ['faq', _("FAQ")]
                    ],
                    [
                        'text' => _("Contact"),
                        'catInfo' => ['contact', _("FAQ")]
                    ],
                    [
                        'text' => _("Diagnostics"),
                        'link' => '/diag/diag.php'
                    ], 
//                    ['text' => _("Documentation"), 'link' => '/apidoc' ],
                ]
            ],
            [
                'id' => 'manage',
                'text' => _("Manage"),
                'submenu' => [
                    ['text' => sprintf(_("%s admin access"), \config\ConfAssistant::CONSORTIUM['display_name']),
                        'catInfo' => ['admin', sprintf(_("%s admin:<br>manage your IdP"), \config\ConfAssistant::CONSORTIUM['display_name'])]],
                    ['text' => _("Become a CAT developer"),
                        'catInfo' => ['develop', _("Become a CAT developer")]],
                ],
                'visibility' => 'index'
            ],
            [
                'id' => 'tou',
                'text' => _("Terms of use"),
                'catInfo' => ['tou', 'TOU']
            ],
        ];
        $this->visibility = $visibility;
    }

    /**
     * prints the menu
     * 
     * @param array  $menu the menu content (only once, cached)
     * @param string $id   element to be displayed
     * @return string the HTML code for the menu
     */
    public function printMenu($menu = NULL, $id = NULL,) {
        // we start with menu and id unset - this is the top menu
        // in this case $menu becomes set to what was set in constructor
        $menu = $menu ?? $this->menu;
        if (count($menu) === 0) {
            return;
        }
        $out = "<ul>\n";
        $i = 0;
        foreach ($menu as $menuItem) {
            $itemVisibility = $menuItem['visibility'] ?? 'all';
            if ($this->visibility === 'all' || $itemVisibility === 'all' || $itemVisibility === $this->visibility) {
               if (isset($menuItem['id'])) {
                    $itemId = $menuItem['id'];
                } else {
                    $itemId = $id."_".$i;   // top level items are required to have id, threfore this the case of a submenu where $id (of the parent) had to to be passed as an argument
                }
                $catInfo = NULL;
                $actionClass = 'item-inactive';
                $action = "function(){return false;}";
                if (!empty($menuItem['catInfo'])) {
                    $action = 'function(){infoCAT("' . $id . '", "' . $menuItem['catInfo'][0] . '","' . $menuItem['catInfo'][1] . '");}';
                    $actionClass = 'item-active';
                } elseif (!empty($menuItem['link'])) {
                    if (substr($menuItem['link'], 0, 1) === '/') {
                        $menuItem['link'] = \core\CAT::getRootUrlPath() . $menuItem['link'];
                    }
                    $action = 'function(){goToUrl("'.$menuItem['link'].'");}';
                    $actionClass = 'item-active';
                }
                $class = ' class ='.$actionClass. empty($menuItem['class']) ? '' : ' '.$menuItem['class'];
                $out .= $this->printMenuItem($menuItem['text'], $itemId, $class);
                $submenu = $menuItem['submenu'] ?? [];
                $this->jsActions[$itemId] = $action;
                if (count($submenu) > 0) {
                $out .= $this->printMenu($submenu, $itemId);
                }
                $out .= "</li>\n";
            }
            $i++;
        }
        $out .= '</ul>';
        
        if ($id === NULL) {
            $out .= "<script nonce='".\core\Nonce::nonce()."'>\n";
 //           $out .= "var menuAction = {};\n";
            foreach ($this->jsActions as $itemId => $itemAction) {
                $out .= "menuAction['$itemId'] = $itemAction;\n";
            }
            $out .= "</script>\n";
        }
        return $out;
    }
    
    
    /*
     * evey span element of the top menu will be assigned the same on-click action that will
     * do the correct thing based on the JS action array indexed with menu element identifiers
     * Top menu items should have IDs defined, but submenu items will simply use the topmenu 
     * concatenated with the submenu element counter.
     * 
     * The JS menuAction array will look like:
     * 
     * menuAction['lang-5'] = [
     *    'type' - 'url' or cat-info' or 'none'
     *    'action spec' - url value or 
     * ]
     * 
     * 
     * My goal is to have a single assign one of three actions to evey span element of the top menu
     * 1. do nothing - in the case when this is simply a submenu header
     * 2. display information using the infoCAT function
     * 3. call an external URL with window.location
     * 
     * We will assing a proper jQuery function by using a designed class for the menu item
     * These classes can be 'cat-info', 'url' or none of these two.
     * The jQuery function will need to get its target information from somewhere for this to work we need to
     * define a JavaScript array inddexed with id of the clicked element containing the actual
     * action to take.
     * Submenu elements should have ids bult as a combination of the parent id and its own id
     * this way thre is a smaller chance to have multiple ids appearing in the resulting menu.
     * Or perhaps we do not to set the Ids manually, just assing them while generating the output
     * using numbers
     */

    /**
     * generates HTML code for one specific menu item
     * 
     * @param string $itemText  text to display
     * @param string $itemLink  link to embed
     * @param string $itemClass class of the entry
     * @return string HTML code
     */
    private function printMenuItem($itemText, $iD = '', $itemClass = '') {
        return("<li id='$iD'><span $itemClass>$itemText</span>");
    }
    
    /**
     * prints the menu skeleton, just Start Page
     * 
     * @return string
     */
    public function printMinimalMenu() {
        $out = "\n<ul>\n";
        $out .= $this->printMenuItem(_("Start page"), \core\CAT::getRootUrlPath());
        $out .= '</ul>';
        return $out;
    }

    /**
     * list of menu entries
     * 
     * @var array
     */
    private $menu;
    
    /**
     * visibility status of menu
     * 
     * @var string
     */
    private $visibility;
    
    private $jsActions = [];
}
