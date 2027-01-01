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
header('Content-Type: application/json; charset=utf-8');
$loggedin = ossn_loggedin_user();
if(!$loggedin) {
		echo json_encode(array(
				'done'    => false,
				'friends' => array(),
		));
		exit();
}

$q      = trim((string) input('q'));
$limit  = (int) input('limit', '', 25);
$offset = (int) input('offset', '', 1);
if($limit < 1 || $limit > 50) {
		$limit = 25;
}
if($offset < 1) {
		$offset = 1;
}

$options = array(
		'limit'      => $limit,
		'offset'     => $offset,
		'page_limit' => $limit,
);

if($q !== '') {
		$like                    = '%' . $q . '%';
		$options['wheres'] = array(
				OssnDatabase::wheresGroup('OR', array(
						OssnDatabase::wheres('u.first_name', 'LIKE', $like),
						OssnDatabase::wheres('u.last_name', 'LIKE', $like),
						OssnDatabase::wheres('u.username', 'LIKE', $like),
				)),
		);
}

$friends = $loggedin->getFriends($loggedin->guid, $options);
$out     = array();

if(is_array($friends)) {
		foreach ($friends as $friend) {
				if(!$friend instanceof OssnUser) {
						continue;
				}
				if((int) $friend->guid === (int) $loggedin->guid) {
						continue;
				}

				$is_online = (bool) $friend->isOnline(10);
				$out[]     = array(
						'guid'     => (int) $friend->guid,
						'username' => (string) $friend->username,
						'fullname' => (string) $friend->fullname,
						'icon'     => $friend->iconURL()->smaller,
						'online'   => $is_online ? 1 : 0,
				);
		}
}

echo json_encode(array(
		'done'    => true,
		'friends' => $out,
));
exit();