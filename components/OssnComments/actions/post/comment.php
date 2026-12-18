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
$is_admin    = ossn_isAdminLoggedin();
$OssnComment = new OssnComments();
$image       = input('comment-attachment');
if(!empty($image)) {
		$OssnComment->comment_image = $image;
}

$post = (int) input('post');
$type = input('type');
if(empty($type)) {
		$type = 'post';
}

$can_comment = $post > 0;

// ossn_wall_can_view_post() covers regular post visibility (public, friends, author, admin)
// and closed-group (OSSN_PRIVATE) viewing, but allows non-members on open groups.
if($can_comment && $type == 'post') {
		$can_comment = false;
		if(com_is_active('OssnWall')) {
				$wall     = new OssnWall();
				$wallpost = $wall->GetPost($post);

				if($wallpost && ossn_wall_can_view_post($wallpost)) {
						if($wallpost->type == 'group') {
								if(com_is_active('OssnGroups')) {
										$group = ossn_get_group_by_guid($wallpost->owner_guid);
										if($group && ($is_admin || $group->isMember($group->guid, $user_guid))) {
												$can_comment = true;
										}
								}
						} else {
								$can_comment = true;
						}
				}
		}
}

if(!$can_comment) {
		if(!ossn_is_xhr()) {
				redirect(REF);
		}
		header('Content-Type: application/json');
		echo json_encode(array(
				'process' => 0,
		));
		exit();
}

$comment    = input('comment');
$comment_id = $OssnComment->PostComment($post, $user_guid, $comment, $type);

if($comment_id) {
		$vars            = array();
		$vars['comment'] = (array) ossn_get_comment($comment_id);
		$data            = ossn_comment_view($vars);
		if(!ossn_is_xhr()) {
				redirect(REF);
		}
		header('Content-Type: application/json');
		echo json_encode(array(
				'comment' => $data,
				'process' => 1,
		));
		exit();
}

if(!ossn_is_xhr()) {
		redirect(REF);
}
header('Content-Type: application/json');
echo json_encode(array(
		'process' => 0,
));
exit();
