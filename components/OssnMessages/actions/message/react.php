<?php
$user = ossn_loggedin_user();
if(!ossn_isLoggedin() || !$user || empty($user->guid)) {
	header('Content-Type: application/json');
	echo json_encode(array(
		'done'      => 0,
		'container' => false,
		'button'    => ossn_print('ossn:like'),
	));
	exit();
}

$user_guid     = (int)$user->guid;
$message_id    = (int)input('id');
$reaction_type = input('reaction_type');

if(empty($message_id)) {
	header('Content-Type: application/json');
	echo json_encode(array(
		'done'      => 0,
		'container' => false,
		'button'    => ossn_print('ossn:like'),
	));
	exit();
}

$message = ossn_get_message($message_id);
if(!ossn_message_user_can_react($message, $user_guid)) {
	header('Content-Type: application/json');
	echo json_encode(array(
		'done' => 0,
	));
	exit();
}

$OssnLikes = new OssnLikes();
$OssnLikes->UnLike($message_id, $user_guid, 'message');
$like_id = $OssnLikes->Like($message_id, $user_guid, 'message', $reaction_type);

if($like_id) {
	$message->is_reacted = true;
	$message->save();

	$payload              = ossn_message_reaction_payload($message_id, $user_guid, 1);
	$payload['like_id']   = (int)$like_id;
	$payload['container'] = false;

	header('Content-Type: application/json');
	echo json_encode($payload);
} else {
	header('Content-Type: application/json');
	echo json_encode(array(
		'done' => 0,
	));
}
exit();