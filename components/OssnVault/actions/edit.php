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

$guid        = input('guid');
$title       = input('title');
$username    = input('username');
$secret      = input('secret');
$secret_iv   = input('secret_iv');
$description = input('description');
$desc_iv     = input('desc_iv');
$tags        = input('tags');

$vault = new OssnVault();
if($vault->editItem($guid, ossn_loggedin_user()->guid, $title, $username, $secret, $secret_iv, $description, $desc_iv, $tags)) {
		$item = ossn_get_object((int)$guid);
		echo json_encode(array(
				'status'      => 'success',
				'guid'        => (int)$guid,
				'title'       => $item->title,
				'username'    => $item->username,
				'secret'      => $item->secret,
				'secret_iv'   => $item->secret_iv,
				'description' => $item->description,
				'desc_iv'     => $item->desc_iv,
				'tags'        => $item->tags,
				'is_favorite' => $item->is_favorite,
		));
} else {
		echo json_encode(array(
				'status'  => 'error',
				'message' => ossn_print('ossnvault:edit:error'),
		));
}
exit;
