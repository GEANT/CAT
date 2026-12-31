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
 * @author Maja Górecka-Wolniewicz <mgw@umk.pl>
 *
 * @package Developer
 *
 */

namespace core;

use \Exception;

/**
 * This class represents an EAP Profile.
 * Profiles can inherit attributes from their IdP, if the IdP has some. Otherwise,
 * one can set attribute in the Profile directly. If there is a conflict between
 * IdP-wide and Profile-wide attributes, the more specific ones (i.e. Profile) win.
 * 
 * @author Stefan Winter <stefan.winter@restena.lu>
 * @author Tomasz Wolniewicz <twoln@umk.pl>
 * @author Maja Gorecka-Wolniewicz <mgw@umk.pl>
 *
 * @license see LICENSE file in root directory
 *
 * @package Developer
 */
class DeploymentManaged extends AbstractDeployment
{

    /**
     * This is the limit for dual-stack hosts. Single stack uses half of the FDs
     * in FreeRADIUS and take twice as many. initialise() takes this into
     * account.
     */
    const PRODUCTNAME = "Managed SP";

    /**
     * the primary RADIUS server port for this SP instance
     * 
     * @var integer
     */
    public $port1;

    /**
     * the backup RADIUS server port for this SP instance
     * 
     * @var integer
     */
    public $port2;

    /**
     * the shared secret for this SP instance
     * 
     * @var string
     */
    public $secret;

    /**
     * the IPv4 address of the primary RADIUS server for this SP instance 
     * (can be NULL)
     * 
     * @var string
     */
    public $host1_v4;

    /**
     * the IPv6 address of the primary RADIUS server for this SP instance 
     * (can be NULL)
     * 
     * @var string
     */
    public $host1_v6;

    /**
     * the IPv4 address of the backup RADIUS server for this SP instance 
     * (can be NULL)
     * 
     * @var string
     */
    public $host2_v4;

    /**
     * the IPv6 address of the backup RADIUS server for this SP instance 
     * (can be NULL)
     * 
     * @var string
     */
    public $host2_v6;

    /**
     * the primary RADIUS server instance for this SP instance
     * 
     * @var string
     */
    public $radius_instance_1;

    /**
     * the backup RADIUS server instance for this SP instance
     * 
     * @var string
     */
    public $radius_instance_2;

    /**
     * the primary RADIUS server hostname - for sending configuration requests
     * 
     * @var string
     */
    public $radius_hostname_1;

    /**
     * the backup RADIUS server hostname - for sending configuration requests
     * 
     * @var string
     */
    public $radius_hostname_2;

    /**
     * the primary RADIUS server status - last configuration request result
     * 
     * @var string
     */
    public $radius_status_1;

    /**
     * the backup RADIUS server status - last configuration request result
     * 
     * @var string
     */
    public $radius_status_2;
    
    /**
     * the client private key
     * 
     * @var string
     */
    public $radsec_priv;
    
    /**
     * the client certificate
     * 
     * @var string
     */
    public $radsec_cert; 
    
    /**
     * the client certificate srial number 
     * 
     * @var string
     */
    public $radsec_cert_serial_no;
    
    /**
     * the TLS-PSK key
     * 
     * @var string
     */
    public $pskkey;
    
    /**
     * the consortium this deployment is attached to
     * 
     * @var string
     */
    public $consortium;

    /**
     * the T&C of this service
     */
    public $termsAndConditions;
    
    public $server1_token;
    public $server2_token;
    public $server1_secret;
    public $server2_secret;
    public $server1_iv;
    public $server2_iv;

    /**
     * Class constructor for existing deployments (use 
     * IdP::newDeployment() to actually create one). Retrieves all 
     * attributes from the DB and stores them in the priv_ arrays.
     * 
     * @param IdP        $idpObject       optionally, the institution to which this Profile belongs. Saves the construction of the IdP instance. If omitted, an extra query and instantiation is executed to find out.
     * @param string|int $deploymentIdRaw identifier of the deployment in the DB
     * @param string     $consortium      identifier of the consortium to attach to (only relevant when initialising a new deployment for the first time
     * @throws Exception
     */
    public function __construct($idpObject, $deploymentIdRaw, $consortium = 'eduroam')
    {
        parent::__construct($idpObject, $deploymentIdRaw); // we now have access to our INST database handle and logging
        $this->entityOptionTable = "deployment_option";
        $this->entityIdColumn = "deployment_id";
        $this->type = AbstractDeployment::DEPLOYMENTTYPE_MANAGED;
        if (!is_numeric($deploymentIdRaw)) {
            throw new Exception("Managed SP instances have to have a numeric identifier");
        }
        $propertyQuery = "SELECT inst_id,consortium,status,port_instance_1,port_instance_2,secret,radius_instance_1,radius_instance_2,radius_status_1,radius_status_2,radsec_priv,radsec_cert,pskkey FROM deployment WHERE deployment_id = ?";
        $queryExec = $this->databaseHandle->exec($propertyQuery, "i", $deploymentIdRaw);
        if (mysqli_num_rows(/** @scrutinizer ignore-type */ $queryExec) == 0) {
            throw new Exception("Attempt to construct an unknown DeploymentManaged!");
        }
        $this->identifier = $deploymentIdRaw;
        while ($iterator = mysqli_fetch_object(/** @scrutinizer ignore-type */ $queryExec)) {
            if ($iterator->secret == NULL && $iterator->radius_instance_1 == NULL) {
                // we are instantiated for the first time, or all previous init attempts failed - so initialise us
                // first time: note the consortium, permanently
                if ($iterator->consortium === NULL) {
                    $this->consortium = $consortium;
                    $consortiumQuery = "UPDATE deployment SET consortium = '$this->consortium' WHERE deployment_id = ?";
                    $this->databaseHandle->exec($consortiumQuery, "i", $deploymentIdRaw);
                }
                $details = $this->initialise();
                $this->port1 = $details["port_instance_1"];
                $this->port2 = $details["port_instance_2"];
                $this->secret = $details["secret"];
                $this->radius_instance_1 = $details["radius_instance_1"];
                $this->radius_instance_2 = $details["radius_instance_2"];
                $this->radius_status_1 = 1;
                $this->radius_status_2 = 1;
                $this->status = AbstractDeployment::INACTIVE;
            } else {
                if ($iterator->inst_id != $this->institution) {
                    throw new Exception("Wrong institution! Deployment $deploymentIdRaw belongs to ".$iterator->inst_id.' not '.$this->institution);
                }
                $this->port1 = $iterator->port_instance_1;
                $this->port2 = $iterator->port_instance_2;
                $this->secret = $iterator->secret;
                $this->radius_instance_1 = $iterator->radius_instance_1;
                $this->radius_instance_2 = $iterator->radius_instance_2;
                $this->radius_status_1 = $iterator->radius_status_1;
                $this->radius_status_2 = $iterator->radius_status_2;
                $this->status = $iterator->status;
                $this->consortium = $iterator->consortium;
                $this->radsec_cert = $iterator->radsec_cert;
                $this->radsec_priv = $iterator->radsec_priv;
                $this->pskkey = $iterator->pskkey;
            }
        }
        $server1 = $this->radius_instance_1;
        $server1details = $this->databaseHandle->exec("SELECT mgmt_hostname, radius_ip4, radius_ip6, server_token, server_secret, server_iv FROM managed_sp_servers WHERE server_id = ?", "s", $server1);
        while ($iterator2 = mysqli_fetch_object(/** @scrutinizer ignore-type */ $server1details)) {
            $this->host1_v4 = $iterator2->radius_ip4;
            $this->host1_v6 = $iterator2->radius_ip6;
            $this->radius_hostname_1 = $iterator2->mgmt_hostname;
            $this->server1_token = $iterator2->server_token;
            $this->server1_secret = $iterator2->server_secret;
            $this->server1_iv = $iterator2->server_iv;
        }
        $server2 = $this->radius_instance_2;
        $server2details = $this->databaseHandle->exec("SELECT mgmt_hostname, radius_ip4, radius_ip6, server_token, server_secret, server_iv FROM managed_sp_servers WHERE server_id = ?", "s", $server2);
        while ($iterator3 = mysqli_fetch_object(/** @scrutinizer ignore-type */ $server2details)) {
            $this->host2_v4 = $iterator3->radius_ip4;
            $this->host2_v6 = $iterator3->radius_ip6;
            $this->radius_hostname_2 = $iterator3->mgmt_hostname;
            $this->server2_token = $iterator3->server_token;
            $this->server2_secret = $iterator3->server_secret;
            $this->server2_iv = $iterator3->server_iv;
        }
        $thisLevelAttributes = $this->retrieveOptionsFromDatabase("SELECT DISTINCT option_name, option_lang, option_value, row_id 
                                            FROM $this->entityOptionTable
                                            WHERE $this->entityIdColumn = ?  
                                            ORDER BY option_name", "Profile");
        $tempAttribMergedIdP = $this->levelPrecedenceAttributeJoin($thisLevelAttributes, $this->idpAttributes, "IdP");
        $this->attributes = $this->levelPrecedenceAttributeJoin($tempAttribMergedIdP, $this->fedAttributes, "FED");
        $tmpName = $this->getAttributes('managedsp:name');
        $this->name = $this->getAttributes('managedsp:name')[0]['value'] ?? "SP".$this->identifier."-".$this->institution;
        $this->termsAndConditions = "<h2>Product Definition</h2>
<p>eduroam Managed SP enables eligible institutions to outsource the technical setup of the roaming uplink functions in an eduroam SP to the eduroam Operations Team. eduroam SP administrators use the service instead of a local RADIUS infrastructure. A unique selling point of this service is that the typical limitation of being required to have a static IP address is waived - eduroam SP Wi-Fi infrastructure can be managed by the system even on IP connectivity with changing IP addresses (e.g. DSL, mobile networks).</p>
<p>The service includes:</p>
<ul><li>web-based user management interface where eduroam SP deployment details can be created and deleted;</li>
    <li>web-based institution management interface where institutions are enabled or disabled to use the service;</li>
    <li>technical infrastructure ('RADIUS') which accepts RADIUS/UDP requests independently of client IP addresses, processes them according to eduroam Service Definition best practices, and forwards them to eduroam IdPs via the established eduroam roaming infrastructure.</li>
</ul>
<p>The aspects of eduroam SP operation beyond the RADIUS uplink remain in the responsibility of the eduroam SP administrator, and are subject to the eduroam Service Definition as usual. This includes (but is not limited to) local logging of IP leases to MAC addresses in the Enterprise Wi-Fi session, having sufficient Wi-Fi coverage, and making sure the IP uplink works within expected parameters.</p>
<h2>Terms of Use</h2>
<p>In addition to the provisions in your participation agreement with your NRO and the eduroam Service Definition, you undertake to keep confidential the RADIUS server uplink details you receive here (which consist of the tuple IP address, port and shared secret).";
    }

    /**
     * finds a suitable server which is geographically close to the admin
     * 
     * @param array  $adminLocation      the current geographic position of the admin
     * @param string $federation         the federation this deployment belongs to
     * @param array  $blacklistedServers list of server to IGNORE
     * @return string the server ID
     * @throws Exception
     */
    private function findGoodServerLocation($adminLocation, $federation, $blacklistedServers)
    {
        // find a server near him (list of all servers with capacity, ordered by distance)
        // first, if there is a pool of servers specifically for this federation, prefer it
        // only check the consortium pool group we want to attach to
        $cons = $this->consortium;
        $servers = $this->databaseHandle->exec("SELECT server_id, radius_ip4, radius_ip6, location_lon, location_lat, port_range, max_clients FROM managed_sp_servers WHERE pool = ? AND consortium = ? ORDER BY server_id DESC", "ss", $federation, $cons);
        $serverCandidates = [];
        $portRange = '';
        while ($iterator = mysqli_fetch_object(/** @scrutinizer ignore-type */ $servers)) {
            if ($iterator->max_clients == NULL) {
                $maxSupportedClients = \config\ConfAssistant::SILVERBULLET['msp_max_clients_per_server'];
            } else {
                $maxSupportedClients = $iterator->max_clients;
            }
            if ($iterator->radius_ip4 == NULL || $iterator->radius_ip6 == NULL) {
                // half the amount of IP stacks means half the amount of FDs in use, so we can take twice as many
                $maxSupportedClients = $maxSupportedClients * 2;
            }
            $serverId = $iterator->server_id;
            if (in_array($iterator->server_id, $blacklistedServers)) {
                continue;
            }
            $portRange = $iterator->port_range;
            if ($portRange === NULL) {
                $portRange = \config\ConfAssistant::SILVERBULLET['msp_port_min'].'-'.\config\ConfAssistant::SILVERBULLET['msp_port_max'];
            }
            $clientCount1 = $this->databaseHandle->exec("SELECT port_instance_1 AS tenants1 FROM deployment WHERE radius_instance_1 = ?", "s", $serverId);
            $clientCount2 = $this->databaseHandle->exec("SELECT port_instance_2 AS tenants2 FROM deployment WHERE radius_instance_2 = ?", "s", $serverId);

            $clients = $clientCount1->num_rows + $clientCount2->num_rows;
            
            if ($clients < $maxSupportedClients) {
                $serverCandidates[IdPlist::geoDistance($adminLocation, ['lat' => $iterator->location_lat, 'lon' => $iterator->location_lon])] = $iterator->server_id."#$portRange";
            }
            if ($clients > $maxSupportedClients * 0.9) {
                $this->loggerInstance->debug(1, "A RADIUS server for Managed SP (".$iterator->server_id.") is serving at more than 90% capacity!");
            }
        }
        if (count($serverCandidates) == 0 && $federation != "DEFAULT") {
            // we look in the default pool instead
            // recursivity! Isn't that cool!
            return $this->findGoodServerLocation($adminLocation, "DEFAULT", $blacklistedServers);
        }
        if (count($serverCandidates) == 0) {
            throw new Exception("No available server found for new SP in $federation!");
        }
        // put the nearest server on top of the list
        ksort($serverCandidates);
        $this->loggerInstance->debug(1, $serverCandidates);
        return array_shift($serverCandidates);
    }

    /**
     * create unique serialNumber for a TLS client certificate
     * 
     * @throws Exception
     */
    private function setTLSSerialNumber($max = PHP_INT_MAX) {
        $nonDupSerialFound = FALSE;
        do {
            $serial = random_int(1000000000, $max);
            $dupeQuery = $this->databaseHandle->exec("SELECT radsec_cert_serial_number FROM deployment WHERE radsec_cert_serial_number = ?", "i", $serial);
            // SELECT -> resource, not boolean
            if (mysqli_num_rows(/** @scrutinizer ignore-type */$dupeQuery) == 0) {
                $nonDupSerialFound = TRUE;
            }
        } while (!$nonDupSerialFound);
        $this->radsec_cert_serial_no = $serial;
    }
    
    /**
     * create TLS credentials for client
     * 
     * @throws Exception
     */
    private function createTLScredentials()
    {
        $clientName = 'SP'.$this->identifier.'-'.$this->institution;
        $dn = array(
                    "organizationName" => "eduroam",
                    "organizationalUnitName" => "eduroam Managed SP",
                    "commonName" => $clientName
        );
        // Generate a new private (and public) key pair
        $privkey = openssl_pkey_new(array(
                                           "private_key_bits" => 4096,
                                           "private_key_type" => OPENSSL_KEYTYPE_RSA));
        // export private key to $clientprivateKey (as string)
        openssl_pkey_export($privkey, $this->radsec_priv);
        // Generate a certificate signing request
        $csr = openssl_csr_new($dn, $privkey,
                                array('digest_alg' => 'sha256', 'config' => ROOT."/config/ManagedSPCerts/openssl.cnf"));
        // get CA certificate and private key
        $caprivkey = array(file_get_contents(ROOT."/config/ManagedSPCerts/eduroamSP-CA.key"),
                            \config\Master::MANAGEDSP['capass']);
        $cacert = file_get_contents(ROOT."/config/ManagedSPCerts/eduroamSP-CA.pem");
        $this->setTLSSerialNumber();
        $clientcert = openssl_csr_sign($csr, $cacert, $caprivkey, \config\Master::MANAGEDSP['daystoexpiry'],
                            array('digest_alg'=>'sha512', 'config' => ROOT."/config/ManagedSPCerts/openssl.cnf"), $this->radsec_cert_serial_no);
        openssl_x509_export($clientcert, $this->radsec_cert);
    } 
    /**
     * get last activity time for this deployment
     * 
     * @return string: activity_time or False
     * @throws Exception
     */
    public function getLastActivity()
    {
        $handle = DBConnection::handle('MSP_ACTIVITY');
        $activity = $handle->exec("SELECT activity_time FROM last_activity WHERE deployment_id = ?", "i", $this->identifier);
        if ($activity->num_rows == 0) {
            return False;
        }
        $la = mysqli_fetch_object(/** @scrutinizer ignore-type */ $activity);
        return $la->activity_time;
    }   
    
    /**
     * retrieves usage statistics for the deployment
     * 
     * @param int $backlog how many seconds back in time should we look
     * @param int $limit   max number of entries to retrieve (if supplied, backlog will be ignored)
     * @return array of arrays: activity_time, realm, mac, result
     * @throws Exception
     */
    public function retrieveStatistics(int $backlog, int $limit = 0)
    {
        // find a server near him (list of all servers with capacity, ordered by distance)
        // first, if there is a pool of servers specifically for this federation, prefer it
        // only check the consortium pool group we want to attach to
        // TODO: if we also collect stats from OpenRoaming hosts, differentiate the logs!
        $opName = $this->getOperatorName();
        $handle = DBConnection::handle('MSP_ACTIVITY');
        if ($limit !== 0) {
            $conditional1 = "";
            $conditional2 = "DESC LIMIT $limit";
        } else {
            $conditional1 = "AND activity_time > DATE_SUB(NOW(), INTERVAL $backlog SECOND )";
            $conditional2 = "DESC";
        }
        $client = 'SP'.$this->identifier.'-'.$this->institution;
        $stats = $handle->exec("SELECT activity_time, realm, mac, cui, result, ap_id, prot, outer_user FROM activity WHERE owner = ? $conditional1 ORDER BY activity_time $conditional2", "s", $client);
       
        return mysqli_fetch_all($stats, \MYSQLI_ASSOC);
    }
        
    /**
     * initialises a new SP
     * 
     * @return array details of the SP as generated during initialisation
     * @throws Exception
     */
    private function initialise()
    {
        // find out where the admin is located approximately
        $ourLocation = ['lon' => 0, 'lat' => 0];
        $geoip = DeviceLocation::locateDevice();
        if ($geoip['status'] == 'ok') {
            $ourLocation = ['lon' => $geoip['geo']['lon'], 'lat' => $geoip['geo']['lat']];
        }
         
        $inst = new IdP($this->institution);
        $ourserverwithports = $this->findGoodServerLocation($ourLocation, $inst->federation, []);
        $ourserver = substr($ourserverwithports, 0, strpos($ourserverwithports, "#"));
        $portRange = substr($ourserverwithports, strpos($ourserverwithports, "#") + 1);
        $ports = explode("-", $portRange);
        // now, find an unused port in the preferred server
        $foundFreePort1 = 0;
        while ($foundFreePort1 == 0) {
            $portCandidate = random_int($ports[0], $ports[1]);
            if (in_array($portCandidate, \config\ConfAssistant::SILVERBULLET['msp_reserved_udp_ports'])) {
                continue;
            }
            $check = $this->databaseHandle->exec("SELECT port_instance_1 FROM deployment WHERE radius_instance_1 = ? AND port_instance_1 = ?", "si", $ourserver, $portCandidate);
            if (mysqli_num_rows(/** @scrutinizer ignore-type */ $check) == 0) {
                $foundFreePort1 = $portCandidate;
            }
        }
        $ourserver2withports = $this->findGoodServerLocation($ourLocation, $inst->federation, [$ourserver]);
        $ourSecondServer = substr($ourserver2withports, 0, strpos($ourserver2withports, "#"));
        $portRange = substr($ourserver2withports, strpos($ourserver2withports, "#") + 1);
        $ports = explode("-", $portRange);
        $foundFreePort2 = 0;
        while ($foundFreePort2 == 0) {
            $portCandidate = random_int($ports[0], $ports[1]);
            if (in_array($portCandidate, \config\ConfAssistant::SILVERBULLET['msp_reserved_udp_ports'])) {
                continue;
            }
            $check = $this->databaseHandle->exec("SELECT port_instance_2 FROM deployment WHERE radius_instance_2 = ? AND port_instance_2 = ?", "si", $ourSecondServer, $portCandidate);
            if (mysqli_num_rows(/** @scrutinizer ignore-type */ $check) == 0) {
                $foundFreePort2 = $portCandidate;
            }
        }
        // and make up a shared secret that is halfways readable
        $futureSecret = trim(chunk_split(bin2hex(openssl_random_pseudo_bytes(14)), 4, '-'), '-');
        $this->createTLScredentials();
        $futurePSKkey = bin2hex(openssl_random_pseudo_bytes(32));
        $cons = $this->consortium;
        $id = $this->identifier;
        
        $this->databaseHandle->exec("UPDATE deployment SET radius_instance_1 = ?, radius_instance_2 = ?, port_instance_1 = ?, port_instance_2 = ?, secret = ?, radsec_priv = ?, radsec_cert = ?, radsec_cert_serial_number = ?, pskkey = ?, consortium = ? WHERE deployment_id = ?", "ssiisssissi", $ourserver, $ourSecondServer, $foundFreePort1, $foundFreePort2, $futureSecret, $this->radsec_priv, $this->radsec_cert, $this->radsec_cert_serial_no, $futurePSKkey, $cons, $id);
        return ["port_instance_1" => $foundFreePort1, "port_instance_2" => $foundFreePort2, "secret" => $futureSecret, "radius_instance_1" => $ourserver, "radius_instance_2" => $ourSecondServer, "pskkey" => $futurePSKkey];
    }

    private function getPort($server_id, $idx) {
        $cons = $this->consortium;
        $portRange = '';
        $server = $this->databaseHandle->exec("SELECT port_range FROM managed_sp_servers WHERE server_id = ? AND consortium = ?", "ss", $server_id, $cons);
        while ($iterator = mysqli_fetch_object(/** @scrutinizer ignore-type */ $server)) {
            $portRange = $iterator->port_range;
            if ($portRange === NULL) {
                $portRange = \config\ConfAssistant::SILVERBULLET['msp_port_min'].'-'.\config\ConfAssistant::SILVERBULLET['msp_port_max'];
            }
        }
        $ports = explode("-", $portRange);
        $foundFreePort = 0;
        while ($foundFreePort == 0) {
            $portCandidate = random_int((int) $ports[0], (int) $ports[1]);
            if (in_array($portCandidate, \config\ConfAssistant::SILVERBULLET['msp_reserved_udp_ports'])) {
                continue;
            }
            $check = $this->databaseHandle->exec("SELECT port_instance_".$idx." FROM deployment WHERE radius_instance_".$idx." = ? AND port_instance_".$idx." = ?", "si", $server_id, $portCandidate);
            if (mysqli_num_rows(/** @scrutinizer ignore-type */ $check) == 0) {
                $foundFreePort = $portCandidate;
            }
        }
        return $foundFreePort;
    }
    /**
     * update the last_changed timestamp for this deployment
     * 
     * @return void
     */
    public function updateFreshness()
    {
        $id = $this->identifier;
        $this->databaseHandle->exec("UPDATE deployment SET last_change = CURRENT_TIMESTAMP WHERE deployment_id = ?", "i", $id);
    }

    /**
     * gets the last-modified timestamp (useful for caching "dirty" check)
     * 
     * @return string the date in string form, as returned by SQL
     */
    public function getFreshness()
    {
        $id = $this->identifier;
        $execLastChange = $this->databaseHandle->exec("SELECT last_change FROM deployment WHERE deployment_id = ?", "i", $id);
        // SELECT always returns a resource, never a boolean
        if ($freshnessQuery = mysqli_fetch_object(/** @scrutinizer ignore-type */ $execLastChange)) {
            return $freshnessQuery->last_change;
        }
    }

    /**
     * Deletes the deployment from database
     * 
     * @return void
     */
    public function remove()
    {
        $id = $this->identifier;
        $this->databaseHandle->exec("DELETE FROM deployment_option WHERE deployment_id = ?", "i", $id);
        $this->databaseHandle->exec("DELETE FROM deployment WHERE deployment_id = ?", "i", $id);
    }
    
    /**
     * Renews the deployment TLS credentials
     * 
     * @return void
     */
    public function renewtls()
    {
        $id = $this->identifier;
        $futureTlsClient = $this->createTLScredentials();
        $this->databaseHandle->exec("UPDATE deployment SET radsec_priv = ?, radsec_cert = ?, radsec_cert_serial_number = ? WHERE deployment_id = ?", "ssii", $this->radsec_priv, $this->radsec_cert, $this->radsec_cert_serial_no, $id);           
    }
    
    /**
     * Renews the deployment secret
     * 
     * @return void
     */
    public function renewsecret()
    {
        $id = $this->identifier;
        $this->secret = trim(chunk_split(bin2hex(openssl_random_pseudo_bytes(14)), 4, '-'), '-');
        $this->databaseHandle->exec("UPDATE deployment SET secret = ? WHERE deployment_id = ?", "si", $this->secret, $id);           
    }
   
    /**
     * Enable / disable RADIUS/UDP
     * 
     * @return void
     */
    public function UDPsupport($enabled = 1)
    {
        $id = $this->identifier;
        if ($enabled === 0) {
            $this->secret = NULL;
            $this->port1 = 0;
            $this->port2 = 0;
            $this->databaseHandle->exec("UPDATE deployment SET secret=NULL, port_instance_1=0, port_instance_2=0 WHERE deployment_id = ?", "i", $id);
        } else {
            $this->port1 = $this->getPort($this->radius_instance_1, 1);
            $this->port2 = $this->getPort($this->radius_instance_2, 2);
            $this->secret = trim(chunk_split(bin2hex(openssl_random_pseudo_bytes(14)), 4, '-'), '-');
            $this->databaseHandle->exec("UPDATE deployment SET secret = ?, port_instance_1 = ?, port_instance_2 = ?  WHERE deployment_id = ?", "siii", $this->secret, $this->port1, $this->port2, $id);     
        }    
    }
    /**
     * Create new deployment TLS credentials based on uploaded CSR
     * 
     * @return void
     */
    public function tlsfromcsr($csr)
    {
        $id = $this->identifier;
        $dn = array();
        $dn['rdnSequence'] = array();
        $dn['rdnSequence'][0] = array();
        $dn['rdnSequence'][0][] = array('type' => 'id-at-organizationName', 'value' => array());
        $dn['rdnSequence'][0][0]['value']['utf8String'] = 'eduroam';
        $dn['rdnSequence'][1] = array();
        $dn['rdnSequence'][1][] = array('type' => 'id-at-organizationalUnitName', 'value' => array());
        $dn['rdnSequence'][1][0]['value']['utf8String'] = 'eduroam Managed SP';
        $dn['rdnSequence'][2] = array();
        $dn['rdnSequence'][2][] = array('type' => 'id-at-commonName', 'value' => array());
        $dn['rdnSequence'][2][0]['value']['utf8String'] = 'SP'.$this->identifier."-".$this->institution;
        $csr->setDN($dn);
        $pemcakey = file_get_contents(ROOT."/config/ManagedSPCerts/eduroamSP-CA.key");
        $cakey = \phpseclib3\Crypt\PublicKeyLoader::loadPrivateKey($pemcakey, \config\Master::MANAGEDSP['capass']);
        $pemca = file_get_contents(ROOT."/config/ManagedSPCerts/eduroamSP-CA.pem");
        $ca = new \phpseclib3\File\X509();
        $ca->loadX509($pemca);
        $ca->setPrivateKey($cakey);
        // Sign the updated request, producing the certificate.
        $x509 = new \phpseclib3\File\X509();
        $csr->setExtension('id-ce-keyUsage', ['digitalSignature', 'nonRepudiation', 'keyEncipherment']);
        $csr->setExtension('id-ce-extKeyUsage', ['id-kp-clientAuth']);
        $csr->setExtension('id-ce-basicConstraints', ['cA' => false], false);
        $x509->setEndDate('+'.\config\Master::MANAGEDSP['daystoexpiry'].' days');
        $this->setTLSSerialNumber(999999999999999999);
        $x509->setSerialNumber($this->radsec_cert_serial_no, 10);
        $cert = $x509->loadX509($x509->saveX509($x509->sign($ca, $csr)));
        $this->radsec_cert = $x509->saveX509($cert);
        $this->radsec_priv = NULL;
        $this->databaseHandle->exec("UPDATE deployment SET radsec_priv = NULL, radsec_cert = ?, radsec_cert_serial_number = ? WHERE deployment_id = ?", "sii", $this->radsec_cert, $this->radsec_cert_serial_no, $id);           
    }
    /**
     * marks the deployment as deactivated 
     * 
     * @return void
     */
    public function deactivate()
    {
        $id = $this->identifier;
        $inactive = DeploymentManaged::INACTIVE;
        $this->databaseHandle->exec("UPDATE deployment SET status = ? WHERE deployment_id = ?", "ii", $inactive, $id);
    }
    
    /**
     * marks the deployment as active.
     * 
     * @return void
     */
    public function activate()
    {
        $id = $this->identifier;
        $active = DeploymentManaged::ACTIVE;
        $this->databaseHandle->exec("UPDATE deployment SET status = ? WHERE deployment_id = ?", "ii", $active, $id);
    }

    /**
     * determines the Operator-Name attribute content to use in the RADIUS config
     * 
     * @return string
     */
    public function getOperatorName()
    {
        $customAttrib = $this->getAttributes("managedsp:operatorname");
        if (count($customAttrib) == 0) {
            return "1sp.".$this->identifier."-".$this->institution.\config\ConfAssistant::SILVERBULLET['realm_suffix'];
        }
        return $customAttrib[0]["value"];
    }

    /**
     * send request to RADIUS configuration daemom
     *
     * @param  integer $idx  server index 1 (primary) or 2 (backup)
     * @param  string  $post string to POST 
     * @return string  OK or FAILURE
     */
    private function sendToRADIUS(int $idx, $post)
    {
        $hostname = "radius_hostname_$idx";
        $hostip = 'host'.$idx.'_v4';
        $hostip6 = 'host'.$idx.'_v6';
        $confighost = $this->$hostip;
        if (!$this->$hostip6) {
            $post .= '&noip6=1';
        }
        if (!$this->$hostip) {
            $post .= '&noip4=1';
            $confighost = "[".$this->$hostip6."]";
        }
        $p = "server$idx"."_secret";
        $key = $this->$p;
        $p = "server$idx"."_iv";
        $iv = $this->$p;
        $p = "server$idx"."_token";
        $token = $this->$p;
        $encrypted = openssl_encrypt($post."&token=$token", "CHACHA20", $key, 0, $iv);
        if ($encrypted !== false) {
            $post = "enc=".urlencode(base64_encode($encrypted));
        }
        $ch = curl_init("http://".$confighost.':'.\config\Master::MANAGEDSP['radiusconfigport']);
        if ($ch === FALSE) {
            $res = 'FAILURE';
        } else {
            curl_setopt($ch, CURLOPT_USERAGENT, "CAT-ManagedSP");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            $this->loggerInstance->debug(1, "Posting to http://".$this->$hostname.':'.\config\Master::MANAGEDSP['radiusconfigport']."/$post\n");
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $exec = curl_exec($ch);
            if (!is_string($exec)) {
                $this->loggerInstance->debug(1, "curl_exec failure");
                $res = 'FAILURE';
            } else {
                $res = $exec;
            }
            curl_close($ch);
            $this->loggerInstance->debug(1, "Response from FR configurator: $res\n");
            $this->loggerInstance->debug(1, $this);
        }
        $id = $this->identifier;
        if ($res == 'OK' || $res == 'FAILURE') {
            $resValue = ($res == 'OK' ? \core\AbstractDeployment::RADIUS_OK : \core\AbstractDeployment::RADIUS_FAILURE);
            $this->databaseHandle->exec("UPDATE deployment SET radius_status_$idx = ? WHERE deployment_id = ?", "ii", $resValue, $id);
        }
        return $res;
    }

    /**
     * prepare and send email message to support mail
     *
     * @param  int    $remove   the flag indicating remove request
     * @param  array  $response setRADIUSconfig result
     * @param  string $status   the flag indicating status (FAILURE or OK)
     * @return void
     * 
     */
    private function sendMailtoAdmin($remove, $response, $status)
    {
        $txt = '';
        if ($status == 'OK') {
            $txt = $remove ? _("Profile deactivation succeeded") : _("Profile activation/modification succeeded");
        } else {
            $txt = $remove ? _("Profile deactivation failed") : _("Profile activation/modification failed");
        }
        $txt = $txt.' ';
        if (array_count_values($response)[$status] == 2) {
            $txt = $txt._("on both RADIUS servers: primary and backup").'.';
        } else {
            if ($response['res[1]'] == $status) {
                $txt = $txt._("on primary RADIUS server").'.';
            } else {
                $txt = $txt._("on backup RADIUS server").'.';
            }
        }
        $mail = \core\common\OutsideComm::mailHandle();
        $email = $this->getAttributes("support:email")[0]['value'];
        $mail->FromName = \config\Master::APPEARANCE['productname']." Notification System";
        $mail->addAddress($email);
        if ($status == 'OK') {
            $mail->Subject = _("RADIUS profile update problem fixed");
        } else {
            $mail->Subject = _("RADIUS profile update problem");
        }
        $mail->Body = $txt;
        $sent = $mail->send();
        if ($sent === FALSE) {
            $this->loggerInstance->debug(1, 'Mailing on RADIUS problem failed');
        }
    }

    /**
     * check if URL responds with 200
     *
     * @param integer $idx server index 1 (primary) or 2 (backup)
     * @return integer or NULL
     */
    private function checkURL($idx)
    {
        $ch = curl_init();
        if ($ch === FALSE) {
            return NULL;
        }
        if ($idx == 1) {
            $host = $this->radius_hostname_1;
        } elseif ($idx == 2) {
            $host = $this->radius_hostname_2;
        } else {
            return NULL;
        }
        $timeout = 10;
        curl_setopt($ch, CURLOPT_USERAGENT, "CAT-ManagedSP");
        curl_setopt($ch, CURLOPT_URL, 'http://'.$host.':'.\config\Master::MANAGEDSP['radiusconfigport']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http_code === 200) {
            return 1;
        }
        return 0;
    }

    /**
     * check whether the configured RADIUS hosts actually exist
     * 
     * @param integer $idx server index 1 (primary) or 2 (backup)
     * @return integer or NULL
     */
    private function testRADIUSHost($idx)
    {
        if ($idx == 1) {
            $host = $this->radius_hostname_1;
        } elseif ($idx == 2) {
            $host = $this->radius_hostname_2;
        } else {
            return NULL;
        }
        $statusServer = new diag\RFC5997Tests($host, \config\Diagnostics::RADIUSSPTEST['port'], \config\Diagnostics::RADIUSSPTEST['secret']);
        $this->loggerInstance->debug(1, $statusServer);
        if ($statusServer->statusServerCheck() === diag\AbstractTest::RETVAL_OK) {
            return 1;
        }
        return 0;
    }

    /**
     * get institution realms
     * 
     * @return array of strings
     */
    private function getAllRealms()
    {
        $idp = new IdP($this->institution);
        $allProfiles = $idp->listProfiles(TRUE);
        $allRealms = [];
        if (($this->getAttributes("managedsp:realmforvlan") ?? NULL)) {
            $allRealms = array_values(array_unique(array_column($this->getAttributes("managedsp:realmforvlan"), "value")));
        }
        /*
        foreach ($allProfiles as $profile) {
            if ($realm = ($profile->getAttributes("internal:realm")[0]['value'] ?? NULL)) {
                if (!in_array($realm, $allRealms)) {
                    $allRealms[] = $realm;
                }
            }
        }
        */
        return $allRealms;
    }

    /**
     * check if RADIUS configuration daemon is listening for requests
     *
     * @return array index res[1] indicate primary RADIUS status, index res[2] backup RADIUS status
     */
    public function checkRADIUSHostandConfigDaemon()
    {
        $res = array();
        //if ($this->radius_status_1 == \core\AbstractDeployment::RADIUS_FAILURE) {
        $res[1] = $this->checkURL(1);
	/*
        if ($res[1]) {
                $res[1] = $this->testRADIUSHost(1);
        }
	 */
        $res[2] = $this->checkURL(2);
	/*
        if ($res[2]) {
             $res[2] = $this->testRADIUSHost(2);
        }
	 */
        return $res;
    }

    /**
     * prepare request to add/modify RADIUS settings for given deployment
     *
     * @param int $onlyone the flag indicating on which server to conduct modifications
     * @param int $notify  the flag indicating that an email notification should be sent
     * @return array index res[1] indicate primary RADIUS status, index res[2] backup RADIUS status
     */
    public function setRADIUSconfig($onlyone = 0, $notify = 0, $torevoke = "")
    {
        $availability = $this->checkRADIUSHostandConfigDaemon(); 
        $toPost = ($onlyone ? array($onlyone => '') : array(1 => '', 2 => ''));
        if ($torevoke != '') {
            $toPostTemplate = 'instid='.$this->institution.'&deploymentid='.$this->identifier.
                    "&torevoke=$torevoke";
            foreach (array_keys($toPost) as $key) {
                $toPost[$key] = $toPostTemplate;
            }
        } else {
            $remove = ($this->status == \core\AbstractDeployment::INACTIVE) ? 0 : 1;
            $toPostTemplate = 'instid='.$this->institution.'&deploymentid='.$this->identifier.
                '&secret='.$this->secret.
                '&country='.$this->getAttributes("internal:country")[0]['value'].
                '&pskkey='.$this->pskkey.'&';
            if ($remove) {
                $toPostTemplate = $toPostTemplate.'remove=1&';
            } else {
                $toPostTemplate = $toPostTemplate.'operatorname='.$this->getOperatorName().'&'; 
                if ($this->getAttributes("managedsp:vlan")[0]['value'] ?? NULL) {
                    $allRealms = $this->getAllRealms();
                    if (!empty($allRealms)) {
                        $toPostTemplate = $toPostTemplate.'vlan='.$this->getAttributes("managedsp:vlan")[0]['value'].'&';
                        $toPostTemplate = $toPostTemplate.'realmforvlan[]='.implode('&realmforvlan[]=', $allRealms).'&';
                    }
                }
                if ($this->getAttributes("managedsp:guest_vlan")[0]['value'] ?? NULL) {
                    $toPostTemplate = $toPostTemplate.'guest_vlan='.$this->getAttributes("managedsp:guest_vlan")[0]['value'].'&';
                }
            }
            foreach (array_keys($toPost) as $key) {
                $elem = 'port'.$key;
                $toPost[$key] = $toPostTemplate.'port='.$this->$elem;
            }
        }
        $response = array();
        foreach ($toPost as $key => $value) {
            $this->loggerInstance->debug(1, 'toPost ' . $toPost[$key] . "\n");
	    if ($availability[$key] == 0) {
		    $requestfile = dirname(dirname(__FILE__))."/var/to_radius/".$key."-".$this->identifier."-".$this->institution."-".
			    time().".request";
		    file_put_contents($requestfile, $toPost[$key]);
                    $response['res['.$key.']'] = 'OK';
	            continue;
	    }
            // temporarily one server $response['res[' . $key . ']'] = $this->sendToRADIUS($key, $toPost[$key]);
            /*if ($key == 2) {
                $response['res[2]'] = 'OK'; 
            } else { */
            $response['res['.$key.']'] = $this->sendToRADIUS($key, $toPost[$key]);
            //}
        }
        if ($onlyone) {
            $key = ($onlyone == 1) ? 2 : 1;
            $response['res['.$key.']'] = \core\AbstractDeployment::RADIUS_OK;
        }
        /*
        foreach (array('OK', 'FAILURE') as $status) {
            if ((($status == 'OK' && $notify) || ($status == 'FAILURE')) && (in_array($status, $response))) {
                $this->sendMailtoAdmin($remove, $response, $status);
            }
        }
        */
        return $response;
    }
    /**
     * prepare request to get RADIUS logs for given deployment
     * @param int $onlyone the flag indicating on which server to conduct modifications
     *
     * 
     * @return array index res[1] indicate primary RADIUS status, index res[2] backup RADIUS status
     */
    public function getRADIUSLogs($onlyone = 0, $logs = 0)
    {
        $toPost = ($onlyone ? array($onlyone => '') : array(1 => '', 2 => ''));
        $randomiv = "";
        if ($logs) {
            $randomiv = bin2hex(random_bytes(8));
            $toPostTemplate = 'logid=DEBUG-'.$this->identifier.'-'.$this->institution."&backlog=$logs&iv=$randomiv";
            foreach (array_keys($toPost) as $key) {
                $toPost[$key] = $toPostTemplate;
            }
        }
        $response = array();
        $tempdir = \core\common\Entity::createTemporaryDirectory("test");
        $zipdir = $tempdir['dir'];
        foreach ($toPost as $key => $value) {
            $this->loggerInstance->debug(1, 'toPost '.$toPost[$key]."\n");
            $p = "server$key"."_secret";
            $secret = $this->$p;
            $p = "server$key"."_token";
            $token = $this->$p;
            $response['res['.$key.']'] = $this->sendToRADIUS($key, $toPost[$key]);
            $paths = [];
            if (substr($response['res['.$key.']'], 0, 8) == 'ZIPDATA:' && $randomiv != '') {
                $encrypted = substr($response['res['.$key.']'], 8);
                $data = openssl_decrypt($encrypted, "CHACHA20", $secret, 0, $randomiv);
                if ($data !== false && substr($data, 0, strlen($token)) == $token) {
                    $data = substr($data, strlen($token));
                }
                if (!file_exists("$zipdir/$key")) {
                    mkdir("$zipdir/$key", 0755, true);
                }
                $fileHandle = fopen("$zipdir/$key/detail.zip", "wb");
                fwrite($fileHandle, $data);
                fclose($fileHandle);
            }
        }
        $zipt = new \ZipArchive;
        $zipt->open("$zipdir/detail-".$this->identifier.'-'.$this->institution.'.zip', \ZipArchive::CREATE);
        $cnt = 0;
        foreach ($toPost as $key => $value) {
            if (file_exists("$zipdir/$key/detail.zip")) {
                $zipf = new \ZipArchive;
                $zipf->open("$zipdir/$key/detail.zip");
                if ($zipf->numFiles > 0) {
                    $zipf->extractTo("$zipdir/$key/");
                }
                $zipf->close();
                unlink("$zipdir/$key/detail.zip");
                $files = scandir("$zipdir/$key/");
                foreach ($files as $file) {
                    if ($file == '.' || $file == '..') {
                        continue;
                    }
                    $data = file_get_contents("$zipdir/$key/$file");
                    $zipt->addFromString("radius-$key/$file", $data);
                    $cnt += 1;
                    unlink("$zipdir/$key/$file");
                } 
                if (file_exists("$zipdir/$key")) {
                    rmdir("$zipdir/$key");
                }
            }
        }
        if ($cnt == 0) {
            $zipt->addEmptyDir('.');
        }
        $zipt->close();
        if (file_exists("$zipdir/detail-".$this->identifier.'-'.$this->institution.'.zip')) {
            $data = file_get_contents("$zipdir/detail-".$this->identifier.'-'.$this->institution.'.zip');
            unlink("$zipdir/detail-".$this->identifier.'-'.$this->institution.'.zip'); 
            rmdir($zipdir);
        }     
        if ($data !== FALSE) {
            header('Content-Type: application/zip');
            header("Content-Disposition: attachment; filename=\"detail-".$this->identifier.'-'.$this->institution.".zip\"");
            header("Content-Transfer-Encoding: binary");
            echo $data;
        } 
        
        return;
    }
}
