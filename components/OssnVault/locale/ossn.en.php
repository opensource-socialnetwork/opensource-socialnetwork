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
$en = array(
		'ossnvault:menu'                 => 'Vault',
		'ossnvault:title'                => 'Vault',
		'ossnvault:subtitle:items'       => 'items',
		'ossnvault:subtitle:encrypted'   => 'End-to-end browser encrypted (AES-256)',
		'ossnvault:privacy:badge'        => 'Zero-Knowledge Encrypted',
		'ossnvault:privacy:note:setup'   =>
		'Your secrets are encrypted directly in your browser using AES-256 before saving. Your Vault PIN never leaves your device—meaning neither the site administrator nor server staff can view your entries. Please keep a safe copy of your PIN, as forgotten PINs cannot be reset without clearing the vault.',
		'ossnvault:privacy:note:unlock'  => 'Protected with client-side AES-256 encryption. Your Vault PIN is processed locally in your browser and is never transmitted to or stored on the server.',
		'ossnvault:privacy:note:banner'  => 'Client-side AES-256 encryption is active — secrets and notes are decrypted only in your browser.',
		'ossnvault:setup:heading'        => 'Create Your Vault PIN / Passphrase',
		'ossnvault:setup:subheading'     => 'Choose a personal PIN or passphrase (at least 4 characters) to lock and encrypt your vault.',
		'ossnvault:setup:pin'            => 'Enter Vault PIN or Passphrase',
		'ossnvault:setup:confirm'        => 'Confirm Vault PIN or Passphrase',
		'ossnvault:setup:btn'            => 'Create & Unlock Vault',
		'ossnvault:setup:mismatch'       => 'PINs do not match. Please enter the same PIN in both fields.',
		'ossnvault:setup:short'          => 'Please enter at least 4 characters for your Vault PIN.',
		'ossnvault:setup:error'          => 'Unable to initialize vault.',
		'ossnvault:unlock:heading'       => 'Vault Locked',
		'ossnvault:unlock:subheading'    => 'Enter your Vault PIN or passphrase to decrypt and view your saved entries.',
		'ossnvault:unlock:pin'           => 'Enter Vault PIN or Passphrase',
		'ossnvault:unlock:btn'           => 'Unlock Vault',
		'ossnvault:unlock:wrong'         => 'Incorrect Vault PIN. Please try again.',
		'ossnvault:https:warning'        => 'Web Crypto API requires a secure HTTPS connection (or localhost) to encrypt and decrypt vault items.',
		'ossnvault:lock'                 => 'Lock',
		'ossnvault:export'               => 'Export CSV',
		'ossnvault:export:confirm'       => 'Your vault items will be decrypted locally in your browser and downloaded as a plain-text CSV file. Store the file securely and remove it when finished. Continue?',
		'ossnvault:add:toggle'           => 'New Item',
		'ossnvault:add'                  => 'Save to Vault',
		'ossnvault:title:placeholder'    => 'Title / Service Name * (e.g. Gmail, Server Root)',
		'ossnvault:username:placeholder' => 'Username, Email, or URL (optional)',
		'ossnvault:secret:placeholder'   => 'Password, PIN, or Secret Key *',
		'ossnvault:tags:placeholder'     => 'Tags (type and press Enter or comma, e.g. work, banking, 2fa)',
		'ossnvault:note:placeholder'     => 'Additional details, recovery codes, or security notes (encrypted, optional)...',
		'ossnvault:generate'             => 'Generate Strong Password',
		'ossnvault:search:placeholder'   => 'Search by title, username, or tag...',
		'ossnvault:filter:all'           => 'All',
		'ossnvault:filter:favorites'     => 'Favorites',
		'ossnvault:copy:secret'          => 'Copy Password',
		'ossnvault:copy:username'        => 'Copy Username',
		'ossnvault:copied'               => 'Copied!',
		'ossnvault:reveal'               => 'Reveal',
		'ossnvault:hide'                 => 'Hide',
		'ossnvault:has:notes'            => 'Encrypted notes',
		'ossnvault:favorite'             => 'Favorite',
		'ossnvault:edit'                 => 'Edit',
		'ossnvault:save'                 => 'Save Changes',
		'ossnvault:cancel'               => 'Cancel',
		'ossnvault:delete'               => 'Delete',
		'ossnvault:reset:link'           => 'Forgot PIN? Reset & Clear Vault',
		'ossnvault:reset:confirm'        => 'This will permanently delete all encrypted items in your vault so you can set a new PIN. Continue?',
		'ossnvault:empty'                => 'Your vault is empty. Click "New Item" above to store your first encrypted entry.',
		'ossnvault:add:error'            => 'Could not save item. Please enter a title and secret.',
		'ossnvault:edit:error'           => 'Could not update item.',
		'ossnvault:delete:error'         => 'Could not delete item.',
		'ossnvault:reset:title'          => 'Reset & Clear Vault?',
		'ossnvault:reset:confirm:btn'    => 'Yes, Reset Vault',
		'ossnvault:export:title'         => 'Export Unencrypted CSV?',
		'ossnvault:export:confirm:btn'   => 'Download CSV',
);
ossn_register_languages('en', $en);