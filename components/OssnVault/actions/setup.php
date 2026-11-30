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
header('Content-Type: application/json');

$salt     = input('salt');
$verifier = input('verifier');
$iv       = input('iv');

$vault = new OssnVault();
if($vault->setupVault(ossn_loggedin_user()->guid, $salt, $verifier, $iv)) {
		echo json_encode(array('status' => 'success'));
} else {
		echo json_encode(array(
				'status'  => 'error',
				'message' => ossn_print('ossnvault:setup:error'),
		));
}
exit;
