<?php
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */

//update version once done
ossn_generate_server_config('apache');
ossn_version_upgrade('10.3');

$components = new OssnComponents;
$systemcoms = $components->getComponents();

// Disable legacy ExpenseManagement component if active
if(in_array('ExpenseManagement', $systemcoms)) {
		$components->DISABLE('ExpenseManagement');
}

$new_components = array(
		'OssnAddressBook',
		'OssnVault',
		'OssnTodos',
		'OssnGoLive',
		'OssnExpenses',
);

foreach($new_components as $item) {
		if(!in_array($item, $systemcoms)) {
				$components->enable($item);
		}
}

$factory = new OssnFactory(array(
		'callback' => 'installation',
		'website'  => ossn_site_url(),
		'email'    => ossn_site_settings('owner_email'),
		'version'  => '10.3',
));

$factory->connect();