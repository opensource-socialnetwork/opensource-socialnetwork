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
$msg_id = (int)input('id');
$user   = ossn_loggedin_user();
if(!$user || !$msg_id) {
	if(ossn_is_xhr()) {
		header('Content-Type: application/json');
		echo json_encode(array('done' => 0));
		return;
	}
	redirect(REF);
}

$guid    = (int)$user->guid;
$message = ossn_get_message($msg_id);
if(!ossn_message_user_can_react($message, $guid)) {
	if(ossn_is_xhr()) {
		header('Content-Type: application/json');
		echo json_encode(array('done' => 0));
		return;
	}
	redirect(REF);
}

$OssnLikes = new OssnLikes();

// Remove the logged-in user's reaction using OSSN's UnLike() method
$unliked = $OssnLikes->UnLike($msg_id, $guid, 'message');

// Re-check remaining likes on this message
$remaining_likes = $OssnLikes->GetLikes($msg_id, 'message');

if(!$remaining_likes) {
	$message->is_reacted = 0;
	$message->save();
}

if(ossn_is_xhr()) {
	$done_flag = 0;
	if($unliked) {
		$done_flag = 1;
	}

	$payload = ossn_message_reaction_payload($msg_id, $guid, $done_flag);
	header('Content-Type: application/json');
	echo json_encode($payload);
	return;
}

redirect(REF);