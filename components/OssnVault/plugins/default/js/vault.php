/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
$(document).ready(function() {
		var $app = $('#ossnv-app');
		if(!$app.length) {
				return;
		}

		var VERIFIER_PLAINTEXT = 'OSSN_VAULT_VERIFIED_V1';
		var cryptoKey = null;
		var sessionStorageKey = 'ossnv_key_' + $app.data('user');

		/* ---------- Web Crypto Helpers (PBKDF2 + AES-256-GCM) ---------- */
		function hasWebCrypto() {
				return !!(window.crypto && window.crypto.subtle);
		}

		function bufToB64(buf) {
				var bytes = new Uint8Array(buf);
				var bin   = '';
				for(var i = 0; i < bytes.byteLength; i++) {
						bin += String.fromCharCode(bytes[i]);
				}
				return window.btoa(bin);
		}

		function b64ToBuf(b64) {
				var bin   = window.atob(b64);
				var bytes = new Uint8Array(bin.length);
				for(var i = 0; i < bin.length; i++) {
						bytes[i] = bin.charCodeAt(i);
				}
				return bytes.buffer;
		}

		function deriveKeyFromPin(pin, saltB64) {
				var enc = new TextEncoder();
				return window.crypto.subtle.importKey(
						'raw',
						enc.encode(pin),
						{ name: 'PBKDF2' },
						false,
						['deriveKey']
				).then(function(baseKey) {
						return window.crypto.subtle.deriveKey(
								{
										name: 'PBKDF2',
										salt: b64ToBuf(saltB64),
										iterations: 150000,
										hash: 'SHA-256'
								},
								baseKey,
								{ name: 'AES-GCM', length: 256 },
								true,
								['encrypt', 'decrypt']
						);
				});
		}

		function encryptText(plainText, keyObj) {
				var iv  = window.crypto.getRandomValues(new Uint8Array(12));
				var enc = new TextEncoder();
				return window.crypto.subtle.encrypt(
						{ name: 'AES-GCM', iv: iv },
						keyObj,
						enc.encode(plainText)
				).then(function(cipherBuf) {
						return {
								cipher: bufToB64(cipherBuf),
								iv: bufToB64(iv.buffer)
						};
				});
		}

		function decryptText(cipherB64, ivB64, keyObj) {
				var dec = new TextDecoder();
				return window.crypto.subtle.decrypt(
						{ name: 'AES-GCM', iv: b64ToBuf(ivB64) },
						keyObj,
						b64ToBuf(cipherB64)
				).then(function(plainBuf) {
						return dec.decode(plainBuf);
				});
		}

		function saveKeyToSession(keyObj) {
				window.crypto.subtle.exportKey('jwk', keyObj).then(function(jwk) {
						try {
								sessionStorage.setItem(sessionStorageKey, JSON.stringify(jwk));
						} catch(e) {}
				});
		}

		function restoreKeyFromSession() {
				var raw = null;
				try {
						raw = sessionStorage.getItem(sessionStorageKey);
				} catch(e) {}
				if(!raw) {
						return Promise.resolve(null);
				}
				try {
						var jwk = JSON.parse(raw);
						return window.crypto.subtle.importKey(
								'jwk',
								jwk,
								{ name: 'AES-GCM', length: 256 },
								true,
								['encrypt', 'decrypt']
						);
				} catch(e) {
						return Promise.resolve(null);
				}
		}

		/* ---------- Tag Pill & UI Helpers ---------- */
		function getTagColorClass(tag) {
				var str  = (tag || '').toLowerCase();
				var hash = 0;
				for(var i = 0; i < str.length; i++) {
						hash = ((hash << 5) - hash) + str.charCodeAt(i);
						hash |= 0;
				}
				return 'ossnv-tag-c' + (Math.abs(hash) % 8);
		}

		function styleAllTagPills() {
				$('.ossnv-tag-pill').each(function() {
						var tag = $(this).attr('data-tag') || $(this).text().replace(/^#/, '');
						$(this).addClass(getTagColorClass(tag));
				});
		}
		styleAllTagPills();

		function initTagInput($box) {
				var $chips = $box.find('.ossnv-tag-chips');
				var $input = $box.find('.ossnv-tag-raw-input');

				function addChip(raw) {
						var clean = (raw || '').replace(/[^a-zA-Z0-9_\-\s]/g, '').trim().substring(0, 24);
						if(!clean) {
								return;
						}
						var exists = false;
						$chips.find('.ossnv-tag-pill').each(function() {
								if($(this).attr('data-tag').toLowerCase() === clean.toLowerCase()) {
										exists = true;
								}
						});
						if(exists || $chips.find('.ossnv-tag-pill').length >= 8) {
								return;
						}
						var colorCls = getTagColorClass(clean);
						var $pill    = $('<span class="ossnv-tag-pill ' + colorCls + '" data-tag="' + clean + '">#' + clean + ' <span class="ossnv-tag-remove">&times;</span></span>');
						$chips.append($pill);
				}

				$input.on('keydown', function(e) {
						if(e.key === 'Enter' || e.key === ',') {
								e.preventDefault();
								addChip($input.val());
								$input.val('');
						} else if(e.key === 'Backspace' && !$input.val()) {
								$chips.find('.ossnv-tag-pill').last().remove();
						}
				});

				$input.on('blur', function() {
						if($input.val().trim()) {
								addChip($input.val());
								$input.val('');
						}
				});

				$box.on('click', '.ossnv-tag-remove', function() {
						$(this).closest('.ossnv-tag-pill').remove();
				});

				$box.on('click', function(e) {
						if(e.target === this) {
								$input.focus();
						}
				});

				return {
						getTags: function() {
								if($input.val().trim()) {
										addChip($input.val());
										$input.val('');
								}
								var list = [];
								$chips.find('.ossnv-tag-pill').each(function() {
										list.push($(this).attr('data-tag'));
								});
								return list.join(',');
						},
						setTags: function(csv) {
								$chips.empty();
								$input.val('');
								if(csv) {
										csv.split(',').forEach(function(t) {
												addChip(t);
										});
								}
						}
				};
		}

		var addTagCtrl = initTagInput($('#ossnv-add-tag-box'));

		function generateStrongPassword(len) {
				var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*_-+=?';
				var arr   = new Uint32Array(len || 16);
				window.crypto.getRandomValues(arr);
				var out = '';
				for(var i = 0; i < arr.length; i++) {
						out += chars[arr[i] % chars.length];
				}
				return out;
		}

		function getInitials(title) {
				var txt = $('<div>').html(title || '').text().trim();
				return txt.substring(0, 2).toUpperCase();
		}

		function decodeHtml(str) {
				return $('<div>').html(str || '').text();
		}

		function enterUnlockedState(keyObj) {
				cryptoKey = keyObj;
				saveKeyToSession(keyObj);
				$('#ossnv-setup-view, #ossnv-unlock-view').addClass('d-none');
				$('#ossnv-workspace, #ossnv-unlocked-controls').removeClass('d-none');
		}

		function lockVault() {
				cryptoKey = null;
				try {
						sessionStorage.removeItem(sessionStorageKey);
				} catch(e) {}
				$('.ossnv-secret-plain').text('').addClass('d-none');
				$('.ossnv-secret-mask').removeClass('d-none');
				$('.ossnv-notes-revealed').text('').addClass('d-none');
				$('.ossnv-reveal-btn i').attr('class', 'fa fa-eye');
				$('#ossnv-export-panel').addClass('d-none');
				$('#ossnv-workspace, #ossnv-unlocked-controls').addClass('d-none');
				$('#ossnv-unlock-pin').val('');
				$('#ossnv-unlock-alert').addClass('d-none');
				$('#ossnv-reset-panel').addClass('d-none');
				$('#ossnv-reset-toggle').removeClass('d-none');
				$('#ossnv-unlock-view').removeClass('d-none');
		}

		function rebuildTagFilterBar() {
				var activeFilter = $('.ossnv-filter.active').attr('data-filter') || 'all';
				var tagMap       = {};

				$('#ossnv-list .ossnv-item').each(function() {
						var raw = $(this).find('.ossnv-raw-tags').text();
						if(raw) {
								raw.split(',').forEach(function(t) {
										var clean = t.trim();
										if(clean) {
												tagMap[clean.toLowerCase()] = clean;
										}
								});
						}
				});

				var $wrap = $('#ossnv-dynamic-tag-filters');
				$wrap.empty();
				Object.keys(tagMap).forEach(function(k) {
						var label    = tagMap[k];
						var filterId = 'tag:' + k;
						var isActive = (activeFilter === filterId) ? ' active' : '';
						$wrap.append(
								'<button type="button" class="ossnv-tag-pill ossnv-filter ' + getTagColorClass(label) + isActive + '" data-filter="' + filterId + '" data-tag="' + label + '">#' + label + '</button>'
						);
				});
		}

		function syncCounters() {
				var total = $('#ossnv-list .ossnv-item').length;
				$('#ossnv-total-stat').text(total);

				if(total > 0) {
						$('#ossnv-export-btn').removeClass('d-none');
				} else {
						$('#ossnv-export-btn').addClass('d-none');
						$('#ossnv-export-panel').addClass('d-none');
						$('#ossnv-list').html(
								'<div class="ossnv-empty" id="ossnv-empty">' +
								'<div class="ossnv-empty-icon"><i class="fa fa-shield"></i></div>' +
								'<p class="mb-0">' + Ossn.Print('ossnvault:empty') + '</p>' +
								'</div>'
						);
				}
				rebuildTagFilterBar();
		}

		function applyFilters() {
				var filter = $('.ossnv-filter.active').attr('data-filter') || 'all';
				var query  = ($('#ossnv-search').val() || '').toLowerCase().trim();

				$('.ossnv-item').each(function() {
						var $item = $(this);
						var isFav = $item.attr('data-favorite') === '1';
						var tags  = ($item.attr('data-tags') || '').split(',').map(function(s) {
								return s.trim();
						});

						var filterMatch = (filter === 'all') ||
								(filter === 'favorites' && isFav) ||
								(filter.indexOf('tag:') === 0 && tags.indexOf(filter.substring(4)) !== -1);

						var hay = (
								$item.find('.ossnv-raw-title').text() + ' ' +
								$item.find('.ossnv-raw-username').text() + ' ' +
								$item.find('.ossnv-raw-tags').text()
						).toLowerCase();

						var searchMatch = !query || hay.indexOf(query) !== -1;

						if(filterMatch && searchMatch) {
								$item.show();
						} else {
								$item.hide();
						}
				});
		}

		function buildTagsHtml(tagsCsv) {
				if(!tagsCsv) {
						return '';
				}
				var html = '';
				tagsCsv.split(',').forEach(function(t) {
						var clean = t.trim();
						if(clean) {
								html += '<span class="ossnv-tag-pill ossnv-item-tag ' + getTagColorClass(clean) + '" data-tag="' + clean + '">#' + clean + '</span>';
						}
				});
				return html;
		}

		function buildItemHtml(res) {
				var tagsCsv  = res.tags || '';
				var hasNotes = !!(res.description && res.desc_iv);
				var noteBadge = hasNotes
						? '<span class="ossnv-note-indicator"><i class="fa fa-file-text-o me-1"></i>' + Ossn.Print('ossnvault:has:notes') + '</span>'
						: '';

				var userHtml = res.username
						? '<span class="ossnv-username-wrap"><i class="fa fa-user-o me-1"></i><span class="ossnv-username-text">' + res.username + '</span>' +
						  '<button type="button" class="ossnv-mini-copy ossnv-copy-user" title="' + Ossn.Print('ossnvault:copy:username') + '"><i class="fa fa-clone"></i></button></span>'
						: '';

				return '<div class="ossnv-item" data-guid="' + res.guid + '" data-favorite="0" data-tags="' + tagsCsv.toLowerCase() + '">' +
						'<div class="ossnv-raw-title d-none">' + res.title + '</div>' +
						'<div class="ossnv-raw-username d-none">' + (res.username || '') + '</div>' +
						'<div class="ossnv-raw-secret d-none">' + res.secret + '</div>' +
						'<div class="ossnv-raw-secret-iv d-none">' + res.secret_iv + '</div>' +
						'<div class="ossnv-raw-desc d-none">' + (res.description || '') + '</div>' +
						'<div class="ossnv-raw-desc-iv d-none">' + (res.desc_iv || '') + '</div>' +
						'<div class="ossnv-raw-tags d-none">' + tagsCsv + '</div>' +
						'<div class="ossnv-avatar">' + getInitials(res.title) + '</div>' +
						'<div class="ossnv-item-body">' +
						'<div class="ossnv-item-top">' +
						'<span class="ossnv-item-title">' + res.title + '</span>' +
						buildTagsHtml(tagsCsv) +
						noteBadge +
						'</div>' +
						'<div class="ossnv-meta">' +
						userHtml +
						'<span class="ossnv-secret-preview"><i class="fa fa-key me-1"></i>' +
						'<span class="ossnv-secret-mask">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>' +
						'<span class="ossnv-secret-plain d-none"></span>' +
						'</span>' +
						'</div>' +
						'<div class="ossnv-notes-revealed d-none"></div>' +
						'</div>' +
						'<div class="ossnv-item-actions">' +
						'<button type="button" class="ossnv-action-btn ossnv-copy-secret" title="' + Ossn.Print('ossnvault:copy:secret') + '"><i class="fa fa-copy"></i></button>' +
						'<button type="button" class="ossnv-action-btn ossnv-reveal-btn" title="' + Ossn.Print('ossnvault:reveal') + '"><i class="fa fa-eye"></i></button>' +
						'<button type="button" class="ossnv-action-btn ossnv-fav-btn" data-guid="' + res.guid + '" title="' + Ossn.Print('ossnvault:favorite') + '"><i class="fa fa-star"></i></button>' +
						'<button type="button" class="ossnv-action-btn ossnv-edit-btn" data-guid="' + res.guid + '" title="' + Ossn.Print('ossnvault:edit') + '"><i class="fa fa-edit"></i></button>' +
						'<button type="button" class="ossnv-action-btn ossnv-delete" data-guid="' + res.guid + '" title="' + Ossn.Print('ossnvault:delete') + '"><i class="fa fa-trash"></i></button>' +
						'</div>' +
						'</div>';
		}

		/* ---------- Auto-Restore Active Session Key if Still Open ---------- */
		if($app.attr('data-setup') === '1' && hasWebCrypto()) {
				restoreKeyFromSession().then(function(restoredKey) {
						if(!restoredKey) {
								return;
						}
						var verifier   = $app.attr('data-verifier');
						var verifierIv = $app.attr('data-verifier-iv');
						decryptText(verifier, verifierIv, restoredKey).then(function(plain) {
								if(plain === VERIFIER_PLAINTEXT) {
										enterUnlockedState(restoredKey);
								}
						}).catch(function() {
								sessionStorage.removeItem(sessionStorageKey);
						});
				});
		}

		/* ---------- State 1: First-Time PIN Setup ---------- */
		$('#ossnv-setup-form').on('submit', function(e) {
				e.preventDefault();
				var $alert = $('#ossnv-setup-alert');
				$alert.addClass('d-none');

				if(!hasWebCrypto()) {
						$alert.text(Ossn.Print('ossnvault:https:warning')).removeClass('d-none');
						return;
				}
				var pin     = $('#ossnv-setup-pin').val();
				var confirm = $('#ossnv-setup-confirm').val();

				if(!pin || pin.length < 4) {
						$alert.text(Ossn.Print('ossnvault:setup:short')).removeClass('d-none');
						return;
				}
				if(pin !== confirm) {
						$alert.text(Ossn.Print('ossnvault:setup:mismatch')).removeClass('d-none');
						return;
				}

				var $btn = $('#ossnv-setup-submit');
				$btn.prop('disabled', true);

				var saltBuf = window.crypto.getRandomValues(new Uint8Array(16));
				var saltB64 = bufToB64(saltBuf.buffer);
				var derived = null;

				deriveKeyFromPin(pin, saltB64).then(function(keyObj) {
						derived = keyObj;
						return encryptText(VERIFIER_PLAINTEXT, derived);
				}).then(function(encVerifier) {
						Ossn.PostRequest({
								url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/setup'),
								params: '&salt=' + encodeURIComponent(saltB64) +
										'&verifier=' + encodeURIComponent(encVerifier.cipher) +
										'&iv=' + encodeURIComponent(encVerifier.iv),
								callback: function(res) {
										$btn.prop('disabled', false);
										if(res && res.status === 'success') {
												$app.attr('data-setup', '1')
														.attr('data-salt', saltB64)
														.attr('data-verifier', encVerifier.cipher)
														.attr('data-verifier-iv', encVerifier.iv);
												$('#ossnv-setup-pin, #ossnv-setup-confirm').val('');
												enterUnlockedState(derived);
										} else {
												$alert.text((res && res.message) ? res.message : Ossn.Print('ossnvault:setup:error')).removeClass('d-none');
										}
								}
						});
				});
		});

		/* ---------- State 2: Unlock Vault ---------- */
		$('#ossnv-unlock-form').on('submit', function(e) {
				e.preventDefault();
				var $alert = $('#ossnv-unlock-alert');
				$alert.addClass('d-none');

				if(!hasWebCrypto()) {
						$alert.text(Ossn.Print('ossnvault:https:warning')).removeClass('d-none');
						return;
				}
				var pin = $('#ossnv-unlock-pin').val();
				if(!pin) {
						return;
				}

				var $btn       = $('#ossnv-unlock-submit');
				var saltB64    = $app.attr('data-salt');
				var verifier   = $app.attr('data-verifier');
				var verifierIv = $app.attr('data-verifier-iv');
				var derived    = null;

				$btn.prop('disabled', true);
				deriveKeyFromPin(pin, saltB64).then(function(keyObj) {
						derived = keyObj;
						return decryptText(verifier, verifierIv, derived);
				}).then(function(plain) {
						$btn.prop('disabled', false);
						if(plain === VERIFIER_PLAINTEXT) {
								$('#ossnv-unlock-pin').val('');
								enterUnlockedState(derived);
						} else {
								$alert.text(Ossn.Print('ossnvault:unlock:wrong')).removeClass('d-none');
						}
				}).catch(function() {
						$btn.prop('disabled', false);
						$alert.text(Ossn.Print('ossnvault:unlock:wrong')).removeClass('d-none');
				});
		});

		$(document).on('click', '#ossnv-toggle-unlock-pin', function() {
				var $inp = $('#ossnv-unlock-pin');
				var isPw = $inp.attr('type') === 'password';
				$inp.attr('type', isPw ? 'text' : 'password');
				$(this).find('i').attr('class', isPw ? 'fa fa-eye-slash' : 'fa fa-eye');
		});

		$(document).on('click', '#ossnv-lock-btn', function() {
				lockVault();
		});

		/* ---------- Inline Reset Vault (WebView-Safe) ---------- */
		$(document).on('click', '#ossnv-reset-toggle', function() {
				$(this).addClass('d-none');
				$('#ossnv-reset-panel').removeClass('d-none');
		});

		$(document).on('click', '#ossnv-reset-cancel', function() {
				$('#ossnv-reset-panel').addClass('d-none');
				$('#ossnv-reset-toggle').removeClass('d-none');
		});

		$(document).on('click', '#ossnv-reset-btn', function() {
				var $btn = $(this);
				$btn.prop('disabled', true);
				Ossn.PostRequest({
						url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/reset'),
						callback: function(res) {
								$btn.prop('disabled', false);
								if(res && res.status === 'success') {
										try {
												sessionStorage.removeItem(sessionStorageKey);
										} catch(e) {}
										window.location.reload();
								}
						}
				});
		});

		/* ---------- Composer Controls ---------- */
		$(document).on('click', '#ossnv-toggle-composer', function() {
				$('#ossnv-composer-wrap').toggleClass('d-none');
				if(!$('#ossnv-composer-wrap').hasClass('d-none')) {
						$('#ossnv-add-title').focus();
				}
		});

		$(document).on('click', '#ossnv-composer-cancel', function() {
				$('#ossnv-add-form')[0].reset();
				addTagCtrl.setTags('');
				$('#ossnv-composer-wrap').addClass('d-none');
		});

		$(document).on('click', '#ossnv-toggle-add-secret', function() {
				var $inp = $('#ossnv-add-secret');
				var isPw = $inp.attr('type') === 'password';
				$inp.attr('type', isPw ? 'text' : 'password');
				$(this).find('i').attr('class', isPw ? 'fa fa-eye-slash' : 'fa fa-eye');
		});

		$(document).on('click', '#ossnv-gen-add-secret', function() {
				var pw = generateStrongPassword(16);
				$('#ossnv-add-secret').val(pw).attr('type', 'text');
				$('#ossnv-toggle-add-secret i').attr('class', 'fa fa-eye-slash');
		});

		/* ---------- Encrypt & Add Vault Item ---------- */
		$('#ossnv-add-form').on('submit', function(e) {
				e.preventDefault();
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var title    = $('#ossnv-add-title').val().trim();
				var username = $('#ossnv-add-username').val().trim();
				var secret   = $('#ossnv-add-secret').val();
				var desc     = $('#ossnv-add-desc').val().trim();
				var tags     = addTagCtrl.getTags();

				if(!title || !secret) {
						return;
				}

				var $btn = $('#ossnv-add-submit');
				$btn.prop('disabled', true);

				var encSecretPromise = encryptText(secret, cryptoKey);
				var encDescPromise   = desc ? encryptText(desc, cryptoKey) : Promise.resolve({ cipher: '', iv: '' });

				Promise.all([encSecretPromise, encDescPromise]).then(function(results) {
						var encSec  = results[0];
						var encDesc = results[1];

						Ossn.PostRequest({
								url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/add'),
								params: '&title=' + encodeURIComponent(title) +
										'&username=' + encodeURIComponent(username) +
										'&secret=' + encodeURIComponent(encSec.cipher) +
										'&secret_iv=' + encodeURIComponent(encSec.iv) +
										'&description=' + encodeURIComponent(encDesc.cipher) +
										'&desc_iv=' + encodeURIComponent(encDesc.iv) +
										'&tags=' + encodeURIComponent(tags),
								callback: function(res) {
										$btn.prop('disabled', false);
										if(res && res.status === 'success') {
												$('#ossnv-empty').remove();
												$('#ossnv-list').prepend(buildItemHtml(res));
												$('#ossnv-add-form')[0].reset();
												$('#ossnv-add-secret').attr('type', 'password');
												$('#ossnv-toggle-add-secret i').attr('class', 'fa fa-eye');
												addTagCtrl.setTags('');
												$('#ossnv-composer-wrap').addClass('d-none');
												syncCounters();
												applyFilters();
										}
								}
						});
				});
		});

		/* ---------- Copy Username & Decrypt-to-Clipboard Secret ---------- */
		function copyWithFeedback(text, $btn, origIcon) {
				if(navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(text);
				}
				$btn.find('i').attr('class', 'fa fa-check text-success');
				setTimeout(function() {
						$btn.find('i').attr('class', origIcon);
				}, 1600);
		}

		$(document).on('click', '.ossnv-copy-user', function() {
				var $btn = $(this);
				var user = decodeHtml($btn.closest('.ossnv-item').find('.ossnv-raw-username').text());
				copyWithFeedback(user, $btn, 'fa fa-clone');
		});

		$(document).on('click', '.ossnv-copy-secret', function() {
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var $btn     = $(this);
				var $item    = $btn.closest('.ossnv-item');
				var cipher   = $item.find('.ossnv-raw-secret').text().trim();
				var secretIv = $item.find('.ossnv-raw-secret-iv').text().trim();

				decryptText(cipher, secretIv, cryptoKey).then(function(plainSecret) {
						copyWithFeedback(plainSecret, $btn, 'fa fa-copy');
				});
		});

		/* ---------- Reveal / Hide Secret & Encrypted Notes ---------- */
		$(document).on('click', '.ossnv-reveal-btn', function() {
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var $btn   = $(this);
				var $item  = $btn.closest('.ossnv-item');
				var $plain = $item.find('.ossnv-secret-plain');
				var $mask  = $item.find('.ossnv-secret-mask');
				var $notes = $item.find('.ossnv-notes-revealed');

				if(!$plain.hasClass('d-none')) {
						$plain.text('').addClass('d-none');
						$mask.removeClass('d-none');
						$notes.text('').addClass('d-none');
						$btn.find('i').attr('class', 'fa fa-eye');
						return;
				}

				var cipher   = $item.find('.ossnv-raw-secret').text().trim();
				var secretIv = $item.find('.ossnv-raw-secret-iv').text().trim();
				var descCiph = $item.find('.ossnv-raw-desc').text().trim();
				var descIv   = $item.find('.ossnv-raw-desc-iv').text().trim();

				var p1 = decryptText(cipher, secretIv, cryptoKey);
				var p2 = (descCiph && descIv) ? decryptText(descCiph, descIv, cryptoKey) : Promise.resolve('');

				Promise.all([p1, p2]).then(function(vals) {
						$mask.addClass('d-none');
						$plain.text(vals[0]).removeClass('d-none');
						if(vals[1]) {
								$notes.text(vals[1]).removeClass('d-none');
						}
						$btn.find('i').attr('class', 'fa fa-eye-slash');
				});
		});

		/* ---------- Toggle Favorite ---------- */
		$(document).on('click', '.ossnv-fav-btn', function() {
				var $btn  = $(this);
				var guid  = $btn.data('guid');
				var $item = $btn.closest('.ossnv-item');

				Ossn.PostRequest({
						url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/favorite'),
						params: '&guid=' + guid,
						callback: function(res) {
								if(res && res.status === 'success') {
										if(res.is_favorite === '1') {
												$btn.addClass('active');
												$item.addClass('is-favorite').attr('data-favorite', '1');
										} else {
												$btn.removeClass('active');
												$item.removeClass('is-favorite').attr('data-favorite', '0');
										}
										applyFilters();
								}
						}
				});
		});

		/* ---------- Inline Edit (Decrypts Existing Values Locally First) ---------- */
		$(document).on('click', '.ossnv-edit-btn', function(e) {
				e.preventDefault();
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var $item = $(this).closest('.ossnv-item');
				if($item.find('.ossnv-inline-edit').length) {
						return;
				}

				var guid     = $item.data('guid');
				var title    = decodeHtml($item.find('.ossnv-raw-title').text());
				var username = decodeHtml($item.find('.ossnv-raw-username').text());
				var tagsCsv  = decodeHtml($item.find('.ossnv-raw-tags').text());
				var cipher   = $item.find('.ossnv-raw-secret').text().trim();
				var secretIv = $item.find('.ossnv-raw-secret-iv').text().trim();
				var descCiph = $item.find('.ossnv-raw-desc').text().trim();
				var descIv   = $item.find('.ossnv-raw-desc-iv').text().trim();

				var p1 = decryptText(cipher, secretIv, cryptoKey);
				var p2 = (descCiph && descIv) ? decryptText(descCiph, descIv, cryptoKey) : Promise.resolve('');

				Promise.all([p1, p2]).then(function(vals) {
						$item.find('.ossnv-avatar, .ossnv-item-body, .ossnv-item-actions').hide();

						var $editor = $('<div class="ossnv-inline-edit">' +
								'<div class="ossnv-composer-grid">' +
								'<input type="text" class="ossnv-input ossnv-edit-title" placeholder="' + Ossn.Print('ossnvault:title:placeholder') + '">' +
								'<input type="text" class="ossnv-input ossnv-edit-username" placeholder="' + Ossn.Print('ossnvault:username:placeholder') + '">' +
								'<div class="ossnv-secret-group">' +
								'<input type="text" class="ossnv-input ossnv-secret-input ossnv-edit-secret" placeholder="' + Ossn.Print('ossnvault:secret:placeholder') + '">' +
								'<button type="button" class="ossnv-input-icon-btn ossnv-edit-gen" title="' + Ossn.Print('ossnvault:generate') + '"><i class="fa fa-random"></i></button>' +
								'</div>' +
								'</div>' +
								'<div class="ossnv-tag-box ossnv-edit-tag-box">' +
								'<div class="ossnv-tag-chips"></div>' +
								'<input type="text" class="ossnv-tag-raw-input" placeholder="' + Ossn.Print('ossnvault:tags:placeholder') + '" autocomplete="off">' +
								'</div>' +
								'<textarea rows="2" class="ossnv-textarea ossnv-edit-desc" placeholder="' + Ossn.Print('ossnvault:note:placeholder') + '"></textarea>' +
								'<div class="ossnv-composer-btns">' +
								'<button type="button" class="ossnv-primary-btn ossnv-edit-save">' + Ossn.Print('ossnvault:save') + '</button>' +
								'<button type="button" class="ossnv-secondary-btn ossnv-edit-cancel">' + Ossn.Print('ossnvault:cancel') + '</button>' +
								'</div>' +
								'</div>');

						$editor.find('.ossnv-edit-title').val(title);
						$editor.find('.ossnv-edit-username').val(username);
						$editor.find('.ossnv-edit-secret').val(vals[0]);
						$editor.find('.ossnv-edit-desc').val(vals[1]);
						$editor.find('.ossnv-edit-save').attr('data-guid', guid);

						var editTagCtrl = initTagInput($editor.find('.ossnv-edit-tag-box'));
						editTagCtrl.setTags(tagsCsv);
						$editor.data('tagCtrl', editTagCtrl);

						$item.append($editor);
				});
		});

		$(document).on('click', '.ossnv-edit-gen', function() {
				$(this).closest('.ossnv-secret-group').find('.ossnv-edit-secret').val(generateStrongPassword(16));
		});

		$(document).on('click', '.ossnv-edit-cancel', function(e) {
				e.preventDefault();
				var $item = $(this).closest('.ossnv-item');
				$item.find('.ossnv-inline-edit').remove();

				$item.find('.ossnv-avatar, .ossnv-item-body, .ossnv-item-actions').show();
		});

		$(document).on('click', '.ossnv-edit-save', function(e) {
				e.preventDefault();
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var $btn    = $(this);
				var guid    = $btn.attr('data-guid');
				var $item   = $btn.closest('.ossnv-item');
				var $editor = $item.find('.ossnv-inline-edit');
				var title   = $editor.find('.ossnv-edit-title').val().trim();
				var user    = $editor.find('.ossnv-edit-username').val().trim();
				var secret  = $editor.find('.ossnv-edit-secret').val();
				var desc    = $editor.find('.ossnv-edit-desc').val().trim();
				var tags    = $editor.data('tagCtrl').getTags();

				if(!title || !secret) {
						return;
				}

				$btn.prop('disabled', true);
				var p1 = encryptText(secret, cryptoKey);
				var p2 = desc ? encryptText(desc, cryptoKey) : Promise.resolve({ cipher: '', iv: '' });

				Promise.all([p1, p2]).then(function(results) {
						var encSec  = results[0];
						var encDesc = results[1];

						Ossn.PostRequest({
								url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/edit'),
								params: '&guid=' + guid +
										'&title=' + encodeURIComponent(title) +
										'&username=' + encodeURIComponent(user) +
										'&secret=' + encodeURIComponent(encSec.cipher) +
										'&secret_iv=' + encodeURIComponent(encSec.iv) +
										'&description=' + encodeURIComponent(encDesc.cipher) +
										'&desc_iv=' + encodeURIComponent(encDesc.iv) +
										'&tags=' + encodeURIComponent(tags),
								callback: function(res) {
										$btn.prop('disabled', false);
										if(res && res.status === 'success') {
												var tagsStr = res.tags || '';
												$item.attr('data-tags', tagsStr.toLowerCase());
												$item.find('.ossnv-raw-title').html(res.title);
												$item.find('.ossnv-raw-username').html(res.username || '');
												$item.find('.ossnv-raw-secret').html(res.secret);
												$item.find('.ossnv-raw-secret-iv').html(res.secret_iv);
												$item.find('.ossnv-raw-desc').html(res.description || '');
												$item.find('.ossnv-raw-desc-iv').html(res.desc_iv || '');
												$item.find('.ossnv-raw-tags').html(tagsStr);

												$item.find('.ossnv-avatar').text(getInitials(res.title));

												var noteBadge = (res.description && res.desc_iv)
														? '<span class="ossnv-note-indicator"><i class="fa fa-file-text-o me-1"></i>' + Ossn.Print('ossnvault:has:notes') + '</span>'
														: '';
												$item.find('.ossnv-item-top').html(
														'<span class="ossnv-item-title">' + res.title + '</span>' +
														buildTagsHtml(tagsStr) +
														noteBadge
												);

												var userHtml = res.username
														? '<span class="ossnv-username-wrap"><i class="fa fa-user-o me-1"></i><span class="ossnv-username-text">' + res.username + '</span>' +
														  '<button type="button" class="ossnv-mini-copy ossnv-copy-user" title="' + Ossn.Print('ossnvault:copy:username') + '"><i class="fa fa-clone"></i></button></span>'
														: '';
												$item.find('.ossnv-meta').html(
														userHtml +
														'<span class="ossnv-secret-preview"><i class="fa fa-key me-1"></i>' +
														'<span class="ossnv-secret-mask">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>' +
														'<span class="ossnv-secret-plain d-none"></span>' +
														'</span>'
												);

												$item.find('.ossnv-notes-revealed').text('').addClass('d-none');
												$item.find('.ossnv-reveal-btn i').attr('class', 'fa fa-eye');
												$editor.remove();
												$item.find('.ossnv-avatar, .ossnv-item-body, .ossnv-item-actions').show();
												rebuildTagFilterBar();
												applyFilters();
										}
								}
						});
				});
		});

		/* ---------- Delete Single Item ---------- */
		$(document).on('click', '.ossnv-delete', function() {
				var $btn  = $(this);
				var guid  = $btn.data('guid');
				var $item = $btn.closest('.ossnv-item');

				Ossn.PostRequest({
						url: Ossn.AddTokenToUrl(Ossn.site_url + 'action/vault/delete'),
						params: '&guid=' + guid,
						callback: function(res) {
								if(res && res.status === 'success') {
										$item.fadeOut(180, function() {
												$(this).remove();
												syncCounters();
										});
								}
						}
				});
		});

		/* ---------- Client-Side Plain-Text CSV Export (WebView-Safe) ---------- */
		$(document).on('click', '#ossnv-export-btn', function() {
				if(!cryptoKey) {
						lockVault();
						return;
				}
				if(!$('#ossnv-list .ossnv-item').length) {
						return;
				}
				$('#ossnv-export-panel').toggleClass('d-none');
		});

		$(document).on('click', '#ossnv-export-cancel-btn', function() {
				$('#ossnv-export-panel').addClass('d-none');
		});

		$(document).on('click', '#ossnv-export-confirm-btn', function() {
				if(!cryptoKey) {
						lockVault();
						return;
				}
				var $items = $('#ossnv-list .ossnv-item');
				if(!$items.length) {
						return;
				}
				$('#ossnv-export-panel').addClass('d-none');

				function csvEscape(val) {
						var str = String(val || '');
						if(str.indexOf('"') !== -1 || str.indexOf(',') !== -1 || str.indexOf('\n') !== -1 || str.indexOf('\r') !== -1) {
								return '"' + str.replace(/"/g, '""') + '"';
						}
						return str;
				}

				var tasks = [];
				$items.each(function() {
						var $it      = $(this);
						var title    = decodeHtml($it.find('.ossnv-raw-title').text());
						var username = decodeHtml($it.find('.ossnv-raw-username').text());
						var tags     = decodeHtml($it.find('.ossnv-raw-tags').text());
						var fav      = ($it.attr('data-favorite') === '1') ? '1' : '0';
						var cipher   = $it.find('.ossnv-raw-secret').text().trim();
						var secretIv = $it.find('.ossnv-raw-secret-iv').text().trim();
						var descCiph = $it.find('.ossnv-raw-desc').text().trim();
						var descIv   = $it.find('.ossnv-raw-desc-iv').text().trim();

						var pSec  = decryptText(cipher, secretIv, cryptoKey);
						var pDesc = (descCiph && descIv) ? decryptText(descCiph, descIv, cryptoKey) : Promise.resolve('');

						tasks.push(Promise.all([pSec, pDesc]).then(function(vals) {
								return [
										csvEscape(title),
										csvEscape(username),
										csvEscape(vals[0]),
										csvEscape(tags),
										csvEscape(fav),
										csvEscape(vals[1])
								].join(',');
						}));
				});

				Promise.all(tasks).then(function(rows) {
						var csv  = 'Title,Username,Password,Tags,Favorite,Notes\r\n' + rows.join('\r\n') + '\r\n';
						var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
						var url  = URL.createObjectURL(blob);
						var a    = document.createElement('a');
						a.href     = url;
						a.download = 'vault-export-' + new Date().toISOString().slice(0, 10) + '.csv';
						document.body.appendChild(a);
						a.click();
						document.body.removeChild(a);
						setTimeout(function() {
								URL.revokeObjectURL(url);
						}, 2000);
				});
		});

		/* ---------- Tag & Search Filtering ---------- */
		$(document).on('click', '.ossnv-filter', function() {
				$('.ossnv-filter').removeClass('active');
				$(this).addClass('active');
				applyFilters();
		});

		$(document).on('click', '.ossnv-item-tag', function(e) {
				e.stopPropagation();
				var tagKey = ($(this).attr('data-tag') || '').toLowerCase();
				var $match = $('.ossnv-filter[data-filter="tag:' + tagKey + '"]');
				if($match.length) {
						$('.ossnv-filter').removeClass('active');
						$match.addClass('active');
						applyFilters();
				}
		});

		$('#ossnv-search').on('input', function() {
				applyFilters();
		});
});