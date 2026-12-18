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
		} else {
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 0,
						'container' => false,
						'button'    => ossn_print('ossn:like'),
				));
		}
		exit();
}

$user_guid = (int) $user->guid;

$OssnLikes = new OssnLikes();
$anotation = input('post');
$entity    = input('entity');
$object    = input('object');

$reaction_type = input('reaction_type');

$subject = null;
$type    = null;

if(!empty($anotation)) {
		$subject = (int) $anotation;
		$type    = 'post';
} elseif(!empty($entity)) {
		$subject = (int) $entity;
		$type    = 'entity';
} elseif(!empty($object)) {
		$subject = (int) $object;
		$type    = 'object';
}

if(empty($subject) || empty($type)) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 0,
						'container' => false,
						'button'    => ossn_print('ossn:like'),
				));
		}
		exit();
}

if($OssnLikes->Like($subject, $user_guid, $type, $reaction_type)) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				if($type == 'entity') {
						$likes_container = ossn_plugin_view('likes/post/likes_entity', array(
								'entity_guid' => $subject,
						));
				}
				if($type == 'object') {
						$likes_container = ossn_plugin_view('likes/post/likes_object', array(
								'object_guid' => $subject,
						));
				}
				if($type == 'post') {
						$object          = new stdClass();
						$object->guid    = $subject;
						$likes_container = ossn_plugin_view('likes/post/likes', $object);
				}
				header('Content-Type: application/json');
				$icon = ossn_plugin_view('likes/reacted_icon', array(
						'type' => $reaction_type,
				));
				echo json_encode(array(
						'done'      => 1,
						'container' => $likes_container,
						'class'     => "ossn-reacted-item ossn-reacted-{$reaction_type}",
						'button'    => "{$icon} <span>" . ossn_print("ossn:reaction:{$reaction_type}") . '</span>',
				));
		}
} else {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 0,
						'container' => false,
						'button'    => ossn_print('ossn:like'),
				));
		}
}
exit();
