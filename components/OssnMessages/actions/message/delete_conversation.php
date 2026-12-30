<?php
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network
 * @author    Open Source Social Network Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
set_time_limit(0);
$id       = input('id'); //user guid
$loggedin = ossn_loggedin_user();
if(!$loggedin) {
		echo 0;
		exit();
}
$friend = ossn_user_by_guid($id);

if(!$friend) {
		echo 0;
		exit();
}
$userguid = $loggedin->guid;
$from     = $userguid;
$to       = $friend->guid;

//"((message_from='{$from}' AND message_to='{$to}' AND is_delete_from=0) OR (message_from='{$to}' AND message_to='{$from}' AND is_delete_to=0))",
$wheres = array(
		// Outer Group: This has the 'OR' connector, linking the two inner groups.
		OssnDatabase::wheresGroup('OR', array(

				// 1. First Direction (Internal Connector: AND)
				// Logic: (message_from = $from AND message_to = $to AND is_delete_from = 0)
				OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $from),
						OssnDatabase::wheres('message_to', '=', $to),
						OssnDatabase::wheres('is_delete_from', '=', 0),
				)),

				// 2. Second Direction (Internal Connector: AND)
				// Logic: OR (message_from = $to AND message_to = $from AND is_delete_to = 0)
				OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $to), // Swapped
						OssnDatabase::wheres('message_to', '=', $from), // Swapped
						OssnDatabase::wheres('is_delete_to', '=', 0),
				)),
		)),
);
$messages = new OssnMessages();
$list     = $messages->searchMessages(array(
		'wheres'     => $wheres,
		'order_by'   => 'm.id DESC',
		'offset'     => false,
		'page_limit' => false,
));
if($list) {
		foreach($list as $message) {
				$saved = false;
				if($message->message_from == $userguid) {
						$message->is_delete_from = 1;
						$saved = $message->save();
				}
				if($message->message_to == $userguid) {
						$message->is_delete_to = 1;
						$saved = $message->save();
				}
				if($saved && !empty($message->is_delete_from) && !empty($message->is_delete_to)) {
						$message->deleteMessage($message->id);
				}
		}
}
echo 1;
exit();