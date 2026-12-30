//<script>
/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network
 * @author    Open Source Social Network Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */

var OssnReactionSound = {
	audio: null,
	soundPath: null,

	init: function() {
		if (!this.audio) {
			this.soundPath = Ossn.site_url + 'components/OssnLikes/reaction.mp3';
			this.audio = new Audio(this.soundPath);
			this.audio.load();
		}
	},

	play: function() {
		if (!this.audio) {
			this.init();
		}
		if (this.audio) {
			try {
				this.audio.currentTime = 0;
				let playPromise = this.audio.play();
				if (playPromise !== undefined) {
					playPromise.catch(function(error) {
						console.log("Audio playback blocked or interrupted:", error);
					});
				}
			} catch (e) {
				console.log("Audio playback execution exception caught:", e);
			}
		}
	}
};

Ossn.register_callback('ossn', 'init', function() {
	OssnReactionSound.init();
});

const OSSN_REACTION_TYPES = {
	post: {
		prefix: '#ossn-like-',
		pascal: 'Post'
	},
	entity: {
		prefix: '#ossn-elike-',
		pascal: 'Entity'
	},
	object: {
		prefix: '#ossn-olike-',
		pascal: 'Object'
	},
	message: {
		prefix: '#ossn-mlike-',
		pascal: 'Message'
	}
};

var OSSN_LIKES_PANEL_HTML = '<div class="ossn-like-reactions-panel"> <li class="ossn-like-reaction-like"> <div class="emoji  emoji--like"> <div class="emoji__hand"> <div class="emoji__thumb"></div> </div> </div> </li> <li class="ossn-like-reaction-dislike"> <div class="emoji  emoji--dislike"> <div class="emoji__hand"> <div class="emoji__thumb"></div> </div> </div> </li> <li class="ossn-like-reaction-love"> <div class="emoji  emoji--love"> <div class="emoji__heart"></div> </div> </li> <li class="ossn-like-reaction-haha"> <div class="emoji  emoji--haha"> <div class="emoji__face"> <div class="emoji__eyes"></div> <div class="emoji__mouth"> <div class="emoji__tongue"></div> </div> </div> </div> </li> <li class="ossn-like-reaction-yay"> <div class="emoji  emoji--yay"> <div class="emoji__face"> <div class="emoji__eyebrows"></div> <div class="emoji__mouth"></div> </div> </div> </li> <li class="ossn-like-reaction-wow"> <div class="emoji  emoji--wow"> <div class="emoji__face"> <div class="emoji__eyebrows"></div> <div class="emoji__eyes"></div> <div class="emoji__mouth"></div> </div> </div> </li> <li class="ossn-like-reaction-sad"> <div class="emoji  emoji--sad"> <div class="emoji__face"> <div class="emoji__eyebrows"></div> <div class="emoji__eyes"></div> <div class="emoji__mouth"></div> </div> </div> </li> <li class="ossn-like-reaction-angry"> <div class="emoji  emoji--angry"> <div class="emoji__face"> <div class="emoji__eyebrows"></div> <div class="emoji__eyes"></div> <div class="emoji__mouth"></div> </div> </div> </li> </div>';

Ossn.setReaction = function(type, id, action, reactionType = '') {
	const config = OSSN_REACTION_TYPES[type];
	if (!config) return;

	const selector = config.prefix + id;
	const isLike = action === 'like';
	var queryParams = '&' + type + '=' + id;

	if (isLike) {
		$sound_hook = Ossn.call_hook('like', 'play:sound', null, true);
		if ($sound_hook == true) {
			OssnReactionSound.play();
		}
		queryParams = queryParams + '&reaction_type=' + reactionType;
		$(selector).parent().addClass('ossn-reaction-in-xhr');
	}

	Ossn.PostRequest({
		url: Ossn.site_url + 'action/post/' + action,
		beforeSend: function() {
			$(selector).html('<div class="ossn-loading"></div>');
		},
		params: queryParams,
		callback: function(callback) {
			if (callback['done'] !== 0) {
				$(selector).html(callback['button']);

				if (isLike) {
					$(selector).attr('onClick', `Ossn.${config.pascal}Unlike(${id});`);
					$(selector).removeAttr('data-reaction');

					if (callback['class']) {
						$(selector).addClass(callback['class']);
					}
					$('.ossn-like-reactions-panel').remove();
					$(selector).parent().removeClass('ossn-reaction-in-xhr');
				} else {
					$(selector).attr('data-reaction', `Ossn.${config.pascal}Like(${id}, "<<reaction_type>>");`);
					$(selector).removeAttr('onclick');
					$(selector).removeClass(function(index, className) {
						return (className.match(/(^|\s)ossn-reacted-\S+/g) || []).join(' ');
					});
				}

				const $parent = $(selector).parent().parent().parent();
				if (callback['container']) {
					$parent.find('.menu-stats .like-share').remove();
					$parent.find('.menu-stats').prepend(callback['container']);
				} else if (!isLike) {
					$parent.find('.like-share').remove();
				}
			} else {
				$(selector).html(Ossn.Print(action));
			}
		}
	});
};

Ossn.PostUnlike = function(post) {
	Ossn.setReaction('post', post, 'unlike');
};

Ossn.PostLike = function(post, reaction_type) {
	if (reaction_type === undefined) {
		reaction_type = '';
	}
	Ossn.setReaction('post', post, 'like', reaction_type);
};

Ossn.EntityUnlike = function(entity) {
	Ossn.setReaction('entity', entity, 'unlike');
};

Ossn.EntityLike = function(entity, reaction_type) {
	if (reaction_type === undefined) {
		reaction_type = '';
	}
	Ossn.setReaction('entity', entity, 'like', reaction_type);
};

Ossn.ObjectUnlike = function(object_guid) {
	Ossn.setReaction('object', object_guid, 'unlike');
};

Ossn.ObjectLike = function(object_guid, reaction_type) {
	if (reaction_type === undefined) {
		reaction_type = '';
	}
	Ossn.setReaction('object', object_guid, 'like', reaction_type);
};

/* =========================================================================
   Section 1: Posts, Entities, Objects & Comments Likes
   ========================================================================= */
Ossn.RegisterStartupFunction(function() {
	$(document).ready(function() {
		$('body').on('click', function(e) {
			var $target = $(e.target);
			if (
				!$target.closest('.post-control-like, .entity-menu-extra-like, .object-menu-extra-like, .ossn-like-comment, .ossn-like-reactions-panel').length
			) {
				$('.ossn-like-reactions-panel').remove();
			}
		});

		$MenuReactions = function($elem) {
			$parent = $($elem).parent();
			$('.ossn-like-reactions-panel').remove();
			$onclick = $($elem).attr('data-reaction');
			if (!$onclick || $parent.find('.ossn-like-reactions-panel').length > 0) {
				return false;
			}
			$parent.append(OSSN_LIKES_PANEL_HTML);
			$like = $onclick.replace("<<reaction_type>>", 'like');
			$dislike = $onclick.replace("<<reaction_type>>", 'dislike');
			$love = $onclick.replace("<<reaction_type>>", 'love');
			$haha = $onclick.replace("<<reaction_type>>", 'haha');
			$yay = $onclick.replace("<<reaction_type>>", 'yay');
			$wow = $onclick.replace("<<reaction_type>>", 'wow');
			$sad = $onclick.replace("<<reaction_type>>", 'sad');
			$angry = $onclick.replace("<<reaction_type>>", 'angry');

			$parent.find('.ossn-like-reaction-like').attr('onclick', $like);
			$parent.find('.ossn-like-reaction-dislike').attr('onclick', $dislike);
			$parent.find('.ossn-like-reaction-love').attr('onclick', $love);
			$parent.find('.ossn-like-reaction-haha').attr('onclick', $haha);
			$parent.find('.ossn-like-reaction-yay').attr('onclick', $yay);
			$parent.find('.ossn-like-reaction-wow').attr('onclick', $wow);
			$parent.find('.ossn-like-reaction-sad').attr('onclick', $sad);
			$parent.find('.ossn-like-reaction-angry').attr('onclick', $angry);
		};

		$('body').on('mouseenter touchstart', '.post-control-like, .entity-menu-extra-like, .object-menu-extra-like', function() {
			$MenuReactions($(this));
		});

		$('body').on('mouseenter touchstart', '.ossn-like-comment', function() {
			$parent = $(this).parent().parent();
			$('.ossn-like-reactions-panel').remove();
			if ($(this).attr('data-type') == 'Unlike' || $parent.find('.ossn-like-reactions-panel').length > 0 || !$(this).attr('data-id')) {
				return true;
			}
			$parent.append(OSSN_LIKES_PANEL_HTML);
			var reactionList = ['like', 'dislike', 'love', 'haha', 'yay', 'wow', 'sad', 'angry'];
			for (var i = 0; i < reactionList.length; i++) {
				var r = reactionList[i];
				$parent.find('.ossn-like-reaction-' + r)
					.addClass('ossn-like-comment-react')
					.attr('data-reaction', r)
					.attr('data-id', $(this).attr('data-id'))
					.attr('data-type', 'Like')
					.attr('href', $(this).attr('href'));
			}
		});

		$('body').on('click', '.ossn-like-comment-react, .ossn-like-comment', function(e) {
			e.preventDefault();
			var $item = $(this);
			var $type = $.trim($item.attr('data-type'));
			var $guid = $.trim($item.attr('data-id'));
			var $url = $item.attr('href');
			if ($item.hasClass('ossn-like-comment') && !$item.hasClass('ossn-like-comment-react') && $type == 'Like') {
				return false;
			}

			if ($type == 'Like') {
				$sound_hook = Ossn.call_hook('like', 'play:sound', null, true);
				if ($sound_hook == true) {
					OssnReactionSound.play();
				}
			}

			Ossn.PostRequest({
				url: $url,
				action: false,
				params: '&reaction_type=' + $item.attr('data-reaction'),
				beforeSend: function() {
					$('#ossn-like-comment-' + $guid).html('<img src="' + Ossn.site_url + 'components/OssnComments/images/loading.gif" />');
				},
				callback: function(callback) {
					if (callback['done'] == 1) {
						$total_guid = Ossn.UrlParams('annotation', $url);
						if ($type == 'Like') {
							$('#ossn-like-comment-' + $total_guid).html(Ossn.Print('unlike'));
							$('#ossn-like-comment-' + $total_guid).attr('data-type', 'Unlike');
							var unlike = $url.replace("like", "unlike");
							$('#ossn-like-comment-' + $total_guid).attr('href', unlike);
							$('.ossn-like-reactions-panel').remove();
						}
						if ($type == 'Unlike') {
							$('#ossn-like-comment-' + $total_guid).html(Ossn.Print('like'));
							$('#ossn-like-comment-' + $total_guid).attr('data-type', 'Like');
							var like = $url.replace("unlike", "like");
							$('#ossn-like-comment-' + $total_guid).attr('href', like);
						}
						if (callback['container']) {
							$('#comments-item-' + $total_guid).find('.ossn-likes-annotation-total').remove();
							$('#comments-item-' + $total_guid).find('.ossn-reaction-list').remove();
							$('#comments-item-' + $total_guid).find('.comment-metadata').append(callback['container']);
						}
					}
					if (callback['done'] == 0) {
						if ($type == 'Like') {
							$('#ossn-like-comment-' + $total_guid).html(Ossn.Print('like'));
							$('#ossn-like-comment-' + $total_guid).attr('data-type', 'Like');
							Ossn.MessageBox('syserror/unknown');
						}
						if ($type == 'Unlike') {
							$('#ossn-like-comment-' + $total_guid).html(Ossn.Print('unlike'));
							$('#ossn-like-comment-' + $total_guid).attr('data-type', 'Unlike');
							Ossn.MessageBox('syserror/unknown');
						}
					}
				}
			});
		});
	});
});

/* =========================================================================
   Section 2: Message Reactions (jQuery Portal, Unlikes Pass Through)
   ========================================================================= */
Ossn.RegisterStartupFunction(function() {
	$(document).ready(function() {
		var msgPortalTouchAt = 0;
		var msgPortalOpenedAt = 0;
		var msgActiveTriggerId = '';
		var msgReactionTypes = ['like', 'dislike', 'love', 'haha', 'yay', 'wow', 'sad', 'angry'];

		function ossnMsgRemovePortal() {
			$('.ossn-msg-reaction-portal').remove();
			$('.ossn-msg-reaction-wrap, .ossn-msg-row-actions').removeClass('is-open is-pinned');
			msgActiveTriggerId = '';
		}

		function ossnMsgParseCall(callStr) {
			var m = /Ossn\.MessageLike\(\s*(\d+)\s*,\s*['"]([^'"]+)['"]\s*\)/i.exec($.trim(callStr || ''));
			return m ? {
				id: parseInt(m[1], 10),
				type: m[2]
			} : null;
		}

		function ossnMsgIsReacted($btn) {
			var attrLiked = $btn.attr('data-liked');
			var onclickAttr = $btn.attr('onclick') || '';
			return (
				attrLiked === '1' ||
				$btn.hasClass('is-reacted') ||
				$btn.hasClass('ossn-msg-liked') ||
				onclickAttr.indexOf('MessageUnlike') !== -1 ||
				!$btn.attr('data-reaction')
			);
		}

		function ossnMsgPositionPortal($btn, $portal) {
			var $stream = $btn.closest('.ossn-msg-stream');
			if (!$btn.length || !$portal.length || !$stream.length) {
				return;
			}
			var streamEl = $stream[0];
			var streamRect = streamEl.getBoundingClientRect();
			var btnRect = $btn[0].getBoundingClientRect();
			var pad = 8;
			var gap = 8;

			$portal.css({
				position: 'absolute',
				left: '0px',
				top: '0px',
				transform: 'scale(0.82)',
				transformOrigin: 'bottom center',
				zIndex: 9999
			});

			var rect = $portal[0].getBoundingClientRect();

			// Convert viewport coords to scroll-content coords inside .ossn-msg-stream
			var left = (btnRect.left - streamRect.left) + streamEl.scrollLeft + (btnRect.width / 2) - (rect.width / 2);
			var top = (btnRect.top - streamRect.top) + streamEl.scrollTop - rect.height - gap;
			var originY = 'bottom';

			// Flip below if it would clip above the visible stream top
			if ((btnRect.top - rect.height - gap) < (streamRect.top + pad)) {
				top = (btnRect.bottom - streamRect.top) + streamEl.scrollTop + gap;
				originY = 'top';
			}

			// Clamp horizontally inside visible stream width
			var minLeft = streamEl.scrollLeft + pad;
			var maxRight = streamEl.scrollLeft + streamEl.clientWidth - pad;
			if (left + rect.width > maxRight) {
				left = maxRight - rect.width;
			}
			if (left < minLeft) {
				left = minLeft;
			}

			var btnCenterInStream = (btnRect.left - streamRect.left) + streamEl.scrollLeft + (btnRect.width / 2);
			var originXRatio = rect.width > 0 ? Math.max(0, Math.min(1, (btnCenterInStream - left) / rect.width)) : 0.5;

			$portal.css({
				left: Math.round(left) + 'px',
				top: Math.round(top) + 'px',
				transform: 'scale(0.82)',
				transformOrigin: originY + ' ' + Math.round(originXRatio * 100) + '%'
			});
		}

		function ossnMsgOpenPortal($btn) {
			var template = $btn.attr('data-reaction') || '';
			if (!template) {
				return;
			}
			var triggerId = $btn.attr('id') || '';
			var $stream = $btn.closest('.ossn-msg-stream');
			var $host = $stream.length ? $stream : $('body');
			var $existing = $('.ossn-msg-reaction-portal').first();
			var isSameOpen = triggerId && msgActiveTriggerId === triggerId && $existing.length > 0;

			ossnMsgRemovePortal();
			if (isSameOpen) {
				return;
			}

			var $panel = $(OSSN_LIKES_PANEL_HTML).addClass('is-open');
			for (var i = 0; i < msgReactionTypes.length; i++) {
				var r = msgReactionTypes[i];
				var parsed = ossnMsgParseCall(template.replace('<<reaction_type>>', r));
				var $li = $panel.find('.ossn-like-reaction-' + r).removeAttr('onclick');
				if (parsed) {
					$li.attr({
						'data-msg-id': parsed.id,
						'data-reaction-type': parsed.type
					});
				}
			}

			var $portal = $('<div class="ossn-msg-reaction-portal is-open"></div>')
				.attr('data-trigger-id', triggerId)
				.append($panel);

			$host.append($portal);
			$btn.closest('.ossn-msg-reaction-wrap').addClass('is-open is-pinned');
			$btn.closest('.ossn-msg-row-actions').addClass('is-open');
			msgActiveTriggerId = triggerId;
			msgPortalOpenedAt = Date.now();

			requestAnimationFrame(function() {
				ossnMsgPositionPortal($btn, $portal);
			});
		}

		// Capture touchstart via jQuery-wrapped target for mobile tap timing
		$(document).on('touchstart.ossnMsgPortal', function(e) {
			var $t = $(e.target);
			if ($t.closest('.ossn-msg-reaction-toggle, [id^="ossn-mlike-"], .ossn-msg-reaction-portal, .ossn-like-reactions-panel').length) {
				msgPortalTouchAt = Date.now();
			}
		});

		// Handle portal emoji selection and unreacted trigger opens; let unlike clicks pass through
		$(document).on('click.ossnMsgPortal', function(e) {
			var $t = $(e.target);
			var $li = $t.closest('.ossn-msg-reaction-portal [class*="ossn-like-reaction-"]');
			if ($li.length) {
				e.preventDefault();
				e.stopPropagation();
				var msgId = parseInt($li.attr('data-msg-id') || '0', 10);
				var rtype = $li.attr('data-reaction-type') || '';
				ossnMsgRemovePortal();
				if (msgId && rtype && typeof Ossn.MessageLike === 'function') {
					Ossn.MessageLike(msgId, rtype);
				}
				return;
			}

			var $btn = $t.closest('.ossn-msg-reaction-toggle, [id^="ossn-mlike-"]');
			if ($btn.length) {
				if (!ossnMsgIsReacted($btn)) {
					e.preventDefault();
					e.stopPropagation();
					ossnMsgOpenPortal($btn);
				} else {
					ossnMsgRemovePortal();
				}
				return;
			}

			if ($t.closest('.ossn-msg-reaction-portal').length) {
				e.stopPropagation();
				return;
			}

			if (Date.now() - msgPortalTouchAt < 350 || Date.now() - msgPortalOpenedAt < 120) {
				return;
			}

			ossnMsgRemovePortal();
		});

		$(window).on('resize.ossnMsgPortal scroll.ossnMsgPortal', function() {
			if (!msgActiveTriggerId) return;
			var $btn = $('#' + msgActiveTriggerId);
			var $portal = $('.ossn-msg-reaction-portal').first();
			if (!$btn.length || !$portal.length) {
				ossnMsgRemovePortal();
				return;
			}
			ossnMsgPositionPortal($btn, $portal);
		});

		$(document).on('scroll.ossnMsgPortal', '.ossn-msg-stream', function() {
			if (msgActiveTriggerId) {
				ossnMsgRemovePortal();
			}
		});
	});
});