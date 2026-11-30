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

define('__OSSN_VAULT__', ossn_route()->com . 'OssnVault/');
require_once __OSSN_VAULT__ . 'classes/OssnVault.php';

/**
 * Initialize the OssnVault component
 *
 * Registers component CSS/JS views, AJAX actions, newsfeed sidebar menu item,
 * page handler, and user deletion cleanup callback.
 *
 * @return void
 */
function ossn_vault_init() {
		ossn_extend_view('css/ossn.default', 'css/vault');
		ossn_extend_view('js/ossn.site', 'js/vault');

		if(ossn_isLoggedin()) {
				ossn_register_action('vault/setup', __OSSN_VAULT__ . 'actions/setup.php');
				ossn_register_action('vault/add', __OSSN_VAULT__ . 'actions/add.php');
				ossn_register_action('vault/edit', __OSSN_VAULT__ . 'actions/edit.php');
				ossn_register_action('vault/favorite', __OSSN_VAULT__ . 'actions/favorite.php');
				ossn_register_action('vault/delete', __OSSN_VAULT__ . 'actions/delete.php');
				ossn_register_action('vault/reset', __OSSN_VAULT__ . 'actions/reset.php');

				ossn_register_sections_menu('newsfeed', array(
						'name'    => 'vault',
						'text'    => ossn_print('ossnvault:menu'),
						'url'     => ossn_site_url('vault'),
						'section' => 'links',
						'icon'    => true,
				));
		}

		ossn_register_page('vault', 'ossn_vault_page_handler');
		ossn_register_callback('user', 'delete', 'ossn_vault_user_delete');
}

/**
 * Delete all vault items and vault verifier belonging to a user on account deletion
 *
 * @param string $callback Name of the callback ('user')
 * @param string $type     Callback event type ('delete')
 * @param array  $params   Callback parameters containing the deleted user entity
 *
 * @return void
 */
function ossn_vault_user_delete($callback, $type, $params) {
		if(!empty($params['entity']->guid)) {
				$vault = new OssnVault();
				$vault->resetVault($params['entity']->guid);
		}
}

/**
 * Page handler for the /vault route
 *
 * Renders the user's encrypted personal vault inside the contents page layout.
 *
 * @param array $pages URL segments passed to the page handler
 *
 * @return void
 */
function ossn_vault_page_handler($pages) {
		if(!ossn_isLoggedin()) {
				ossn_error_page();
		}
		$title    = ossn_print('ossnvault:title');
		$contents = array(
				'content' => ossn_plugin_view('vault/pages/vault'),
		);
		$content = ossn_set_page_layout('contents', $contents);
		echo ossn_view_page($title, $content);
}

ossn_register_callback('ossn', 'init', 'ossn_vault_init');
