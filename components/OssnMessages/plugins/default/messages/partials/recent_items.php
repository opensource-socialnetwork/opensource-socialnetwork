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
$loggedin      = ossn_loggedin_user();
$loggedin_guid = $loggedin ? (int)$loggedin->guid : 0;
$active_guid   = isset($params['active_guid']) ? (int)$params['active_guid'] : 0;

$recent_count = 0;
if(isset($params['count_recent'])) {
	$recent_count = (int)$params['count_recent'];
} elseif(isset($params['count'])) {
	$recent_count = (int)$params['count'];
}

$rail_filter = isset($params['filter']) ? $params['filter'] : 'all';
?>
<div id="get-recent" style="display:none;"></div>
<div class="messages-from ossn-msg-rail-list" data-msg-filter="<?php echo htmlspecialchars($rail_filter, ENT_QUOTES, 'UTF-8'); ?>">
	<div class="inner">
		<?php
		if(!empty($params['recent'])) {
			foreach($params['recent'] as $message) {
				$args = array(
					'instance'  => clone $message,
					'view_type' => 'messages/partials/recent_items',
				);
				$yes_replied = false;
				$actual_to   = (int)$message->message_to;
				$actual_from = (int)$message->message_from;
				$peer_id     = $actual_from;

				if($actual_from === $loggedin_guid) {
					$peer_id     = $actual_to;
					$yes_replied = true;
				}

				$user = ossn_user_by_guid($peer_id);
				if(!$user) {
					continue;
				}

				$peer_guid  = (int)$user->guid;
				$is_active  = ($active_guid > 0 && $peer_guid === $active_guid);
				$is_unread  = (!$is_active && (int)$message->viewed === 0 && $actual_from !== $loggedin_guid);
				$new_class  = $is_unread ? 'message-new is-unread' : 'is-read';
				$active_cls = $is_active ? ' is-active' : '';
				$text       = ossn_call_hook('messages', 'message:smilify', $args, strl($message->message, 32));
				if(isset($message->is_deleted) && $message->is_deleted == true) {
					$text = ossn_print('ossnmessages:deleted');
				}

				if((!empty($message->answered) && $yes_replied) || $yes_replied) {
					$viewed_check = ((int)$message->viewed === 1) ? "<i class='ossn-msgrecent-check-read fa fa-check'></i>" : '';
					$replied      = "<i class='fa fa-reply'></i><span class='reply-text'>" . ossn_print('ossnmessages:replied:you', array($text)) . "{$viewed_check}</span>";
				} else {
					$replied = "<span class='reply-text-from'>{$text}</span>";
				}

				$peer_online = (bool)$user->isOnline(10);
				$status      = $peer_online ? 'ossn-recent-message-status-online' : 'ossn-recent-message-status-offline';
				?>
				<div data-guid="<?php echo $peer_guid; ?>"
					 data-username="<?php echo htmlspecialchars($user->username, ENT_QUOTES, 'UTF-8'); ?>"
					 data-unread="<?php echo $is_unread ? '1' : '0'; ?>"
					 class="ossn-msg-conv-item ossn-recent-message-item user-item<?php echo $active_cls; ?> <?php echo $new_class; ?> <?php echo $status; ?>">
					<div class="ossn-msg-avatar-wrap">
						<img class="ossn-msg-avatar image user-icon-smaller" src="<?php echo $user->iconURL()->smaller; ?>" alt="<?php echo htmlspecialchars($user->fullname, ENT_QUOTES, 'UTF-8'); ?>" />
						<span class="ossn-msg-presence ossn-inmessage-status-circle" data-msg-presence-dot data-guid="<?php echo $peer_guid; ?>"></span>
					</div>
					<div class="ossn-msg-conv-meta data">
						<div class="ossn-msg-conv-row">
							<span class="ossn-msg-conv-name name"><?php echo strl($user->fullname, 20); ?></span>
							<span class="ossn-msg-conv-time time time-created"><?php echo ossn_user_friendly_time($message->time); ?></span>
						</div>
						<div class="ossn-msg-conv-preview reply"><?php echo $replied; ?></div>
					</div>
					<?php if($is_unread) { ?>
						<span class="ossn-msg-unread-badge" aria-hidden="true"></span>
					<?php } ?>
				</div>
				<?php
			}
		}
		echo ossn_view_pagination($recent_count, 10, array(
			'offset_name' => 'offset_message_xhr_recent',
		));
		?>
	</div>
</div>