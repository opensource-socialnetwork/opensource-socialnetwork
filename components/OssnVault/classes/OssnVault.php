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
class OssnVault extends OssnObject {
		/**
		 * Retrieve the user's vault metadata object (PBKDF2 salt and encrypted verifier)
		 *
		 * @param integer $owner_guid GUID of the vault owner
		 *
		 * @return OssnObject|boolean Vault config object if initialized, or false otherwise
		 */
		public function getVaultMeta($owner_guid) {
				$items = $this->searchObject(array(
						'owner_guid' => (int)$owner_guid,
						'type'       => 'user',
						'subtype'    => 'vaultMeta',
						'page_limit' => 1,
				));
				if($items && isset($items[0])) {
						return $items[0];
				}
				return false;
		}

		/**
		 * Initialize a user's zero-knowledge vault with a random salt and encrypted verifier
		 *
		 * The server never receives the user's PIN/Master Password—only the PBKDF2 salt
		 * and an AES-256-GCM encrypted verification token generated in the browser.
		 *
		 * @param integer $owner_guid GUID of the vault owner
		 * @param string  $salt       Base64-encoded random 16-byte PBKDF2 salt
		 * @param string  $verifier   Base64-encoded AES-GCM ciphertext of the known check string
		 * @param string  $iv         Base64-encoded 12-byte initialization vector
		 *
		 * @return boolean True on success, or false on failure
		 */
		public function setupVault($owner_guid, $salt, $verifier, $iv) {
				if(empty($owner_guid) || empty($salt) || empty($verifier) || empty($iv)) {
						return false;
				}
				if($this->getVaultMeta($owner_guid)) {
						return false;
				}
				$this->owner_guid     = (int)$owner_guid;
				$this->type           = 'user';
				$this->subtype        = 'vaultMeta';
				$this->title          = 'vault_config';
				$this->description    = $verifier;
				$this->data->salt     = $salt;
				$this->data->iv       = $iv;

				return (bool)$this->addObject();
		}

		/**
		 * Normalize a comma-separated list of user-defined tag pills
		 *
		 * @param string $raw_tags Comma-separated tags submitted by the user
		 *
		 * @return string Clean, deduplicated comma-separated lowercase tags
		 */
		protected function sanitizeTags($raw_tags) {
				if(empty($raw_tags)) {
						return '';
				}
				$decoded = html_entity_decode((string)$raw_tags, ENT_QUOTES, 'UTF-8');
				$parts   = explode(',', $decoded);
				$clean   = array();
				foreach($parts as $part) {
						$tag = trim($part);
						$tag = preg_replace('/[^a-zA-Z0-9_\-\s]/', '', $tag);
						$tag = mb_substr($tag, 0, 24, 'UTF-8');
						if($tag !== '') {
								$key         = mb_strtolower($tag, 'UTF-8');
								$clean[$key] = $tag;
						}
						if(count($clean) >= 8) {
								break;
						}
				}
				return implode(',', array_values($clean));
		}

		/**
		 * Add a new encrypted vault entry
		 *
		 * Title, username, and tags remain plain text for local search and pill filtering,
		 * while secret and description store client-side AES-256-GCM ciphertext.
		 *
		 * @param integer $owner_guid  GUID of the vault owner
		 * @param string  $title       Service or item title (plain text)
		 * @param string  $username    Optional username, email, or URL (plain text)
		 * @param string  $secret      AES-256-GCM encrypted password/PIN/key ciphertext
		 * @param string  $secret_iv   Base64 IV used to encrypt the secret
		 * @param string  $description Optional AES-256-GCM encrypted additional details ciphertext
		 * @param string  $desc_iv     Optional Base64 IV used to encrypt the description
		 * @param string  $tags        Optional comma-separated custom tag pills
		 *
		 * @return integer|boolean Newly created vault item GUID on success, or false on failure
		 */
		public function addItem($owner_guid, $title, $username, $secret, $secret_iv, $description = '', $desc_iv = '', $tags = '') {
				if(empty($owner_guid) || empty($title) || empty($secret) || empty($secret_iv)) {
						return false;
				}
				$this->owner_guid        = (int)$owner_guid;
				$this->type              = 'user';
				$this->subtype           = 'vaultItem';
				$this->title             = $title;
				$this->description       = $description;
				$this->data->username    = $username;
				$this->data->secret      = $secret;
				$this->data->secret_iv   = $secret_iv;
				$this->data->desc_iv     = $desc_iv;
				$this->data->tags        = $this->sanitizeTags($tags);
				$this->data->is_favorite = '0';

				if($this->addObject()) {
						return $this->getObjectId();
				}
				return false;
		}

		/**
		 * Update an existing encrypted vault entry owned by the specified user
		 *
		 * @param integer $guid        GUID of the vaultItem object
		 * @param integer $owner_guid  GUID of the vault owner
		 * @param string  $title       Updated service or item title
		 * @param string  $username    Updated username, email, or URL
		 * @param string  $secret      Updated AES-256-GCM encrypted secret ciphertext
		 * @param string  $secret_iv   Updated Base64 IV for the secret
		 * @param string  $description Updated AES-256-GCM encrypted additional details ciphertext
		 * @param string  $desc_iv     Updated Base64 IV for the description
		 * @param string  $tags        Updated comma-separated custom tag pills
		 *
		 * @return boolean True on success, or false on failure
		 */
		public function editItem($guid, $owner_guid, $title, $username, $secret, $secret_iv, $description = '', $desc_iv = '', $tags = '') {
				if(empty($guid) || empty($owner_guid) || empty($title) || empty($secret) || empty($secret_iv)) {
						return false;
				}
				$item = ossn_get_object((int)$guid);
				if(!$item || $item->subtype !== 'vaultItem' || (int)$item->owner_guid !== (int)$owner_guid) {
						return false;
				}
				$item->title           = $title;
				$item->description     = $description;
				$item->data->username  = $username;
				$item->data->secret    = $secret;
				$item->data->secret_iv = $secret_iv;
				$item->data->desc_iv   = $desc_iv;
				$item->data->tags      = $this->sanitizeTags($tags);

				return $item->save();
		}

		/**
		 * Retrieve all vault items belonging to a user, sorted with favorites first then alphabetically
		 *
		 * @param integer $owner_guid GUID of the vault owner
		 *
		 * @return array|boolean Array of OssnObject instances, or false if empty
		 */
		public function getUserItems($owner_guid) {
				$items = $this->searchObject(array(
						'owner_guid' => (int)$owner_guid,
						'type'       => 'user',
						'subtype'    => 'vaultItem',
						'page_limit' => false,
						'order_by'   => 'o.title ASC',
				));
				if(!$items) {
						return false;
				}
				usort($items, function($a, $b) {
						$fa = ($a->is_favorite == '1') ? 0 : 1;
						$fb = ($b->is_favorite == '1') ? 0 : 1;
						if($fa !== $fb) {
								return $fa <=> $fb;
						}
						return strcasecmp($a->title, $b->title);
				});
				return $items;
		}

		/**
		 * Toggle the favorite status ('0' or '1') of a vault item
		 *
		 * @param integer $guid       GUID of the vaultItem object
		 * @param integer $owner_guid GUID of the vault owner
		 *
		 * @return string|boolean New favorite status ('0' or '1') on success, or false on failure
		 */
		public function toggleFavorite($guid, $owner_guid) {
				$item = ossn_get_object((int)$guid);
				if(!$item || $item->subtype !== 'vaultItem' || (int)$item->owner_guid !== (int)$owner_guid) {
						return false;
				}
				$new_status               = ($item->is_favorite == '1') ? '0' : '1';
				$item->data->is_favorite  = $new_status;
				if($item->save()) {
						return $new_status;
				}
				return false;
		}

		/**
		 * Delete a single vault item owned by the specified user
		 *
		 * @param integer $guid       GUID of the vaultItem object
		 * @param integer $owner_guid GUID of the vault owner
		 *
		 * @return boolean True on success, or false on failure
		 */
		public function deleteItem($guid, $owner_guid) {
				$item = ossn_get_object((int)$guid);
				if(!$item || $item->subtype !== 'vaultItem' || (int)$item->owner_guid !== (int)$owner_guid) {
						return false;
				}
				return $item->deleteObject();
		}

		/**
		 * Completely reset a user's vault (deletes all vaultItem entries and vaultMeta config)
		 *
		 * @param integer $owner_guid GUID of the vault owner
		 *
		 * @return boolean True once reset completes
		 */
		public function resetVault($owner_guid) {
				$items = $this->getUserItems($owner_guid);
				if($items) {
						foreach($items as $item) {
								$item->deleteObject();
						}
				}
				$meta = $this->getVaultMeta($owner_guid);
				if($meta) {
						$meta->deleteObject();
				}
				return true;
		}
}
