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
class OssnUser extends OssnEntities {
		/**
		 * Initialize the objects.
		 *
		 * @return void
		 */
		public function initAttributes() {
				$this->OssnDatabase   = new OssnDatabase();
				$this->OssnAnnotation = new OssnAnnotation();
				$this->notify         = new OssnMail();
				if(!isset($this->sendactiviation)) {
						$this->sendactiviation = false;
				}
				if(!isset($this->validated)) {
						$this->validated = false;
				}
				$this->data = new stdClass();
		}
		/**
		 * Delete cache keys for the current user object without breaking write flows.
		 *
		 * @return void
		 */
		protected function invalidateUserCache() {
				$cache = new OssnDynamicCaching();
				if(!$cache->isAvailableEnabled()) {
						return;
				}
				$handler = $cache->handler();
				if(!is_object($handler)) {
						return;
				}

				$keys = array();
				if(isset($this->guid) && (int) $this->guid > 0) {
						$guid   = (int) $this->guid;
						$keys[] = "ossn_user_by_guid({$guid})";
				}
				if(isset($this->username) && !empty($this->username)) {
						$keys[] = "ossn_user_by_username({$this->username})";
				}
				if(isset($this->old_email) && !empty($this->old_email)) {
						$keys[] = 'ossn_user_by_email(' . strtolower($this->old_email) . ')';
				}
				if(isset($this->email) && !empty($this->email)) {
						$keys[] = 'ossn_user_by_email(' . strtolower($this->email) . ')';
				}

				foreach (array_unique($keys) as $key) {
						try {
								$handler->delete($key);
						} catch (Exception $e) {
								// Ignore missing keys or transient cache errors during writes.
						}
				}
		}
		/**
		 * Add user to system.
		 *
		 * @return boolean
		 */
		public function addUser() {
				self::initAttributes();
				if(empty($this->usertype)) {
						$this->usertype = 'normal';
				}
				$user = $this->getUser();
				//[E] Make sure addUser also run isEmail validation #2022
				if(empty($user->username) && $this->isPassword() && $this->isUsername() && $this->isEmail() && !$this->isOssnEmail()) {
						//set default algo to bcrypt;
						$password_encryption_alog = ossn_call_hook('user', 'password:algorithm', false, 'bcrypt');
						$this->setPassAlgo($password_encryption_alog);

						$this->salt = $this->generateSalt();
						//[E] make user email lowercase when adding to db #1864
						$this->email           = strtolower($this->email);
						$password              = $this->generate_password($this->password, $this->salt);
						$activation            = md5($this->password . time() . rand());
						$this->sendactiviation = ossn_call_hook('user', 'send:activation', false, $this->sendactiviation);
						$this->validated       = ossn_call_hook('user', 'create:validated', false, $this->validated);
						if($this->validated === true) {
								//don't set null , set empty value for users created by admin
								$activation = '';
						}
						$this->first_name = mb_substr($this->first_name, 0, 30);
						$this->last_name  = mb_substr($this->last_name, 0, 30);
						$params['into']   = 'ossn_users';
						$params['names']  = array(
								'first_name',
								'last_name',
								'email',
								'username',
								'type',
								'password',
								'salt',
								'activation',
								'last_login',
								'last_activity',
								'time_created',
								'time_updated',
						);
						$time_created     = time();
						$params['values'] = array(
								$this->first_name,
								$this->last_name,
								$this->email,
								$this->username,
								$this->usertype,
								$password,
								$this->salt,
								$activation,
								0,
								0,
								$time_created,
								$time_created, //time_update=created
						);
						$create = ossn_call_hook(
								'user',
								'create',
								array(
										'params'   => $params,
										'instance' => $this,
								),
								true
						);
						if($create) {
								if($this->insert($params)) {
										$guid = $this->getLastEntry();
										//define user extra profile fields
										$fields = ossn_default_user_fields();
										if(!empty($guid) && is_int($guid)) {
												$this->owner_guid = $guid;
												$this->type       = 'user';

												//add user entities
												$extra_fields = ossn_call_hook('user', 'signup:fields', $this, $fields);
												if(!empty($extra_fields['required'])) {
														foreach ($extra_fields['required'] as $type) {
																foreach ($type as $field) {
																		if(isset($this->{$field['name']})) {
																				$this->subtype = $field['name'];
																				$this->value   = $this->{$field['name']};
																				//add entity
																				$this->add();
																		}
																}
														}
												}
												//[B] input of non_required extra fields in signup form is ignored #2355
												if(!empty($extra_fields['non_required'])) {
														foreach ($extra_fields['non_required'] as $type) {
																foreach ($type as $field) {
																		if(isset($this->{$field['name']})) {
																				$this->subtype = $field['name'];
																				$this->value   = $this->{$field['name']};
																				//add entity
																				$this->add();
																		}
																}
														}
												}
												//v5.1 allow a specific password algorithm for each user
												$this->subtype = 'password_algorithm';
												$this->value   = $this->getPassAlog();
												$this->add();
										}
										//should i send activation?
										if($this->sendactiviation === true) {
												$link       = ossn_site_url("uservalidate/activate/{$guid}/{$activation}");
												$link       = ossn_call_hook('user', 'validation:email:url', $this, $link);
												$sitename   = ossn_site_settings('site_name');
												$activation = ossn_print('ossn:add:user:mail:body', array(
														$sitename,
														$link,
														ossn_site_url(),
												));
												$subject = ossn_print('ossn:add:user:mail:subject', array(
														$this->first_name,
														$sitename,
												));
												//notify users for activation
												$this->notify->notifyUser($this->email, $subject, $activation);
										}
										ossn_trigger_callback('user', 'created', array(
												'guid' => $guid,
										));
										return $guid;
								}
						}
				}
				return false;
		}

		/**
		 * Check if username is exist in database or not.
		 *
		 * @return boolean
		 */
		public function isOssnUsername() {
				$user = $this->getUser();
				//[B] case insensitive emails and username issues during login or signup #1726
				if(!empty($user->guid) && strtolower($this->username) == strtolower($user->username)) {
						return true;
				}
				return false;
		}

		/**
		 * Check if email is exist in database or not.
		 *
		 * @return boolean
		 */
		public function isOssnEmail() {
				$user = $this->getUser();
				//[B] case insensitive emails and username issues during login or signup #1726
				if(!empty($user->guid) && strtolower($this->email) == strtolower($user->email)) {
						return true;
				}
				return false;
		}

		/**
		 * Get user with its entities.
		 *
		 * @return object|false
		 */
		public function getUser() {
				$user = false;
				if(!empty($this->email)) {
						$params           = array();
						$params['from']   = 'ossn_users';
						$params['wheres'] = array(
								array(
										'name'     => 'LOWER(email)',
										'operator' => '=',
										'value'    => strtolower($this->email),
								),
						);
						$user = $this->select($params);
				}
				if(empty($user) && !empty($this->username)) {
						$params           = array();
						$params['from']   = 'ossn_users';
						$params['wheres'] = array(
								array(
										'name'     => 'LOWER(username)',
										'operator' => '=',
										'value'    => strtolower($this->username),
								),
						);
						$user = $this->select($params);
				}
				if(empty($user) && !empty($this->guid)) {
						$params           = array();
						$params['from']   = 'ossn_users';
						$params['wheres'] = array(
								array(
										'name'     => 'guid',
										'operator' => '=',
										'value'    => (int) $this->guid,
								),
						);
						$user = $this->select($params);
				}
				if(!$user) {
						return false;
				}

				$guid               = (int) $user->guid;
				$record             = (array) $user;
				$record['fullname'] = "{$user->first_name} {$user->last_name}";

				$metaMap = $this->fetchMetadataBatched('user', array(
						$guid,
				));
				if(isset($metaMap[$guid]) && is_array($metaMap[$guid])) {
						foreach ($metaMap[$guid] as $subtype => $value) {
								$record[$subtype] = $value;
						}
				}

				$metadata       = $this->hydrate($record);
				$metadata->data = new stdClass();
				return ossn_call_hook('user', 'get', false, $metadata);
		}

		/**
		 * Check if password is > 5 or not.
		 *
		 * @return boolean
		 */
		public function isPassword() {
				$password_minimum = ossn_call_hook('user', 'password:minimum:length', false, 6);
				if(strlen($this->password) >= $password_minimum && !(strlen($this->password) < 6)) {
						return true;
				}
				return false;
		}
		/**
		 * Check if password is > 5 or not.
		 *
		 * @return boolean
		 */
		public function isEmail() {
				if(filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
						return true;
				}
				return false;
		}
		/**
		 * Check if the user is correct or not.
		 *
		 * @return boolean
		 */
		public function isUsername() {
				//[E] allow to modify default username length using hook #2304
				$minimum = ossn_call_hook('user', 'minimum:username:length', $this, 5);
				if(preg_match("/^[a-zA-Z0-9]+$/", $this->username) && strlen($this->username) >= $minimum) {
						return true;
				}
				return false;
		}

		/**
		 * Generate salt.
		 *
		 * @return string
		 */
		public function generateSalt() {
				return substr(uniqid(), 5);
		}
		/**
		 * Set a password encryption algorithm
		 *
		 * @param string $algo algorithm name bcrypt/argon2i/md5
		 *
		 * @return void
		 */
		public function setPassAlgo($algo = '') {
				$this->password_algorithm = $algo;
		}
		/**
		 * Get a password encryption algorithm
		 *
		 * @return string
		 */
		public function getPassAlog() {
				if(!isset($this->password_algorithm)) {
						return 'md5';
				}

				return $this->password_algorithm;
		}
		/**
		 * Verify a password
		 *
		 * @param string $password New entered password
		 * @param string $salt	User actual password salt
		 * @param string $hash  Actual password
		 *
		 * @return boolean
		 */
		public function verifyPassword($password, $salt, $hash) {
				$algo = $this->getPassAlog();
				switch ($algo) {
				case 'bcrypt':
				case 'argon2i':
						return password_verify($password . $salt, $hash);
						break;
				}
				$this->setPassAlgo('md5');
				$password = $this->generate_password($password, $salt);
				if($password === $hash) {
						return true;
				}
				return false;
		}
		/**
		 * Generate password.
		 *
		 * @return string
		 */
		public function generate_password($password = '', $salt = '') {
				$algo = $this->getPassAlog();
				switch ($algo) {
				case 'bcrypt':
						return password_hash($password . $salt, PASSWORD_BCRYPT);
						break;
				case 'argon2i':
						return password_hash($password . $salt, PASSWORD_ARGON2I);
						break;
				}
				//default is always md5 no matter what algo used (then above)
				return md5($password . $salt);
		}
		/**
		 * Username and Password Authenticate
		 * This didn't check other things
		 * Only checks username (email/username) and password
		 *
		 * @return boolean|object
		 */
		public function authenticate() {
				$user = $this->getUser();
				if(!$user) {
						return false;
				}
				if(isset($user->password_algorithm)) {
						//setting user password algo
						$this->setPassAlgo($user->password_algorithm);
				}
				if($this->verifyPassword($this->password, $user->salt, $user->password)) {
						return $user;
				}
				return false;
		}
		/**
		 * Login user into session		 *
		 * @return boolean
		 */
		public function Login() {
				$login = $this->authenticate();
				if($login && $login->activation == null) {
						$hash = hash_hmac('sha256', $login->guid . ':' . $login->password . ':' . $login->type, (string) $login->salt);

						unset($login->password);
						unset($login->salt);

						OssnSession::assign('OSSN_USER', $login);
						OssnSession::assign('_OSSN_USER_HASH', $hash);

						$this->update_last_login();

						$vars         = array();
						$vars['user'] = $login;
						$login        = ossn_call_hook('user', 'login', $vars, true);
						return $login;
				}
				return false;
		}

		/**
		 * Update user last login time.
		 *
		 * @return boolean
		 */
		public function update_last_login() {
				$user            = ossn_loggedin_user();
				$guid            = $user->guid;
				$params['table'] = 'ossn_users';
				$params['names'] = array(
						'last_login',
				);
				$params['values'] = array(
						time(),
				);
				$params['wheres'] = array(
						array(
								'name'     => 'guid',
								'operator' => '=',
								'value'    => $guid,
						),
				);
				if($guid > 0 && $this->update($params)) {
						return true;
				}
				return false;
		}

		/**
		 * Get user friends requests.
		 *
		 * @param int|string $user User GUID
		 *
		 * @return array|false
		 */
		public function getFriendRequests($user = '') {
				if(isset($this->guid)) {
						$user = $this->guid;
				}
				//[E] Improve OssnUser method getFriendRequests #2217
				$vars = array(
						'from'   => 'ossn_relationships',
						'wheres' => array(
								OssnDatabase::wheres('relation_to', '=', $user, 'AND'),
								OssnDatabase::wheres('type', '=', 'friend:request'),
						),
				);
				$from = $this->select($vars, true);
				if(!is_object($from)) {
						return false;
				}

				$guids = array();
				foreach ($from as $fr) {
						if(!is_object($fr) || !isset($fr->relation_from)) {
								continue;
						}
						if(!$this->isFriend($user, $fr->relation_from)) {
								$guids[] = (int) $fr->relation_from;
						}
				}
				if(empty($guids)) {
						return false;
				}

				$loaded = $this->fetchUsersByGuids($guids);
				if(!$loaded) {
						return false;
				}

				$uss = array();
				foreach ($guids as $guid) {
						if(isset($loaded[$guid])) {
								$uss[] = $loaded[$guid];
						}
				}
				if(!empty($uss)) {
						return $uss;
				}
				return false;
		}

		/**
		 * Check if the user is friend with other or not.
		 *
		 * @return boolean
		 */
		public function isFriend($usera, $user2) {
				//Confirmed friendship needs to be based on the existance of a '1 to 2' AND a '2 to 1' relation #1442
				//Utilize the 4th argument of function that cross check $from - to, $to - from
				return ossn_relation_exists($usera, $user2, 'friend:request', true);
		}

		/**
		 * Get user friends.
		 *
		 * @return object
		 */
		public function getFriends($user = '', array $options = array()) {
				if(isset($this->guid)) {
						$user = $this->guid;
				}
				$guid = $user;
				//[B] Unaccepted friend appears in getFriends #2265
				//Added AND r2.relation_to = '{$guid}')
				$default = array(
						'joins'    => array(
								'JOIN ossn_relationships AS r1 ON r1.relation_to = u.guid AND r1.type = "friend:request"',
								'JOIN ossn_relationships AS r2 ON r2.relation_from = r1.relation_to AND r2.type = "friend:request"',
						),
						'wheres'   => array(
								//"(r1.relation_from = '{$guid}' AND r2.relation_to = '{$guid}')", //replace with loggedin user ID,
								OssnDatabase::wheres('r1.relation_from', '=', $guid),
								OssnDatabase::wheres('r2.relation_to', '=', $guid),
						),
						'distinct' => true,
				);
				//[B] OssnUser::getFriends([any wheres]) ignoring actual wheres resulting wrong result #2228
				if(isset($options['wheres'])) {
						if(is_array($options['wheres'])) {
								foreach ($options['wheres'] as $where) {
										$default['wheres'][] = $where;
								}
						} else {
								$default['wheres'][] = $options['wheres'];
						}
						unset($options['wheres']);
				}
				$vars = array_merge($default, $options);
				return $this->searchUsers($vars);
		}
		/**
		 * Send request to other user.
		 *
		 * @return boolean
		 */
		public function sendRequest($from, $to) {
				if($this->requestExists($from, $to)) {
						return false;
				}
				if(ossn_add_relation($from, $to, 'friend:request')) {
						return true;
				}
				return false;
		}

		/**
		 * Check if the request already sent or not.
		 *
		 * @param integer $from Relation from guid
		 * @param integer $user Relation to , user guid
		 *
		 * @return boolean
		 */
		public function requestExists($from, $user) {
				if(isset($this->guid)) {
						$user = $this->guid;
				}
				return ossn_relation_exists($from, $user, 'friend:request');
		}

		/**
		 * Delete friend from list
		 *
		 * @return boolean
		 */
		public function deleteFriend($from, $to) {
				if(empty($from) || empty($to)) {
						return false;
				}
				$group1 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('relation_from', '=', $from),
						OssnDatabase::wheres('relation_to', '=', $to),
						OssnDatabase::wheres('type', '=', 'friend:request'),
				));
				$group2 = OssnDatabase::wheresGroup('AND', array(
						OssnDatabase::wheres('relation_from', '=', $to),
						OssnDatabase::wheres('relation_to', '=', $from),
						OssnDatabase::wheres('type', '=', 'friend:request'),
				));
				// SQL Goal: ( (FROM=A AND TO=B AND TYPE=R) OR (FROM=B AND TO=A AND TYPE=R) )
				return $this->delete(array(
						'from'   => 'ossn_relationships',
						'wheres' => array(
								OssnDatabase::wheresGroup('OR', array(
										$group1,
										$group2,
								)),
						),
				));
		}

		/**
		 * Get site users.
		 *
		 * @param array $params A options values
		 *
		 * @note This method will be removed from Ossn v5
		 *
		 * @return array
		 */
		public function getSiteUsers($params = array()) {
				$default = array(
						'keyword' => false,
				);
				$vars = array_merge($default, $params);
				return $this->searchUsers($vars);
		}

		/**
		 * Update user last activity time
		 *
		 * @return boolean
		 */
		public function update_last_activity() {
				$user = ossn_loggedin_user();
				if($user) {
						$guid            = $user->guid;
						$params['table'] = 'ossn_users';
						$params['names'] = array(
								'last_activity',
						);
						$params['values'] = array(
								time(),
						);
						$params['wheres'] = array(
								"guid='{$guid}'",
						);
						if($guid > 0 && $this->update($params)) {
								return true;
						}
				}
				return false;
		}

		/**
		 * Count Total online site users.
		 *
		 * @return boolean
		 */
		public function online_total() {
				return count((array) $this->getOnline());
		}

		/**
		 * Get online site users.
		 *
		 * @params integer $intervals Seconds
		 *
		 * @return object
		 */
		public function getOnline($intervals = '100') {
				$time             = time();
				$params['from']   = 'ossn_users';
				$params['wheres'] = array(
						"last_activity > {$time} - {$intervals}",
				);
				$data = $this->select($params, true);
				if($data) {
						foreach ($data as $user) {
								$result[] = arrayObject((array) $user, get_class($this));
						}
						return $result;
				}
				return false;
		}
		/**
		 * Attach batched entity metadata onto already-fetched ossn_users rows.
		 *
		 * @param array|object|false $rows           Row(s) or stdClass row collection from ossn_users
		 * @param array              $requestedGuids Optional GUIDs to fill from cache if missing in $rows
		 *
		 * @return array|false Map of [guid => OssnUser] or false
		 */
		protected function attachUserEntitiesBatch($rows, array $requestedGuids = array()) {
				if(empty($rows)) {
						return false;
				}

				$normalizedRows = array();
				if(is_array($rows)) {
						$normalizedRows = $rows;
				} elseif(is_object($rows)) {
						if(isset($rows->guid)) {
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

				$rowsByGuid = array();
				foreach ($normalizedRows as $row) {
						if(!is_object($row) || !isset($row->guid)) {
								continue;
						}
						$guid = (int) $row->guid;
						if($guid <= 0) {
								continue;
						}
						$rowsByGuid[$guid] = $row;
				}

				if(empty($rowsByGuid)) {
						return false;
				}

				$cleanGuids = array();
				foreach ($requestedGuids as $guid) {
						$guid = (int) $guid;
						if($guid > 0) {
								$cleanGuids[$guid] = $guid;
						}
				}

				$usersByGuid = array();
				$missing     = array();

				$cache       = new OssnDynamicCaching();
				$cacheActive = $cache->isAvailableEnabled();
				$handler     = false;
				if($cacheActive) {
						$handler = $cache->handler();
				}

				foreach ($cleanGuids as $guid) {
						if(isset($rowsByGuid[$guid])) {
								continue;
						}
						if($cacheActive && is_object($handler)) {
								try {
										$cached = $handler->get("ossn_user_by_guid({$guid})");
										if(is_object($cached) || is_array($cached)) {
												$hydrated = $this->hydrate($cached);
												if(is_object($hydrated)) {
														$hydrated->data     = new stdClass();
														$usersByGuid[$guid] = $hydrated;
														continue;
												}
										}
								} catch (OssnDynamicCacheKeyNotExists $e) {
										// Cache miss.
								} catch (Exception $e) {
										// Ignore cache read errors.
								}
						}
						$missing[] = $guid;
				}

				$allGuids = array_values(array_unique(array_merge(array_keys($rowsByGuid), $missing)));
				if(empty($allGuids)) {
						if(empty($usersByGuid)) {
								return false;
						}
						return $usersByGuid;
				}

				$metaMap = $this->fetchMetadataBatched('user', $allGuids);

				foreach ($rowsByGuid as $guid => $row) {
						$record    = (array) $row;
						$firstName = '';
						if(isset($row->first_name)) {
								$firstName = $row->first_name;
						}
						$lastName = '';
						if(isset($row->last_name)) {
								$lastName = $row->last_name;
						}
						$record['fullname'] = "{$firstName} {$lastName}";

						if($metaMap && isset($metaMap[$guid]) && is_array($metaMap[$guid])) {
								foreach ($metaMap[$guid] as $subtype => $value) {
										$record[$subtype] = $value;
								}
						}

						$hydrated = $this->hydrate($record);
						if(is_object($hydrated)) {
								$hydrated->data     = new stdClass();
								$usersByGuid[$guid] = $hydrated;
						}

						if($cacheActive && is_object($handler)) {
								try {
										$handler->set("ossn_user_by_guid({$guid})", $record);
								} catch (Exception $e) {
										// Ignore cache write failures.
								}
						}
				}

				if(empty($usersByGuid)) {
						return false;
				}
				return $usersByGuid;
		}

		/**
		 * Search users using a keyword or entities_pairs
		 *
		 * @param array $params A valid options in format:
		 * 	  'keyword' 		=> A keyword to search users
		 *    'entities_pairs'  => A entities pairs options, must be array
		 *    'limit'			=> Result limit default, Default is 10 values
		 *    'count'			=> True if you wanted to count search items.
		 *	  'order_by'    	=> To show result in sepcific order. Default is Assending
		 *
		 * reutrn array|false;
		 *
		 */
		public function searchUsers(array $params = array()) {
				if(empty($params)) {
						return false;
				}
				$default = array(
						'keyword'        => false,
						'order_by'       => false,
						'distinct'       => false,
						'offset'         => input('offset', '', 1),
						'page_limit'     => ossn_call_hook('pagination', 'page_limit', false, 10),
						'count'          => false,
						'limit'          => false,
						'entities_pairs' => false,
				);

				$options = array_merge($default, $params);
				$wheres  = array();
				$params  = array();

				if($options['limit'] !== false && $options['limit'] != 0 && $options['page_limit'] != 0) {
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

				if(!empty($options['keyword'])) {
						$wheres[] = array(
								'connector' => 'OR',
								'group'     => array(
										array(
												'name'       => "CONCAT(u.first_name, ' ', u.last_name)",
												'comparator' => 'LIKE',
												'value'      => "%{$options['keyword']}%",
										),
										array(
												'name'       => 'u.username',
												'comparator' => 'LIKE',
												'value'      => "%{$options['keyword']}%",
										),
										array(
												'name'       => 'u.email',
												'comparator' => 'LIKE',
												'value'      => "%{$options['keyword']}%",
										),
								),
						);
				}

				if(isset($options['entities_pairs']) && is_array($options['entities_pairs'])) {
						foreach ($options['entities_pairs'] as $key => $pair) {
								$comparator = empty($pair['comparator']) ? '=' : $pair['comparator'];
								if(!empty($pair['name']) && isset($pair['value']) && !empty($comparator)) {
										$wheres[] = "e{$key}.type='user'";
										$wheres[] = "e{$key}.subtype='{$pair['name']}'";

										if(isset($pair['wheres']) && !empty($pair['wheres'])) {
												$wheres[] = str_replace('[this].', "emd{$key}.", $pair['wheres']);
										} else {
												$wheres[] = OssnDatabase::wheres("emd{$key}.value", $comparator, $pair['value']);
										}

										$params['joins'][] = "JOIN ossn_entities as e{$key} ON e{$key}.owner_guid=u.guid";
										$params['joins'][] = "JOIN ossn_entities_metadata as emd{$key} ON e{$key}.guid=emd{$key}.guid";
								}
						}
				}

				$wheres[] = 'u.time_created IS NOT NULL';
				if(isset($options['wheres']) && !empty($options['wheres'])) {
						if(!is_array($options['wheres'])) {
								$wheres[] = $options['wheres'];
						} else {
								foreach ($options['wheres'] as $witem) {
										$wheres[] = $witem;
								}
						}
				}
				if(isset($options['joins']) && !empty($options['joins']) && is_array($options['joins'])) {
						foreach ($options['joins'] as $jitem) {
								$params['joins'][] = $jitem;
						}
				}

				$distinct = '';
				if($options['distinct'] === true) {
						$distinct = 'DISTINCT ';
				}
				$params['from']   = 'ossn_users as u';
				$params['params'] = array(
						"{$distinct}u.*",
				);
				$params['order_by'] = $options['order_by'] ?: 'u.guid ASC';
				$params['limit']    = $options['limit'];

				if(isset($options['group_by']) && !empty($options['group_by'])) {
						$params['group_by'] = $options['group_by'];
				}
				if(isset($options['params']) && !empty($options['params'])) {
						$params['params'] = $options['params'];
				}
				$params['wheres'] = $wheres;

				if($options['count'] === true) {
						unset($params['params'], $params['limit'], $params['order_by']);
						$count           = $params;
						$count['params'] = array(
								"count({$distinct}u.guid) as total",
						);
						$row = $this->select($count, false);
						return isset($row->total) ? (int) $row->total : 0;
				}

				$users = $this->select($params, true);
				if(!$users) {
						return false;
				}

				$guids  = array();
				$result = array();
				foreach ($users as $user) {
						if(is_object($user) && isset($user->guid)) {
								$guids[] = (int) $user->guid;
						}
				}

				$loaded = $this->attachUserEntitiesBatch($users, $guids);
				if(!$loaded) {
						return false;
				}

				foreach ($guids as $guid) {
						if(isset($loaded[$guid])) {
								$result[] = ossn_call_hook('user', 'get', false, $loaded[$guid]);
						}
				}
				return !empty($result) ? $result : false;
		}

		/**
		 * Validate User Registration
		 *
		 * @return boolean
		 */
		public function ValidateRegistration($code) {
				$user_activation = $this->getUser();
				$guid            = $user_activation->guid;
				if($user_activation->activation == $code) {
						$params['table'] = 'ossn_users';
						$params['names'] = array(
								'activation',
						);
						$params['values'] = array(
								'',
						);
						$params['wheres'] = array(
								"guid='{$guid}'",
						);
						if($this->update($params)) {
								return true;
						}
				}
				return false;
		}

		/**
		 * View user icon url
		 *
		 * @return string
		 */
		public function iconURL() {
				$this->iconURLS = new stdClass();
				//[E] Default profile picture #1647
				if(!isset($this->icon_guid) || (isset($this->icon_guid) && empty($this->icon_guid))) {
						$this->icon_guid = false;
				}
				if(!isset($this->icon_time)) {
						$this->icon_time = false;
				}
				foreach (ossn_user_image_sizes() as $size => $dimensions) {
						$seo = md5($this->username . $size . $this->icon_time . $this->icon_guid);
						$url = ossn_site_url("avatar/{$this->username}/{$size}/{$seo}.jpeg");
						//[B] img js ossn_cache cause duplicate requests #1886
						$this->iconURLS->$size = ossn_add_cache_to_url($url);
				}
				return ossn_call_hook('user', 'icon:urls', $this, $this->iconURLS);
		}

		/**
		 * View user profile url
		 *
		 * @return string
		 */
		public function profileURL($extends = '') {
				$this->profileurl = ossn_site_url("u/{$this->username}") . $extends;
				return ossn_call_hook('user', 'profile:url', $this, $this->profileurl);
		}

		/**
		 * Send user reset password link
		 *
		 * @return boolean
		 */
		public function SendResetLogin() {
				self::initAttributes();
				$this->old_code   = $this->getParam('login:reset:code');
				$this->type       = 'user';
				$this->subtype    = 'login:reset:code';
				$this->owner_guid = $this->guid;

				$site_secret = ossn_site_settings('site_key');
				$code        = hash('sha256', time() . $this->guid . $site_secret . rand()) . ':' . time(); // reset-code issuance timestamp; 1h expiry enforced in resetpassword.php (issue #2655)
				if(!isset($this->{'login:reset:code'}) && empty($this->old_code)) {
						$this->value = $code;
						$this->add();
				} else {
						$this->value                      = $code;
						$this->data->{'login:reset:code'} = $this->value;
						$this->save();
				}
				$emailreset_url = ossn_site_url("resetlogin?user={$this->username}&c={$this->value}");
				$emailreset_url = ossn_call_hook('user', 'reset:login:url', $this, $emailreset_url);
				$sitename       = ossn_site_settings('site_name');

				$emailmessage = ossn_print('ossn:reset:password:body', array(
						$this->first_name,
						$emailreset_url,
						$sitename,
				));
				$emailsubject = ossn_print('ossn:reset:password:subject');
				if(!empty($this->value) && $this->notify->notifyUser($this->email, $emailsubject, $emailmessage)) {
						return true;
				}
				return false;
		}

		/**
		 * Reset user password
		 *
		 * @return boolean
		 */
		public function resetPassword($password) {
				if(!empty($password)) {
						$this->salt     = $this->generateSalt();
						$password       = $this->generate_password($password, $this->salt);
						$reset['table'] = 'ossn_users';
						$reset['names'] = array(
								'password',
								'salt',
						);
						$reset['values'] = array(
								$password,
								$this->salt,
						);
						$reset['wheres'] = array(
								"guid='{$this->guid}'",
						);
						if($this->update($reset)) {
								return true;
						}
				}
				return false;
		}

		/**
		 * Remove user reset code
		 *
		 * @return boolean
		 */
		public function deleteResetCode() {
				$this->type       = 'user';
				$this->subtype    = 'login:reset:code';
				$this->owner_guid = $this->guid;
				$code             = $this->get_entities();
				if($this->deleteEntity($code[0]->guid)) {
						return true;
				}
				return false;
		}

		/**
		 * Check if user is online or not
		 *
		 * @return boolean
		 */
		public function isOnline($intervals = 100) {
				if(isset($this->last_activity)) {
						$time = time();
						if($this->last_activity > $time - $intervals) {
								return true;
						}
				}
				return false;
		}

		/**
		 * Delete user from syste,
		 *
		 * @return boolean
		 */
		public function deleteUser() {
				self::initAttributes();
				if(!empty($this->guid) && !empty($this->username)) {
						$params['from']   = 'ossn_users';
						$params['wheres'] = array(
								"guid='{$this->guid}'",
						);
						if($this->delete($params)) {
								//delete user files
								$datadir = ossn_get_userdata("user/{$this->guid}/");

								if(is_dir($datadir)) {
										OssnFile::DeleteDir($datadir);
										//From of v2.0 DeleteDir delete directory also #138
										//rmdir($datadir);
								}
								//delete user entites also
								$this->deleteByOwnerGuid($this->guid, 'user');

								//delete annotations
								$this->OssnAnnotation->owner_guid = $this->guid;
								$this->OssnAnnotation->deleteAnnotationByOwner($this->guid);
								//trigger callback so other components can be notified when user deleted.

								//should delete relationships
								ossn_delete_user_relations($this);
								//invalidate cache
								$cache = new OssnDynamicCaching();
								if($cache->isAvailableEnabled()) {
										$cache->handler()->delete("ossn_user_by_username({$this->username})");
										$cache->handler()->delete("ossn_user_by_guid({$this->guid})");
										$cache->handler()->delete("ossn_user_by_email({$this->email})");
								}
								$vars['entity'] = $this;
								ossn_trigger_callback('user', 'delete', $vars);
								return true;
						}
				}
				return false;
		}
		/**
		 * Check if user is validated or not
		 *
		 * @return boolean
		 */
		public function isUserVALIDATED() {
				if(isset($this->activation) && empty($this->activation)) {
						return true;
				}
				return false;
		}
		/**
		 * Resend validation email to user
		 *
		 * @return boolean
		 */
		public function resendValidationEmail() {
				self::initAttributes();
				if(!$this->isUserVALIDATED()) {
						$link       = ossn_site_url("uservalidate/activate/{$this->guid}/{$this->activation}");
						$link       = ossn_call_hook('user', 'validation:email:url', $this, $link);
						$sitename   = ossn_site_settings('site_name');
						$activation = ossn_print('ossn:add:user:mail:body', array(
								$sitename,
								$link,
								ossn_site_url(),
						));
						$subject = ossn_print('ossn:add:user:mail:subject', array(
								$this->first_name,
								$sitename,
						));
						return $this->notify->notifyUser($this->email, $subject, $activation);
				}
				return false;
		}
		/**
		 * Get list of unvalidated users
		 *
		 * @return false|object
		 */
		public function getUnvalidatedUSERS($search = '', $count = false) {
				if($count) {
						$params['count'] = true;
				}
				if(empty($search)) {
						$params['wheres'] = array(
								"activation <> ''",
						);
				} else {
						$params['wheres'] = array(
								"activation <> ''",
								"CONCAT(first_name, ' ', last_name) LIKE '%$search%' AND activation <> '' OR
					 		 username LIKE '%$search%' AND activation <> '' OR email LIKE '%$search%' AND activation <> ''",
						);
				}
				$users = $this->searchUsers($params);
				if($users) {
						return $users;
				}
				return false;
		}
		/**
		 * Get a user last profile photo
		 *
		 * @return object|false
		 */
		public function getProfilePhoto() {
				//[E] Default profile picture #1647
				if(!empty($this->guid) && isset($this->icon_guid) && !empty($this->icon_guid)) {
						return ossn_get_file($this->icon_guid);
				}
				//fallback to old picture selection solution
				if(!empty($this->guid) && !isset($this->icon_guid)) {
						$this->owner_guid = $this->guid;
						$this->type       = 'user';
						$this->subtype    = 'file:profile:photo';
						$this->limit      = 1;
						$this->order_by   = 'guid DESC';
						$entity           = $this->get_entities();
						if(isset($entity[0])) {
								//save the icon_guid and move to new procedure #1647
								$user                  = ossn_user_by_guid($this->guid);
								$user->data->icon_guid = $entity[0]->guid;
								$user->save();

								return $entity[0];
						}
				}
				return false;
		}
		/**
		 * Get a user last coverphoto photo
		 *
		 * @return object|false
		 */
		public function getProfileCover() {
				//[E] Default cover picture #1647
				if(!empty($this->guid) && isset($this->cover_guid) && !empty($this->cover_guid)) {
						return ossn_get_file($this->cover_guid);
				}
				return false;
		}
		/**
		 * User logout
		 *
		 * @return void
		 */
		public static function Logout() {
				unset($_SESSION['OSSN_USER']);
				unset($_SESSION['_OSSN_USER_HASH']);
				$_SESSION['OSSN_USER']       = false;
				$_SESSION['_OSSN_USER_HASH'] = false;
				@session_destroy();
		}
		/**
		 * Get total users per month for each year
		 *



		 * @return object|false
		 * @access public
		 */
		public function countByYearMonth() {
				$wheres = array();
				$params = array();

				$last_year           = date('Y', strtotime('-1 year'));
				$timestamp_last_year = mktime(0, 0, 0, 1, 1, $last_year);

				$current_year = date('Y');
				//[B] New installation suddenly shows user empty graph (total by year) #2413
				$timestamp_current_year = mktime(0, 0, 0, 12, 31, $current_year);

				//[B] countByYears result in admin panel showing wrong years + limit query to 2 years #2320
				$wheres[] = "time_created > 0 AND time_created >= {$timestamp_last_year} AND time_created <= {$timestamp_current_year}";

				$params['from']   = 'ossn_users';
				$params['params'] = array(
						"DATE_FORMAT(FROM_UNIXTIME(time_created), '%Y') AS year",
						"DATE_FORMAT(FROM_UNIXTIME(time_created) , '%m') AS month",
						"DATE_FORMAT(FROM_UNIXTIME(time_created),'%Y%m') AS YM",
						'COUNT(guid) AS total',
				);
				$params['group_by'] = 'YEAR, MONTH, YM';
				$params['wheres']   = array(
						$this->constructWheres($wheres),
				);
				$data = $this->select($params, true);
				if($data) {
						return $data;
				}
				return false;
		}
		/**
		 * Get genders from database it will take time to fetch all
		 *
		 * @return array
		 */
		public function getGenders() {
				$params           = array();
				$params['params'] = array(
						'emd.value as gender',
				);
				$params['from'] = 'ossn_entities as e';

				$params['joins'] = array(
						'JOIN ossn_entities_metadata AS emd ON e.guid = emd.guid',
				);
				//[E] don't show empty value genders in graphs #1887
				$params['wheres'] = array(
						"e.type = 'user' AND e.subtype = 'gender' AND emd.value <> ''",
				);
				$params['group_by'] = 'gender';
				$genders            = $this->select($params, true);
				$lists              = array();
				if($genders) {
						foreach ($genders as $list) {
								$lists[] = $list->gender;
						}
				}
				return $lists;
		}
		/**
		 * Gender types
		 *
		 * @return object|false
		 * @access public
		 */
		public function genderTypes() {
				//why getting from database and scanning many rows
				//$gender = $this->getGenders();
				return ossn_call_hook('user', 'gender:types', $this, array(
						'male',
						'female',
						'other',
				));
		}
		/**
		 * Get total users per month for each year
		 *
		 * @return object|false
		 * @access public
		 */
		public function countByGender($gender = 'male') {
				if(empty($gender)) {
						return false;
				}
				$count = $this->select(array(
						'from'   => 'ossn_entities as e',
						'params' => array(
								'count(e.guid) as total',
						),
						'joins'  => array(
								// We only join metadata to filter the value
								'INNER JOIN ossn_entities_metadata as emd ON e.guid = emd.guid',
						),
						'wheres' => array(
								OssnDatabase::wheres('e.type', '=', 'user'),
								OssnDatabase::wheres('e.subtype', '=', 'gender'),
								OssnDatabase::wheres('emd.value', '=', $gender),
						),
				));
				if($count && isset($count->total)) {
						return $count->total;
				}
				return false;
		}

		/**
		 * Get online users by gender
		 *
		 * @param string $gender Gender type
		 * @param boolean $count true or false
		 * @param integer $intervals Seconds
		 *
		 * @return object|false
		 * @access public
		 */
		public function onlineByGender($gender = 'male', $count = false, $intervals = 100) {
				if(empty($gender) || !in_array($gender, $this->genderTypes())) {
						return false;
				}
				$time   = time();
				$params = array();
				$wheres = array();

				$params['joins'] = array();

				$params['params'] = array(
						'u.*, emd.value as gender',
				);
				$params['from'] = 'ossn_users as u';

				$wheres[] = OssnDatabase::wheres('e.type', '=', 'user');
				$wheres[] = OssnDatabase::wheres('e.subtype', '=', 'gender');
				$wheres[] = OssnDatabase::wheres('emd.value', '=', $gender);
				$wheres[] = OssnDatabase::wheres('u.last_activity', '>', $time - $intervals);

				$params['joins'][] = 'JOIN ossn_entities as e ON e.owner_guid=u.guid';
				$params['joins'][] = 'JOIN ossn_entities_metadata as emd ON emd.guid=e.guid';
				$params['wheres']  = $wheres;

				if($count) {
						$params['params'] = array(
								'count(*) as total',
						);
						$count = $this->select($params);
						return $count->total;
				}

				$users = $this->select($params, true);
				if($users) {
						foreach ($users as $user) {
								$result[] = arrayObject($user, get_class($this));
						}
						return $result;
				}
				return false;
		}
		/**
		 * Save a user entity
		 *
		 * @return boolean
		 */
		public function save() {
				if(!isset($this->guid) || empty($this->guid)) {
						return false;
				}
				//update basic data table
				if(empty($this->email) || empty($this->first_name) || empty($this->type)) {
						return false;
				}

				$params = array(
						'table'  => 'ossn_users',
						'wheres' => array(
								OssnDatabase::wheres('guid', '=', $this->guid),
						),
						'names'  => array(
								'first_name',
								'last_name',
								'email',
								'time_updated',
						),
						'values' => array(
								$this->first_name,
								$this->last_name,
								$this->email,
								time(),
						),
				);

				//storing type in different variable to avoid any security breach
				if(isset($this->new_type) && !empty($this->new_type)) {
						$params['names'][]  = 'type';
						$params['values'][] = $this->new_type;
				}

				//new password
				if(isset($this->new_password) && !empty($this->new_password) && $this->isPassword()) {
						if(isset($this->password_algorithm) && !empty($this->password_algorithm)) {
								$this->setPassAlgo($this->password_algorithm);
						}
						$salt     = $this->generateSalt();
						$password = $this->generate_password($this->new_password, $salt);

						$params['names'][]  = 'password';
						$params['values'][] = $password;

						$params['names'][]  = 'salt';
						$params['values'][] = $salt;
				}

				$this->owner_guid = $this->guid;
				$this->type       = 'user';

				//invalidate cache
				$cache = new OssnDynamicCaching();
				if($cache->isAvailableEnabled()) {
						$cache->handler()->delete("ossn_user_by_username({$this->username})");
						$cache->handler()->delete("ossn_user_by_guid({$this->guid})");
						$cache->handler()->delete("ossn_user_by_email({$this->old_email})");
				}
				if($this->update($params) && parent::save()) {
						//check if owner is loggedin user guid , if so update session
						$loggedin_user = ossn_loggedin_user();
						if($loggedin_user && $loggedin_user->guid == $this->guid) {
								$fresh_user = ossn_user_by_guid($this->guid);
								OssnSession::assign('OSSN_USER', $fresh_user);
						}
						//callback when user is saved
						//useful to find out when user is edited
						ossn_trigger_callback('user', 'save', array(
								'guid' => $this->guid,
						));
						return true;
				}
				return false;
		}

		/**
		 * Can Moderate
		 * Check if user can moderate the requested item or not
		 *
		 * @return boolean
		 */
		public function canModerate() {
				$allowed = false;
				if(isset($this->guid) && $this instanceof OssnUser) {
						if(($this->type == 'normal' && isset($this->can_moderate) && $this->can_moderate == 'yes') || $this->type == 'admin') {
								$allowed = true;
						}
				}
				return ossn_call_hook('user', 'can:moderate', $this, $allowed);
		}
		/**
		 * isAdmin
		 * Check if user is admin or not
		 *
		 * @return boolean
		 */
		public function isAdmin() {
				if(isset($this->guid) && $this->type == 'admin') {
						return true;
				}
				return false;
		}
		/**
		 * login the user based on given input (by username, email, guid)
		 *
		 * @param  int|string $user A username, email, guid
		 *
		 * @return boolean
		 */
		public static function setLogin($userid) {
				if(!empty($userid)) {
						$user = false;
						if(is_int($userid)) {
								$user = ossn_user_by_guid($userid);
						} elseif(filter_var($userid, FILTER_VALIDATE_EMAIL)) {
								$user = ossn_user_by_email($userid);
						} elseif(is_string($userid)) {
								$user = ossn_user_by_username($userid);
						}
						if($user) {
								$hash = hash_hmac('sha256', $user->guid . ':' . $user->password . ':' . $user->type, (string) $user->salt);

								unset($user->password);
								unset($user->salt);

								OssnSession::assign('OSSN_USER', $user);
								OssnSession::assign('_OSSN_USER_HASH', $hash);
								return true;
						}
				}
				return false;
		}
} //CLASS