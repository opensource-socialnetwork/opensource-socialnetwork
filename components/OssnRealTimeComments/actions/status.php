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

$guid       = input('guid');
$type       = input('type');
$cids       = input('comments_ids');
$timestamp  = input('timestamp');
$commentids = array();
if($cids) {
		$cids = explode(',', $cids);
		foreach ($cids as $id) {
				$commentids[] = (int) $id;
		}
}

$allowed_types = array(
		'post',
		'object',
		'entity',
);
$ctype = in_array($type, $allowed_types, true) ? $type : false;

$RealTimeComments = new RealTimeComments();
$comments         = new OssnComments();

$target = false;
if($ctype == 'post' && com_is_active('OssnWall')) {
		$wall   = new OssnWall();
		$target = $wall->GetPost($guid);
		if(!$target || !ossn_wall_can_view_post($target)) {
				header('Content-Type: application/json');
				echo json_encode(array(
						'lists'  => array(),
						'status' => $RealTimeComments->isTyping($guid, $type) ? 'typing' : 'nottyping',
				));
				exit();
		}
} elseif($ctype == 'entity') {
		$target = ossn_get_entity($guid);
} elseif($ctype == 'object') {
		$target = ossn_get_object($guid);
}

$hook_params = array(
		'guid'   => $guid,
		'type'   => $type,
		'ctype'  => $ctype,
		'target' => $target,
);

$allowed = ossn_call_hook('comments', 'all:access', $hook_params, true);
if($allowed === false) {
		header('Content-Type: application/json');
		echo json_encode(array(
				'lists'  => array(),
				'status' => $RealTimeComments->isTyping($guid, $type) ? 'typing' : 'nottyping',
		));
		exit();
}

$vars                 = array();
$vars['subject_guid'] = $guid;
$vars['type']         = "comments:{$type}";
$vars['order_by']     = 'a.id ASC';
$vars['page_limit']   = false;

if(!empty($commentids)) {
		$vars['wheres'] = array(
				array(
						'name'       => 'a.id',
						'comparator' => 'NOT IN',
						'value'      => $commentids,
				),
				array(
						'name'       => 'a.time_created',
						'comparator' => '>',
						'value'      => (int) $timestamp,
				),
		);
}
//[B] RealTimeComments shows comments if user are blocked #2482
if(com_is_active('OssnBlock')) {
		$user = ossn_loggedin_user();
		if($user) {
				$user_guid = (int) $user->guid;
				$wheres    = "(a.owner_guid NOT IN (SELECT DISTINCT relation_to FROM `ossn_relationships` WHERE relation_from={$user_guid} AND type='userblock') AND a.owner_guid NOT IN (SELECT DISTINCT relation_from FROM `ossn_relationships` WHERE relation_to='{$user_guid}' AND type='userblock'))";
				if(!isset($vars['wheres'])) {
						$vars['wheres'] = array();
				}
				$vars['wheres'][] = $wheres;
		}
}

$comments = $comments->searchAnnotation($vars);
$lists    = array();
if($comments) {
		foreach ($comments as $comment) {
				$data['comment'] = get_object_vars($comment);
				$lists[]         = ossn_comment_view($data);
		}
}
header('Content-Type: application/json');

if($RealTimeComments->isTyping($guid, $type)) {
		echo json_encode(array(
				'status' => 'typing',
				'lists'  => $lists,
		));
} else {
		echo json_encode(array(
				'lists'  => $lists,
				'status' => 'nottyping',
		));
}
exit();
