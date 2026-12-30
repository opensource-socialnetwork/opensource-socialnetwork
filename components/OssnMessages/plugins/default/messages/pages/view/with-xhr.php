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
// Resolve thread peer user, logged-in viewer, and total message count
$peer_user = null;
if(isset($params['user']) && is_object($params['user'])) {
	$peer_user = $params['user'];
}
if(!$peer_user) {
	return;
}

$loggedin      = ossn_loggedin_user();
$loggedin_guid = 0;
if($loggedin && isset($loggedin->guid)) {
	$loggedin_guid = (int)$loggedin->guid;
}

$count = 0;
if(isset($params['count'])) {
	$count = (int)$params['count'];
}

$peer_guid = (int)$peer_user->guid;
?>
<div class="message-with ossn-msg-stream">
	<div class="message-inner" id="message-append-<?php echo $peer_guid; ?>" data-guid="<?php echo $peer_guid; ?>">
		<?php
		// Render pagination metadata for older-message AJAX scroll loading
		echo ossn_view_pagination($count, 10, array(
			'offset_name' => 'offset_message_xhr_with',
		));

		// Render each message row with the shared item template
		if(!empty($params['data']) && is_array($params['data'])) {
			foreach($params['data'] as $message) {
				echo ossn_plugin_view('messages/templates/item', array(
					'instance'      => $message,
					'user'          => $peer_user,
					'loggedin_guid' => $loggedin_guid,
					'view_type'     => 'messages/pages/view/with',
				));
			}
		}
		?>
	</div>
</div>