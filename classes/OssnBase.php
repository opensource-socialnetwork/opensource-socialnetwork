<?php
/**
 *  Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
class OssnBase extends OssnSession {
		/**
		 * Get guid.
		 *
		 * @return false|int;
		 */
		public function getGUID() {
				if(isset($this->guid)) {
						return $this->guid;
				}
				return false;
		}
		/**
		 * Get Id.
		 *
		 * @return false|int;
		 */
		public function getID() {
				if(isset($this->id)) {
						return $this->id;
				}
				return false;
		}
		/**
		 * Get a parameter from object
		 *
		 * @param string $param
		 *
		 * @return string;
		 */
		public function getParam($param) {
				if(isset($this->$param)) {
						return $this->$param;
				}
				return false;
		}
		/**
		 * isParam
		 *
		 * @param string $param
		 *
		 * @return string;
		 */
		public function isParam($param) {
				if(!empty($param) && isset($this->$param)) {
						return true;
				}
				return false;
		}
		/**
		 * Hydrate an object instance from a database row and optional metadata.
		 *
		 * Keeps single-item lookups and batched list queries consistent without
		 * duplicating property assignment across subclasses.
		 *
		 * @param object|array $row      Base row from database query.
		 * @param array        $metadata Map of [subtype => value] metadata entries.
		 *
		 * @return static|false Hydrated instance on valid input, or false if empty/invalid.
		 */
		protected function hydrate($row, array $metadata = array()) {
				if(is_object($row)) {
						$items = (array) $row;
				} elseif(is_array($row)) {
						$items = $row;
				} else {
						return false;
				}
				if(empty($items)) {
						return false;
				}

				$instance = new static();

				// Assign base columns while stripping null-byte prefixes from private/protected casts.
				foreach ($items as $key => $value) {
						if($key === '' || is_int($key)) {
								continue;
						}
						if($key !== '' && $key[0] === "\0") {
								$parts = explode("\0", $key);
								$key   = end($parts);
						}
						$instance->{$key} = $value;
				}

				// Merge entity metadata without clobbering existing properties on the instance.
				foreach ($metadata as $subtype => $value) {
						if($subtype === '') {
								continue;
						}
						if(!property_exists($instance, $subtype)) {
								$instance->{$subtype} = $value;
						}
				}

				return $instance;
		}
		/**
		 * Allow the method register
		 *
		 * @note this is for Ossn > v4.4 , and this is in testing phase,
		 * and is not recomended to use for production until you know what is going on.
		 *
		 * @param string $method Name of method
		 * @param array  $args A arguments
		 *
		 * @return mixed|boolean|string|init|float|resource
		 */
		public function __call($method, $args) {
				$name = get_class($this);
				if(!ossn_is_hook('ossn/class/register/method', "{$name}:{$method}")) {
						throw new exception("Call to undefined method {$name}:{$method}");
				}
				$hooked = ossn_call_hook('ossn/class/register/method', "{$name}:{$method}", $args, $this);
				if($hooked->params == false && !empty($args)) {
						throw new exception("Function expects no arguments, but arguments are supplied {$name}:{$method}({args})");
				}
				return $hooked->return;
		}
} //CLASS