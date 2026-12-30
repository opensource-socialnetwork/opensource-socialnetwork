//<script>
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */
jQuery.fn.visibleInScroll = function(goDeep) {
	var parent = $(this[0]).scrollParent()[0],
		elRect = this[0].getBoundingClientRect(),
		rects = [parent.getBoundingClientRect()];
	elRect = {
		left: elRect.left,
		top: elRect.top,
		right: elRect.right,
		bottom: elRect.bottom,
		width: elRect.width,
		height: elRect.height,
		visibleWidth: elRect.width,
		visibleHeight: elRect.height,
		isVisible: true,
		isContained: true
	};
	if (parent === this[0].ownerDocument) {
		return elRect;
	}
	while (parent !== this[0].ownerDocument && parent !== null) {
		if (parent.scrollWidth > parent.clientWidth || parent.scrollHeight > parent.clientHeight) {
			rects.push(parent.getBoundingClientRect());
		}
		if (rects.length && goDeep) {
			break;
		}
		parent = $(parent).scrollParent()[0];
	}
	if (!goDeep) {
		rects.length = 1;
	}
	for (var i = 0; i < rects.length; i += 1) {
		var rect = rects[i];
		elRect.left = Math.max(elRect.left, rect.left);
		elRect.top = Math.max(elRect.top, rect.top);
		elRect.right = Math.min(elRect.right, rect.right);
		elRect.bottom = Math.min(elRect.bottom, rect.bottom);
	}
	elRect.visibleWidth = Math.max(0, elRect.right - elRect.left);
	elRect.visibleHeight = elRect.visibleWidth && Math.max(0, elRect.bottom - elRect.top);
	if (!elRect.visibleHeight) {
		elRect.visibleWidth = 0;
	}
	elRect.isVisible = elRect.visibleWidth > 0 && elRect.visibleHeight > 0;
	elRect.isContained = elRect.visibleWidth === elRect.width && elRect.visibleHeight === elRect.height;
	return elRect;
};

Ossn.MessageRenderReactions = function(messageId, res) {
	var $row = $('#message-item-' + messageId);
	var $btn = $('#ossn-mlike-' + messageId);
	var $bubble = $row.find('.ossn-msg-bubble');
	if (!$row.length || !$bubble.length || !res) {
		return;
	}

	var isLiked = Number(res.is_liked) === 1;
	var rtype = res.reaction_type || '';

	$row.toggleClass('is-reacted', isLiked);
	$row.find('.ossn-msg-row-actions').toggleClass('is-reacted', isLiked);

	if ($btn.length) {
		$btn.removeClass(function(i, cls) {
			return (cls.match(/(^|\s)ossn-reacted-\S+/g) || []).join(' ');
		});

		$btn
			.attr({
				'data-liked': isLiked ? '1' : '0',
				'data-reaction-id': res.reaction_id || 0,
				'data-reaction-type': rtype,
				'aria-pressed': isLiked ? 'true' : 'false'
			})
			.toggleClass('is-reacted ossn-msg-liked', isLiked)
			.html(res.button_html || '<i class="fa fa-smile" aria-hidden="true"></i>');

		if (isLiked) {
			$btn.removeAttr('data-reaction').attr('onclick', 'Ossn.MessageUnlike(' + messageId + ');');
			if (rtype) {
				$btn.addClass('ossn-reacted-' + rtype);
			}
		} else {
			$btn.removeAttr('onclick').attr('data-reaction', 'Ossn.MessageLike(' + messageId + ', \'<<reaction_type>>\');');
		}
	}

	var $badge = $bubble.find('.ossn-msg-reaction-badge');
	if (res.has_reactions && res.reactions_html) {
		if (!$badge.length) {
			$badge = $('<span class="ossn-msg-reaction-badge"><span class="ossn-msg-reaction-icons"></span></span>');
			$bubble.append($badge);
		}
		$badge.find('.ossn-msg-reaction-icons').html(res.reactions_html);
		$bubble.addClass('has-reactions');
	} else {
		$badge.remove();
		$bubble.removeClass('has-reactions');
	}
};

Ossn.MessageLike = function(messageId, reactionType) {
	var msgId = parseInt(messageId, 10);
	if (!msgId || !reactionType) {
		return;
	}
	var url = Ossn.site_url + 'action/message/react?id=' + msgId + '&reaction_type=' + encodeURIComponent(reactionType);
	if (typeof Ossn.AddTokensToUrl === 'function') {
		url = Ossn.AddTokensToUrl(url);
	}

	Ossn.PostRequest({
		url: url,
		action: true,
		async: true,
		callback: function(res) {
			if (typeof res === 'string') {
				try { res = JSON.parse(res); } catch (e) { return; }
			}
			if (!res || !res.done) {
				return;
			}
			$('.ossn-like-reactions-panel').remove();
			Ossn.MessageRenderReactions(msgId, res);
		}
	});
};

Ossn.MessageUnlike = function(messageId) {
	var msgId = parseInt(messageId, 10);
	if (!msgId) {
		return;
	}
	var url = Ossn.site_url + 'action/message/unreact?id=' + msgId;
	if (typeof Ossn.AddTokensToUrl === 'function') {
		url = Ossn.AddTokensToUrl(url);
	}

	Ossn.PostRequest({
		url: url,
		action: true,
		async: true,
		callback: function(res) {
			if (typeof res === 'string') {
				try { res = JSON.parse(res); } catch (e) { return; }
			}
			if (!res || !res.done) {
				return;
			}
			Ossn.MessageRenderReactions(msgId, res);
		}
	});
};

Ossn.MessagesURLparam = function(name, url) {
	if (!name || !url) {
		return false;
	}
	var results = new RegExp('[?&]' + name + '=([0-9]*)').exec(url);
	return results == null ? null : (results[1] || false);
};

Ossn.MessagesQueryParam = function(name, url) {
	if (!name) {
		return '';
	}
	var search = '';
	if (url) {
		var idx = String(url).indexOf('?');
		search = idx !== -1 ? String(url).slice(idx) : String(url);
	} else if (typeof window !== 'undefined' && window.location) {
		search = window.location.search || '';
	}
	if (!search) {
		return '';
	}
	try {
		var params = new URLSearchParams(search);
		return params.get(name) || '';
	} catch (e) {
		var match = new RegExp('[?&]' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^&]*)').exec(search);
		return match ? decodeURIComponent(match[1].replace(/\+/g, ' ')) : '';
	}
};

Ossn.escapeHtml = function(str) {
	return String(str == null ? '' : str)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;')
		.replace(/'/g, '&#39;');
};

Ossn.msgSyncComposer = function($form) {
	if (!$form || !$form.length) {
		return;
	}
	var $bar = $form.find('[data-msg-composer-bar]');
	var $textarea = $bar.find('[data-msg-typing-input]');
	var val = $textarea.val() || '';
	var hasText = $.trim(val).length > 0;
	var hasFile = !!$bar.find('.ossn-omessage-attachment').val();
	var showSend = hasText || hasFile;

	if ($textarea.length) {
		var el = $textarea[0];
		$textarea.css('height', '32px');
		var h = el.scrollHeight;
		if (h > 32) {
			$textarea.css({
				height: Math.min(h, 108) + 'px',
				overflowY: h > 108 ? 'auto' : 'hidden'
			});
		} else {
			$textarea.css('overflowY', 'hidden');
		}
	}

	$bar.find('[data-msg-send-btn]').toggleClass('is-hidden', !showSend).css('display', '');
	$bar.find('[data-msg-quick-action]').toggleClass('is-hidden', showSend).css('display', '');
};

(function($) {
	if (typeof Ossn === 'undefined') {
		return;
	}

	var TYPING_THROTTLE_MS = 2500;
	var TYPING_IDLE_MS = 4500;
	var SEARCH_PAGE_SIZE = 8;
	var MSG_COOKIE_DAYS = 365;
	var MSG_DRAWER_COOKIE = 'ossn_msg_drawer_open';
	var POLL_INTERVAL_MS = 5000;

	var BELL_SVG_UNMUTED = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22a2 2 0 002-2h-4a2 2 0 002 2zm6-6v-5a6 6 0 10-12 0v5l-2 2v1h16v-1l-2-2z"/></svg>';
	var BELL_SVG_MUTED = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.7 1.3L1.3 2.7 5 6.4C4.4 7.5 4 8.7 4 10v5l-2 2v1h15.6l3.7 3.7 1.4-1.4L2.7 1.3zM12 22a2 2 0 002-2h-4a2 2 0 002 2zm6-6.8l1.7 1.7.3-.3v-1l-2-2v-5c0-2.9-2-5.4-4.8-5.9V4a1.2 1.2 0 10-2.4 0v.7c-.8.1-1.5.4-2.2.8L18 14.9v.3z"/></svg>';

	var typingState = {
		lastSentAt: 0,
		lastToGuid: 0,
		idleTimer: null,
		inflight: false
	};

	var msgScrollUserInteracted = false;
	var recentLoadedOffsets = { 1: true };
	var unreadLoadedOffsets = {};
	var recentLoading = false;
	var activeRailFilter = 'all';
	var threadLoadToken = 0;
	var lastNotifiedMessageId = 0;
	var pollInFlight = false;
	var pollTimer = null;

	var threadPaginationState = {
		guid: 0,
		loadedOffsets: { 1: true },
		loading: false
	};

	var searchState = {
		query: '',
		page: 1,
		serverOffset: 1,
		hasMore: false,
		results: [],
		requestSeq: 0,
		timer: null,
		loading: false
	};

	var friendSearchTimer = null;
	var friendSearchSeq = 0;

	function msgPrint(key, fallback) {
		if (typeof Ossn.Print === 'function') {
			var printed = Ossn.Print(key);
			if (printed && printed !== key) {
				return printed;
			}
		}
		return fallback;
	}

	function msgEscapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function msgGetCookie(name) {
		if (!document.cookie) {
			return '';
		}
		var prefix = encodeURIComponent(name) + '=';
		var parts = document.cookie.split(';');
		for (var i = 0; i < parts.length; i++) {
			var part = $.trim(parts[i]);
			if (part.indexOf(prefix) === 0) {
				return decodeURIComponent(part.slice(prefix.length));
			}
		}
		return '';
	}

	function msgSetCookie(name, value, days) {
		var maxAge = (days || MSG_COOKIE_DAYS) * 86400;
		var cookie = encodeURIComponent(name) + '=' + encodeURIComponent(String(value)) +
			'; max-age=' + maxAge + '; path=/; SameSite=Lax';
		if (window.location && window.location.protocol === 'https:') {
			cookie += '; Secure';
		}
		document.cookie = cookie;
	}

	function getDrawerCookieKey($shell) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		var me = parseInt($s.attr('data-current-guid') || '0', 10) || 0;
		return me ? (MSG_DRAWER_COOKIE + '_' + me) : MSG_DRAWER_COOKIE;
	}

	function isDrawerOpenSaved($shell) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		var val = msgGetCookie(getDrawerCookieKey($s));
		if (val === '') {
			val = msgGetCookie(MSG_DRAWER_COOKIE);
		}
		return val === '1';
	}

	function saveDrawerOpenState($shell, isOpen) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		msgSetCookie(getDrawerCookieKey($s), isOpen ? '1' : '0', MSG_COOKIE_DAYS);
		msgSetCookie(MSG_DRAWER_COOKIE, isOpen ? '1' : '0', MSG_COOKIE_DAYS);
	}

	function syncDrawerStateUI($shell) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		if (!$s.length) {
			return;
		}
		var $drawer = $s.find('[data-msg-drawer]').first();
		var $toggleBtn = $s.find('[data-msg-drawer-toggle]').first();
		if (!$drawer.length) {
			return;
		}
		var isOpen = ($(window).width() > 991) ? isDrawerOpenSaved($s) : false;
		$drawer.toggleClass('is-hidden', !isOpen);
		$s.toggleClass('is-drawer-closed', !isOpen);
		if ($toggleBtn.length) {
			$toggleBtn.attr('aria-expanded', isOpen ? 'true' : 'false');
		}
	}

	function getThreadMuteCookieKey($shell, peerGuid) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		var me = parseInt($s.attr('data-current-guid') || '0', 10) || 0;
		var peer = parseInt(peerGuid, 10) || parseInt($s.attr('data-active-guid') || '0', 10) || 0;
		if (!peer) {
			return '';
		}
		return 'ossn_msg_mute_' + me + '_' + peer;
	}

	function isThreadMuted($shell, peerGuid) {
		var key = getThreadMuteCookieKey($shell, peerGuid);
		if (!key) {
			return false;
		}
		return msgGetCookie(key) === '1';
	}

	function setThreadMuted($shell, peerGuid, muted) {
		var key = getThreadMuteCookieKey($shell, peerGuid);
		if (!key) {
			return;
		}
		msgSetCookie(key, muted ? '1' : '0', MSG_COOKIE_DAYS);
	}

	function syncMuteButtonUI($shell) {
		var $s = ($shell && $shell.length) ? $shell : $('.ossn-msg-shell').first();
		var $btn = $s.find('[data-msg-drawer-mute]');
		if (!$btn.length) {
			return;
		}
		var peerGuid = parseInt($btn.attr('data-guid') || $s.attr('data-active-guid') || '0', 10) || 0;
		var muted = isThreadMuted($s, peerGuid);

		$btn.toggleClass('is-muted', muted).attr('aria-pressed', muted ? 'true' : 'false');
		$btn.find('.ossn-msg-icon-btn').html(muted ? BELL_SVG_MUTED : BELL_SVG_UNMUTED);
	}

	function syncLastNotifiedMessageId() {
		var maxId = 0;
		$('[id^="message-item-"]').each(function() {
			var id = parseInt(String(this.id || '').replace('message-item-', ''), 10) || 0;
			if (id > maxId) {
				maxId = id;
			}
		});
		if (maxId > lastNotifiedMessageId) {
			lastNotifiedMessageId = maxId;
		}
	}

	function bindMessageSendForm(guid) {
		var id = parseInt(guid, 10) || 0;
		if (!id) {
			return;
		}
		var $form = $('#message-send-' + id);
		if (!$form.length || $form.attr('data-msg-ajax-bound') === '1') {
			return;
		}
		$form.attr('data-msg-ajax-bound', '1');
		Ossn.SendMessage(id);
	}

	function initMessageSendForms($scope) {
		var $root = ($scope && $scope.length) ? $scope : $(document);
		$root.find('form.ossn-msg-composer[id^="message-send-"], form.message-form-form[id^="message-send-"]').each(function() {
			var guid = parseInt(String(this.id || '').replace('message-send-', ''), 10) || 0;
			bindMessageSendForm(guid);
		});
	}

	function resetThreadPagination(guid) {
		threadPaginationState.guid = parseInt(guid, 10) || 0;
		threadPaginationState.loadedOffsets = { 1: true };
		threadPaginationState.loading = false;
	}

	function getStreamScrollEl(fid) {
		var $inner = fid ? $('#message-append-' + fid) : $('.ossn-msg-stream .message-inner').first();
		var $stream = $inner.length ? $inner.closest('.ossn-msg-stream') : $('.ossn-msg-stream').first();
		if ($stream.length) {
			var streamEl = $stream[0];
			var cs = getComputedStyle(streamEl);
			if (cs.overflowY === 'auto' || cs.overflowY === 'scroll' || streamEl.scrollHeight > streamEl.clientHeight + 2) {
				return streamEl;
			}
		}
		if ($inner.length) {
			return $inner[0];
		}
		return $stream.length ? $stream[0] : null;
	}

	function isNearBottom(el, threshold) {
		if (!el) {
			return true;
		}
		var tol = threshold || 120;
		return (el.scrollHeight - el.scrollTop - el.clientHeight) <= tol;
	}

	function getActiveRecipient($context) {
		var $shell = $('.ossn-msg-shell').first();
		var $header = $('#message-with-user-widget');
		var guid = parseInt($header.attr('data-guid') || $shell.attr('data-active-guid') || '0', 10) || 0;
		var username = '';

		if ($context && $context.length) {
			var $form = $context.closest('form');
			var formGuid = parseInt($form.find('input[name="to_guid"], input[name="to"], input[name="guid"]').val() || '0', 10) || 0;
			if (formGuid > 0) {
				guid = formGuid;
			}
		}

		var $activeRow = guid > 0 ? $('.ossn-msg-rail [data-guid="' + guid + '"]').first() : $();
		if ($activeRow.length) {
			username = $activeRow.attr('data-username') || '';
		}
		if (!username) {
			username = $shell.attr('data-active-username') || '';
		}

		return {
			guid: guid,
			username: username
		};
	}

	function getVisibleRecentGuids() {
		var guids = [];
		$('.ossn-msg-shell .ossn-msg-rail [data-guid]').each(function() {
			var g = parseInt($(this).attr('data-guid'), 10) || 0;
			if (g > 0 && $.inArray(g, guids) === -1) {
				guids.push(g);
			}
		});
		return guids;
	}

	function getSearchResultsEl() {
		var $results = $('[data-msg-search-results]').first();
		if (!$results.length) {
			$results = $('.ossn-msg-search-results').first();
		}
		return $results;
	}

	function getSearchInputEl() {
		return $('.ossn-msg-search-box, [data-msg-search-input]').first();
	}

	function setRailTabsVisibleForSearch(isSearching) {
		$('.ossn-msg-shell .ossn-msg-tabs, .ossn-msg-rail .ossn-msg-tabs')
			.toggleClass('is-hidden', Boolean(isSearching));
	}

	function closeRecentSearchDropdown() {
		getSearchResultsEl().removeClass('is-open').empty();
	}

	function resetSearchState(clearInput) {
		clearTimeout(searchState.timer);
		searchState.requestSeq++;
		searchState.query = '';
		searchState.page = 1;
		searchState.serverOffset = 1;
		searchState.hasMore = false;
		searchState.results = [];
		searchState.loading = false;
		if (clearInput) {
			getSearchInputEl().val('');
		}
		closeRecentSearchDropdown();
		setRailTabsVisibleForSearch(false);
	}

	function closeFriendPicker($rail) {
		var $targetRail = ($rail && $rail.length) ? $rail : $('.ossn-msg-rail');
		$targetRail.find('[data-msg-friend-picker]').addClass('is-hidden');
		$targetRail.find('[data-msg-new-chat]').attr('aria-expanded', 'false');
	}

	function getCurrentRecentOffset() {
		var href = $('.messages-from .inner .ossn-pagination .active a, .ossn-msg-rail .ossn-pagination .active a').first().attr('href');
		var offset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_recent', href), 10);
		return (!offset || offset < 1) ? 1 : offset;
	}

	function parseTabFilter($btn) {
		var raw = String($btn.attr('data-msg-filter') || $btn.data('msgFilter') || $btn.data('msg-filter') || '').toLowerCase();
		if (raw === 'unread') {
			return 'unread';
		}
		if (raw === 'all') {
			return 'all';
		}
		return $.trim($btn.text()).toLowerCase().indexOf('unread') !== -1 ? 'unread' : 'all';
	}

	function syncTabButtons(filter) {
		activeRailFilter = filter === 'unread' ? 'unread' : 'all';
		$('.ossn-msg-tabs .ossn-msg-tab, .ossn-msg-tab').each(function() {
			var $btn = $(this);
			var isMatch = parseTabFilter($btn) === activeRailFilter;
			$btn.toggleClass('is-active', isMatch).attr('aria-selected', isMatch ? 'true' : 'false');
		});
	}

	function isRowUnread($row) {
		if ($row.hasClass('is-read') || $row.attr('data-unread') === '0') {
			return false;
		}
		if ($row.attr('data-unread') === '1' || $row.hasClass('message-new') || $row.hasClass('is-unread')) {
			return true;
		}
		return $row.find('[data-unread="1"], .message-new, .is-unread, .ossn-msg-unread-dot, .badge-unread').length > 0;
	}

	function applyRailFilterToRows(filter, searchQuery) {
		var mode = filter === 'unread' ? 'unread' : 'all';
		var ql = $.trim(searchQuery || '').toLowerCase();
		var visibleCount = 0;
		var $container = $('.messages-from .inner');
		var $rail = $container.closest('.messages-from, .ossn-msg-rail-list');
		var isLoading = recentLoading || $container.find('.ossn-messages-pagination-loading').length > 0;

		if ($rail.length) {
			$rail.attr('data-msg-filter', mode);
		}

		$('.ossn-msg-shell .ossn-msg-conv-item, .ossn-msg-shell .ossn-recent-message-item').each(function() {
			var $row = $(this);
			var matchFilter = (mode === 'all') || isRowUnread($row);
			var matchQuery = !ql || ($row.text().toLowerCase().indexOf(ql) !== -1);
			var show = matchFilter && matchQuery;
			$row.toggle(show);
			if (show) {
				visibleCount++;
			}
		});

		var $empty = $container.find('.ossn-msg-rail-empty');
		if (mode === 'unread' && !ql && visibleCount === 0 && !isLoading) {
			if (!$empty.length) {
				$empty = $('<div class="ossn-msg-rail-empty">' + msgEscapeHtml(msgPrint('ossn:msg:unread:empty', 'No unread conversations')) + '</div>');
				var $pag = $container.find('.container-table-pagination').first();
				if ($pag.length) {
					$pag.before($empty);
				} else {
					$container.append($empty);
				}
			}
			$empty.show();
		} else if ($empty.length) {
			$empty.hide();
		}
	}

	function getRailCache(filterMode) {
		return filterMode === 'unread' ? unreadLoadedOffsets : recentLoadedOffsets;
	}

	function getRailXhrUrl(offset, filterMode) {
		var url = Ossn.site_url + 'messages/xhr/recent?offset_message_xhr_recent=' + encodeURIComponent(offset);
		if (filterMode === 'unread') {
			url += '&filter=unread';
		}
		return url;
	}

	function appendRecentItemsFromHtml(html, resetList, filterMode) {
		var $el = $(html).find('.inner');
		if (!$el.length) {
			return 0;
		}
		var added = 0;
		var $container = $('.messages-from .inner');
		var $pag = $container.find('.container-table-pagination').first();
		var newPagHtml = $el.find('.container-table-pagination').html();

		if (resetList) {
			$container.find('.ossn-recent-message-item, .ossn-msg-conv-item, .ossn-msg-rail-empty, .ossn-msg-rail-error').remove();
		}

		$el.find('.ossn-recent-message-item, .ossn-msg-conv-item').each(function() {
			var g = $(this).attr('data-guid');
			if (resetList || !g || !$container.find('[data-guid="' + g + '"]').length) {
				if ($pag.length) {
					$pag.before(this);
				} else {
					$container.append(this);
				}
				added++;
			}
		});

		if ($.trim(newPagHtml)) {
			if ($pag.length) {
				$pag.html(newPagHtml).show();
			} else {
				$container.append('<div class="container-table-pagination">' + newPagHtml + '</div>');
			}
		} else if (resetList) {
			$pag.hide();
		}

		applyRailFilterToRows(filterMode || activeRailFilter, getSearchInputEl().val());
		return added;
	}

	function showRailError($container, $pag, offset, filterMode, message) {
		$container.find('.ossn-messages-pagination-loading, .ossn-msg-rail-error, .ossn-msg-rail-empty').remove();
		var $err = $(
			'<div class="ossn-msg-rail-error" data-offset="' + offset + '" data-filter="' + filterMode + '">' +
				'<span>' + msgEscapeHtml(message || msgPrint('ossn:msg:rail:error', 'Could not load conversations.')) + '</span>' +
				'<button type="button" class="ossn-msg-rail-retry">' + msgEscapeHtml(msgPrint('ossn:msg:retry', 'Retry')) + '</button>' +
			'</div>'
		);
		if ($pag.length) {
			$pag.before($err);
		} else {
			$container.append($err);
		}
	}

	function fetchRailPage(offset, resetList, filterMode, done) {
		var mode = filterMode === 'unread' ? 'unread' : 'all';
		var targetOffset = parseInt(offset, 10) || 1;
		var cache = getRailCache(mode);
		var $container = $('.messages-from .inner');
		var $pag = $container.find('.container-table-pagination').first();
		var $last = $pag.find('.ossn-pagination li:last a').attr('href');
		var lastOffset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_recent', $last), 10) || 0;

		if (recentLoading && !resetList) {
			if (typeof done === 'function') {
				done(0);
			}
			return;
		}
		if (!resetList && cache[targetOffset]) {
			if (typeof done === 'function') {
				done(0);
			}
			return;
		}

		recentLoading = true;
		cache[targetOffset] = true;

		Ossn.PostRequest({
			url: getRailXhrUrl(targetOffset, mode),
			beforeSend: function() {
				$container.find('.ossn-msg-rail-error, .ossn-msg-rail-empty').remove();
				if (!$container.find('.ossn-messages-pagination-loading').length) {
					var $loader = $('<div class="ossn-messages-pagination-loading"><div class="ossn-loading"></div></div>');
					if ($pag.length) {
						$pag.before($loader);
					} else {
						$container.append($loader);
					}
				}
			},
			error: function() {
				recentLoading = false;
				delete cache[targetOffset];
				showRailError($container, $pag, targetOffset, mode, msgPrint('ossn:msg:rail:error', 'Failed to load conversations.'));
				if (typeof done === 'function') {
					done(0);
				}
			},
			callback: function(callback) {
				recentLoading = false;
				$container.find('.ossn-messages-pagination-loading').remove();

				if (!callback || callback === '0' || !$(callback).find('.inner').length) {
					delete cache[targetOffset];
					showRailError($container, $pag, targetOffset, mode, msgPrint('ossn:msg:rail:error', 'Could not load conversations.'));
					if (typeof done === 'function') {
						done(0);
					}
					return;
				}

				$container.find('.ossn-msg-rail-error').remove();
				var added = appendRecentItemsFromHtml(callback, Boolean(resetList), mode);
				if (lastOffset > 0 && targetOffset >= lastOffset) {
					$pag.fadeOut();
				}
				if (typeof done === 'function') {
					done(added);
				}
			}
		});
	}

	function decodeMsgEntities(str) {
		var $el = $('<div>').html(String(str == null ? '' : str));
		return $el.text();
	}

	function upsertRailConversation(item) {
		if (!item || !item.guid) {
			return;
		}
		var guid = parseInt(item.guid, 10) || 0;
		var $container = $('.messages-from .inner');
		if (!$container.length || !guid) {
			return;
		}

		if ($.trim(getSearchInputEl().val() || '').length > 0) {
			return;
		}

		var activeGuid = parseInt($('.ossn-msg-shell').first().attr('data-active-guid') || '0', 10) || 0;
		var isActive = (guid === activeGuid);
		var isUnread = !isActive && Number(item.unread) === 1;
		var isOnline = Number(item.online) === 1;
		var isOutgoing = Number(item.is_outgoing) === 1;
		var showSeenTick = isOutgoing && Number(item.seen) === 1;
		var snippetText = (item.snippet !== undefined) ? decodeMsgEntities(item.snippet) : '';

		var $existing = $container.find('.ossn-msg-conv-item[data-guid="' + guid + '"], .ossn-recent-message-item[data-guid="' + guid + '"]').first();
		var fallbackAvatar = Ossn.site_url + 'components/OssnProfile/images/default-avatar.png';
		var icon = item.icon ? String(item.icon) : (Ossn.site_url + 'avatar/' + encodeURIComponent(item.username || '') + '/small');

		if ($existing.length) {
			$existing
				.attr('data-unread', isUnread ? '1' : '0')
				.toggleClass('message-new is-unread', isUnread)
				.toggleClass('is-read', !isUnread)
				.toggleClass('is-active', isActive)
				.toggleClass('ossn-recent-message-status-online', isOnline)
				.toggleClass('ossn-recent-message-status-offline', !isOnline);

			var $preview = $existing.find('.ossn-msg-conv-preview').first();
			if (item.snippet !== undefined) {
				var $textEl = $preview.find('.reply-text-from, .reply-text, .ossn-msg-conv-snippet, .ossn-recent-message-snippet, .message-text').first();
				if ($textEl.length) {
					var displayText = isOutgoing ? ('You: ' + snippetText) : snippetText;
					$textEl.text(displayText);
				} else if ($preview.length) {
					var cls = isOutgoing ? 'reply-text' : 'reply-text-from';
					var body = isOutgoing ? ('You: ' + msgEscapeHtml(snippetText)) : msgEscapeHtml(snippetText);
					$preview.html('<span class="' + cls + '">' + body + '</span>');
				}
			}

			var $check = $preview.find('.ossn-msgrecent-check-read');
			if (showSeenTick) {
				if (!$check.length) {
					var $target = $preview.find('.reply-text, .reply-text-from').last();
					$check = $('<i class="ossn-msgrecent-check-read fa fa-check" aria-hidden="true"></i>');
					if ($target.length) {
						$target.append($check);
					} else {
						$preview.append($check);
					}
				}
				$check.show();
			} else if ($check.length) {
				$check.hide();
			}

			if (item.time_label) {
				$existing.find('.ossn-msg-conv-time, .time-created').first().text(String(item.time_label));
			}

			var $dot = $existing.find('[data-msg-presence-dot]');
			if ($dot.length) {
				$dot
					.toggleClass('ossn-inmessage-status-online', isOnline)
					.toggleClass('ossn-inmessage-status-offline', !isOnline);
			}

			var $badge = $existing.find('.ossn-msg-unread-badge');
			if (isUnread) {
				if (!$badge.length) {
					$existing.append('<span class="ossn-msg-unread-badge"></span>');
				}
			} else {
				$badge.remove();
			}

			var $firstRow = $container.find('.ossn-msg-conv-item, .ossn-recent-message-item').first();
			if ($firstRow.length && $firstRow[0] !== $existing[0]) {
				$existing.insertBefore($firstRow);
			}
		} else if (activeRailFilter === 'all' && recentLoadedOffsets[1]) {
			var previewCls = isOutgoing ? 'reply-text' : 'reply-text-from';
			var previewBody = isOutgoing ? ('You: ' + msgEscapeHtml(snippetText)) : msgEscapeHtml(snippetText);
			var checkHtml = showSeenTick ? '<i class="ossn-msgrecent-check-read fa fa-check" aria-hidden="true"></i>' : '';

			var html =
				'<div data-guid="' + guid + '" data-username="' + msgEscapeHtml(item.username || '') + '" data-unread="' + (isUnread ? '1' : '0') + '"' +
					' class="ossn-msg-conv-item ossn-recent-message-item user-item' +
						(isActive ? ' is-active' : '') +
						(isUnread ? ' message-new is-unread' : ' is-read') +
						(isOnline ? ' ossn-recent-message-status-online' : ' ossn-recent-message-status-offline') + '">' +
					'<div class="ossn-msg-avatar-wrap">' +
						'<img class="ossn-msg-avatar image user-icon-smaller" src="' + msgEscapeHtml(icon) + '" alt="' + msgEscapeHtml(item.fullname || item.username || '') + '" onerror="this.src=\'' + msgEscapeHtml(fallbackAvatar) + '\';this.onerror=null;">' +
						'<span class="ossn-msg-presence ossn-inmessage-status-circle ' + (isOnline ? 'ossn-inmessage-status-online' : 'ossn-inmessage-status-offline') + '" data-msg-presence-dot="" data-guid="' + guid + '"></span>' +
					'</div>' +
					'<div class="ossn-msg-conv-meta data">' +
						'<div class="ossn-msg-conv-row">' +
							'<span class="ossn-msg-conv-name name">' + msgEscapeHtml(item.fullname || item.username || '') + '</span>' +
							'<span class="ossn-msg-conv-time time time-created">' + msgEscapeHtml(item.time_label || '') + '</span>' +
						'</div>' +
						'<div class="ossn-msg-conv-preview reply"><span class="' + previewCls + '">' + previewBody + checkHtml + '</span></div>' +
					'</div>' +
					(isUnread ? '<span class="ossn-msg-unread-badge"></span>' : '') +
				'</div>';

			var $first = $container.find('.ossn-msg-conv-item, .ossn-recent-message-item').first();
			if ($first.length) {
				$(html).insertBefore($first);
			} else {
				$container.prepend(html);
			}
		}

		applyRailFilterToRows(activeRailFilter, '');
	}

	function renderSearchDropdownPage() {
		var $results = getSearchResultsEl();
		if (!$results.length) {
			return;
		}

		var total = searchState.results.length;
		var totalPages = Math.max(1, Math.ceil(total / SEARCH_PAGE_SIZE));
		if (searchState.page > totalPages) {
			searchState.page = totalPages;
		}
		if (searchState.page < 1) {
			searchState.page = 1;
		}

		if (!total) {
			$results
				.html('<div class="ossn-msg-search-hit is-empty"><span class="ossn-msg-search-hit-snippet">' + msgEscapeHtml(msgPrint('ossn:msg:search:empty', 'No matching chats')) + '</span></div>')
				.addClass('is-open');
			return;
		}

		var start = (searchState.page - 1) * SEARCH_PAGE_SIZE;
		var slice = searchState.results.slice(start, start + SEARCH_PAGE_SIZE);
		var fallbackAvatar = Ossn.site_url + 'components/OssnProfile/images/default-avatar.png';
		var html = '';

		$.each(slice, function(_, row) {
			var msgId = parseInt(row.id, 10) || 0;
			var peerGuid = parseInt(row.guid, 10) || 0;
			var offsetRecent = parseInt(row.offset_recent, 10) || 1;
			var usernameRaw = String(row.username || '');
			var avatarUrl = row.icon ? String(row.icon) : (Ossn.site_url + 'avatar/' + encodeURIComponent(usernameRaw) + '/small');
			var timeText = row.time_label ? String(row.time_label) : '';
			var snippetRaw = String(row.snippet || '');

			html += '<div class="ossn-msg-search-hit ossn-msg-recent-hit"' +
				' data-username="' + msgEscapeHtml(usernameRaw) + '"' +
				' data-guid="' + peerGuid + '"' +
				' data-message-id="' + msgId + '"' +
				' data-offset-recent="' + offsetRecent + '"' +
				' data-query="' + msgEscapeHtml(searchState.query || snippetRaw) + '">' +
				'<img class="ossn-msg-search-hit-avatar" src="' + msgEscapeHtml(avatarUrl) + '" alt="" onerror="this.src=\'' + msgEscapeHtml(fallbackAvatar) + '\';this.onerror=null;">' +
				'<div class="ossn-msg-search-hit-body">' +
					'<div class="ossn-msg-search-hit-top">' +
						'<strong>' + msgEscapeHtml(row.fullname || '') + '</strong>' +
						(timeText ? '<time class="ossn-msg-search-hit-date">' + msgEscapeHtml(timeText) + '</time>' : '') +
					'</div>' +
					'<span class="ossn-msg-search-hit-snippet">' + msgEscapeHtml(snippetRaw) + '</span>' +
				'</div>' +
			'</div>';
		});

		var canPrev = searchState.page > 1;
		var canNext = (searchState.page < totalPages) || searchState.hasMore;
		var hidePager = (totalPages <= 1 && !searchState.hasMore);
		var pageLabel = searchState.hasMore
			? ('Page ' + searchState.page + ' (' + total + '+)')
			: ('Page ' + searchState.page + ' of ' + totalPages);

		html += '<div class="ossn-msg-search-pagination' + (hidePager ? ' is-single-page' : '') + '">' +
			'<span class="ossn-msg-search-page-info">' + msgEscapeHtml(pageLabel) + '</span>' +
			'<div class="ossn-msg-search-page-actions">' +
				'<button type="button" class="ossn-msg-search-page-btn" data-search-page="prev"' + (canPrev ? '' : ' disabled') + '>Prev</button>' +
				'<button type="button" class="ossn-msg-search-page-btn" data-search-page="next"' + (canNext ? '' : ' disabled') + '>Next</button>' +
			'</div>' +
		'</div>';

		$results.html(html).addClass('is-open');
	}

	function requestRecentSearch(query, serverOffset, appendMode, targetPage) {
		searchState.requestSeq++;
		var reqId = searchState.requestSeq;
		searchState.loading = true;

		var url = Ossn.site_url + 'action/message/search_recent';
		if (typeof Ossn.AddTokensToUrl === 'function') {
			url = Ossn.AddTokensToUrl(url);
		}

		Ossn.PostRequest({
			url: url,
			action: true,
			params: '&q=' + encodeURIComponent(query) + '&offset_message_xhr_recent=' + encodeURIComponent(serverOffset),
			callback: function(res) {
				searchState.loading = false;
				if (reqId !== searchState.requestSeq) {
					return;
				}
				if (typeof res === 'string') {
					try { res = JSON.parse(res); } catch (e) { return; }
				}
				if (!res || !res.done) {
					searchState.results = [];
					searchState.hasMore = false;
					renderSearchDropdownPage();
					return;
				}

				var incoming = Array.isArray(res.results) ? res.results : [];
				if (appendMode) {
					var seen = {};
					$.each(searchState.results, function(_, item) {
						seen[String(item.guid) + ':' + String(item.id)] = true;
					});
					$.each(incoming, function(_, item) {
						var key = String(item.guid) + ':' + String(item.id);
						if (!seen[key]) {
							searchState.results.push(item);
							seen[key] = true;
						}
					});
				} else {
					searchState.results = incoming;
				}

				searchState.serverOffset = parseInt(res.offset_recent, 10) || serverOffset;
				searchState.hasMore = Boolean(res.has_more);
				searchState.page = targetPage || 1;
				renderSearchDropdownPage();
			}
		});
	}

	function fetchMessageContacts(query) {
		var $list = $('[data-msg-friend-list]').first();
		if (!$list.length) {
			return;
		}
		var seq = ++friendSearchSeq;
		var q = $.trim(query || '');
		var url = Ossn.site_url + 'action/message/contact/search';
		if (typeof Ossn.AddTokensToUrl === 'function') {
			url = Ossn.AddTokensToUrl(url);
		}

		$list.html(
			'<div class="ossn-msg-friend-empty">' +
				'<div class="ossn-loading"></div>' +
				'<span>' + msgEscapeHtml(msgPrint('ossn:msg:friends:loading', 'Loading friends...')) + '</span>' +
			'</div>'
		);

		Ossn.PostRequest({
			url: url,
			action: true,
			params: '&q=' + encodeURIComponent(q) + '&limit=25&offset=1',
			error: function() {
				if (seq !== friendSearchSeq) {
					return;
				}
				$list.html('<div class="ossn-msg-friend-empty">' + msgEscapeHtml(msgPrint('ossn:msg:friends:error', 'Could not load friends')) + '</div>');
			},
			callback: function(res) {
				if (seq !== friendSearchSeq) {
					return;
				}
				if (typeof res === 'string') {
					try { res = JSON.parse(res); } catch (e) {
						$list.html('<div class="ossn-msg-friend-empty">' + msgEscapeHtml(msgPrint('ossn:msg:friends:error', 'Could not load friends')) + '</div>');
						return;
					}
				}
				var list = (res && res.done && Array.isArray(res.friends)) ? res.friends : [];
				if (!list.length) {
					$list.html('<div class="ossn-msg-friend-empty">' + msgEscapeHtml(msgPrint('ossn:msg:friends:empty', 'No friends found')) + '</div>');
					return;
				}

				var fallbackAvatar = Ossn.site_url + 'components/OssnProfile/images/default-avatar.png';
				var html = '';
				$.each(list, function(_, f) {
					var guid = parseInt(f.guid, 10) || 0;
					var uname = String(f.username || '');
					var fname = String(f.fullname || uname);
					var icon = String(f.icon || (Ossn.site_url + 'avatar/' + encodeURIComponent(uname) + '/small'));
					var isOnline = Number(f.online) === 1;

					html += '<button type="button" class="ossn-msg-friend-item" data-msg-friend-item' +
						' data-guid="' + guid + '"' +
						' data-username="' + msgEscapeHtml(uname) + '">' +
						'<span class="ossn-msg-avatar-wrap">' +
							'<img class="ossn-msg-avatar user-icon-smaller" src="' + msgEscapeHtml(icon) + '" alt="" onerror="this.src=\'' + msgEscapeHtml(fallbackAvatar) + '\';this.onerror=null;" />' +
							'<span class="ossn-msg-presence ossn-inmessage-status-circle ' + (isOnline ? 'ossn-inmessage-status-online' : 'ossn-inmessage-status-offline') + '"></span>' +
						'</span>' +
						'<span class="ossn-msg-friend-meta">' +
							'<span class="ossn-msg-friend-name">' + msgEscapeHtml(fname) + '</span>' +
							(uname ? '<span class="ossn-msg-friend-username">@' + msgEscapeHtml(uname) + '</span>' : '') +
						'</span>' +
					'</button>';
				});
				$list.html(html);
			}
		});
	}

	function syncThreadXhrSearchQuery(guid, query, msgId) {
		var targetGuid = parseInt(guid, 10) || 0;
		var q = $.trim(query || '');
		if (!targetGuid || q.length < 2) {
			return;
		}
		var url = Ossn.site_url + 'action/message/search_in_thread';
		if (typeof Ossn.AddTokensToUrl === 'function') {
			url = Ossn.AddTokensToUrl(url);
		}
		Ossn.PostRequest({
			url: url,
			action: true,
			params: '&q=' + encodeURIComponent(q) + '&guid=' + encodeURIComponent(targetGuid),
			callback: function(res) {
				if (typeof res === 'string') {
					try { res = JSON.parse(res); } catch (e) { return; }
				}
				var match = null;
				if (res && res.done && Array.isArray(res.results) && res.results.length) {
					if (msgId) {
						for (var i = 0; i < res.results.length; i++) {
							if (parseInt(res.results[i].id, 10) === msgId) {
								match = res.results[i];
								break;
							}
						}
					}
					if (!match) {
						match = res.results[0];
					}
				}
				var resolvedId = match ? (parseInt(match.id, 10) || msgId || 0) : (msgId || 0);
				var resolvedOffset = match ? (parseInt(match.offset, 10) || 1) : 1;
				if (resolvedId && Ossn.msgHighlightItem(resolvedId)) {
					return;
				}
				Ossn.MsgJumpToMessage('', targetGuid, resolvedId, resolvedOffset);
			}
		});
	}

	Ossn.MsgJumpToRecent = function(username, guid, messageId, offsetRecent, searchQuery) {
		var targetGuid = parseInt(guid, 10) || 0;
		var msgId = parseInt(messageId, 10) || 0;
		var targetOffset = parseInt(offsetRecent, 10) || 1;
		var q = $.trim(searchQuery || searchState.query || '');
		var selector = '.messages-from .inner .ossn-recent-message-item[data-guid="' + targetGuid + '"], .ossn-msg-rail .ossn-msg-conv-item[data-guid="' + targetGuid + '"]';

		function findRow() {
			return targetGuid > 0 ? $(selector).first() : $();
		}

		function openThread() {
			var $row = findRow();
			if ($row.length) {
				if (!$row.is(':visible')) {
					syncTabButtons('all');
					applyRailFilterToRows('all', '');
				}
				$('.ossn-msg-rail .is-active, .messages-from .is-active').removeClass('is-active');
				$row.addClass('is-active');
				if (typeof $row[0].scrollIntoView === 'function') {
					$row[0].scrollIntoView({ block: 'nearest' });
				}
			}
			if (targetGuid > 0 && $('#message-append-' + targetGuid).length) {
				if (q.length >= 2) {
					syncThreadXhrSearchQuery(targetGuid, q, msgId);
				} else if (typeof Ossn.MsgJumpToMessage === 'function') {
					Ossn.MsgJumpToMessage(username, targetGuid, msgId, 1);
				}
				return;
			}
			if (username || targetGuid > 0) {
				Ossn.MsgLoadThreadAjax({
					guid: targetGuid,
					username: username,
					focusMsg: msgId,
					query: q,
					pushUrl: true
				});
			}
		}

		if (findRow().length || targetOffset <= 1) {
			openThread();
			return;
		}

		var maxOffset = targetOffset + 2;
		function stepLoad(current) {
			if (findRow().length || current > maxOffset) {
				openThread();
				return;
			}
			delete recentLoadedOffsets[current];
			fetchRailPage(current, false, 'all', function(added) {
				if (findRow().length) {
					openThread();
					return;
				}
				if (added === 0 && current >= targetOffset) {
					openThread();
					return;
				}
				stepLoad(current + 1);
			});
		}

		stepLoad(1);
	};

	Ossn.sendTypingStatus = function(state, target) {
		var recipient = (target && target.guid) ? target : getActiveRecipient();
		var toGuid = parseInt(recipient.guid, 10) || 0;
		if (!toGuid) {
			return;
		}

		var isStop = (state === 'stop');
		var now = Date.now();

		if (!isStop) {
			if (typingState.lastToGuid === toGuid && (now - typingState.lastSentAt) < TYPING_THROTTLE_MS) {
				return;
			}
			if (typingState.inflight) {
				return;
			}
		} else if (typingState.lastToGuid !== toGuid && typingState.lastSentAt === 0) {
			return;
		}

		var url = Ossn.AddTokenToUrl(Ossn.site_url + 'action/message/typing');
		typingState.inflight = true;
		if (!isStop) {
			typingState.lastSentAt = now;
			typingState.lastToGuid = toGuid;
		}

		$.ajax({
			url: url,
			type: 'POST',
			dataType: 'json',
			data: {
				to: toGuid,
				to_guid: toGuid,
				state: isStop ? 'stop' : 'typing'
			},
			complete: function() {
				typingState.inflight = false;
				if (isStop) {
					typingState.lastSentAt = 0;
					typingState.lastToGuid = 0;
				}
			}
		});
	};

	Ossn.setTypingState = function(toGuid, isTyping) {
		var guid = parseInt(toGuid, 10) || 0;
		if (!guid) {
			return;
		}
		if (isTyping) {
			Ossn.sendTypingStatus('typing', { guid: guid });
		} else {
			if (typingState.idleTimer) {
				clearTimeout(typingState.idleTimer);
			}
			Ossn.sendTypingStatus('stop', { guid: guid });
		}
	};

	function scheduleTypingStop(recipient) {
		if (typingState.idleTimer) {
			clearTimeout(typingState.idleTimer);
		}
		typingState.idleTimer = setTimeout(function() {
			Ossn.sendTypingStatus('stop', recipient);
		}, TYPING_IDLE_MS);
	}

	Ossn.SendMessage = function($user) {
		var $form = $('#message-send-' + $user);
		if (!$form.length) {
			return;
		}
		Ossn.ajaxRequest({
			url: Ossn.site_url + 'action/message/send',
			form: '#message-send-' + $user,
			action: true,
			containMedia: true,
			beforeSend: function() {
				$form.find('[data-msg-send-btn], [data-msg-quick-action], input[type=submit]').addClass('is-hidden');
				$form.find('.ossn-loading').removeClass('ossn-hidden');
			},
			callback: function(callback) {
				if (callback !== '0') {
					$('#message-append-' + $user).append(callback);
					syncLastNotifiedMessageId();
				}
				$form.find('.ossn-omessage-attachment').val('');
				$form.find('.ossn-message-attachment-details').html('').hide();
				$form.find('textarea').val('').css({ height: '32px', overflowY: 'hidden' });
				$form.find('.ossn-loading').addClass('ossn-hidden');
				Ossn.msgSyncComposer($form);
				Ossn.setTypingState($user, 0);
				msgScrollUserInteracted = false;
				Ossn.message_scrollMove($user, true);
			}
		});
	};

	Ossn.SendQuickLike = function(targetGuid) {
		var guid = parseInt(targetGuid, 10) || getActiveRecipient().guid;
		var $form = $('#message-send-' + guid);
		if (!guid || !$form.length) {
			return;
		}

		bindMessageSendForm(guid);

		var $textarea = $form.find('textarea[name="message"], [data-msg-typing-input]').first();
		$form.find('[data-msg-quick-like-input="1"]').remove();
		var $tempInput = $('<input type="hidden" name="message" data-msg-quick-like-input="1">')
			.val('\uD83D\uDC4D')
			.appendTo($form);

		$textarea.prop('disabled', true);
		$form.find('[data-msg-send-btn], [data-msg-quick-action], input[type=submit]').addClass('is-hidden');
		$form.find('.ossn-loading').removeClass('ossn-hidden');

		var cleaned = false;
		var cleanup = function() {
			if (cleaned) {
				return;
			}
			cleaned = true;
			$tempInput.remove();
			$textarea.prop('disabled', false);
			$form.find('.ossn-loading').addClass('ossn-hidden');
			Ossn.msgSyncComposer($form);
			Ossn.setTypingState(guid, 0);
			syncLastNotifiedMessageId();
			msgScrollUserInteracted = false;
			Ossn.message_scrollMove(guid, true);
		};

		$(document).one('ajaxComplete', function(event, xhr, settings) {
			if (settings && settings.url && settings.url.indexOf('action/message/send') !== -1) {
				cleanup();
			}
		});

		setTimeout(cleanup, 6000);

		if (typeof $form[0].requestSubmit === 'function') {
			$form[0].requestSubmit();
		} else {
			$form.trigger('submit');
		}
	};

	Ossn.MsgPoll = function() {
		if (pollInFlight || document.hidden) {
			return;
		}
		var $shell = $('.ossn-msg-shell').first();
		if (!$shell.length) {
			return;
		}

		var recipient = getActiveRecipient();
		var username = recipient.username || '';
		var guid = recipient.guid || 0;
		var recentGuids = getVisibleRecentGuids();

		var url = Ossn.site_url + 'messages/xhr/polling' + (username ? ('/' + encodeURIComponent(username)) : '');
		pollInFlight = true;

		Ossn.PostRequest({
			url: url,
			action: false,
			params: '&recent_guids=' + encodeURIComponent(recentGuids.join(',')) + '&since_id=' + encodeURIComponent(lastNotifiedMessageId),
			error: function() {
				pollInFlight = false;
			},
			callback: function(res) {
				pollInFlight = false;
				if (!res || typeof res !== 'object' || res.done === false) {
					return;
				}

				if (typeof res.unread_count !== 'undefined') {
					var unreadCount = parseInt(res.unread_count, 10) || 0;
					$('#ossn-notif-messages .ossn-notification-badge').text(unreadCount > 0 ? unreadCount : '');
				}

				if (guid > 0) {
					var isOnline = Boolean(res.is_online);
					var lastActive = res.last_active || '';
					var $header = $('#message-with-user-widget');
					$header
						.toggleClass('ossn-inmessage-status-online', isOnline)
						.toggleClass('ossn-inmessage-status-offline', !isOnline);

					$('.ossn-msg-thread-user [data-msg-presence-dot][data-guid="' + guid + '"]')
						.toggleClass('ossn-inmessage-status-online', isOnline)
						.toggleClass('ossn-inmessage-status-offline', !isOnline);

					var $presenceText = $('.ossn-msg-thread-user [data-msg-presence-text][data-guid="' + guid + '"]');
					if ($presenceText.length) {
						$presenceText.text(isOnline ? Ossn.Print('ossn:msg:online') : lastActive);
					}

					var isTyping = Boolean(res.is_typing);
					var $threadUser = $('.ossn-msg-thread-user');
					var $statusSlot = $threadUser.find('[data-msg-status-slot][data-guid="' + guid + '"]');
					var $typingEl = $threadUser.find('[data-msg-typing-indicator][data-guid="' + guid + '"]');
					if (!$typingEl.length) {
						$typingEl = $('[data-msg-typing-indicator][data-guid="' + guid + '"]');
					}
					$threadUser.toggleClass('is-typing', isTyping);
					$statusSlot.toggleClass('is-typing', isTyping);
					if ($typingEl.length) {
						$typingEl.text(isTyping ? Ossn.Print('ossn:msg:typing') : '');
					}

					if (res.html) {
						var scrollEl = getStreamScrollEl(guid);
						var shouldStickBottom = !msgScrollUserInteracted || isNearBottom(scrollEl, 140);
						var appended = 0;
						var shouldPlaySound = false;
						var myGuid = parseInt($shell.attr('data-current-guid') || '0', 10) || 0;

						var $temp = $('<div>').html(res.html);
						$temp.find('[id^="message-item-"]').each(function() {
							var id = $(this).attr('id');
							var msgId = parseInt(String(id || '').replace('message-item-', ''), 10) || 0;
							var senderGuid = parseInt($(this).attr('data-from') || $(this).attr('data-guid') || '0', 10) || 0;

							if (id && !$('#' + id).length) {
								$('#message-append-' + guid).append(this);
								appended++;
								if (msgId > lastNotifiedMessageId && (!myGuid || senderGuid !== myGuid)) {
									lastNotifiedMessageId = msgId;
									shouldPlaySound = true;
								}
							}
						});

						if (appended > 0) {
							$threadUser.removeClass('is-typing');
							$statusSlot.removeClass('is-typing');
							if ($typingEl.length) {
								$typingEl.text('');
							}
							if (shouldPlaySound) {
								Ossn.playSound(guid);
							}
							if (shouldStickBottom) {
								Ossn.message_scrollMove(guid, true);
							}
						}
					}
				}

				if (res.recent_status) {
					$.each(res.recent_status, function(peerGuid, status) {
						var peerOnline = (typeof status === 'object' && status !== null) ? Boolean(status.online) : Boolean(status);
						var $row = $('.ossn-msg-rail [data-guid="' + peerGuid + '"]').closest('.ossn-msg-conv-item, .ossn-recent-message-item');
						$row
							.toggleClass('ossn-recent-message-status-online', peerOnline)
							.toggleClass('ossn-recent-message-status-offline', !peerOnline);

						$('.ossn-msg-rail [data-msg-presence-dot][data-guid="' + peerGuid + '"]')
							.toggleClass('ossn-inmessage-status-online', peerOnline)
							.toggleClass('ossn-inmessage-status-offline', !peerOnline);
					});
				}

				if ($.isArray(res.rail_updates)) {
					for (var i = res.rail_updates.length - 1; i >= 0; i--) {
						upsertRailConversation(res.rail_updates[i]);
					}
				}

				if (res.latest_id && parseInt(res.latest_id, 10) > lastNotifiedMessageId) {
					lastNotifiedMessageId = parseInt(res.latest_id, 10);
				}
			}
		});
	};

	Ossn.getMessages = function($user, $guid) {
		Ossn.MsgPoll();
	};

	Ossn.getRecent = function($user) {
		Ossn.PostRequest({
			url: Ossn.site_url + 'messages/getrecent/' + $user,
			action: false,
			callback: function(callback) {
				$('#get-recent').html(callback).addClass('inner');
				$('.messages-from').find('.inner').remove();
				$('#get-recent').appendTo('.messages-from').show();
				recentLoadedOffsets = { 1: true };
				unreadLoadedOffsets = {};
				applyRailFilterToRows(activeRailFilter, getSearchInputEl().val());
			}
		});
	};

	Ossn.playSound = function(peerGuid) {
		var $shell = $('.ossn-msg-shell').first();
		var targetGuid = parseInt(peerGuid, 10) || getActiveRecipient().guid;
		if (targetGuid && isThreadMuted($shell, targetGuid)) {
			return;
		}
		var audio = document.getElementById('ossn-chat-sound');
		if (!audio) {
			return;
		}
		try {
			audio.currentTime = 0;
			var played = audio.play();
			if (played && typeof played.catch === 'function') {
				played.catch(function() {});
			}
		} catch (e) {}
	};

	Ossn.MessageplaySound = function(peerGuid) {
		Ossn.playSound(peerGuid);
	};

	Ossn.message_scrollMove = function(fid, force) {
		var scrollEl = getStreamScrollEl(fid);
		var message = document.getElementById('message-append-' + fid);
		if (!force && msgScrollUserInteracted && scrollEl && !isNearBottom(scrollEl, 140)) {
			return scrollEl.scrollTop;
		}
		if (scrollEl) {
			scrollEl.scrollTop = scrollEl.scrollHeight;
		}
		if (message && message !== scrollEl) {
			message.scrollTop = message.scrollHeight;
		}
		if (scrollEl) {
			return scrollEl.scrollTop;
		}
		return message ? message.scrollTop : 0;
	};

	Ossn.msgHighlightItem = function(messageId) {
		var $target = $('#message-item-' + messageId + ' .ossn-msg-bubble');
		if (!$target.length) {
			return false;
		}
		$target[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
		$target.addClass('is-jump-target');
		setTimeout(function() {
			$target.removeClass('is-jump-target');
		}, 2200);
		return true;
	};

	Ossn.MsgJumpToMessage = function(username, guid, messageId, offset) {
		var targetGuid = parseInt(guid, 10) || 0;
		var msgId = parseInt(messageId, 10) || 0;
		var startOffset = parseInt(offset, 10) || 1;
		var $container = $('#message-append-' + targetGuid);
		var $stream = $container.closest('.ossn-msg-stream');

		if (!$container.length) {
			if (username) {
				var url = Ossn.site_url + 'messages/message/' + encodeURIComponent(username);
				if (msgId > 0) {
					url += '?focus_msg=' + encodeURIComponent(msgId);
				}
				Ossn.redirect(url);
			}
			return;
		}

		if (msgId && Ossn.msgHighlightItem(msgId)) {
			return;
		}

		var visited = {};
		var rowsById = {};
		var maxPages = 30;
		var pagHtml = '';

		$container.find('[id^="message-item-"]').each(function() {
			if (this.id) {
				rowsById[this.id] = this;
			}
		});

		function rebuildContainer() {
			var ids = Object.keys(rowsById);
			ids.sort(function(a, b) {
				var idA = parseInt(String(a).replace('message-item-', ''), 10) || 0;
				var idB = parseInt(String(b).replace('message-item-', ''), 10) || 0;
				return idA - idB;
			});

			var ordered = [];
			for (var i = 0; i < ids.length; i++) {
				ordered.push(rowsById[ids[i]]);
			}

			var $existingPag = $container.find('.container-table-pagination').first();
			if (pagHtml && $existingPag.length) {
				$existingPag.html(pagHtml);
			} else if (pagHtml && !$existingPag.length) {
				$container.prepend('<div class="container-table-pagination">' + pagHtml + '</div>');
			}

			$container.find('[id^="message-item-"]').detach();
			if (ordered.length) {
				$container.append(ordered);
			}
		}

		function mergePageHtml(html, isFirstPage) {
			var $wrapper = $('<div>').html(html);
			var $source = $wrapper.find('.message-inner');
			if (!$source.length) {
				$source = $wrapper;
			}

			var $items = $source.find('[id^="message-item-"]');
			if (!$items.length) {
				return { count: 0, nextOffset: 0 };
			}

			if (isFirstPage) {
				var nextPagHtml = $.trim($source.find('.container-table-pagination').first().html() || '');
				if (nextPagHtml) {
					pagHtml = nextPagHtml;
				}
			}

			$items.each(function() {
				if (this.id) {
					rowsById[this.id] = this;
				}
			});

			rebuildContainer();

			var nextHref = $source.find('.container-table-pagination .ossn-pagination .active').next().find('a').attr('href');
			var nextOffset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_with', nextHref), 10) || 0;
			return { count: $items.length, nextOffset: nextOffset };
		}

		function finishJump() {
			rebuildContainer();
			if (msgId) {
				Ossn.msgHighlightItem(msgId);
			}
		}

		function fetchPage(currentOffset, pageIndex) {
			if (visited[currentOffset] || pageIndex > maxPages) {
				finishJump();
				return;
			}
			visited[currentOffset] = true;

			Ossn.PostRequest({
				url: Ossn.site_url + 'messages/xhr/with?offset_message_xhr_with=' + currentOffset + '&guid=' + targetGuid,
				beforeSend: function() {
					if (pageIndex === 1 && $stream.length && !$stream.find('.ossn-messages-with-pagination-loading').length) {
						$stream.prepend('<div class="ossn-messages-with-pagination-loading"><div class="ossn-loading"></div></div>');
					}
				},
				callback: function(callback) {
					$stream.find('.ossn-messages-with-pagination-loading').remove();
					if (!callback || callback === '0') {
						finishJump();
						return;
					}

					var info = mergePageHtml(callback, pageIndex === 1);
					if (msgId && Ossn.msgHighlightItem(msgId)) {
						return;
					}

					var nextOffset = info.nextOffset || (info.count >= 10 ? currentOffset + 1 : 0);
					if (nextOffset && !visited[nextOffset]) {
						fetchPage(nextOffset, pageIndex + 1);
					} else {
						finishJump();
					}
				}
			});
		}

		fetchPage(startOffset, 1);
	};

	Ossn.MessageNotifcationPagination = function(event, $calledOnce) {
		if ($('.ossn-notification-messages .ossn-pagination').visibleInScroll().isVisible) {
			var $element = $('.ossn-notification-messages .container-table-pagination');
			var $next = $element.find('.ossn-pagination .active').next();
			var $last = $element.find('.ossn-pagination').find('li:last');
			var $last_offset = Ossn.MessagesURLparam('offset_message_xhr_recent', $last.find('a').attr('href'));
			var selfElement = $element;
			if ($next.length) {
				var $offset = Ossn.MessagesURLparam('offset_message_xhr_recent', $next.find('a').attr('href'));
				var $url = '?offset_message_xhr_recent=' + $offset;
				if ($.inArray($url, $calledOnce) == -1 && $offset > 0) {
					$calledOnce.push($url);
					Ossn.PostRequest({
						url: Ossn.site_url + 'messages/xhr/notification' + $url,
						beforeSend: function() {
							$('.ossn-notification-messages').append('<div class="ossn-messages-notification-pagination-loading"><div class="ossn-loading"></div></div>');
						},
						callback: function(callback) {
							var $el = $(callback).find('.ossn-notification-messages');
							if ($el.length) {
								var $clone = $el.find('.container-table-pagination').html();
								$el.find('.container-table-pagination').remove();
								$('.ossn-notification-messages').append($el.html());
								selfElement.html($clone).appendTo('.ossn-notification-messages');
								$('.ossn-messages-notification-pagination-loading').remove();
								if ($offset == $last_offset) {
									$('.ossn-notification-messages .container-table-pagination').fadeOut();
								}
							}
						}
					});
				}
			}
		}
	};

	function setMobileThreadState($shell, openThread) {
		if (!$shell.length || $(window).width() > 991) {
			return;
		}
		$shell.removeClass('is-mobile-thread is-mobile-drawer');
		if (openThread) {
			$shell.addClass('is-mobile-thread');
		}
	}

	function showThreadDummyLoader($thread) {
		if (!$thread.length) {
			return;
		}
		$thread.addClass('is-thread-loading');
		if (!$thread.find('.ossn-msg-thread-overlay').length) {
			$thread.append(
				'<div class="ossn-msg-thread-overlay" aria-hidden="true">' +
					'<div class="ossn-msg-skeleton-header">' +
						'<div class="ossn-msg-skeleton-avatar"></div>' +
						'<div class="ossn-msg-skeleton-lines">' +
							'<div class="ossn-msg-skeleton-line is-short"></div>' +
							'<div class="ossn-msg-skeleton-line is-tiny"></div>' +
						'</div>' +
					'</div>' +
					'<div class="ossn-msg-skeleton-body">' +
						'<div class="ossn-msg-skeleton-row"></div>' +
						'<div class="ossn-msg-skeleton-row is-sent"></div>' +
						'<div class="ossn-msg-skeleton-row"></div>' +
						'<div class="ossn-msg-skeleton-row is-sent"></div>' +
					'</div>' +
				'</div>'
			);
		}
	}

	function hideThreadDummyLoader($thread) {
		$thread.removeClass('is-thread-loading');
		$thread.find('.ossn-msg-thread-overlay').remove();
	}

	function extractThreadParts(html) {
		var $tmp = $('<div>').html(html);
		var $shell = $tmp.find('.ossn-msg-shell').first();
		var $root = $shell.length ? $shell : $tmp;
		var $thread = $root.find('.ossn-msg-thread').first();

		return {
			threadHtml: $thread.length ? $thread.html() : '',
			drawerHtml: $root.find('.ossn-msg-drawer').html() || '',
			guid: parseInt($shell.attr('data-active-guid') || $root.find('#message-with-user-widget').attr('data-guid') || $root.find('.message-inner').attr('data-guid') || 0, 10) || 0,
			username: String($shell.attr('data-active-username') || '')
		};
	}

	Ossn.MsgLoadThreadAjax = function(opts) {
		opts = opts || {};
		var username = String(opts.username || '').trim();
		var guid = parseInt(opts.guid, 10) || 0;
		var focusMsg = parseInt(opts.focusMsg, 10) || 0;
		var query = $.trim(opts.query || '');
		var pushUrl = opts.pushUrl !== false;

		var $shell = $('.ossn-msg-shell').first();
		if (!$shell.length || (!username && !guid)) {
			return;
		}

		var $thread = $shell.find('.ossn-msg-thread').first();
		var $drawer = $shell.find('.ossn-msg-drawer').first();
		var token = ++threadLoadToken;

		var params = ['xhr_thread=1'];
		if (guid > 0) {
			params.push('guid=' + encodeURIComponent(guid));
		}
		if (focusMsg > 0) {
			params.push('focus_msg=' + encodeURIComponent(focusMsg));
		}
		if (query.length >= 2) {
			params.push('msg_q=' + encodeURIComponent(query));
		}

		var basePath = username
			? ('messages/message/' + encodeURIComponent(username))
			: ('messages/xhr/thread');
		var xhrUrl = Ossn.site_url + basePath + '?' + params.join('&');
		var browserUrl = username
			? (Ossn.site_url + 'messages/message/' + encodeURIComponent(username) + (focusMsg > 0 ? ('?focus_msg=' + encodeURIComponent(focusMsg)) : ''))
			: '';

		$shell.find('.ossn-msg-rail .ossn-msg-conv-item, .ossn-msg-rail .ossn-recent-message-item')
			.removeClass('is-active')
			.filter('[data-guid="' + guid + '"]')
			.addClass('is-active')
			.removeClass('message-new')
			.find('.ossn-msg-unread-badge').remove();

		setMobileThreadState($shell, true);
		showThreadDummyLoader($thread);

		$.ajax({
			url: xhrUrl,
			method: 'GET',
			dataType: 'html',
			cache: false,
			success: function(raw) {
				if (token !== threadLoadToken) {
					return;
				}
				var parts = extractThreadParts(raw);
				if (!parts.threadHtml) {
					hideThreadDummyLoader($thread);
					if (browserUrl) {
						window.location.href = browserUrl;
					}
					return;
				}

				$thread.html(parts.threadHtml);
				if (parts.drawerHtml && $drawer.length) {
					$drawer.html(parts.drawerHtml);
				}

				var activeGuid = parts.guid || guid;
				if (activeGuid > 0) {
					$shell.attr('data-active-guid', activeGuid);
					resetThreadPagination(activeGuid);
				}
				if (parts.username || username) {
					$shell.attr('data-active-username', parts.username || username);
				}

				syncDrawerStateUI($shell);
				syncMuteButtonUI($shell);
				syncLastNotifiedMessageId();

				msgScrollUserInteracted = false;
				$thread.find('.ossn-msg-composer').each(function() {
					Ossn.msgSyncComposer($(this));
				});
				initMessageSendForms($thread);

				if (pushUrl && browserUrl && window.history && window.history.pushState) {
					window.history.pushState({
						guid: activeGuid,
						username: parts.username || username,
						focusMsg: focusMsg
					}, '', browserUrl);
				}

				requestAnimationFrame(function() {
					if (activeGuid > 0 && !focusMsg && query.length < 2) {
						Ossn.message_scrollMove(activeGuid, true);
					}
					hideThreadDummyLoader($thread);
					if (query.length >= 2 && activeGuid > 0) {
						syncThreadXhrSearchQuery(activeGuid, query, focusMsg);
					} else if (focusMsg > 0 && typeof Ossn.msgHighlightItem === 'function') {
						if (!Ossn.msgHighlightItem(focusMsg) && activeGuid > 0) {
							Ossn.MsgJumpToMessage(parts.username || username, activeGuid, focusMsg, 1);
						}
					}
				});
			},
			error: function() {
				if (token !== threadLoadToken) {
					return;
				}
				hideThreadDummyLoader($thread);
				if (browserUrl) {
					window.location.href = browserUrl;
				}
			}
		});
	};

	// Capture-phase XHR thread switch so legacy link/theme handlers cannot reload the page.
	document.addEventListener('click', function(e) {
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
			return;
		}
		var target = e.target && e.target.closest
			? e.target.closest('.ossn-msg-shell .ossn-msg-rail .ossn-msg-conv-item, .ossn-msg-shell .ossn-msg-rail .ossn-recent-message-item')
			: null;
		if (!target) {
			return;
		}

		var guid = parseInt(target.getAttribute('data-guid') || '0', 10) || 0;
		var href = String(target.getAttribute('href') || '');
		var match = href.match(/messages\/message\/([^/?#]+)/);
		var username = match ? decodeURIComponent(match[1]) : String(target.getAttribute('data-username') || '');

		if (!guid && !username) {
			return;
		}

		e.preventDefault();
		e.stopPropagation();

		if (typingState.lastToGuid > 0) {
			Ossn.sendTypingStatus('stop', {
				guid: typingState.lastToGuid,
				username: ''
			});
		}

		Ossn.MsgLoadThreadAjax({
			guid: guid,
			username: username,
			pushUrl: true
		});
	}, true);

	$(window).on('popstate', function(e) {
		var state = e.originalEvent && e.originalEvent.state;
		if (state && (state.guid || state.username)) {
			Ossn.MsgLoadThreadAjax({
				guid: state.guid || 0,
				username: state.username || '',
				focusMsg: state.focusMsg || 0,
				pushUrl: false
			});
		}
	});

	$(document).ready(function() {
		var threadSearchTimer = null;
		var touchClearTimer = null;

		function startMsgPolling() {
			clearInterval(pollTimer);
			pollTimer = null;
			if (!$('.ossn-msg-shell').length || document.hidden) {
				return;
			}
			pollTimer = setInterval(function() {
				if (document.hidden || !$('.ossn-msg-shell').length) {
					return;
				}
				Ossn.MsgPoll();
			}, POLL_INTERVAL_MS);
		}

		syncDrawerStateUI($('.ossn-msg-shell').first());
		syncMuteButtonUI($('.ossn-msg-shell').first());
		syncLastNotifiedMessageId();

		$('.ossn-msg-composer').each(function() {
			Ossn.msgSyncComposer($(this));
		});
		initMessageSendForms($(document));

		var $initInner = $('.ossn-msg-stream .message-inner').first();
		if ($initInner.length) {
			var initGuid = parseInt($initInner.attr('data-guid') || $('#message-with-user-widget').attr('data-guid'), 10) || 0;
			resetThreadPagination(initGuid);
			var focusMsg = parseInt(Ossn.MessagesURLparam('focus_msg', window.location.search), 10) || 0;
			var queryMsgQ = $.trim(Ossn.MessagesQueryParam('msg_q', window.location.search) || '');

			if (initGuid && !focusMsg && !queryMsgQ) {
				requestAnimationFrame(function() {
					if (!msgScrollUserInteracted) {
						Ossn.message_scrollMove(initGuid, true);
					}
				});
			} else if (initGuid && queryMsgQ.length >= 2) {
				syncThreadXhrSearchQuery(initGuid, queryMsgQ, focusMsg);
			} else if (initGuid && focusMsg) {
				if (!Ossn.msgHighlightItem(focusMsg)) {
					Ossn.MsgJumpToMessage('', initGuid, focusMsg, 1);
				}
			}
		}

		startMsgPolling();

		$(document).on('visibilitychange', function() {
			if (document.hidden) {
				clearInterval(pollTimer);
				pollTimer = null;
				return;
			}
			if ($('.ossn-msg-shell').length) {
				Ossn.MsgPoll();
				startMsgPolling();
			}
		});

		// Fallback submit guard in case a composer form was not yet bound.
		$(document).on('submit', 'form.ossn-msg-composer[id^="message-send-"], form.message-form-form[id^="message-send-"]', function(e) {
			var $form = $(this);
			var guid = parseInt(String(this.id || '').replace('message-send-', ''), 10) || 0;
			if (!guid) {
				return;
			}
			if ($form.attr('data-msg-ajax-bound') !== '1') {
				e.preventDefault();
				bindMessageSendForm(guid);
				$form.trigger('submit');
			}
		});

		// Delegated user-scroll flag (works across XHR thread swaps).
		$(document).on('wheel touchstart pointerdown', '.ossn-msg-stream', function() {
			msgScrollUserInteracted = true;
		});

		// Delegated thread older-message AJAX pagination (offset_message_xhr_with).
		$(document).on('scroll', '.ossn-msg-shell .ossn-msg-stream', function() {
			var scrollEl = this;
			var $msg_scroll = $(scrollEl);
			var $msg_inner = $msg_scroll.find('.message-inner').first();

			if (isNearBottom(scrollEl, 24)) {
				msgScrollUserInteracted = false;
			}
			if (!$msg_inner.length || scrollEl.scrollTop > 80) {
				return;
			}

			var userGuid = parseInt($msg_inner.attr('data-guid') || $('#message-with-user-widget').attr('data-guid') || $('.ossn-msg-shell').attr('data-active-guid') || 0, 10) || 0;
			if (!userGuid) {
				return;
			}

			if (threadPaginationState.guid !== userGuid) {
				resetThreadPagination(userGuid);
			}
			if (threadPaginationState.loading) {
				return;
			}

			var $pagination = $msg_inner.find('.container-table-pagination').first();
			if (!$pagination.length) {
				$pagination = $msg_scroll.find('.container-table-pagination').first();
			}
			if (!$pagination.length) {
				return;
			}

			var $next = $pagination.find('.ossn-pagination .active').next();
			var $last = $pagination.find('.ossn-pagination li:last a').attr('href');
			var lastOffset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_with', $last), 10) || 0;
			var nextOffset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_with', $next.find('a').attr('href')), 10) || 0;

			if (!nextOffset || (lastOffset > 0 && nextOffset > lastOffset) || threadPaginationState.loadedOffsets[nextOffset]) {
				return;
			}

			threadPaginationState.loadedOffsets[nextOffset] = true;
			threadPaginationState.loading = true;
			var prevHeight = scrollEl.scrollHeight;

			Ossn.PostRequest({
				url: Ossn.site_url + 'messages/xhr/with?offset_message_xhr_with=' + nextOffset + '&guid=' + userGuid,
				beforeSend: function() {
					if (!$msg_scroll.find('.ossn-messages-with-pagination-loading').length) {
						$pagination.after('<div class="ossn-messages-with-pagination-loading"><div class="ossn-loading"></div></div>');
					}
				},
				error: function() {
					delete threadPaginationState.loadedOffsets[nextOffset];
					threadPaginationState.loading = false;
					$msg_scroll.find('.ossn-messages-with-pagination-loading').remove();
				},
				callback: function(callback) {
					var $wrapper = $('<div>').html(callback);
					var $el = $wrapper.find('.message-inner');
					var $source = $el.length ? $el : $wrapper;
					$msg_scroll.find('.ossn-messages-with-pagination-loading').remove();

					var itemsToPrepend = [];
					$source.find('[id^="message-item-"]').each(function() {
						var id = $(this).attr('id');
						if (id && !$msg_inner.find('#' + id).length) {
							itemsToPrepend.push(this);
						}
					});

					if (itemsToPrepend.length) {
						var $pagParent = $pagination.parent();
						if ($pagParent.length && $pagParent[0] === $msg_inner[0]) {
							$pagination.after(itemsToPrepend);
						} else {
							$msg_inner.prepend(itemsToPrepend);
						}
					}

					var nextPag = $wrapper.find('.container-table-pagination').html();
					if ($.trim(nextPag)) {
						$pagination.html(nextPag);
					}
					if (!nextPag || (lastOffset > 0 && nextOffset >= lastOffset)) {
						$pagination.remove();
					}
					scrollEl.scrollTop = scrollEl.scrollHeight - prevHeight;
					threadPaginationState.loading = false;
				}
			});
		});

		// Quick Like button (sends actual thumbs-up emoji inside the active thread).
		$(document).on('click', '.ossn-msg-composer [data-msg-quick-action]', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $form = $btn.closest('form.ossn-msg-composer');
			var guid = parseInt($btn.attr('data-guid') || $form.find('input[name="to"], input[name="to_guid"], input[name="guid"]').val() || getActiveRecipient($btn).guid, 10) || 0;
			if (guid > 0) {
				Ossn.SendQuickLike(guid);
			}
		});

		// Mobile pane navigation (rail <-> thread <-> drawer).
		$(document).on('click', '.ossn-msg-shell [data-msg-mobile-pane], .ossn-msg-shell [data-msg-drawer-toggle], .ossn-msg-shell [data-msg-drawer-search]', function(e) {
			if ($(window).width() > 991) {
				return;
			}

			var $target = $(this);
			var $shell = $target.closest('.ossn-msg-shell');
			if (!$shell.length) {
				return;
			}

			if ($target.is('[data-msg-drawer-search]')) {
				$shell.removeClass('is-mobile-drawer').addClass('is-mobile-thread');
				return;
			}

			e.preventDefault();
			e.stopPropagation();

			var pane = $target.attr('data-msg-mobile-pane');
			if ($target.is('[data-msg-drawer-toggle]')) {
				pane = 'drawer';
			}

			$shell.removeClass('is-mobile-thread is-mobile-drawer');
			if (pane === 'thread') {
				$shell.addClass('is-mobile-thread');
			} else if (pane === 'drawer') {
				$shell.find('[data-msg-drawer]').removeClass('is-hidden');
				$shell.removeClass('is-drawer-closed').addClass('is-mobile-drawer');
			}
		});

		$(document).on('click', '.ossn-msg-rail-retry', function(e) {
			e.preventDefault();
			var $err = $(this).closest('.ossn-msg-rail-error');
			var offset = parseInt($err.attr('data-offset'), 10) || 1;
			var mode = $err.attr('data-filter') === 'unread' ? 'unread' : 'all';
			syncTabButtons(mode);
			delete getRailCache(mode)[offset];
			fetchRailPage(offset, offset === 1 && mode === 'unread', mode);
		});

		// Desktop drawer toggle + cookie persistence.
		$(document).on('click', '[data-msg-drawer-toggle]', function(e) {
			if ($(window).width() <= 991) {
				return;
			}
			e.preventDefault();
			var $btn = $(this);
			var $shell = $btn.closest('.ossn-msg-shell');
			var $drawer = $shell.length ? $shell.find('[data-msg-drawer]') : $('[data-msg-drawer]');
			if (!$drawer.length) {
				return;
			}
			var willOpen = $drawer.hasClass('is-hidden');
			$drawer.toggleClass('is-hidden', !willOpen);
			$shell.toggleClass('is-drawer-closed', !willOpen);
			$btn.attr('aria-expanded', willOpen ? 'true' : 'false');
			saveDrawerOpenState($shell, willOpen);
		});

		$(document).on('click', '[data-msg-drawer-search]', function(e) {
			e.preventDefault();
			var $shell = $(this).closest('.ossn-msg-shell');
			var $bar = $shell.find('[data-msg-thread-search]');
			var $input = $bar.find('[data-msg-thread-search-input]');
			$bar.removeClass('is-hidden');
			$input.trigger('focus');
		});

		$(document).on('click', '[data-msg-thread-search-close]', function() {
			var $bar = $(this).closest('[data-msg-thread-search]');
			$bar.addClass('is-hidden');
			$bar.find('[data-msg-thread-search-input]').val('');
			$bar.find('[data-msg-thread-search-results]').removeClass('is-open').empty();
		});

		$(document).on('focus', '[data-msg-thread-search-input]', function() {
			var $input = $(this);
			var $bar = $input.closest('[data-msg-thread-search]');
			var $results = $bar.find('[data-msg-thread-search-results]');
			if ($.trim($input.val()).length >= 2 && $.trim($results.html()).length > 0) {
				$results.addClass('is-open');
			}
		});

		$(document).on('input', '[data-msg-thread-search-input]', function() {
			var $input = $(this);
			var $bar = $input.closest('[data-msg-thread-search]');
			var $results = $bar.find('[data-msg-thread-search-results]');
			var $inner = $input.closest('.ossn-msg-shell').find('.ossn-msg-stream .message-inner');
			var guid = parseInt($inner.attr('data-guid'), 10) || 0;
			var q = $.trim($input.val());

			clearTimeout(threadSearchTimer);
			if (q.length < 2 || !guid) {
				$results.removeClass('is-open').empty();
				return;
			}

			threadSearchTimer = setTimeout(function() {
				var url = Ossn.site_url + 'action/message/search_in_thread';
				if (typeof Ossn.AddTokensToUrl === 'function') {
					url = Ossn.AddTokensToUrl(url);
				}
				Ossn.PostRequest({
					url: url,
					action: true,
					params: '&q=' + encodeURIComponent(q) + '&guid=' + encodeURIComponent(guid),
					callback: function(res) {
						if (typeof res === 'string') {
							try { res = JSON.parse(res); } catch (e) { return; }
						}
						if (!res || !res.done || !res.results || !res.results.length) {
							$results.html('<div class="ossn-msg-search-hit is-empty"><span class="ossn-msg-search-hit-snippet">' + msgEscapeHtml(msgPrint('ossn:msg:search:in_chat_empty', 'No matches in this chat')) + '</span></div>').addClass('is-open');
							return;
						}
						var html = '';
						$.each(res.results, function(_, row) {
							var msgId = parseInt(row.id, 10) || 0;
							var peerGuid = parseInt(row.guid, 10) || 0;
							var offset = parseInt(row.offset, 10) || 1;
							var timeText = row.time_label ? String(row.time_label) : '';
							html += '<div class="ossn-msg-search-hit" data-username="' + msgEscapeHtml(row.username) + '" data-guid="' + peerGuid + '" data-message-id="' + msgId + '" data-offset="' + offset + '">' +
								'<div class="ossn-msg-search-hit-body">' +
									'<div class="ossn-msg-search-hit-top">' +
										'<strong>' + msgEscapeHtml(row.fullname) + '</strong>' +
										(timeText ? '<time class="ossn-msg-search-hit-date">' + msgEscapeHtml(timeText) + '</time>' : '') +
									'</div>' +
									'<span class="ossn-msg-search-hit-snippet">' + msgEscapeHtml(row.snippet) + '</span>' +
								'</div>' +
							'</div>';
						});
						$results.html(html).addClass('is-open');
					}
				});
			}, 250);
		});

		// Recent rail auto-pagination (respects All / Unread filter mode).
		$('.ossn-messages-recent, .ossn-msg-rail-list').on('scroll', function() {
			var $pagWrap = $('.messages-from .inner .ossn-pagination');
			if (!$pagWrap.length || !$pagWrap.visibleInScroll().isVisible) {
				return;
			}
			var $element = $('.messages-from .inner .container-table-pagination');
			var $next = $element.find('.ossn-pagination .active').next();
			var $last = $element.find('.ossn-pagination').find('li:last');
			var $last_offset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_recent', $last.find('a').attr('href')), 10) || 0;
			var $offset = parseInt(Ossn.MessagesURLparam('offset_message_xhr_recent', $next.find('a').attr('href')), 10) || 0;
			var cache = getRailCache(activeRailFilter);

			if ($offset > 0 && !cache[$offset] && (!$last_offset || $offset <= $last_offset)) {
				fetchRailPage($offset, false, activeRailFilter);
			}
		});

		// All / Unread filter tabs (clears search, switches XHR mode, resets pagination).
		$(document).on('click', '.ossn-msg-tabs .ossn-msg-tab, .ossn-msg-tab', function(e) {
			e.preventDefault();
			var filter = parseTabFilter($(this));
			var hadQuery = $.trim(getSearchInputEl().val() || '').length > 0;

			syncTabButtons(filter);
			resetSearchState(true);

			if (filter === 'unread') {
				unreadLoadedOffsets = {};
				fetchRailPage(1, true, 'unread');
			} else if (hadQuery || Object.keys(unreadLoadedOffsets).length > 0) {
				recentLoadedOffsets = {};
				fetchRailPage(1, true, 'all');
			} else {
				applyRailFilterToRows('all', '');
			}
		});

		// Single rail search input handler -> action/message/search_recent.
		$(document).on('input', '.ossn-msg-search-box, [data-msg-search-input]', function() {
			var q = $.trim($(this).val());

			if (!q.length) {
				resetSearchState(false);
				applyRailFilterToRows(activeRailFilter, '');
				return;
			}

			clearTimeout(searchState.timer);
			setRailTabsVisibleForSearch(true);
			applyRailFilterToRows('all', q);

			if (q.length < 2) {
				searchState.requestSeq++;
				closeRecentSearchDropdown();
				return;
			}

			searchState.query = q;
			searchState.page = 1;
			searchState.serverOffset = getCurrentRecentOffset();
			searchState.hasMore = false;

			searchState.timer = setTimeout(function() {
				requestRecentSearch(q, searchState.serverOffset, false, 1);
			}, 250);
		});

		// Search dropdown pagination (Prev / Next + server offset_message_xhr_recent).
		$(document).on('click', '[data-search-page]', function(e) {
			e.preventDefault();
			e.stopPropagation();
			if (searchState.loading) {
				return;
			}
			var dir = $(this).attr('data-search-page');
			var totalPages = Math.max(1, Math.ceil(searchState.results.length / SEARCH_PAGE_SIZE));

			if (dir === 'prev') {
				if (searchState.page > 1) {
					searchState.page--;
					renderSearchDropdownPage();
				}
				return;
			}

			if (dir === 'next') {
				if (searchState.page < totalPages) {
					searchState.page++;
					renderSearchDropdownPage();
				} else if (searchState.hasMore && searchState.query) {
					var nextOffset = (searchState.serverOffset || 1) + 1;
					requestRecentSearch(searchState.query, nextOffset, true, searchState.page + 1);
				}
			}
		});

		// Click hit from recent search (reads query, sends XHR if already open, or loads thread via XHR).
		$(document).on('click', '.ossn-msg-recent-hit', function(e) {
			e.preventDefault();
			var $hit = $(this);
			var username = String($hit.attr('data-username') || '');
			var guid = parseInt($hit.attr('data-guid'), 10) || 0;
			var msgId = parseInt($hit.attr('data-message-id'), 10) || 0;
			var offsetRecent = parseInt($hit.attr('data-offset-recent'), 10) || 1;
			var hitQuery = String($hit.attr('data-query') || searchState.query || '');

			resetSearchState(true);
			Ossn.MsgJumpToRecent(username, guid, msgId, offsetRecent, hitQuery);
		});

		$(document).on('click', '.ossn-msg-search-hit:not(.ossn-msg-recent-hit):not(.is-empty)', function() {
			var $hit = $(this);
			$hit.closest('[data-msg-thread-search-results], [data-msg-search-results]').removeClass('is-open');
			Ossn.MsgJumpToMessage(
				$hit.attr('data-username') || $hit.data('username'),
				$hit.attr('data-guid') || $hit.data('guid'),
				$hit.attr('data-message-id') || $hit.data('message-id'),
				$hit.attr('data-offset') || $hit.data('offset') || 1
			);
		});

		// + New Message friend picker (action/message/contact/search).
		$(document).on('click', '[data-msg-new-chat]', function(e) {
			e.preventDefault();
			e.stopPropagation();
			var $btn = $(this);
			var $rail = $btn.closest('.ossn-msg-rail');
			var $picker = $rail.find('[data-msg-friend-picker]').first();
			var willOpen = $picker.hasClass('is-hidden');

			if (!willOpen) {
				closeFriendPicker($rail);
				return;
			}

			resetSearchState(false);
			$picker.removeClass('is-hidden');
			$btn.attr('aria-expanded', 'true');
			var $input = $picker.find('[data-msg-friend-search]').val('');
			fetchMessageContacts('');
			$input.trigger('focus');
		});

		$(document).on('click', '[data-msg-friend-close]', function(e) {
			e.preventDefault();
			closeFriendPicker($(this).closest('.ossn-msg-rail'));
		});

		$(document).on('input', '[data-msg-friend-search]', function() {
			var q = $(this).val();
			clearTimeout(friendSearchTimer);
			friendSearchTimer = setTimeout(function() {
				fetchMessageContacts(q);
			}, 200);
		});

		$(document).on('click', '[data-msg-friend-item]', function(e) {
			e.preventDefault();
			var $item = $(this);
			var guid = parseInt($item.attr('data-guid'), 10) || 0;
			var username = String($item.attr('data-username') || '');
			closeFriendPicker($item.closest('.ossn-msg-rail'));

			if (guid || username) {
				Ossn.MsgLoadThreadAjax({
					guid: guid,
					username: username,
					pushUrl: true
				});
			}
		});

		$(document).on('click', function(e) {
			if (!$(e.target).closest('[data-msg-friend-picker], [data-msg-new-chat]').length) {
				closeFriendPicker();
			}
		});

		$(document).on('keydown', function(e) {
			if (e.key === 'Escape' && !$('[data-msg-friend-picker]').hasClass('is-hidden')) {
				closeFriendPicker();
			}
		});

		// Drawer mute toggle (cookie persistence + bell SVG state).
		$(document).on('click', '.ossn-msg-shell [data-msg-drawer-mute]', function(e) {
			e.preventDefault();
			var $btn = $(this);
			var $shell = $btn.closest('.ossn-msg-shell');
			var peerGuid = parseInt($btn.attr('data-guid') || $shell.attr('data-active-guid') || '0', 10) || 0;
			if (!peerGuid) {
				return;
			}
			var nextMuted = !isThreadMuted($shell, peerGuid);
			setThreadMuted($shell, peerGuid, nextMuted);
			syncMuteButtonUI($shell);
		});

		$(document).on('input keyup change paste', '[data-msg-typing-input], .ossn-omessage-attachment', function() {
			var $form = $(this).closest('form.ossn-msg-composer');
			Ossn.msgSyncComposer($form);
		});

		$(document).on('click', '.ossn-message-icon-attachment', function() {
			var guid = $(this).attr('data-guid');
			$('#message-send-' + guid).find('.ossn-omessage-attachment').trigger('click');
		});

		$(document).on('change', '.ossn-omessage-attachment', function(e) {
			var $input = $(this);
			var guid = $input.attr('data-guid');
			var fileName = (e.target.files && e.target.files[0]) ? e.target.files[0].name : '';
			if (!fileName) {
				return;
			}
			var template = "<span class='ossn-omessage-attachment-name'>" + msgEscapeHtml(fileName) + "</span><span class='ossn-omessage-attachment-remove'><i class='fa fa-times'></i></span>";
			var $form = $('#message-send-' + guid);
			$form.find('.ossn-message-attachment-details').html(template).show();
			Ossn.msgSyncComposer($form);
		});

		$(document).on('click', '.ossn-omessage-attachment-remove', function() {
			var $form = $(this).closest('form');
			$form.find('.ossn-omessage-attachment').val('');
			$form.find('.ossn-message-attachment-details').html('').hide();
			Ossn.msgSyncComposer($form);
		});

		$(document).on('click', '.ossn-message-delete', function() {
			Ossn.MessageBox('messages/delete?id=' + $(this).attr('data-id'));
		});

		$(document).on('click', '.ossn-message-delete-conversation', function() {
			Ossn.MessageBox('messages/delete_conversation?id=' + $(this).attr('data-guid'));
		});

		$(document).on('click', function(e) {
			if ($(e.target).closest('.ossn-msg-row-actions, .ossn-msg-reaction-picker').length) {
				return;
			}
			$('.ossn-msg-reaction-picker').removeClass('is-open');
			$('.ossn-msg-row-actions').removeClass('is-open');
		});

		// Enter submits the composer form; Shift+Enter inserts a newline.
		$(document).on('keydown', '.ossn-msg-composer textarea, #ossn-message-send textarea', function(e) {
			if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
				e.preventDefault();
				var $form = $(this).closest('form');
				if (!$form.length) {
					return;
				}
				if (typeof $form.requestSubmit === 'function') {
					$form[0].requestSubmit();
				} else {
					$form.trigger('submit');
				}
			}
		});

		document.addEventListener('touchstart', function(e) {
			var target = e.target;
			if (!target || !target.closest) {
				return;
			}
			if (target.closest('.ossn-msg-action-trigger, .ossn-msg-emoji-btn, .ossn-msg-reaction-picker')) {
				return;
			}
			var row = target.closest('.ossn-msg-bubble-row');
			if (row) {
				var $row = $(row);
				$('.ossn-msg-bubble-row.is-touch-active').not($row).removeClass('is-touch-active');
				$row.addClass('is-touch-active');
				clearTimeout(touchClearTimer);
				touchClearTimer = setTimeout(function() {
					$row.removeClass('is-touch-active');
				}, 4000);
			} else {
				$('.ossn-msg-bubble-row.is-touch-active').removeClass('is-touch-active');
			}
		}, { passive: true });

		$(document).on('input keyup', '.ossn-msg-composer textarea, .ossn-msg-composer input[type="text"]', function(e) {
			if (e.key === 'Enter' && !e.shiftKey) {
				return;
			}
			var $el = $(this);
			var recipient = getActiveRecipient($el);
			if (!recipient.guid) {
				return;
			}
			if ($.trim($el.val()) === '') {
				Ossn.sendTypingStatus('stop', recipient);
				return;
			}
			Ossn.sendTypingStatus('typing', recipient);
			scheduleTypingStop(recipient);
		});

		$(document).on('blur', '.ossn-msg-composer textarea, .ossn-msg-composer input[type="text"]', function() {
			var recipient = getActiveRecipient($(this));
			if (typingState.idleTimer) {
				clearTimeout(typingState.idleTimer);
			}
			Ossn.sendTypingStatus('stop', recipient);
		});

		$(document).on('submit', 'form.message-form-form, .ossn-msg-composer form', function() {
			var recipient = getActiveRecipient($(this));
			if (typingState.idleTimer) {
				clearTimeout(typingState.idleTimer);
			}
			Ossn.sendTypingStatus('stop', recipient);
		});

		Ossn.ajaxRequest({
			form: '#ossn-message-delete-conv-form',
			url: Ossn.site_url + 'action/message/delete_conversation',
			beforeSend: function() {
				$('#ossn-message-delete-conv-form').html('<div class="ossn-loading"></div>');
			},
			callback: function() {
				Ossn.redirect('messages/all');
			}
		});

		Ossn.ajaxRequest({
			form: '#ossn-message-delete-form',
			url: Ossn.site_url + 'action/message/delete',
			beforeSend: function() {
				$('#ossn-message-delete-form').html('<div class="ossn-loading"></div>');
			},
			callback: function(callback) {
				if (callback['status'] == true) {
					var $parent = $('#message-item-' + callback['id']);
					if (callback['type'] == 'all') {
						var $bubble = $parent.find('.message-box-sent');
						$bubble.find('span').html("<i class='fa fa-times-circle'></i> " + Ossn.Print('ossnmessages:deleted'));
						$bubble.find('.time-created').hide();
						$bubble.addClass('ossn-message-deleted');
						Ossn.MessageBoxClose();
					}
					if (callback['type'] == 'me') {
						Ossn.MessageBoxClose();
						$parent.css({ opacity: 0.5 });
						setTimeout(function() {
							$parent.fadeOut('slow').remove();
						}, 1000);
					}
				} else {
					Ossn.MessageBoxClose();
				}
			}
		});

		var $MessageNotifcationPagination = [];
		$(document).on('click', '#ossn-notif-messages', function() {
			$MessageNotifcationPagination = [];
		});
		document.addEventListener('scroll', function(event) {
			var $elm = $(event.target);
			if ($elm.attr('class') == 'messages-inner' && $elm.parent().parent().hasClass('ossn-notifications-box')) {
				Ossn.MessageNotifcationPagination(event, $MessageNotifcationPagination);
			}
		}, true);
	});
})(jQuery);