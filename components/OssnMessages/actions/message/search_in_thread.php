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

$viewer_guid = (int)$user->guid;
$peer_guid   = (int)input('guid');
$query       = trim((string)input('q'));

if($peer_guid <= 0 || $viewer_guid === $peer_guid) {
	echo json_encode(array(
		'done'    => 0,
		'error'   => 'invalid_thread',
		'results' => array(),
	));
	exit;
}

if(mb_strlen($query) < 2) {
	echo json_encode(array(
		'done'    => 1,
		'results' => array(),
	));
	exit;
}

$peer_user = ossn_user_by_guid($peer_guid);
if(!$peer_user || !is_object($peer_user) || empty($peer_user->guid)) {
	echo json_encode(array(
		'done'    => 0,
		'results' => array(),
	));
	exit;
}

if(class_exists('OssnBlock')) {
	if(OssnBlock::UserBlockCheck($peer_user) || OssnBlock::selfBlocked($peer_user)) {
		echo json_encode(array(
			'done'    => 0,
			'error'   => 'blocked',
			'results' => array(),
		));
		exit;
	}
}

$OssnMessages = new OssnMessages();
$rows         = $OssnMessages->searchInThread($viewer_guid, $peer_guid, $query);

$group1 = OssnDatabase::wheresGroup('AND', array(
	OssnDatabase::wheres('m.message_from', '=', $viewer_guid),
	OssnDatabase::wheres('m.message_to', '=', $peer_guid),
	OssnDatabase::wheres('m.is_delete_from', '=', 0),
));
$group2 = OssnDatabase::wheresGroup('AND', array(
	OssnDatabase::wheres('m.message_from', '=', $peer_guid),
	OssnDatabase::wheres('m.message_to', '=', $viewer_guid),
	OssnDatabase::wheres('m.is_delete_to', '=', 0),
));
$thread_or_group = OssnDatabase::wheresGroup('OR', array(
	$group1,
	$group2,
));

$results = array();
if(is_array($rows)) {
	foreach($rows as $row) {
		$msg_id    = (int)$row->id;
		$from_guid = (int)$row->message_from;

		$sender_name = (string)$peer_user->fullname;
		if($from_guid === $viewer_guid) {
			$sender_name = (string)$user->fullname;
		}

		// Compute 1-based offset matching ossn_view_pagination($count, 10, ...)
		$newer_count = (int)$OssnMessages->searchMessages(array(
			'wheres' => array(
				$thread_or_group,
				OssnDatabase::wheres('m.is_deleted', '=', 0),
				OssnDatabase::wheres('m.id', '>', $msg_id),
			),
			'count'  => true,
		));
		$offset = (int)floor($newer_count / 10) + 1;

		$msg_time = 0;
		if(isset($row->time)) {
			$msg_time = (int)$row->time;
		}
		$time_label = '';
		if($msg_time > 0) {
			$time_label = ossn_user_friendly_time($msg_time);
		}

		$text    = strip_tags((string)$row->message);
		$snippet = mb_substr($text, 0, 120);

		$results[] = array(
			'id'         => $msg_id,
			'guid'       => (int)$peer_user->guid,
			'username'   => (string)$peer_user->username,
			'fullname'   => $sender_name,
			'snippet'    => $snippet,
			'time_label' => $time_label,
			'offset'     => $offset,
		);
	}
}

echo json_encode(array(
	'done'    => 1,
	'results' => $results,
));
exit;