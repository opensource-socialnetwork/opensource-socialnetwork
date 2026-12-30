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
$user = ossn_loggedin_user();
if(!ossn_isLoggedin() || !$user || empty($user->guid)) {
	echo json_encode(array(
		'done'    => 0,
		'results' => array(),
	));
	exit;
}

$viewer_guid   = (int)$user->guid;
$query         = trim((string)input('q'));
$recent_offset = (int)input('offset_message_xhr_recent', '', 1);
if($recent_offset < 1) {
	$recent_offset = 1;
}

if(mb_strlen($query) < 2) {
	echo json_encode(array(
		'done'          => 1,
		'offset_recent' => $recent_offset,
		'has_more'      => false,
		'results'       => array(),
	));
	exit;
}

$OssnMessages = new OssnMessages();
$like_value   = '%' . addcslashes($query, '%_\\') . '%';

$thread_group1 = OssnDatabase::wheresGroup('AND', array(
	OssnDatabase::wheres('m.message_from', '=', $viewer_guid),
	OssnDatabase::wheres('m.is_delete_from', '=', 0),
));
$thread_group2 = OssnDatabase::wheresGroup('AND', array(
	OssnDatabase::wheres('m.message_to', '=', $viewer_guid),
	OssnDatabase::wheres('m.is_delete_to', '=', 0),
));
$thread_or_group = OssnDatabase::wheresGroup('OR', array(
	$thread_group1,
	$thread_group2,
));

$wheres = array(
	$thread_or_group,
	OssnDatabase::wheres('m.is_deleted', '=', 0),
	OssnDatabase::wheres('m.message', 'LIKE', $like_value),
);

$matches = $OssnMessages->searchMessages(array(
	'wheres'   => $wheres,
	'order_by' => 'm.id DESC',
	'limit'    => 26,
));

$has_more = false;
if(is_array($matches) && count($matches) > 25) {
	$has_more = true;
	$matches  = array_slice($matches, 0, 25);
}

$results   = array();
$seen_peer = array();

if(is_array($matches)) {
	foreach($matches as $msg) {
		$from_id   = (int)$msg->message_from;
		$to_id     = (int)$msg->message_to;
		$peer_guid = $to_id;
		if($from_id !== $viewer_guid) {
			$peer_guid = $from_id;
		}

		if($peer_guid <= 0 || $peer_guid === $viewer_guid || isset($seen_peer[$peer_guid])) {
			continue;
		}

		$peer_user = ossn_user_by_guid($peer_guid);
		if(!$peer_user || !is_object($peer_user) || empty($peer_user->guid)) {
			continue;
		}

		if(class_exists('OssnBlock')) {
			if(OssnBlock::UserBlockCheck($peer_user) || OssnBlock::selfBlocked($peer_user)) {
				continue;
			}
		}

		$seen_peer[$peer_guid] = true;

		$msg_time = 0;
		if(isset($msg->time)) {
			$msg_time = (int)$msg->time;
		}
		$time_label = '';
		if($msg_time > 0) {
			$time_label = ossn_user_friendly_time($msg_time);
		}

		$results[] = array(
			'id'            => (int)$msg->id,
			'guid'          => $peer_guid,
			'username'      => (string)$peer_user->username,
			'fullname'      => (string)$peer_user->fullname,
			'snippet'       => mb_substr(strip_tags((string)$msg->message), 0, 110),
			'time_label'    => $time_label,
			'offset_recent' => $recent_offset,
		);
	}
}

echo json_encode(array(
	'done'          => 1,
	'offset_recent' => $recent_offset,
	'has_more'      => $has_more,
	'results'       => $results,
));
exit;