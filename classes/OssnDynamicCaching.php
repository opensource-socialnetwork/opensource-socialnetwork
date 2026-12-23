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
class OssnDynamicCaching {
		// Holds dynamic cache configuration returned by ossn_dynamic_cache_settings().
		protected $settings;

		/**
		 * Initialize dynamic cache settings.
		 *
		 * @return void
		 */
		public function __construct() {
				// Load status, backend type, host, port, and credentials from core helper.
				$this->settings = ossn_dynamic_cache_settings();
		}

		/**
		 * Check whether dynamic caching is enabled and its backend extension is loaded.
		 *
		 * @return boolean
		 */
		public function isAvailableEnabled() {
				// Bail out early if settings are missing, not an array, or cache is disabled.
				if(!is_array($this->settings) || !isset($this->settings['status']) || $this->settings['status'] != 'enabled') {
						return false;
				}
				// Require an explicit backend type before instantiating a driver.
				if(!isset($this->settings['type'])) {
						return false;
				}
				// Probe Memcached extension availability with default TTL.
				if($this->settings['type'] == 'memcached') {
						$memcached = new OssnMemcached(300, $this->settings);
						return $memcached->isAvailable();
				}
				// Probe Redis extension availability with default TTL.
				if($this->settings['type'] == 'redis') {
						$redis = new OssnRedis(300, $this->settings);
						return $redis->isAvailable();
				}
				// Unsupported backend type.
				return false;
		}

		/**
		 * Constructor
		 *
		 * @param int $ttl Time to live for the cached variable in seconds. Default 5 minutes (300 seconds)
		 *
		 * return void
		 */
		public function handler($ttl = 300) {
				// Default to false so hooks still receive a defined value when disabled.
				$handler = false;
				// Instantiate only when dynamic caching is explicitly enabled.
				if(is_array($this->settings) && isset($this->settings['status']) && $this->settings['status'] == 'enabled') {
						// Build Redis cache handler when configured.
						if(isset($this->settings['type']) && $this->settings['type'] == 'redis') {
								$handler = new OssnRedis($ttl, $this->settings);
						}
						// Build Memcached cache handler when configured.
						if(isset($this->settings['type']) && $this->settings['type'] == 'memcached') {
								$handler = new OssnMemcached($ttl, $this->settings);
						}
				}
				// Allow listeners to replace or wrap the cache handler.
				$default = ossn_call_hook('ossn', 'handler:dynamic:caching', $ttl, $handler);
				return $default;
		}
} //class