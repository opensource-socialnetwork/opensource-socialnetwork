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
$count         = isset($params['countm']) ? $params['countm'] : (isset($params['count']) ? $params['count'] : 0);
$loggedin      = ossn_loggedin_user();
$loggedin_guid = $loggedin ? (int)$loggedin->guid : 0;
?>
<div class="message-with ossn-msg-stream">
	<div class="message-inner" id="message-append-<?php echo (int)$params['user']->guid; ?>" data-guid="<?php echo (int)$params['user']->guid; ?>">
		<?php
		echo ossn_view_pagination($count, 10, array(
			'offset_name' => 'offset_message_xhr_with',
		));
		if(!empty($params['data'])) {
			foreach($params['data'] as $message) {
				echo ossn_plugin_view('messages/templates/item', array(
					'instance'      => $message,
					'loggedin_guid' => $loggedin_guid,
					'view_type'     => 'messages/pages/view/with',
				));
			}
		}
		?>
	</div>
</div>
<?php
echo ossn_view_form('send', array(
	'component' => 'OssnMessages',
	'class'     => 'message-form-form ossn-msg-composer',
	'id'        => "message-send-{$params['user']->guid}",
	'params'    => $params,
), false);
?>