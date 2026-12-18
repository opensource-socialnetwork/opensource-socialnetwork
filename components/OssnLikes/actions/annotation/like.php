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
$OssnLikes     = new OssnLikes();
$anotation     = (int) input('annotation');
$reaction_type = input('reaction_type');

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
