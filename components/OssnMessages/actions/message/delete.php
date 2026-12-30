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

$id       = (int)input('id');
$type     = (string)input('type');
$loggedin = ossn_loggedin_user();

if($id <= 0 || !$loggedin) {
	echo json_encode(array(
		'type'   => $type,
		'status' => false,
		'id'     => $id,
	));
	exit;
}

$message = ossn_get_message($id);
if(!$message || !is_object($message) || !isset($message->id)) {
	echo json_encode(array(
		'type'   => $type,
		'status' => false,
		'id'     => $id,
	));
	exit;
}

$userguid = (int)$loggedin->guid;
$is_from  = ((int)$message->message_from === $userguid);
$is_to    = ((int)$message->message_to === $userguid);

if($type === 'all' && $is_from) {
	$message->message    = '';
	$message->is_deleted = 1;
	if($message->save()) {
		echo json_encode(array(
			'type'   => $type,
			'status' => true,
			'id'     => (int)$message->id,
		));
		exit;
	}
}

if($type === 'me' && $is_from) {
	$message->is_delete_from = 1;
	if($message->save()) {
		if(!empty($message->is_delete_from) && !empty($message->is_delete_to)) {
			$message->deleteMessage($message->id);
		}
		echo json_encode(array(
			'type'   => $type,
			'status' => true,
			'id'     => (int)$message->id,
		));
		exit;
	}
}

if($type === 'me' && $is_to) {
	$message->is_delete_to = 1;
	if($message->save()) {
		if(!empty($message->is_delete_from) && !empty($message->is_delete_to)) {
			$message->deleteMessage($message->id);
		}
		echo json_encode(array(
			'type'   => $type,
			'status' => true,
			'id'     => (int)$message->id,
		));
		exit;
	}
}

echo json_encode(array(
	'type'   => $type,
	'status' => false,
	'id'     => (int)$message->id,
));
exit;