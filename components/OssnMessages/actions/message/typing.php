<?php
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
header('Content-Type: application/json; charset=utf-8');

$loggedin = ossn_loggedin_user();
if(!$loggedin) {
	http_response_code(401);
	echo json_encode(array('ok' => false, 'error' => 'unauthorized'));
	exit;
}

$to_guid_raw = input('to_guid');
$to_guid     = 0;

if(is_numeric($to_guid_raw)) {
	$to_guid = (int)$to_guid_raw;
} else {
	$to_raw = input('to');
	if(is_string($to_raw) && $to_raw !== '') {
		if(is_numeric($to_raw)) {
			$to_guid = (int)$to_raw;
		} else {
			$recipient = ossn_user_by_username($to_raw);
			if($recipient) {
				$to_guid = (int)$recipient->guid;
			}
		}
	}
}

$from_guid = (int)$loggedin->guid;
$state_raw = input('state');
$is_typing = true;

if(is_string($state_raw)) {
	$state_lower = strtolower($state_raw);
	if($state_lower === 'stop' || $state_lower === '0' || $state_lower === 'false') {
		$is_typing = false;
	}
}

if($to_guid <= 0 || $from_guid === $to_guid) {
	http_response_code(400);
	echo json_encode(array('ok' => false, 'error' => 'invalid_recipient'));
	exit;
}

$messages = new OssnMessages();
$saved    = $messages->setTypingStatus($from_guid, $to_guid, $is_typing);

echo json_encode(array(
	'ok'        => (bool)$saved,
	'is_typing' => $is_typing,
	'to_guid'   => $to_guid,
));
exit;