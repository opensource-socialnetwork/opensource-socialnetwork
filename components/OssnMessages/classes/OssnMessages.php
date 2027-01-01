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

/**
 * Handles direct messages, soft deletion, and "delete for everyone" state.
 *
 * Extends OssnEntities while querying `ossn_messages` directly to avoid
 * re-entrant entity lifecycle recursion without modifying core classes.
 */
class OssnMessages extends OssnEntities {
		/**
		 * Initialize container for staged custom metadata.
		 *
		 * @return void
		 */
		public function __construct() {
				// Prevent PHP warnings when reading or mutating custom message data (#1353).
				$this->data = new stdClass();
		}

		/**
		 * Attach batched entity metadata onto already-fetched `ossn_messages` rows.
		 *
		 * @param array|object|false $rows Row(s) or stdClass row collection from `ossn_messages`.
		 *
		 * @return array|false
		 */
		protected function attachMessageEntitiesBatch($rows) {
				if(empty($rows)) {
						return false;
				}

				$normalizedRows = array();
				if(is_array($rows)) {
						$normalizedRows = $rows;
				} elseif(is_object($rows)) {
						if(isset($rows->id)) {
								$normalizedRows = array(
										$rows,
								);
						} else {
								$vars = get_object_vars($rows);
								foreach ($vars as $val) {
										if(is_object($val)) {
												$normalizedRows[] = $val;
										}
								}
						}
				}

				$ids = array();
				foreach ($normalizedRows as $message) {
						if(is_object($message) && isset($message->id)) {
								$id = (int) $message->id;
								if($id > 0) {
										$ids[] = $id;
								}
						}
				}
				if(empty($ids)) {
						return false;
				}

				$uniqueIds = array_values(array_unique($ids));
				$metaMap   = $this->fetchMetadataBatched('message', $uniqueIds);
				$messages  = array();

				foreach ($normalizedRows as $message) {
						if(!is_object($message) || !isset($message->id)) {
								continue;
						}
						$id      = (int) $message->id;
						$rowMeta = array();
						if($metaMap && isset($metaMap[$id]) && is_array($metaMap[$id])) {
								$rowMeta = $metaMap[$id];
						}

						$hydrated = $this->hydrate($message, $rowMeta);
						if(is_object($hydrated)) {
								$messages[] = $hydrated;
						}
				}

				if(empty($messages)) {
						return false;
				}
				return $messages;
		}

		/**
		 * Insert a new message and optional attachment.
		 *
		 * @param int    $from    Sender user GUID.
		 * @param int    $to      Recipient user GUID.
		 * @param string $message Message body.
		 *
		 * @return int|false
		 */
		public function send($from, $to, $message) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0 || $from === $to) {
						return false;
				}

				$hasAttachmentInput = isset($_FILES['attachment']) && !empty($_FILES['attachment']['name']);
				if(!strlen((string) $message) && !$hasAttachmentInput) {
						return false;
				}

				// Insert the base message record before attaching any uploaded file.
				$insertParams = array(
						'into'   => 'ossn_messages',
						'names'  => array(
								'message_from',
								'message_to',
								'message',
								'time',
						),
						'values' => array(
								$from,
								$to,
								$message,
								time(),
						),
				);

				$lastMessage = $this->insert($insertParams);
				if(!$lastMessage) {
						return false;
				}
				$lastMessage = (int) $lastMessage;

				// Store attachment file if uploaded and record its normalized prefix.
				if($hasAttachmentInput) {
						$file             = new OssnFile();
						$file->owner_guid = $lastMessage;
						$file->type       = 'message';
						$file->subtype    = 'attachment';

						$file->setFile('attachment');
						$file->setPath('attachment/');
						if(ossn_file_is_cdn_storage_enabled()) {
								$file->setStore('cdn');
						}
						$file->setExtension(array(
								'jpg',
								'png',
								'jpeg',
								'jfif',
								'gif',
								'webp',
								'docx',
								'pdf',
								'wav',
						));

						if($fileguid = $file->addFile()) {
								$attachmentGuid = (int) $fileguid;
								$mimeType       = '';
								if(isset($file->file['type'])) {
										$mimeType = (string) $file->file['type'];
								}
								$prefix = 'file:';
								if(str_contains($mimeType, 'image/')) {
										$prefix = 'image:';
								}
								ossn_set_input('_msg_att_file_name', basename((string) $file->file['name']));
								$file_name_att  = input('_msg_att_file_name');
								$attachmentName = $prefix . $file_name_att;

								$updateParams = array(
										'table'  => 'ossn_messages',
										'names'  => array(
												'attachment_guid',
												'attachment_name',
										),
										'values' => array(
												$attachmentGuid,
												$attachmentName,
										),
										'wheres' => array(
												OssnDatabase::wheres('id', '=', $lastMessage),
										),
								);
								$this->update($updateParams);
						}
				}

				ossn_trigger_callback('message', 'created', array(
						'message_id'   => $lastMessage,
						'message_from' => $from,
						'message_to'   => $to,
						'message'      => $message,
				));
				return $lastMessage;
		}

		/**
		 * Mark messages between sender and recipient as viewed.
		 *
		 * @param int $from Sender user GUID.
		 * @param int $to   Recipient user GUID.
		 *
		 * @return bool
		 */
		public function markViewed($from, $to) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0) {
						return false;
				}
				$updateParams = array(
						'table'  => 'ossn_messages',
						'names'  => array(
								'viewed',
						),
						'values' => array(
								1,
						),
						'wheres' => array(
								OssnDatabase::wheres('message_from', '=', $from),
								OssnDatabase::wheres('message_to', '=', $to),
						),
				);
				return (bool) $this->update($updateParams);
		}

		/**
		 * Get messages matching a viewed state between two users.
		 *
		 * @param int $from   Sender user GUID.
		 * @param int $to     Recipient user GUID.
		 * @param int $viewed Viewed flag.
		 *
		 * @return array|false
		 */
		public function getNew($from, $to, $viewed = 0) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0) {
						return false;
				}
				$searchParams = array(
						'message_from' => $from,
						'message_to'   => $to,
						'viewed'       => (int) $viewed,
						'page_limit'   => false,
				);
				return $this->searchMessages($searchParams);
		}

		/**
		 * Get the latest message per conversation for a user, respecting soft deletes.
		 *
		 * @param int         $to     Current user GUID.
		 * @param bool        $count  Return count instead of rows.
		 * @param string|null $filter Filter mode ('all' or 'unread'; defaults to request input).
		 *
		 * @return array|int|false
		 */
		public function recentChat($to, $count = false, $filter = null) {
				$to = (int) $to;
				if($to <= 0) {
						return false;
				}

				if($filter === null) {
						$filter = strtolower((string) input('filter', '', 'all'));
				} else {
						$filter = strtolower((string) $filter);
				}
				$unreadOnly = $filter === 'unread';

				$subquery = "SELECT sorted.id FROM (
						SELECT MAX(m2.id) AS id
						FROM ossn_messages AS m2
						WHERE (m2.message_to = {$to} AND m2.is_delete_to = 0)
						   OR (m2.message_from = {$to} AND m2.is_delete_from = 0)
						GROUP BY IF(m2.message_from = {$to}, m2.message_to, m2.message_from)
				) AS sorted";

				$wheres = array(
						"m.id IN ({$subquery})",
				);
				if($unreadOnly) {
						$wheres[] = "m.message_to = {$to}";
						$wheres[] = 'm.viewed = 0';
				}

				$offset = (int) input('offset_message_xhr_recent', '', 1);
				if($offset < 1) {
						$offset = 1;
				}

				$searchParams = array(
						'wheres'   => $wheres,
						'order_by' => 'm.time DESC',
						'offset'   => $offset,
						'count'    => $count,
				);
				$chats = $this->searchMessages($searchParams);

				if($count === true || !$chats) {
						return $chats;
				}

				// Batch-check whether the counterpart has replied after each latest message.
				$pairs = array();
				$minId = 0;
				foreach ($chats as $chat) {
						$chat->answered = 0;
						$fromId         = (int) $chat->message_from;
						$toId           = (int) $chat->message_to;
						$chatId         = (int) $chat->id;
						$pairs[]        = array(
								'reply_from' => $toId,
								'reply_to'   => $fromId,
								'after_id'   => $chatId,
						);
						if($minId === 0 || $chatId < $minId) {
								$minId = $chatId;
						}
				}

				$replyIdsByPair = array();
				if(!empty($pairs)) {
						$candidateSenders    = array_values(array_unique(array_column($pairs, 'reply_from')));
						$candidateRecipients = array_values(array_unique(array_column($pairs, 'reply_to')));
						$replyParams         = array(
								'from'   => 'ossn_messages',
								'params' => array(
										'message_from',
										'message_to',
										'id',
								),
								'wheres' => array(
										"message != ''",
										OssnDatabase::wheres('message_from', 'IN', $candidateSenders),
										OssnDatabase::wheres('message_to', 'IN', $candidateRecipients),
										OssnDatabase::wheres('id', '>', $minId),
								),
						);
						$replies = $this->select($replyParams, true);

						if(is_array($replies)) {
								foreach ($replies as $reply) {
										$key                    = (int) $reply->message_from . ':' . (int) $reply->message_to;
										$replyIdsByPair[$key][] = (int) $reply->id;
								}
						}
				}

				foreach ($chats as $chat) {
						$key    = (int) $chat->message_to . ':' . (int) $chat->message_from;
						$chatId = (int) $chat->id;
						if(!empty($replyIdsByPair[$key])) {
								foreach ($replyIdsByPair[$key] as $replyId) {
										if($replyId > $chatId) {
												$chat->answered = 1;
												break;
										}
								}
						}
				}
				return $chats;
		}

		/**
		 * Get messages between two users, excluding rows soft-deleted for the caller.
		 *
		 * @param int  $from  First user GUID.
		 * @param int  $to    Second user GUID.
		 * @param bool $count Return count instead of rows.
		 *
		 * @return array|int|false
		 */
		public function getWith($from, $to, $count = false) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0) {
						return false;
				}

				$group1 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('m.message_from', '=', $from),
						OssnDatabase::wheres('m.message_to', '=', $to),
						OssnDatabase::wheres('m.is_delete_from', '=', 0),
				));

				$group2 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('m.message_from', '=', $to),
						OssnDatabase::wheres('m.message_to', '=', $from),
						OssnDatabase::wheres('m.is_delete_to', '=', 0),
				));

				$searchParams = array(
						'wheres'   => array(
								OssnDatabase::wheresGroup('OR', array(
										$group1,
										$group2,
								)),
						),
						'order_by' => 'm.id DESC',
						'offset'   => (int) input('offset_message_xhr_with', '', 1),
						'count'    => $count,
				);
				$messages = $this->searchMessages($searchParams);
				if($messages && !$count) {
						return array_reverse($messages);
				}
				return $messages;
		}

		/**
		 * Get all raw messages between two users.
		 *
		 * @param int $from First user GUID.
		 * @param int $to   Second user GUID.
		 *
		 * @return array|false
		 */
		public function get($from, $to) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0) {
						return false;
				}

				$group1 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $from),
						OssnDatabase::wheres('message_to', '=', $to),
				));

				$group2 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $to),
						OssnDatabase::wheres('message_to', '=', $from),
				));

				$selectParams = array(
						'from'     => 'ossn_messages',
						'wheres'   => array(
								OssnDatabase::wheresGroup('OR', array(
										$group1,
										$group2,
								)),
						),
						'order_by' => 'id ASC',
				);
				return $this->select($selectParams, true);
		}

		/**
		 * Return the latest recipient GUID for a sender.
		 *
		 * @param int $from Sender user GUID.
		 *
		 * @return array|false
		 */
		public function recentSent($from) {
				$from = (int) $from;
				if($from <= 0) {
						return false;
				}
				$selectParams = array(
						'from'     => 'ossn_messages',
						'params'   => array(
								'message_from',
								'message_to',
						),
						'wheres'   => array(
								OssnDatabase::wheres('message_from', '=', $from),
						),
						'order_by' => 'id DESC',
						'limit'    => '0,1',
				);
				$row = $this->select($selectParams, false);
				if(!$row || !isset($row->message_from, $row->message_to)) {
						return false;
				}
				return array(
						(int) $row->message_from => (int) $row->message_to,
				);
		}

		/**
		 * Count unread incoming messages for a user.
		 *
		 * @param int $to Recipient user GUID.
		 *
		 * @return int
		 */
		public function countUNREAD($to) {
				$to           = (int) $to;
				$selectParams = array(
						'from'   => 'ossn_messages',
						'params' => array(
								'COUNT(*) AS new',
						),
						'wheres' => array(
								OssnDatabase::wheres('viewed', '=', 0),
								OssnDatabase::wheres('message_to', '=', $to),
						),
				);
				$row = $this->select($selectParams, false);
				if(isset($row->new)) {
						return (int) $row->new;
				}
				return 0;
		}

		/**
		 * Load a single message hydrated as OssnMessages.
		 *
		 * @param int $id Message primary key.
		 *
		 * @return static|false
		 */
		public function getMessage($id) {
				$id = (int) $id;
				if($id <= 0) {
						return false;
				}
				$messages = $this->searchMessages(array(
						'id'         => $id,
						'limit'      => 1,
						'page_limit' => false,
				));
				if(!$messages || !isset($messages[0])) {
						return false;
				}
				return $messages[0];
		}

		/**
		 * Delete typing state and all messages belonging to a user.
		 *
		 * @param int $guid User GUID.
		 *
		 * @return int|false
		 */
		public function deleteUser($guid) {
				$guid = (int) $guid;
				if($guid <= 0) {
						return false;
				}

				$typingDeleteParams = array(
						'from'   => 'ossn_messages_typing',
						'wheres' => array(
								OssnDatabase::wheresGroup('OR', array(
										OssnDatabase::wheres('user_from', '=', $guid),
										OssnDatabase::wheres('user_to', '=', $guid),
								)),
						),
				);
				$this->delete($typingDeleteParams);

				$idSelectParams = array(
						'from'   => 'ossn_messages AS a',
						'params' => array(
								'a.id',
						),
						'wheres' => array(
								OssnDatabase::wheresGroup('OR', array(
										OssnDatabase::wheres('a.message_to', '=', $guid),
										OssnDatabase::wheres('a.message_from', '=', $guid),
								)),
						),
				);
				$message_ids = $this->select($idSelectParams, true);

				if(!$message_ids) {
						return false;
				}

				$deleted = 0;
				foreach ($message_ids as $m) {
						$msg     = new static();
						$msg->id = (int) $m->id;
						if($msg->deleteMessage()) {
								$deleted++;
						}
				}

				return $deleted;
		}

		/**
		 * Search messages with optional filters, entity metadata joins, and pagination.
		 *
		 * @param array $params Search options.
		 *
		 * @return array|int|false
		 */
		public function searchMessages(array $params = array()) {
				if(empty($params)) {
						return false;
				}

				$default = array(
						'id'             => false,
						'distinct'       => false,
						'message_from'   => false,
						'message_to'     => false,
						'viewed'         => null,
						'limit'          => false,
						'order_by'       => false,
						'group_by'       => false,
						'wheres'         => false,
						'joins'          => false,
						'params'         => false,
						'entities_pairs' => false,
						'offset'         => 1,
						'page_limit'     => ossn_call_hook('pagination', 'messages:list:limit', false, 10),
						'count'          => false,
				);
				$options = array_merge($default, $params);
				$wheres  = array();
				$joins   = array();

				if($options['limit'] !== false && $options['limit'] !== 0 && $options['page_limit'] !== false && $options['page_limit'] !== 0) {
						$offset_vals = ceil($options['limit'] / $options['page_limit']);
						$offset_vals = abs($offset_vals);
						$offset_vals = range(1, $offset_vals);
						if(!in_array($options['offset'], $offset_vals)) {
								return false;
						}
				}

				$getlimit = $this->generateLimit($options['limit'], $options['page_limit'], $options['offset']);
				if($getlimit) {
						$options['limit'] = $getlimit;
				}

				if(!empty($options['id'])) {
						$wheres[] = OssnDatabase::wheres('m.id', '=', (int) $options['id']);
				}
				if(!empty($options['message_from'])) {
						$wheres[] = OssnDatabase::wheres('m.message_from', '=', (int) $options['message_from']);
				}
				if(!empty($options['message_to'])) {
						$wheres[] = OssnDatabase::wheres('m.message_to', '=', (int) $options['message_to']);
				}
				if($options['viewed'] !== null && $options['viewed'] !== false) {
						$wheres[] = OssnDatabase::wheres('m.viewed', '=', (int) $options['viewed']);
				}

				if(isset($options['entities_pairs']) && is_array($options['entities_pairs'])) {
						foreach ($options['entities_pairs'] as $key => $pair) {
								$comparator = empty($pair['comparator']) ? '=' : $pair['comparator'];
								if(!empty($pair['name']) && isset($pair['value']) && !empty($comparator)) {
										$wheres[] = OssnDatabase::wheres("e{$key}.type", '=', 'message');
										$wheres[] = OssnDatabase::wheres("e{$key}.subtype", '=', $pair['name']);

										if(isset($pair['wheres']) && !empty($pair['wheres'])) {
												$wheres[] = str_replace('[this].', "emd{$key}.", $pair['wheres']);
										} else {
												$wheres[] = OssnDatabase::wheres("emd{$key}.value", $comparator, $pair['value']);
										}

										$joins[] = "JOIN ossn_entities as e{$key} ON e{$key}.owner_guid=m.id";
										$joins[] = "JOIN ossn_entities_metadata as emd{$key} ON e{$key}.guid=emd{$key}.guid";
								}
						}
				}

				if(!empty($options['wheres'])) {
						foreach ((array) $options['wheres'] as $witem) {
								$wheres[] = $witem;
						}
				}
				if(!empty($options['joins']) && is_array($options['joins'])) {
						$joins = array_merge($joins, $options['joins']);
				}

				$distinct = '';
				if($options['distinct'] === true) {
						$distinct = 'DISTINCT ';
				}

				$selectParams = array(
						"{$distinct}m.*",
				);
				if(isset($options['params']) && !empty($options['params'])) {
						$selectParams = $options['params'];
				}

				$orderBy = 'm.id DESC';
				if(!empty($options['order_by'])) {
						$orderBy = $options['order_by'];
				}

				$select = array(
						'from'     => 'ossn_messages AS m',
						'params'   => $selectParams,
						'joins'    => $joins,
						'wheres'   => $wheres,
						'order_by' => $orderBy,
						'limit'    => $options['limit'],
				);
				if(!empty($options['group_by'])) {
						$select['group_by'] = $options['group_by'];
				}

				if($options['count'] === true) {
						unset($select['limit']);
						$select['params'] = array(
								"COUNT({$distinct}m.id) AS total",
						);
						$countRow = $this->select($select, false);
						if(isset($countRow->total)) {
								return (int) $countRow->total;
						}
						return 0;
				}

				$messages = $this->select($select, true);
				if(!$messages) {
						return false;
				}

				return $this->attachMessageEntitiesBatch($messages);
		}

		/**
		 * Persist message columns.
		 *
		 * @return int|false
		 */
		public function save() {
				if(!isset($this->id) || (int) $this->id <= 0) {
						return false;
				}
				$id = (int) $this->id;

				$names  = array();
				$values = array();

				if(property_exists($this, 'message')) {
						$names[]  = 'message';
						$values[] = (string) $this->message;
				}
				if(isset($this->attachment_guid) && (int) $this->attachment_guid > 0) {
						$names[]  = 'attachment_guid';
						$values[] = (int) $this->attachment_guid;
				}
				if(isset($this->attachment_name) && $this->attachment_name !== '') {
						$names[]  = 'attachment_name';
						$values[] = (string) $this->attachment_name;
				}
				if(isset($this->viewed) && $this->viewed !== '') {
						$names[]  = 'viewed';
						$values[] = (int) $this->viewed;
				}
				if(isset($this->is_delete_from) && $this->is_delete_from !== '') {
						$names[]  = 'is_delete_from';
						$values[] = (int) $this->is_delete_from;
				}
				if(isset($this->is_delete_to) && $this->is_delete_to !== '') {
						$names[]  = 'is_delete_to';
						$values[] = (int) $this->is_delete_to;
				}
				if(isset($this->is_deleted) && $this->is_deleted !== '') {
						$names[]  = 'is_deleted';
						$values[] = (int) $this->is_deleted;
				}
				if(isset($this->is_reacted) && $this->is_reacted == true) {
						$names[]  = 'is_reacted';
						$values[] = 1;
				}

				if(count($names) > 0) {
						$updateParams = array(
								'table'  => 'ossn_messages',
								'names'  => $names,
								'values' => $values,
								'wheres' => array(
										OssnDatabase::wheres('id', '=', $id),
								),
						);
						$ok = $this->update($updateParams);
						if(!$ok) {
								return false;
						}
				}

				return $id;
		}

		/**
		 * Check whether the message has an attachment GUID.
		 *
		 * @return bool
		 */
		public function isAttachment() {
				return isset($this->attachment_guid) && (int) $this->attachment_guid > 0;
		}

		/**
		 * Return the attachment category ('file' or 'image').
		 *
		 * @return string|false
		 */
		public function typeOfAttachment() {
				if($this->isAttachment()) {
						if(str_starts_with((string) $this->attachment_name, 'file:')) {
								return 'file';
						}
						if(str_starts_with((string) $this->attachment_name, 'image:')) {
								return 'image';
						}
				}
				return false;
		}

		/**
		 * Return the attachment filename without its type prefix.
		 *
		 * @return string|false
		 */
		public function attachmentName() {
				if($this->isAttachment()) {
						return str_replace(
								array(
										'image:',
										'file:',
								),
								'',
								(string) $this->attachment_name
						);
				}
				return false;
		}

		/**
		 * Build the attachment download URL.
		 *
		 * @return string|false
		 */
		public function attachmentURL() {
				if($this->isAttachment()) {
						$attachment_name = str_replace(
								array(
										'file:',
										'image:',
								),
								'',
								(string) $this->attachment_name
						);
						$path_info = pathinfo($attachment_name);
						$filename  = 'attachment';
						if(isset($path_info['filename']) && $path_info['filename'] !== '') {
								$filename = $path_info['filename'];
						}
						$safe_filename = OssnTranslit::urlize($filename);
						$extension     = '';
						if(isset($path_info['extension'])) {
								$extension = preg_replace('/[^a-zA-Z0-9]/', '', (string) $path_info['extension']);
						}
						$suffix = '';
						if($extension !== '') {
								$suffix = ".{$extension}";
						}
						return ossn_site_url("messages/attachment/{$this->attachment_guid}/{$safe_filename}{$suffix}");
				}
				return false;
		}

		/**
		 * Hard-delete the message row, its entities, and its local attachment directory.
		 *
		 * @return bool
		 */
		public function deleteMessage() {
				$message_id = 0;
				if(isset($this->id)) {
						$message_id = (int) $this->id;
				}
				if($message_id <= 0) {
						return false;
				}

				if(com_is_active('OssnLikes')) {
						$likes = new OssnLikes();
						//deleteLikes deletes by subject guid
						$likes->deleteLikes($message_id, 'message');
				}

				$deleteParams = array(
						'from'   => 'ossn_messages',
						'wheres' => array(
								OssnDatabase::wheres('id', '=', $message_id),
						),
				);
				$deleted = $this->delete($deleteParams);
				if(!$deleted) {
						return false;
				}

				$entityHelper = new OssnEntities();
				$entityHelper->deleteByOwnerGuid($message_id, 'message');
				$data = ossn_get_userdata("message/{$message_id}/");
				if(is_dir($data)) {
						OssnFile::DeleteDir($data);
				}
				return true;
		}

		/**
		 * Return online status flags keyed by user GUID.
		 *
		 * @param string $ids Comma-separated user GUIDs.
		 *
		 * @return array|false
		 */
		public function onlineStatus($ids) {
				if(empty($ids)) {
						return false;
				}
				$user_ids = array_values(array_filter(array_map('intval', explode(',', (string) $ids))));
				if(empty($user_ids)) {
						return false;
				}
				$selectParams = array(
						'from'   => 'ossn_users AS u',
						'wheres' => array(
								OssnDatabase::wheres('u.guid', 'IN', $user_ids),
						),
				);
				$status = $this->select($selectParams, true);
				if(!$status) {
						return false;
				}
				$statues = array();
				foreach ($status as $u) {
						$user                 = arrayObject((array) $u, 'OssnUser');
						$statues[$user->guid] = $user->isOnline(10);
				}
				return $statues;
		}

		/**
		 * Upsert a user's typing indicator timestamp without deleting rows.
		 *
		 * @param int  $from     Sender user GUID.
		 * @param int  $to       Recipient user GUID.
		 * @param bool $isTyping True to record activity, false to clear timestamp (0).
		 *
		 * @return bool
		 */
		public function setTypingStatus($from, $to, $isTyping = true) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0 || $from === $to) {
						return false;
				}
				$timestamp = 0;
				if($isTyping) {
						$timestamp = time();
				}
				$this->statement('INSERT INTO ossn_messages_typing (user_from, user_to, updated_at) VALUES (?, ?, ?) ' . 'ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)');
				return (bool) $this->execute(array(
						$from,
						$to,
						$timestamp,
				));
		}

		/**
		 * Check whether a sender has an active typing indicator within the TTL window.
		 *
		 * @param int $from       Sender user GUID.
		 * @param int $to         Recipient user GUID.
		 * @param int $ttlSeconds Freshness window in seconds.
		 *
		 * @return bool
		 */
		public function getTypingStatus($from, $to, $ttlSeconds = 6) {
				$from = (int) $from;
				$to   = (int) $to;
				if($from <= 0 || $to <= 0 || $from === $to) {
						return false;
				}
				$window = (int) $ttlSeconds;
				if($window < 1) {
						$window = 1;
				}
				$cutoff       = time() - $window;
				$selectParams = array(
						'from'   => 'ossn_messages_typing',
						'params' => array(
								'updated_at',
						),
						'wheres' => array(
								OssnDatabase::wheres('user_from', '=', $from),
								OssnDatabase::wheres('user_to', '=', $to),
								OssnDatabase::wheres('updated_at', '>', 0),
								OssnDatabase::wheres('updated_at', '>=', $cutoff),
						),
				);
				$rows = $this->select($selectParams);
				if(empty($rows)) {
						return false;
				}
				if(is_array($rows)) {
						$first = reset($rows);
						return is_object($first) && (int) $first->updated_at >= $cutoff;
				}
				return is_object($rows) && (int) $rows->updated_at >= $cutoff;
		}

		/**
		 * Fetch message attachments between two users, or return a count.
		 *
		 * Supported `$params` keys:
		 * - type   (string) 'image', 'file', or '' (all).
		 * - limit  (int)    Page size (default 30).
		 * - offset (int)    1-based page offset (default 1).
		 * - count  (bool)   Return total matching count instead of rows.
		 *
		 * @param int   $to     Second user GUID.
		 * @param int   $from   First user GUID.
		 * @param array $params Query options.
		 *
		 * @return array|int
		 */
		public function getAttachments($to, $from, $params = array()) {
				$to   = (int) $to;
				$from = (int) $from;

				$defaults = array(
						'type'   => '',
						'limit'  => 30,
						'offset' => 1,
						'count'  => false,
				);
				$optionsInput = array();
				if(is_array($params)) {
						$optionsInput = $params;
				}
				$options = array_merge($defaults, $optionsInput);

				if($to <= 0 || $from <= 0) {
						if(!empty($options['count'])) {
								return 0;
						}
						return array(
								'images' => array(),
								'files'  => array(),
						);
				}

				$group1 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $from),
						OssnDatabase::wheres('message_to', '=', $to),
						OssnDatabase::wheres('is_delete_from', '=', 0),
				));

				$group2 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('message_from', '=', $to),
						OssnDatabase::wheres('message_to', '=', $from),
						OssnDatabase::wheres('is_delete_to', '=', 0),
				));

				$wheres = array(
						OssnDatabase::wheresGroup('OR', array(
								$group1,
								$group2,
						)),
						OssnDatabase::wheres('is_deleted', '=', 0),
						OssnDatabase::wheres('attachment_guid', '>', 0),
				);

				$type = strtolower(trim((string) $options['type']));
				if($type === 'image') {
						$wheres[] = "attachment_name LIKE 'image:%'";
				} elseif($type === 'file') {
						$wheres[] = "attachment_name LIKE 'file:%'";
				}

				if(!empty($options['count'])) {
						$row = $this->select(
								array(
										'from'   => 'ossn_messages',
										'params' => array(
												'COUNT(*) AS total',
										),
										'wheres' => $wheres,
								),
								false
						);
						if(isset($row->total)) {
								return (int) $row->total;
						}
						return 0;
				}

				$limit  = max(1, (int) $options['limit']);
				$offset = max(1, (int) $options['offset']);
				$start  = ($offset - 1) * $limit;

				$rows = $this->select(
						array(
								'from'     => 'ossn_messages',
								'wheres'   => $wheres,
								'order_by' => 'id DESC',
								'limit'    => "{$start},{$limit}",
						),
						true
				);

				$grouped = array(
						'images' => array(),
						'files'  => array(),
				);
				if(!$rows) {
						return $grouped;
				}

				$hydrated = $this->attachMessageEntitiesBatch($rows);
				$items    = $rows;
				if(is_array($hydrated)) {
						$items = $hydrated;
				}

				foreach ($items as $row) {
						if(!is_object($row) || empty($row->attachment_guid)) {
								continue;
						}
						$msg                  = new static();
						$msg->id              = (int) $row->id;
						$msg->attachment_guid = (int) $row->attachment_guid;
						$msg->attachment_name = (string) $row->attachment_name;
						$msg->time            = 0;
						if(isset($row->time)) {
								$msg->time = (int) $row->time;
						}

						$detectedType = $msg->typeOfAttachment();
						$name         = $msg->attachmentName();
						$url          = $msg->attachmentURL();
						if(!$detectedType || !$name || !$url) {
								continue;
						}

						$entry = array(
								'id'              => $msg->id,
								'attachment_guid' => $msg->attachment_guid,
								'name'            => $name,
								'url'             => $url,
								'time'            => $msg->time,
						);

						if($detectedType === 'image') {
								$grouped['images'][] = $entry;
						} else {
								$grouped['files'][] = $entry;
						}
				}

				return $grouped;
		}

		/**
		 * Search non-deleted messages within a two-user thread.
		 *
		 * @param int    $from   Viewer user GUID.
		 * @param int    $to     Peer user GUID.
		 * @param string $query  Search term.
		 * @param array  $params Optional search overrides (limit, offset, count).
		 *
		 * @return array|int|false
		 */
		public function searchInThread($from, $to, $query, array $params = array()) {
				$from  = (int) $from;
				$to    = (int) $to;
				$query = trim((string) $query);

				if($from <= 0 || $to <= 0 || $from === $to || $query === '') {
						return false;
				}

				// Escape SQL LIKE wildcards in user input.
				$escaped = str_replace(
						array(
								'\\',
								'%',
								'_',
						),
						array(
								'\\\\',
								'\\%',
								'\\_',
						),
						$query
				);

				$group1 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('m.message_from', '=', $from),
						OssnDatabase::wheres('m.message_to', '=', $to),
						OssnDatabase::wheres('m.is_delete_from', '=', 0),
				));

				$group2 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('m.message_from', '=', $to),
						OssnDatabase::wheres('m.message_to', '=', $from),
						OssnDatabase::wheres('m.is_delete_to', '=', 0),
				));

				$default = array(
						'wheres'   => array(
								OssnDatabase::wheresGroup('OR', array(
										$group1,
										$group2,
								)),
								OssnDatabase::wheres('m.is_deleted', '=', 0),
								OssnDatabase::wheres('m.message', 'LIKE', "%{$escaped}%"),
						),
						'order_by' => 'm.id DESC',
						'limit'    => 20,
						'offset'   => 1,
						'count'    => false,
				);

				$searchParams = array_merge($default, $params);
				return $this->searchMessages($searchParams);
		}
} // class