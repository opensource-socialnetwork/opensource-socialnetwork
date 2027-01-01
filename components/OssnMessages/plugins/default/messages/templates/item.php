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

// Retrieve the message instance and currently logged-in user
$message  = $params['instance'];
$loggedin = ossn_loggedin_user();
if(!$loggedin || !is_object($message)) {
	return;
}

$loggedin_guid = (int)$loggedin->guid;
$is_sent       = ((int)$message->message_from === $loggedin_guid);

// Check whether the message was soft-deleted for the viewing user
$deleted_for_viewer = false;
if($is_sent && !empty($message->is_delete_from)) {
	$deleted_for_viewer = true;
} elseif(!$is_sent && !empty($message->is_delete_to)) {
	$deleted_for_viewer = true;
}

if($deleted_for_viewer) {
	return;
}

// Extract peer user object when provided in view parameters
$peer_user = null;
if(isset($params['user']) && $params['user'] instanceof OssnUser) {
	$peer_user = $params['user'];
}

$deleted = !empty($message->is_deleted);

// Determine row and bubble alignment classes based on sender direction
$row_direction_class = 'is-received';
$bubble_class        = 'is-received message-box-recieved';
if($is_sent) {
	$row_direction_class = 'is-sent';
	$bubble_class        = 'is-sent message-box-sent';
}

// Apply deleted styling class when the message is globally deleted
$deleted_class = '';
if($deleted) {
	$deleted_class = ' ossn-message-deleted';
}

// Prepare arguments for smilify hook and action URLs
$args = array(
	'instance'  => clone $message,
	'user'      => $peer_user,
	'view_type' => 'messages/pages/view/with',
);
$msg_id     = (int)$message->id;

// Track current viewer's reaction state and all individual reaction rows
$is_liked         = false;
$user_reaction    = '';
$user_reaction_id = 0;
$reaction_rows    = array();

if(!empty($message->is_reacted)) {
	$OssnLikes = new OssnLikes();
	$likes     = $OssnLikes->GetLikes($msg_id, 'message');
	if($likes) {
		foreach($likes as $like) {
			$rtype = 'like';
			if(isset($like->subtype) && $like->subtype !== '') {
				$rtype = (string)$like->subtype;
			}

			$reaction_id = 0;
			if(isset($like->id)) {
				$reaction_id = (int)$like->id;
			}

			$like_guid = 0;
			if(isset($like->guid)) {
				$like_guid = (int)$like->guid;
			}

			// Keep every reaction row so duplicate reactions from multiple users both render
			$reaction_rows[] = array(
				'id'      => $reaction_id,
				'guid'    => $like_guid,
				'subtype' => $rtype,
			);

			if($like_guid === $loggedin_guid) {
				$is_liked         = true;
				$user_reaction    = $rtype;
				$user_reaction_id = $reaction_id;
			}
		}
	}
}

// Build CSS classes for row actions container and reaction toggle button
$row_actions_class = 'ossn-msg-row-actions';
if($is_liked) {
	$row_actions_class .= ' is-reacted';
}

$toggle_class = 'ossn-msg-action-trigger ossn-msg-reaction-toggle';
if($is_liked) {
	$toggle_class .= ' is-reacted ossn-msg-liked ossn-reacted-' . $user_reaction;
}

// Convert boolean reaction state to explicit 0/1 and aria-pressed strings
$data_liked   = '0';
$aria_pressed = 'false';
if($is_liked) {
	$data_liked   = '1';
	$aria_pressed = 'true';
}

// Add bubble helper class when one or more reactions exist
$bubble_reaction_class = '';
if(!empty($reaction_rows)) {
	$bubble_reaction_class = ' has-reactions';
}
ossn_trigger_callback('messages', 'item', array(
		'instance' => $message,													 
));
?>
<div class="ossn-msg-bubble-row <?php echo $row_direction_class; ?>" id="message-item-<?php echo $msg_id; ?>" data-message-id="<?php echo $msg_id; ?>" data-sender-guid="<?php echo (int)$message->message_from; ?>">
	<div class="ossn-msg-bubble-col">
		<div class="ossn-msg-bubble-lane">
			<div class="<?php echo $row_actions_class; ?>">
				<?php if(!$deleted) { ?>
					<div class="ossn-msg-reaction-wrap" data-message-id="<?php echo $msg_id; ?>">
						<button type="button"
						        id="ossn-mlike-<?php echo $msg_id; ?>"
						        class="<?php echo $toggle_class; ?>"
						        data-msg-reaction-toggle
						        data-liked="<?php echo $data_liked; ?>"
						        data-reaction-id="<?php echo $user_reaction_id; ?>"
						        data-reaction-type="<?php echo $user_reaction; ?>"
						        data-user-guid="<?php echo $loggedin_guid; ?>"
						        aria-pressed="<?php echo $aria_pressed; ?>"
						        title="<?php echo ossn_print('ossn:msg:react'); ?>"<?php if($is_liked) { ?> onclick="Ossn.MessageUnlike(<?php echo $msg_id; ?>);"<?php } else { ?> data-reaction="Ossn.MessageLike(<?php echo $msg_id; ?>, '<<reaction_type>>');"<?php } ?>>
							<?php if($is_liked && $user_reaction !== '') { ?>
								<?php echo ossn_plugin_view('likes/reacted_icon', array('type' => $user_reaction)); ?>
							<?php } else { ?>
								<i class="fa fa-smile" aria-hidden="true"></i>
							<?php } ?>
						</button>
					</div>
				<?php } ?>
				<div class="dropdown ossn-msg-more-wrap">
					<button type="button"
					        class="ossn-msg-action-trigger dropdown-toggle"
					        data-bs-toggle="dropdown"
					        data-bs-boundary="viewport"
					        aria-expanded="false">
						<i class="fa fa-ellipsis-v" aria-hidden="true"></i>
					</button>
					<ul class="dropdown-menu <?php echo $is_sent ? 'dropdown-menu-end' : 'dropdown-menu-start'; ?>">
                     	 <?php
							echo ossn_view_menu('messages/menu/item', 'messages/menu/item'); 
						?>
					</ul>
				</div>
			</div>

			<div class="ossn-msg-bubble <?php echo $bubble_class; ?> text<?php echo $deleted_class . $bubble_reaction_class; ?>">
				<?php if($deleted) { ?>
					<span><i class="fa fa-times-circle"></i> <?php echo ossn_print('ossnmessages:deleted'); ?></span>
				<?php } else { ?>
					<span><?php echo ossn_call_hook('messages', 'message:smilify', $args, ossn_message_print($message->message)); ?></span>
					<?php echo ossn_plugin_view('messages/attachment', array('instance' => $message)); ?>
				<?php } ?>
				<?php if(!empty($reaction_rows)) { ?>
					<span class="ossn-msg-reaction-badge">
						<span class="ossn-msg-reaction-icons">
							<?php foreach($reaction_rows as $rrow) { ?>
								<?php
								$rtype       = $rrow['subtype'];
								$reaction_id = $rrow['id'];
								$like_guid   = $rrow['guid'];
								$icon        = ossn_plugin_view('likes/reacted_icon', array('type' => $rtype));
								$dom_id      = 'ossn-msg-reaction-' . $msg_id . '-' . $reaction_id;
								if($reaction_id === 0) {
									$dom_id = 'ossn-msg-reaction-' . $msg_id . '-' . $like_guid . '-' . $rtype;
								}
								?>
								<span class="ossn-msg-reaction-icon ossn-msg-reaction-<?php echo $rtype; ?>"
								      id="<?php echo $dom_id; ?>"
								      data-reaction-id="<?php echo $reaction_id; ?>"
								      data-guid="<?php echo $like_guid; ?>"
								      data-reaction="<?php echo $rtype; ?>"
								      title="<?php echo ossn_print("ossn:msg:reaction:{$rtype}"); ?>">
									<?php echo $icon; ?>
								</span>
							<?php } ?>
						</span>
					</span>
				<?php } ?>
			</div>
		</div>
		<div class="ossn-msg-meta-time time-created"><?php echo ossn_user_friendly_time($message->time); ?></div>
	</div>
</div>