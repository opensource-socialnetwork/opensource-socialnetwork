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
$msgModel      = new OssnMessages();
$unread_count  = 0;
if($loggedin) {
	$unread_count = (int)$msgModel->countUNREAD($loggedin->guid);
}

$has_user      = isset($params['user']) && $params['user'] instanceof OssnUser;
$header_status = 'ossn-inmessage-status-offline';
if($has_user && $params['user']->isOnline(10)) {
	$header_status = 'ossn-inmessage-status-online';
}

$media       = array('images' => array(), 'files' => array());
$image_count = 0;
$file_count  = 0;
if($has_user && $loggedin) {
	$peer_guid   = (int)$params['user']->guid;
	$my_guid     = (int)$loggedin->guid;
	$image_count = (int)$msgModel->getAttachments($peer_guid, $my_guid, array('type' => 'image', 'count' => true));
	$file_count  = (int)$msgModel->getAttachments($peer_guid, $my_guid, array('type' => 'file', 'count' => true));

	$imgs = $msgModel->getAttachments($peer_guid, $my_guid, array('type' => 'image', 'limit' => 24, 'offset' => 1));
	$docs = $msgModel->getAttachments($peer_guid, $my_guid, array('type' => 'file', 'limit' => 24, 'offset' => 1));

	if(is_array($imgs)) {
		if(isset($imgs['images'])) {
			$media['images'] = $imgs['images'];
		}
	}
	if(is_array($docs)) {
		if(isset($docs['files'])) {
			$media['files'] = $docs['files'];
		}
	}
}
$media_total = $image_count + $file_count;

$friend_user = null;
$is_online   = false;
$last_active = '';
if($has_user) {
	$friend_user = $params['user'];
	$is_online   = (bool)$friend_user->isOnline(10);
	$last_seen   = 0;
	if(isset($friend_user->last_activity)) {
		$last_seen = (int)$friend_user->last_activity;
	}
	if(!$is_online && $last_seen > 0) {
		$last_active = ossn_msg_compact_time($last_seen);
	}
	$params['active_guid'] = $friend_user->guid;
}

$shell_classes = 'ossn-msg-shell is-drawer-closed';
if($has_user) {
	$shell_classes .= ' is-mobile-thread';
}

$new_chat_label = ossn_print('ossn:msg:new:message');
$search_friends_label = ossn_print('ossn:msg:search:friends');
?>
<div class="<?php echo $shell_classes; ?>"
	 data-current-guid="<?php echo $loggedin ? (int)$loggedin->guid : 0; ?>"
	 data-active-guid="<?php echo $has_user ? (int)$friend_user->guid : 0; ?>"
	 data-active-username="<?php echo $has_user ? htmlspecialchars($friend_user->username, ENT_QUOTES, 'UTF-8') : ''; ?>">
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
					<button type="button" class="ossn-msg-icon-btn ossn-recent-messages-toggle d-md-none" aria-label="<?php echo ossn_print('ossn:msg:toggle:rail'); ?>">
						<svg viewBox="0 0 24 24"><path d="M7 10l5 5 5-5H7z"/></svg>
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

	<section class="ossn-msg-thread">
		<?php if($has_user) { ?>
			<header id="message-with-user-widget" class="ossn-msg-thread-header messages-with <?php echo $header_status; ?>" data-guid="<?php echo (int)$friend_user->guid; ?>">
				<div class="ossn-msg-thread-user">
					<button type="button" class="ossn-msg-icon-btn ossn-msg-mobile-only ossn-msg-mobile-back" data-msg-mobile-pane="rail" aria-label="<?php echo ossn_print('back'); ?>">
						<i class="fas fa-arrow-left" aria-hidden="true"></i>
					</button>
					<div class="ossn-msg-avatar-wrap">
						<img class="ossn-msg-avatar user-icon-smaller" src="<?php echo $friend_user->iconURL()->smaller; ?>" alt="<?php echo $friend_user->fullname; ?>" />
						<span class="ossn-msg-presence ossn-inmessage-status-circle"></span>
					</div>
					<div>
						<div class="ossn-msg-conv-name"><?php echo $friend_user->fullname; ?></div>
						<div class="ossn-msg-status-slot" data-msg-status-slot data-guid="<?php echo (int)$friend_user->guid; ?>">
							<div class="ossn-msg-meta-presence" data-msg-presence-text data-guid="<?php echo (int)$friend_user->guid; ?>"><?php if($is_online) { echo ossn_print('online'); } elseif($last_active !== '') { echo $last_active; } ?></div>
							<div class="ossn-msg-typing" data-msg-typing-indicator data-guid="<?php echo (int)$friend_user->guid; ?>"></div>
						</div>
					</div>
				</div>
				<div class="ossn-msg-actions">
					<button type="button" class="ossn-msg-icon-btn ossn-message-delete-conversation" data-guid="<?php echo (int)$friend_user->guid; ?>" title="<?php echo ossn_print('ossn:msg:delete:conversation'); ?>">
						<i class="fas fa-trash-alt" aria-hidden="true"></i>
					</button>
					<button type="button" class="ossn-msg-icon-btn" data-msg-drawer-toggle aria-expanded="false" title="<?php echo ossn_print('ossn:msg:info'); ?>">
						<i class="fas fa-info-circle" aria-hidden="true"></i>
					</button>
				</div>
			</header>

			<div class="ossn-msg-thread-search is-hidden" data-msg-thread-search>
				<input type="search"
					   class="ossn-msg-thread-search-input"
					   data-msg-thread-search-input
					   placeholder="<?php echo ossn_print('ossn:msg:search:in_chat'); ?>"
					   autocomplete="off" />
				<button type="button" class="ossn-msg-thread-search-close" data-msg-thread-search-close aria-label="<?php echo ossn_print('close'); ?>">
					<i class="fa fa-times" aria-hidden="true"></i>
				</button>
				<div class="ossn-msg-thread-search-results" data-msg-thread-search-results></div>
			</div>

			<?php echo ossn_plugin_view('messages/pages/view/with', $params); ?>
		<?php } else { ?>
			<div class="ossn-msg-empty ossn-messages-select-conv">
				<svg width="48" height="48" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.18 2 11.34c0 2.94 1.46 5.56 3.74 7.28V22l3.42-1.88c.9.25 1.86.39 2.84.39 5.52 0 10-4.18 10-9.34S17.52 2 12 2z"/></svg>
				<span><?php echo ossn_print('ossn:msg:select:conversation'); ?></span>
			</div>
		<?php } ?>
	</section>

	<aside class="ossn-msg-drawer is-hidden" data-msg-drawer>
		<?php if($has_user) { ?>
			<div class="ossn-msg-mobile-drawer-bar ossn-msg-mobile-only">
				<button type="button" class="ossn-msg-icon-btn ossn-msg-mobile-close-drawer" data-msg-mobile-pane="thread" aria-label="<?php echo ossn_print('back'); ?>">
					<i class="fas fa-arrow-left" aria-hidden="true"></i>
				</button>
				<span><?php echo ossn_print('ossn:msg:chat:info'); ?></span>
			</div>

			<div class="ossn-msg-drawer-hero">
				<img class="ossn-msg-avatar ossn-msg-avatar--lg" src="<?php echo $friend_user->iconURL()->large; ?>" alt="<?php echo $friend_user->fullname; ?>" />
				<h3 class="ossn-msg-drawer-name"><?php echo $friend_user->fullname; ?></h3>
				<div class="ossn-msg-drawer-status"><?php if($is_online) { echo ossn_print('online'); } else { echo '@' . $friend_user->username; } ?></div>
				<div class="ossn-msg-drawer-quick-actions">
					<a class="ossn-msg-drawer-action" href="<?php echo $friend_user->profileURL(); ?>">
						<span class="ossn-msg-icon-btn"><svg viewBox="0 0 24 24"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5z"/></svg></span>
						<span><?php echo ossn_print('ossn:msg:profile'); ?></span>
					</a>
					<button type="button" class="ossn-msg-drawer-action" data-msg-drawer-mute data-guid="<?php echo (int)$friend_user->guid; ?>">
						<span class="ossn-msg-icon-btn"><svg viewBox="0 0 24 24"><path d="M12 22a2 2 0 002-2h-4a2 2 0 002 2zm6-6v-5a6 6 0 10-12 0v5l-2 2v1h16v-1l-2-2z"/></svg></span>
						<span><?php echo ossn_print('ossn:msg:mute'); ?></span>
					</button>
					<button type="button" class="ossn-msg-drawer-action" data-msg-drawer-search>
						<span class="ossn-msg-icon-btn"><svg viewBox="0 0 24 24"><path d="M10.5 3a7.5 7.5 0 015.92 12.1l4.24 4.24-1.42 1.42-4.24-4.24A7.5 7.5 0 1110.5 3z"/></svg></span>
						<span><?php echo ossn_print('search'); ?></span>
					</button>
				</div>
			</div>

			<details class="ossn-msg-drawer-section" open>
				<summary><?php echo ossn_print('ossn:msg:chat:info'); ?></summary>
				<div class="ossn-msg-drawer-body">@<?php echo htmlspecialchars($friend_user->username, ENT_QUOTES, 'UTF-8'); ?></div>
			</details>

			<details class="ossn-msg-drawer-section">
				<summary>
					<span class="ossn-msg-drawer-summary-title">
						<span><?php echo ossn_print('ossn:msg:media:files'); ?></span>
						<?php if($media_total > 0) { ?>
							<span class="ossn-msg-drawer-count"><?php echo (int)$media_total; ?></span>
						<?php } ?>
					</span>
				</summary>
				<div class="ossn-msg-drawer-body" data-msg-drawer-media>
					<?php if(empty($media['images']) && empty($media['files'])) { ?>
						<?php $no_media = ossn_print('ossn:msg:no:media'); ?>
						<span class="ossn-msg-media-empty">
							<?php if($no_media === 'ossn:msg:no:media') { echo 'No media or files yet.'; } else { echo $no_media; } ?>
						</span>
					<?php } else { ?>
						<?php if(!empty($media['images'])) { ?>
							<div class="ossn-msg-media-label">
								<?php echo ossn_print('photos'); ?><?php if($image_count > 0) { ?> (<?php echo (int)$image_count; ?>)<?php } ?>
							</div>
							<div class="ossn-msg-media-grid">
								<?php foreach($media['images'] as $img) { ?>
									<a class="ossn-msg-media-thumb ossn-fancybox"
									   href="<?php echo $img['url']; ?>"
									   data-fancybox="msg-gallery-<?php echo (int)$friend_user->guid; ?>"
									   data-caption="<?php echo htmlspecialchars($img['name'], ENT_QUOTES, 'UTF-8'); ?>">
										<img src="<?php echo $img['url']; ?>" alt="<?php echo htmlspecialchars($img['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
									</a>
								<?php } ?>
							</div>
						<?php } ?>

						<?php if(!empty($media['files'])) { ?>
							<div class="ossn-msg-media-label">
								<?php echo ossn_print('files'); ?><?php if($file_count > 0) { ?> (<?php echo (int)$file_count; ?>)<?php } ?>
							</div>
							<ul class="ossn-msg-file-list">
								<?php foreach($media['files'] as $file) { ?>
									<li class="ossn-msg-file-item">
										<a class="ossn-msg-file-link" href="<?php echo $file['url']; ?>" download="<?php echo htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'); ?>">
											<span class="ossn-msg-file-meta">
												<i class="fas fa-file-alt" aria-hidden="true"></i>
												<span class="ossn-msg-file-name"><?php echo htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'); ?></span>
											</span>
											<i class="fas fa-download ossn-msg-file-dl" aria-hidden="true"></i>
										</a>
									</li>
								<?php } ?>
							</ul>
						<?php } ?>
					<?php } ?>
				</div>
			</details>

			<details class="ossn-msg-drawer-section">
				<summary><?php echo ossn_print('ossn:msg:privacy:support'); ?></summary>
				<div class="ossn-msg-drawer-body">
					<button type="button" class="ossn-msg-drawer-link ossn-message-delete-conversation" data-guid="<?php echo (int)$friend_user->guid; ?>">
						<?php echo ossn_print('ossn:msg:delete:conversation'); ?>
					</button>
				</div>
			</details>
		<?php } ?>
	</aside>
</div>
<audio id="ossn-chat-sound" src="<?php echo ossn_site_url('components/OssnMessages/sound/pling.mp3'); ?>" preload="auto"></audio>