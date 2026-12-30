//<script>
//<script>
Ossn.register_callback('ossn', 'init', 'ossn_giphy_init');

var OssnGiphySearchXHR = false;
var OssnGiphyCallbacks = {};

function ossn_giphy_register_callback(key, callback) {
	OssnGiphyCallbacks[key] = callback;
}

function ossn_giphy_ensure_container() {
	var $container = $('#ossn-giphy-master');
	if (!$container.length) {
		var poweredText = '';
		if (typeof Ossn !== 'undefined' && typeof Ossn.Print === 'function') {
			poweredText = Ossn.Print('ossngiphy:powered');
		}
		$container = $(
			'<div id="ossn-giphy-master" class="giphy-container ossn-giphy-global">' +
				'<div class="giphy-container-inner">' +
					'<span class="search-giphy" placeholder="Search Giphy" contenteditable="true"></span>' +
					'<a class="close-giphy-container" href="javascript:void(0);"><i class="fa fa-times mr-0"></i></a>' +
					'<div class="giphy-list"></div>' +
					'<span class="giphy-powerd-text">' + poweredText + '</span>' +
				'</div>' +
			'</div>'
		).appendTo('body');
	}
	return $container;
}

function ossn_giphy_position_near($container, triggerEl) {
	if (!triggerEl || !triggerEl.isConnected) return;

	var rect = triggerEl.getBoundingClientRect();
	var margin = 8;
	var gap = 6;
	var width = Math.min($container.outerWidth() || 280, window.innerWidth - margin * 2);
	var height = $container.outerHeight() || 330;

	var left = (window.innerWidth - rect.left >= width + margin)
		? rect.left
		: (rect.right - width);
	left = Math.max(margin, Math.min(left, window.innerWidth - width - margin));

	var spaceAbove = rect.top - gap - margin;
	var spaceBelow = window.innerHeight - rect.bottom - gap - margin;
	var top;

	if (spaceAbove >= height) {
		top = rect.top - gap - height;
	} else if (spaceBelow >= Math.min(height, 260) || spaceBelow >= spaceAbove) {
		top = Math.min(rect.bottom + gap, window.innerHeight - height - margin);
	} else {
		top = Math.max(margin, rect.top - gap - height);
	}

	$container.css({
		position: 'fixed',
		top: Math.round(top) + 'px',
		left: Math.round(left) + 'px',
		right: 'auto',
		bottom: 'auto',
		width: width + 'px',
		margin: 0
	});
}

function ossn_giphy_search($container, keyword, offset, onSelect) {
	if (OssnGiphySearchXHR) {
		OssnGiphySearchXHR.abort();
	}
	var isAppend = offset > 0;
	var url = Ossn.site_url + 'action/giphy/search?keyword=' + encodeURIComponent(keyword || '');
	if (isAppend) {
		url += '&offset_giphy=' + encodeURIComponent(offset);
	}

	Ossn.PostRequest({
		url: url,
		beforeSend: function() {
			var $list = $container.find('.giphy-container-inner .giphy-list');
			if (!isAppend) {
				$list.html('<div class="ossn-loading ossn-loading-initial"></div>');
			} else {
				$list.append('<div class="ossn-loading"></div>');
			}
			$container.addClass('is-open').show();
			ossn_giphy_position_near($container, $container.data('triggerEl'));
		},
		callback: function(data) {
			var $list = $container.find('.giphy-container-inner .giphy-list');
			$list.find('.ossn-loading, .container-table-pagination').remove();
			if (!data || data['success'] != true) return;

			if (!isAppend) {
				$list.html('');
			}
			$.each(data['images'], function() {
				if ($('#giphy-item-' + this.id).length === 0) {
					var $img = $('<img>', {
						id: 'giphy-item-' + this.id,
						'class': 'img-thumbnail',
						src: this.thumb,
						'data-url': this.thumb
					}).data('giphy', this);
					$list.append($img);
				}
			});
			if (data['pagination_code']) {
				$list.append(data['pagination_code']);
			}
			$container.data('onSelect', onSelect || null);
			$container.data('keyword', keyword || '');
			ossn_giphy_position_near($container, $container.data('triggerEl'));
			ossn_giphy_pagination($container);
		}
	});
}

function ossn_giphy_open(triggerEl, hookKey, customCallback) {
	var $trigger = $(triggerEl);
	var $container = ossn_giphy_ensure_container();
	var key = hookKey || $trigger.attr('data-giphy-hook') || 'comment';
	var callback = customCallback || OssnGiphyCallbacks[key] || null;

	if ($container.hasClass('is-open') && $container.data('triggerEl') === triggerEl) {
		$container.find('.close-giphy-container').trigger('click');
		return;
	}

	$container.data('hookKey', key);
	$container.data('triggerEl', triggerEl);
	$container.data('onSelect', callback);
	$container.data('keyword', '');
	$container.addClass('is-open').css({
		display: 'block',
		visibility: 'visible',
		zIndex: 10060
	});

	ossn_giphy_position_near($container, triggerEl);
	ossn_giphy_search($container, '', 0, callback);
}

function ossn_giphy_init() {
	$(document).ready(function() {
		ossn_giphy_ensure_container();

		// Default comment hook callback
		ossn_giphy_register_callback('comment', function(item, ctx) {
			var $form = $(ctx.triggerEl).closest('form');
			$form.find('textarea').remove();
			$form.find('input[type="file"]').val('');
			$form.append('<textarea name="comment" class="hidden">' + item.url + '</textarea>');
			ctx.$container.find('.close-giphy-container').trigger('click');
			$form.submit();
		});

		$('body').on('click', '.close-giphy-container', function(e) {
			e.preventDefault();
			var $container = $(this).closest('.giphy-container');
			$container.removeClass('is-open').hide();
			$container.find('.giphy-list').html('');
			$container.find('.search-giphy').html('');
			$container.removeData('triggerEl').removeData('onSelect').removeData('keyword');
		});

		$('body').on('click', '.giphy-list img', function() {
			var $img = $(this);
			var $container = $img.closest('.giphy-container');
			var item = {
				id: $img.attr('id'),
				thumb: $img.attr('src'),
				url: $img.attr('data-url'),
				raw: $img.data('giphy') || null
			};
			var cb = $container.data('onSelect');
			if (typeof cb === 'function') {
				cb(item, {
					$container: $container,
					triggerEl: $container.data('triggerEl'),
					hookKey: $container.data('hookKey')
				});
			}
		});

		$('body').on('keyup', '.giphy-container .search-giphy', function(e) {
			if (e.keyCode == 13) {
				e.preventDefault();
				return false;
			}
			var $container = $(this).closest('.giphy-container');
			var text = $.trim($(this).text());
			if (text && text.length > 2) {
				ossn_giphy_search($container, text, 0, $container.data('onSelect'));
			}
		});

		$('body').on('click', '.giphy-comment-icon-container .giphy-icon', function(e) {
			e.preventDefault();
			e.stopPropagation();
			ossn_giphy_open(this, 'comment');
		});

		$(document).on('mousedown.ossnGiphy', function(e) {
			var $open = $('.giphy-container.is-open');
			if (!$open.length) return;
			var target = e.target;
			var insidePicker = false;
			$open.each(function() {
				if (this.contains(target)) insidePicker = true;
			});
			if (insidePicker) return;
			if ($(target).closest('.ossn-msg-gif-btn, .giphy-comment-icon-container .giphy-icon').length) return;
			$open.find('.close-giphy-container').trigger('click');
		});

		$(window).on('scroll.ossnGiphy resize.ossnGiphy', function() {
			var $open = $('.giphy-container.is-open');
			if (!$open.length) return;
			$open.each(function() {
				var $c = $(this);
				var triggerEl = $c.data('triggerEl');
				if (triggerEl) ossn_giphy_position_near($c, triggerEl);
			});
		});
	});
}

function ossn_giphy_url_param(name, url) {
	if (!url) return 0;
	if (typeof Ossn !== 'undefined' && typeof Ossn.MessagesURLparam === 'function') {
		var val = Ossn.MessagesURLparam(name, url);
		return parseInt(val, 10) || 0;
	}
	try {
		var parsed = new URL(url, window.location.origin);
		return parseInt(parsed.searchParams.get(name), 10) || 0;
	} catch (e) {
		var match = new RegExp('[?&]' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^&#]*)').exec(url);
		return match ? (parseInt(decodeURIComponent(match[1]), 10) || 0) : 0;
	}
}

function ossn_giphy_pagination($container) {
	var $list = $container.find('.giphy-container-inner .giphy-list');
	var calledOffsets = {};

	$list.off('scroll.ossnGiphy').on('scroll.ossnGiphy', function() {
		var $pag = $list.find('.container-table-pagination');
		if (!$pag.length) return;
		var $next = $pag.find('.ossn-pagination .active').next();
		var href = $next.find('a').attr('href');
		var offset = ossn_giphy_url_param('offset_giphy', href);

		if (offset > 0 && !calledOffsets[offset] && ($list.scrollTop() + $list.innerHeight() >= $list[0].scrollHeight - 20)) {
			calledOffsets[offset] = true;
			ossn_giphy_search($container, $container.data('keyword') || '', offset, $container.data('onSelect'));
		}
	});
}

Ossn.register_callback('ossn', 'init', 'ossn_messages_giphy_hook');
function ossn_messages_giphy_hook() {
	$(document).ready(function() {
		if (typeof ossn_giphy_register_callback === 'function') {
			ossn_giphy_register_callback('message', function(item, ctx) {
				var $form = $(ctx.triggerEl).closest('.message-form-form, form');
				var $textarea = $form.find('textarea').first();
				if ($textarea.length) {
					var current = $textarea.val() || '';
					var spacer = current && !/\s$/.test(current) ? ' ' : '';
					$textarea.val(current + spacer + item.url).trigger('input').focus();
				}
				ctx.$container.find('.close-giphy-container').trigger('click');
			});
		}

		$('body').on('click', '.ossn-msg-gif-btn', function(e) {
			e.preventDefault();
			e.stopPropagation();
			if (typeof ossn_giphy_open === 'function') {
				ossn_giphy_open(this, 'message');
			}
		});
	});
}