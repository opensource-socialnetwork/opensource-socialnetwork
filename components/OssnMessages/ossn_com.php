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
define('__OSSN_MESSAGES__', ossn_route()->com . 'OssnMessages/');
require_once __OSSN_MESSAGES__ . 'classes/OssnMessages.php';

/**
 * Instantiate and return an OssnMessages service object.
 *
 * @return OssnMessages
 */
function OssnMessages() {
		$OssnMessages = new OssnMessages();
		return $OssnMessages;
}

/**
 * Initialize the OssnMessages component, assets, actions, hooks, and callbacks.
 *
 * @return void
 */
function ossn_messages() {
		ossn_extend_view('css/ossn.default', 'css/message');
		ossn_register_page('messages', 'ossn_messages_page');
		ossn_new_js('ossn.messages', 'js/OssnMessages');

		if(ossn_isLoggedin()) {
				ossn_register_action('message/send', __OSSN_MESSAGES__ . 'actions/message/send.php');
				ossn_register_action('message/delete', __OSSN_MESSAGES__ . 'actions/message/delete.php');
				ossn_register_action('message/delete_conversation', __OSSN_MESSAGES__ . 'actions/message/delete_conversation.php');
				ossn_register_action('message/typing', __OSSN_MESSAGES__ . 'actions/message/typing.php');
				ossn_register_action('message/react', __OSSN_MESSAGES__ . 'actions/message/react.php');
				ossn_register_action('message/unreact', __OSSN_MESSAGES__ . 'actions/message/unreact.php');
				ossn_register_action('message/search_recent', __OSSN_MESSAGES__ . 'actions/message/search_recent.php');
				ossn_register_action('message/search_in_thread', __OSSN_MESSAGES__ . 'actions/message/search_in_thread.php');
				ossn_register_action('message/contact/search', __OSSN_MESSAGES__ . 'actions/message/search_contact.php');

				$user_loggedin = ossn_loggedin_user();
				$icon          = ossn_site_url('components/OssnMessages/images/messages.png');
				ossn_register_sections_menu('newsfeed', array(
						'name'   => 'messages',
						'text'   => ossn_print('user:messages'),
						'url'    => ossn_site_url('messages/all'),
						'parent' => 'links',
						'icon'   => $icon,
				));
				ossn_register_callback('messages', 'item', 'ossn_message_item_cb');
		}
		// Register lifecycle callbacks and content filters.
		ossn_register_callback('user', 'delete', 'ossn_user_messages_delete');
		ossn_add_hook('entities', 'types', 'ossn_messages_entity_type');
		ossn_add_hook('message', 'print', 'ossn_linkify_messages_print');
}

/**
 * Customize the per-message action menu via OSSN callback.
 *
 * Replaces the default "delete" item in the `messages/menu/item` menu so
 * item-specific attributes (such as `data-id` and styling classes) are bound
 * to the current message instance before rendering.
 *
 * @param string $callback Triggered callback name.
 * @param string $type     Callback event type.
 * @param array  $params   Menu context containing at least `instance` (message object).
 *
 * @return void
 */
function ossn_message_item_cb($callback, $type, $params) {
		$message = $params['instance'];
		ossn_unregister_menu('delete', 'messages/menu/item');
		ossn_register_menu_item('messages/menu/item', array(
				'name'   => 'delete',
				'text'   => ossn_print('delete'),
				'icon'   => 'fa fa-trash',
				'params' => array(
						'class'   => 'text-danger',
						'data-id' => $message->id,
				),
		));
}
/**
 * Build the reaction summary and button HTML payload for a message.
 *
 * @param int $msg_id        Message ID.
 * @param int $loggedin_guid Current user GUID.
 * @param int $done          Response status flag (1 or 0).
 *
 * @return array
 */
function ossn_message_reaction_payload($msg_id, $loggedin_guid, $done = 1) {
		$OssnLikes        = new OssnLikes();
		$likes            = $OssnLikes->GetLikes($msg_id, 'message');
		$reaction_rows    = array();
		$user_reaction    = '';
		$user_reaction_id = 0;
		$is_liked         = 0;

		if($likes) {
				foreach ($likes as $like) {
						$rtype = 'like';
						if(isset($like->subtype) && $like->subtype !== '') {
								$rtype = (string) $like->subtype;
						}

						$reaction_id = 0;
						if(isset($like->id)) {
								$reaction_id = (int) $like->id;
						}

						$like_guid = 0;
						if(isset($like->guid)) {
								$like_guid = (int) $like->guid;
						}

						$reaction_rows[] = array(
								'id'      => $reaction_id,
								'guid'    => $like_guid,
								'subtype' => $rtype,
						);

						if($like_guid === (int) $loggedin_guid) {
								$is_liked         = 1;
								$user_reaction    = $rtype;
								$user_reaction_id = $reaction_id;
						}
				}
		}

		$reactions_html = '';
		foreach ($reaction_rows as $row) {
				$rtype       = $row['subtype'];
				$reaction_id = $row['id'];
				$like_guid   = $row['guid'];
				$icon        = ossn_plugin_view('likes/reacted_icon', array(
						'type' => $rtype,
				));
				$title  = ossn_print("ossn:msg:reaction:{$rtype}");
				$dom_id = 'ossn-msg-reaction-' . $msg_id . '-' . $reaction_id;
				if($reaction_id === 0) {
						$dom_id = 'ossn-msg-reaction-' . $msg_id . '-' . $like_guid . '-' . $rtype;
				}

				$reactions_html .=
						'<span class="ossn-msg-reaction-icon ossn-msg-reaction-' .
						$rtype .
						'" ' .
						'id="' .
						$dom_id .
						'" ' .
						'data-reaction-id="' .
						$reaction_id .
						'" ' .
						'data-guid="' .
						$like_guid .
						'" ' .
						'data-reaction="' .
						$rtype .
						'" ' .
						'title="' .
						$title .
						'">' .
						$icon .
						'</span>';
		}

		$button_html = '<i class="fa fa-smile" aria-hidden="true"></i>';
		if($is_liked && $user_reaction !== '') {
				$button_html = ossn_plugin_view('likes/reacted_icon', array(
						'type' => $user_reaction,
				));
		}

		$done_flag = 0;
		if($done) {
				$done_flag = 1;
		}

		$has_reactions = 0;
		if(!empty($reaction_rows)) {
				$has_reactions = 1;
		}

		return array(
				'done'           => $done_flag,
				'message_id'     => (int) $msg_id,
				'is_liked'       => $is_liked,
				'reaction_id'    => $user_reaction_id,
				'reaction_type'  => $user_reaction,
				'has_reactions'  => $has_reactions,
				'reactions_html' => $reactions_html,
				'button_html'    => $button_html,
		);
}

/**
 * Check whether a user participates in a message and may react to it.
 *
 * @param object|false $message   Message record object.
 * @param int          $user_guid User GUID to verify.
 *
 * @return bool
 */
function ossn_message_user_can_react($message, $user_guid) {
		if(!$message || !is_object($message)) {
				return false;
		}
		$guid        = (int) $user_guid;
		$is_sent     = (int) $message->message_from === $guid;
		$is_received = (int) $message->message_to === $guid;
		if(!$is_sent && !$is_received) {
				return false;
		}
		return true;
}

/**
 * Format a Unix timestamp as a compact relative duration label.
 *
 * @param int $timestamp Unix epoch timestamp.
 *
 * @return string
 */
function ossn_msg_compact_time($timestamp) {
		$timestamp = (int) $timestamp;
		if($timestamp <= 0) {
				return '';
		}

		$diff = time() - $timestamp;
		if($diff < 0) {
				$diff = 0;
		}

		if($diff < 60) {
				return 'now';
		}
		if($diff < 3600) {
				return floor($diff / 60) . 'm';
		}
		if($diff < 86400) {
				return floor($diff / 3600) . 'h';
		}
		if($diff < 604800) {
				return floor($diff / 86400) . 'd';
		}
		if($diff < 31536000) {
				return floor($diff / 604800) . 'w';
		}

		return floor($diff / 31536000) . 'y';
}

/**
 * Route and serve OssnMessages pages, modals, attachments, and XHR endpoints.
 *
 * @param array $pages URL path segments under `messages/`.
 *
 * @return void
 */
function ossn_messages_page($pages) {
		if(!ossn_isLoggedin()) {
				ossn_error_page();
		}
		ossn_unload_js('ossn.chat');
		ossn_unextend_view('ossn/page/footer', 'chat/chatbar');
		ossn_load_js('ossn.messages');

		ossn_load_external_css('jquery.fancybox.min.css');
		ossn_load_external_js('jquery.fancybox.min.js');

		$OssnMessages = new OssnMessages();
		$page         = $pages[0];
		if(empty($page)) {
				$page = 'all';
		}
		switch ($page) {
		case 'message':
				$username = $pages[1];
				if(!empty($username)) {
						$user = ossn_user_by_username($username);
						if(empty($user->guid)) {
								ossn_error_page();
						}
						// Prevent users from opening a direct message thread with themselves (#1836).
						if($user->username == ossn_loggedin_user()->username) {
								redirect('messages/all');
						}
						$title = ossn_print('ossn:message:between', array(
								$user->fullname,
						));
						$loggedin_guid = ossn_loggedin_user()->guid;
						$OssnMessages->markViewed($user->guid, $loggedin_guid);
						$params['data']  = $OssnMessages->getWith($loggedin_guid, $user->guid);
						$params['count'] = $OssnMessages->getWith($loggedin_guid, $user->guid, true);
						$params['user']  = $user;

						$is_xhr_thread = input('xhr_thread') === '1';
						if(!$is_xhr_thread) {
								$params['recent']       = $OssnMessages->recentChat($loggedin_guid);
								$params['count_recent'] = $OssnMessages->recentChat($loggedin_guid, true);
						}

						$view_html = ossn_plugin_view('messages/pages/view', $params);
						if($is_xhr_thread) {
								header('Content-Type: text/html; charset=UTF-8');
								echo $view_html;
								return;
						}

						$contents = array(
								'content' => $view_html,
						);
						$content = ossn_set_page_layout('contents', $contents);
						echo ossn_view_page($title, $content);
				} else {
						ossn_error_page();
				}
				break;
		case 'delete':
				$id      = input('id');
				$message = ossn_get_message($id);
				$user    = ossn_loggedin_user()->guid;
				if($message && ($message->message_from == $user || $message->message_to == $user)) {
						$params = array(
								'title'    => ossn_print('delete'),
								'contents' => ossn_view_form('OssnMessages/delete', array(
										'action' => ossn_site_url('action/message/delete'),
										'id'     => 'ossn-message-delete-form',
										'params' => array(
												'message' => $message,
										),
								)),
								'button'   => ossn_print('delete'),
								'callback' => '#ossn-md-edit-save',
						);
						echo ossn_plugin_view('output/ossnbox', $params);
				}
				break;
		case 'delete_conversation':
				$id = input('id');
				if($id) {
						$params = array(
								'title'    => ossn_print('delete'),
								'contents' => ossn_view_form('OssnMessages/delete_conversation', array(
										'action' => ossn_site_url('action/message/delete_conversation'),
										'id'     => 'ossn-message-delete-conv-form',
								)),
								'button'   => ossn_print('delete'),
								'callback' => '#ossn-mdc-save',
						);
						echo ossn_plugin_view('output/ossnbox', $params);
				}
				break;
		case 'attachment':
				$file = ossn_get_file($pages[1]);
				if($file && $file->type == 'message' && $file->subtype == 'file:attachment') {
						$message   = ossn_get_message($file->owner_guid);
						$user_guid = ossn_loggedin_user()->guid;
						// Verify the requester owns the message before streaming the attachment (#2641).
						if($message && ($user_guid == $message->message_from || $user_guid == $message->message_to)) {
								$file->output();
						} else {
								ossn_error_page();
						}
				} else {
						ossn_error_page();
				}
				break;
		case 'xhr':
				switch ($pages[1]) {
				case 'polling':
						header('Content-Type: application/json; charset=utf-8');
						header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

						$loggedin = ossn_loggedin_user();
						if(!$loggedin) {
								echo json_encode(array(
										'done'          => false,
										'html'          => false,
										'is_online'     => false,
										'last_active'   => '',
										'is_typing'     => false,
										'unread_count'  => 0,
										'latest_id'     => 0,
										'recent_status' => false,
										'rail_updates'  => array(),
								));
								exit();
						}

						$loggedin_id = (int) $loggedin->guid;
						$username    = '';
						if(isset($pages[2])) {
								$username = trim((string) $pages[2]);
						}
						$friend = false;
						if($username !== '') {
								$friend = ossn_user_by_username($username);
						}
						$recent_guids = (string) input('recent_guids');
						$since_id     = (int) input('since_id', '', 0);

						$html        = '';
						$is_online   = false;
						$last_active = '';
						$is_typing   = false;
						$latest_id   = $since_id;
						$peer_guid   = 0;

						if($friend instanceof OssnUser) {
								$peer_guid = (int) $friend->guid;
								$messages  = $OssnMessages->getNew($peer_guid, $loggedin_id);
								if($messages) {
										foreach ($messages as $row) {
												$msg_id  = (int) $row->id;
												$message = ossn_get_message($msg_id);
												if(!$message) {
														continue;
												}
												if($msg_id > $latest_id) {
														$latest_id = $msg_id;
												}
												$sender = $friend;
												if((int) $message->message_from !== $peer_guid) {
														$sender = $loggedin;
												}
												$params = array(
														'instance'      => clone $message,
														'message_id'    => $msg_id,
														'view_type'     => 'messages/pages/view/with-xhr',
														'user'          => $sender,
														'loggedin_guid' => $loggedin_id,
														'message'       => $message->message,
												);
												$html .= ossn_plugin_view('messages/templates/item', $params);
										}
										$OssnMessages->markViewed($peer_guid, $loggedin_id);
								}
								$is_online = (bool) $friend->isOnline(10);
								$last_seen = 0;
								if(isset($friend->last_activity)) {
										$last_seen = (int) $friend->last_activity;
								}
								$last_active = '';
								if(!$is_online) {
										$last_active = ossn_msg_compact_time($last_seen);
								}
								$is_typing = (bool) $OssnMessages->getTypingStatus($peer_guid, $loggedin_id, 6);
						}

						$unread_count = (int) $OssnMessages->countUNREAD($loggedin_id);
						$rail_updates = array();
						$recent_rows  = $OssnMessages->recentChat($loggedin_id);

						if(is_array($recent_rows)) {
								foreach ($recent_rows as $item) {
										$sender_guid = (int) $item->message_from;
										$recip_guid  = (int) $item->message_to;
										$other_guid  = $sender_guid;
										if($sender_guid === $loggedin_id) {
												$other_guid = $recip_guid;
										}
										if(!$other_guid || $other_guid === $loggedin_id) {
												continue;
										}

										$other_user = ossn_user_by_guid($other_guid);
										if(!$other_user) {
												continue;
										}

										$msg_id    = (int) $item->id;
										$is_unread = 0;
										if((int) $item->message_to === $loggedin_id && ((int) $item->viewed === 0 || $item->viewed === null) && $other_guid !== $peer_guid) {
												$is_unread = 1;
										}
										if($msg_id > $latest_id) {
												$latest_id = $msg_id;
										}

										$ts          = (int) $item->time;
										$time_label  = ossn_msg_compact_time($ts);
										$snippet     = trim(strip_tags((string) $item->message));
										$snippet     = html_entity_decode($snippet, ENT_QUOTES | ENT_HTML5, 'UTF-8');
										$snippet     = mb_substr($snippet, 0, 80, 'UTF-8');
										$is_outgoing = 0;
										if((int) $item->message_from === $loggedin_id) {
												$is_outgoing = 1;
										}
										$seen = 0;
										if($is_outgoing && (int) $item->viewed === 1) {
												$seen = 1;
										}
										$online_flag = 0;
										if($other_user->isOnline(10)) {
												$online_flag = 1;
										}
										$rail_updates[] = array(
												'guid'        => $other_guid,
												'username'    => (string) $other_user->username,
												'fullname'    => (string) $other_user->fullname,
												'icon'        => $other_user->iconURL()->smaller,
												'snippet'     => $snippet,
												'time_label'  => $time_label,
												'last_msg_id' => $msg_id,
												'unread'      => $is_unread,
												'is_outgoing' => $is_outgoing,
												'seen'        => $seen,
												'online'      => $online_flag,
										);
								}
						}

						$recent_status = false;
						if($recent_guids !== '') {
								$recent_status = $OssnMessages->onlineStatus($recent_guids);
						}

						echo json_encode(array(
								'done'          => true,
								'unread_count'  => $unread_count,
								'latest_id'     => $latest_id,
								'html'          => $html,
								'is_online'     => $is_online,
								'last_active'   => $last_active,
								'is_typing'     => $is_typing,
								'recent_status' => $recent_status,
								'rail_updates'  => $rail_updates,
						));
						exit();
						break;
				case 'recent':
						$loggedin_guid    = ossn_loggedin_user()->guid;
						$filter           = strtolower((string) input('filter', '', 'all'));
						$params           = array();
						$params['recent'] = $OssnMessages->recentChat($loggedin_guid, false, $filter);
						$params['count']  = $OssnMessages->recentChat($loggedin_guid, true, $filter);
						$params['filter'] = 'all';
						if($filter === 'unread') {
								$params['filter'] = 'unread';
						}
						echo ossn_plugin_view('messages/partials/recent_items', $params);
						break;
				case 'notification':
						$loggedin_guid    = ossn_loggedin_user()->guid;
						$params['recent'] = $OssnMessages->recentChat($loggedin_guid);
						$data             = ossn_plugin_view('messages/templates/message-with-notifi', $params);
						if(!empty($params['recent'])) {
								echo $data;
						} else {
								echo '<div class="ossn-no-notification">' . ossn_print('ossn:notification:no:notification') . '</div>';
						}
						break;
				case 'with':
						$guid = input('guid');
						if(!empty($guid)) {
								$user = ossn_user_by_guid($guid);
								if(empty($user->guid)) {
										return;
								}
								$OssnMessages->markViewed($user->guid, ossn_loggedin_user()->guid);
								$params['data']  = $OssnMessages->getWith(ossn_loggedin_user()->guid, $user->guid);
								$params['count'] = $OssnMessages->getWith(ossn_loggedin_user()->guid, $user->guid, true);
								$params['user']  = $user;
								echo ossn_plugin_view('messages/pages/view/with-xhr', $params);
						}
						break;
				}
				break;
		case 'all':
				$loggedin_guid          = ossn_loggedin_user()->guid;
				$params['recent']       = $OssnMessages->recentChat($loggedin_guid);
				$params['count_recent'] = $OssnMessages->recentChat($loggedin_guid, true);
				// Keep the thread pane empty on initial /messages/all load (#2283).
				$params['user']   = false;
				$params['countm'] = false;
				$contents         = array(
						'content' => ossn_plugin_view('messages/pages/view', $params),
				);

				$title   = ossn_print('messages');
				$content = ossn_set_page_layout('contents', $contents);
				echo ossn_view_page($title, $content);
				break;
		case 'getnew':
				header('Content-Type: application/json; charset=utf-8');
				$username = $pages[1];
				$friend   = ossn_user_by_username($username);
				$loggedin = ossn_loggedin_user();
				if(!$friend || !$loggedin) {
						echo json_encode(array(
								'html'        => false,
								'is_online'   => false,
								'last_active' => '',
						));
						exit();
				}
				$recent_guids = input('recent_guids');
				$guid         = (int) $friend->guid;
				$loggedin_id  = (int) $loggedin->guid;
				$messages     = $OssnMessages->getNew($guid, $loggedin_id);
				$html         = '';
				if($messages) {
						foreach ($messages as $message) {
								$message              = ossn_get_message($message->id);
								$params['instance']   = clone $message;
								$params['message_id'] = $message->id;
								$params['view_type']  = 'messages/pages/view/with-xhr';
								// Reuse the already-loaded peer or current user instead of querying per row.
								if((int) $message->message_from !== $guid) {
										$user = $loggedin;
								} else {
										$user = $friend;
								}
								$params['user']          = $user;
								$params['loggedin_guid'] = $loggedin_id;
								$params['message']       = $message->message;
								$html .= ossn_plugin_view('messages/templates/item', $params);
						}
						$OssnMessages->markViewed($guid, $loggedin_id);
						$html .= '<script>Ossn.MessageplaySound();</script>';
				}

				$is_online = (bool) $friend->isOnline(10);
				$last_seen = 0;
				if(isset($friend->last_activity)) {
						$last_seen = (int) $friend->last_activity;
				}
				$last_active = '';
				if(!$is_online) {
						$last_active = ossn_msg_compact_time($last_seen);
				}
				$is_typing = $OssnMessages->getTypingStatus($guid, $loggedin_id, 6);

				echo json_encode(array(
						'html'          => $html,
						'is_online'     => $is_online,
						'last_active'   => $last_active,
						'is_typing'     => $is_typing,
						'recent_status' => $OssnMessages->onlineStatus($recent_guids),
				));
				break;
		case 'getrecent':
				$params['recent'] = $OssnMessages->recentChat(ossn_loggedin_user()->guid);
				echo ossn_plugin_view('messages/pages/view/recent', $params);
				break;
		default:
				ossn_error_page();
				break;
		}
}

/**
 * Print a message body with hook filtering and line breaks.
 *
 * @param string $message Raw message text.
 *
 * @return string
 */
function ossn_message_print($message) {
		$message = ossn_call_hook('message', 'print', false, $message);
		return nl2br($message);
}

/**
 * Delete all messages and typing records for a deleted user.
 *
 * @param string $callback Callback event name.
 * @param string $type     Callback event type.
 * @param array  $params   Callback payload containing the user entity.
 *
 * @return void
 * @access private
 */
function ossn_user_messages_delete($callback, $type, $params) {
		$messages = new OssnMessages();
		if(isset($params['entity']->guid)) {
				$messages->deleteUser($params['entity']->guid);
		}
}

/**
 * Fetch a single hydrated message record by ID.
 *
 * @param int|false $id Message ID.
 *
 * @return object|false
 */
function ossn_get_message($id = false) {
		if(isset($id) && $id > 0) {
				$message  = new OssnMessages();
				$messages = $message->searchMessages(array(
						'id' => $id,
				));
				if($messages) {
						return $messages[0];
				}
		}
		return false;
}

/**
 * Convert plain-text URLs in printed messages into links.
 *
 * @param string $hook   Hook name.
 * @param string $type   Hook type.
 * @param string $return Message HTML or text being filtered.
 * @param array  $params Additional hook parameters.
 *
 * @return string
 * @access private
 */
function ossn_linkify_messages_print($hook, $type, $return, $params) {
		return linkify_chat($return);
}

/**
 * Register the `message` entity class mapping.
 *
 * @param string $hook   Hook name.
 * @param string $type   Hook type.
 * @param array  $return Existing entity type map.
 * @param array  $params Additional hook parameters.
 *
 * @return array
 * @access private
 */
function ossn_messages_entity_type($hook, $type, $return, $params) {
		$return['message'] = 'OssnMessages';
		return $return;
}

/* File:        linkify.php
 * Version:     20101010_1000
 * Copyright:   (c) 2010 Jeff Roberson - http://jmrware.com
 * MIT License: http://www.opensource.org/licenses/mit-license.php
 *
 * Summary: This script linkifys http URLs on a page.
 *
 * Usage:   See example page: linkify.html
 */
/**
 * Convert HTTP, HTTPS, and FTP URLs in text into anchor tags.
 *
 * @param string $text Input text to linkify.
 *
 * @return string
 */
function linkify_chat($text) {
		$url_pattern = '/# Rev:20100913_0900 github.com\/jmrware\/LinkifyURL
    # Match http & ftp URL that is not already linkified.
      # Alternative 1: URL delimited by (parentheses).
      (\()                     # $1  "(" start delimiter.
      ((?:ht|f)tps?:\/\/[a-z0-9\-._~!$&\'()*+,;=:\/?#[\]@%]+)  # $2: URL.
      (\))                     # $3: ")" end delimiter.
    | # Alternative 2: URL delimited by [square brackets].
      (\[)                     # $4: "[" start delimiter.
      ((?:ht|f)tps?:\/\/[a-z0-9\-._~!$&\'()*+,;=:\/?#[\]@%]+)  # $5: URL.
      (\])                     # $6: "]" end delimiter.
    | # Alternative 3: URL delimited by {curly braces}.
      (\{)                     # $7: "{" start delimiter.
      ((?:ht|f)tps?:\/\/[a-z0-9\-._~!$&\'()*+,;=:\/?#[\]@%]+)  # $8: URL.
      (\})                     # $9: "}" end delimiter.
    | # Alternative 4: URL delimited by <angle brackets>.
      (<|&(?:lt|\#60|\#x3c);)  # $10: "<" start delimiter (or HTML entity).
      ((?:ht|f)tps?:\/\/[a-z0-9\-._~!$&\'()*+,;=:\/?#[\]@%]+)  # $11: URL.
      (>|&(?:gt|\#62|\#x3e);)  # $12: ">" end delimiter (or HTML entity).
    | # Alternative 5: URL not delimited by (), [], {} or <>.
      (                        # $13: Prefix proving URL not already linked.
        (?: ^                  # Can be a beginning of line or string, or
        | [^=\s\'"\]]          # a non-"=", non-quote, non-"]", followed by
        ) \s*[\'"]?            # optional whitespace and optional quote;
      | [^=\s]\s+              # or... a non-equals sign followed by whitespace.
      )                        # End $13. Non-prelinkified-proof prefix.
      ( \b                     # $14: Other non-delimited URL.
        (?:ht|f)tps?:\/\/      # Required literal http, https, ftp or ftps prefix.
        [a-z0-9\-._~!$\'()*+,;=:\/?#[\]@%]+ # All URI chars except "&" (normal*).
        (?:                    # Either on a "&" or at the end of URI.
          (?!                  # Allow a "&" char only if not start of an...
            &(?:gt|\#0*62|\#x0*3e);                  # HTML ">" entity, or
          | &(?:amp|apos|quot|\#0*3[49]|\#x0*2[27]); # a [&\'"] entity if
            [.!&\',:?;]?        # followed by optional punctuation then
            (?:[^a-z0-9\-._~!$&\'()*+,;=:\/?#[\]@%]|$)  # a non-URI char or EOS.
          ) &                  # If neg-assertion true, match "&" (special).
          [a-z0-9\-._~!$\'()*+,;=:\/?#[\]@%]* # More non-& URI chars (normal*).
        )*                     # Unroll-the-loop (special normal*)*.
        [a-z0-9\-_~$()*+=\/#[\]@%]  # Last char can\'t be [.!&\',;:?]
      )                        # End $14. Other non-delimited URL.
    /imx';
		//Open link in new tab (enhancement) #518
		$url_replace = '$1$4$7$10$13<a href="$2$5$8$11$14" \\1 target="_blank">$2$5$8$11$14</a>$3$6$9$12';
		return preg_replace($url_pattern, $url_replace, $text);
}
ossn_register_callback('ossn', 'init', 'ossn_messages');