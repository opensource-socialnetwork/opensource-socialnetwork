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
$user = ossn_loggedin_user();
if(!ossn_isLoggedin() || !$user || empty($user->guid)) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		}
		header('Content-Type: application/json');
		echo json_encode(array(
				'process' => 0,
		));
		exit();
}

$user_guid   = (int) $user->guid;
$OssnComment = new OssnComments();
$image       = input('comment-attachment');
//comment image check if is attached or not
if(!empty($image)) {
		$OssnComment->comment_image = $image;
}
//object on which comment is going to be posted
$object_guid = (int) input('object_guid');
$object      = ossn_get_object($object_guid);

if(!$object) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		}
		header('Content-Type: application/json');
		echo json_encode(array(
				'process' => 0,
		));
		exit();
}

$hook_params = array(
		'guid'      => $object_guid,
		'type'      => 'object',
		'object'    => $object,
		'user_guid' => $user_guid,
);

$can_comment = ossn_call_hook('comment', 'can:comment', $hook_params, true);
if($can_comment === false) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		}
		header('Content-Type: application/json');
		echo json_encode(array(
				'process' => 0,
		));
		exit();
}

//comment text
$comment = input('comment');
if($OssnComment->PostComment($object_guid, $user_guid, $comment, 'object')) {
		$vars            = array();
		$vars['comment'] = (array) ossn_get_comment($OssnComment->getCommentId());
		$data            = ossn_comment_view($vars);
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				header('Content-Type: application/json');
				echo json_encode(array(
						'comment' => $data,
						'process' => 1,
				));
				exit();
		}
} else {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				header('Content-Type: application/json');
				echo json_encode(array(
						'process' => 0,
				));
				exit();
		}
}
