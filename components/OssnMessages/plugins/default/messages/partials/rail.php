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
$loggedin     = ossn_loggedin_user();
$unread_count = 0;
if(isset($params['unread_count'])) {
	$unread_count = (int)$params['unread_count'];
} elseif($loggedin) {
	$msgModel     = new OssnMessages();
	$unread_count = (int)$msgModel->countUNREAD($loggedin->guid);
}

$new_chat_label = ossn_print('ossn:msg:new:message');
if($new_chat_label === 'ossn:msg:new:message') {
	$new_chat_label = 'New message';
}

$search_friends_label = ossn_print('ossn:msg:search:friends');
if($search_friends_label === 'ossn:msg:search:friends') {
	$search_friends_label = 'Search friends...';
}
?>
<aside class="ossn-msg-rail messages-recent" aria-label="<?php echo ossn_print('inbox'); ?>">
	<div class="ossn-msg-rail-header">
		<div class="ossn-msg-rail-top">
			<h2 class="ossn-msg-rail-title"><?php echo ossn_print('inbox'); ?> (<?php echo (int)$unread_count; ?>)</h2>
			<div class="ossn-msg-rail-top-actions">
				<button type="button"
						class="ossn-msg-icon-btn ossn-msg-new-btn"
						data-msg-new-chat
						aria-expanded="false"
						aria-label="<?php echo $new_chat_label; ?>"
						title="<?php echo $new_chat_label; ?>">
					<i class="fas fa-plus" aria-hidden="true"></i>
				</button>
			</div>
		</div>
		<div class="ossn-msg-search-wrap">
			<svg class="ossn-msg-search-icon" viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.92 12.1l4.24 4.24-1.42 1.42-4.24-4.24A7.5 7.5 0 1110.5 3zm0 2a5.5 5.5 0 100 11 5.5 5.5 0 000-11z"/></svg>
			<input type="search" class="ossn-msg-search-input ossn-msg-search-box" placeholder="<?php echo ossn_print('ossn:msg:search:placeholder'); ?>" autocomplete="off" />
		</div>
		<div class="ossn-msg-tabs" role="tablist">
			<button type="button" class="ossn-msg-tab is-active" data-msg-filter="all" role="tab" aria-selected="true"><?php echo ossn_print('ossn:msg:filter:all'); ?></button>
			<button type="button" class="ossn-msg-tab" data-msg-filter="unread" role="tab" aria-selected="false"><?php echo ossn_print('ossn:msg:filter:unread'); ?></button>
		</div>
	</div>

	<div class="ossn-msg-friend-picker is-hidden" data-msg-friend-picker role="dialog" aria-label="<?php echo $new_chat_label; ?>">
		<div class="ossn-msg-friend-picker-head">
			<input type="search"
				   class="ossn-msg-friend-search"
				   data-msg-friend-search
				   placeholder="<?php echo $search_friends_label; ?>"
				   autocomplete="off" />
			<button type="button" class="ossn-msg-icon-btn" data-msg-friend-close aria-label="<?php echo ossn_print('close'); ?>">
				<i class="fa fa-times" aria-hidden="true"></i>
			</button>
		</div>
		<div class="ossn-msg-friend-list" data-msg-friend-list></div>
	</div>

	<div class="ossn-msg-search-results" data-msg-search-results></div>
	<?php echo ossn_plugin_view('messages/partials/recent_items', $params); ?>
</aside>