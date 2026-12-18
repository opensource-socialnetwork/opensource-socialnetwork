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
				'done'      => 0,
				'container' => false,
		));
		exit();
}

$user_guid     = (int) $user->guid;
$is_admin      = ossn_isAdminLoggedin();
$OssnLikes     = new OssnLikes();
$anotation     = (int) input('annotation');
$reaction_type = input('reaction_type');

$comment  = ossn_get_comment($anotation);
$target   = null;
$can_like = false;

if($comment && !empty($comment->id)) {
		$can_like = true;

		// Verify parent visibility/membership and resolve the actual target record.
		if($comment->type == 'comments:post') {
				$can_like = false;
				if(com_is_active('OssnWall')) {
						$wall     = new OssnWall();
						$wallpost = $wall->GetPost($comment->subject_guid);
						$target   = $wallpost;

						if($wallpost && ossn_wall_can_view_post($wallpost)) {
								if($wallpost->type == 'group') {
										if(com_is_active('OssnGroups')) {
												$group = ossn_get_group_by_guid($wallpost->owner_guid);
												if($group && ($is_admin || $group->isMember($group->guid, $user_guid))) {
														$can_like = true;
												}
										}
								} else {
										$can_like = true;
								}
						}
				}
		} elseif($comment->type == 'comments:entity') {
				$target = ossn_get_entity($comment->subject_guid);
				if(!$target) {
						$can_like = false;
				}
		} elseif($comment->type == 'comments:object') {
				$target = ossn_get_object($comment->subject_guid);
				if(!$target) {
						$can_like = false;
				}
		}
}

if($can_like) {
		$hook_params = array(
				'guid'          => $anotation,
				'type'          => 'annotation',
				'target'        => $target,
				'annotation'    => $comment,
				'reaction_type' => $reaction_type,
				'user_guid'     => $user_guid,
		);

		$can_like = ossn_call_hook('likes', 'can:like', $hook_params, $can_like);
}

if(!$can_like) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				$likes_container = ossn_plugin_view('likes/annotation/likes', array(
						'annotation_id' => $anotation,
				));
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 0,
						'container' => $likes_container,
				));
				exit();
		}
}

if($OssnLikes->Like($anotation, $user_guid, 'annotation', $reaction_type)) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				$likes_container = ossn_plugin_view('likes/annotation/likes', array(
						'annotation_id' => $anotation,
				));
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 1,
						'container' => $likes_container,
				));
				exit();
		}
} else {
		if(!ossn_is_xhr()) {
				redirect(REF);
		} else {
				$likes_container = ossn_plugin_view('likes/annotation/likes', array(
						'annotation_id' => $anotation,
				));
				header('Content-Type: application/json');
				echo json_encode(array(
						'done'      => 0,
						'container' => $likes_container,
				));
				exit();
		}
}
