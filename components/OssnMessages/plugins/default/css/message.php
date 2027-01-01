:root {
	--msg-bg: #f0f2f5;
	--msg-surface: #ffffff;
	--msg-surface-alt: #f7f8fa;
	--msg-surface-hover: #f2f3f5;
	--msg-surface-active: #e3f1f5;
	--msg-border: #e4e6eb;
	--msg-text: #050505;
	--msg-text-muted: #65676b;
	--msg-accent: #0b6b84;
	--msg-accent-hover: #0c7691;
	--msg-bubble-sent: linear-gradient(135deg, #0f829e 0%, #0b6b84 55%, #085266 100%);
	--msg-bubble-sent-text: #ffffff;
	--msg-bubble-recv: #e4e6eb;
	--msg-bubble-recv-text: #050505;
	--msg-bubble-deleted-bg: #f0f2f5;
	--msg-bubble-deleted-text: #65676b;
	--msg-unread-dot: #0b6b84;
	--msg-online: #31a24c;
	--msg-offline: #bcc0c4;
	--msg-highlight: #fde68a;
	--msg-icon-bg: #e4e6eb;
	--msg-icon-bg-hover: #d8dadf;
	--msg-icon-color: #050505;
	--msg-composer-btn-bg: #e3f1f5;
	--msg-composer-btn-bg-hover: #cde6ed;
	--msg-composer-btn-color: #0b6b84;
	--msg-header-icon-color: var(--msg-composer-btn-color);
	--msg-header-icon-hover-bg: var(--msg-composer-btn-bg);
	--msg-header-icon-size: 37px;
	--msg-header-glyph-size: 18px;
	--msg-header-glyph-stroke: 1.35;
	--msg-thread-icon-color: var(--msg-text-muted);
	--msg-thread-icon-hover-bg: rgba(124, 58, 237, 0.1);
	--msg-smile-bg: transparent;
	--msg-smile-bg-hover: var(--msg-composer-btn-bg);
	--msg-smile-color: var(--msg-composer-btn-color);
	--msg-drawer-icon-size: 48px;
	--msg-drawer-glyph-size: 24px;
	--msg-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
	--msg-radius-sm: 10px;
	--msg-radius-md: 16px;
	--msg-radius-lg: 18px;
	--msg-radius-pill: 999px;
}

/* --------------------------------------------------------------------------
   3-Pane Shell (No widget/view wrappers)
   -------------------------------------------------------------------------- */
.ossn-msg-shell {
	display: grid;
	grid-template-columns: 350px minmax(0, 1fr) 320px;
	height: calc(100vh - 96px);
	min-height: 560px;
	background: var(--msg-surface);
	border: 1px solid var(--msg-border);
	border-radius: var(--msg-radius-md);
	overflow: hidden;
	color: var(--msg-text);
	font-family: inherit;
}

.ossn-msg-shell.is-drawer-closed {
	grid-template-columns: 350px minmax(0, 1fr);
}

/* Reset OSSN FontAwesome right margin inside messages UI */
.ossn-msg-shell i,
.ossn-msg-shell .fa,
.ossn-msg-shell .fas,
.ossn-msg-shell .far {
	margin-right: 0;
}

/* --------------------------------------------------------------------------
   Left Rail (Chats, Search, All / Unread, New Message Picker)
   -------------------------------------------------------------------------- */
.ossn-msg-rail {
	position: relative;
	display: flex;
	flex-direction: column;
	min-width: 0;
	min-height: 0;
	background: var(--msg-surface);
	border-right: 1px solid var(--msg-border);
}

.ossn-msg-rail-header {
	position: relative;
	padding: 16px 16px 10px;
	border-bottom: 1px solid var(--msg-border);
	background: var(--msg-surface);
}

.ossn-msg-rail-top {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-bottom: 12px;
}

.ossn-msg-rail-top-actions {
	display: flex;
	align-items: center;
	gap: 6px;
}

.ossn-msg-rail-title {
	margin: 0;
	font-size: 24px;
	line-height: 1.2;
	font-weight: 700;
	color: var(--msg-text);
}

.ossn-msg-new-btn {
	width: 34px;
	height: 34px;
	border-radius: 50%;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 14px;
	transition: background-color 0.15s ease, transform 0.12s ease;
}

.ossn-msg-new-btn[aria-expanded="true"] {
	background: var(--msg-surface-hover);
	color: var(--msg-accent);
}

.ossn-msg-friend-picker {
	position: absolute;
	top: 56px;
	left: 12px;
	right: 12px;
	z-index: 45;
	background: var(--msg-surface);
	color: var(--msg-text);
	border: 1px solid var(--msg-border);
	border-radius: 12px;
	box-shadow: 0 10px 28px rgba(0, 0, 0, 0.18);
	overflow: hidden;
}

.ossn-msg-friend-picker.is-hidden {
	display: none;
}

.ossn-msg-friend-picker-head {
	display: flex;
	align-items: center;
	gap: 6px;
	padding: 8px 10px;
	border-bottom: 1px solid var(--msg-border);
}

.ossn-msg-friend-search {
	flex: 1;
	min-width: 0;
	height: 34px;
	padding: 0 12px;
	border-radius: 17px;
	border: 1px solid var(--msg-border);
	background: var(--msg-bg);
	color: inherit;
	font-size: 13px;
	outline: none;
}

.ossn-msg-friend-search:focus {
	border-color: var(--msg-accent);
}

.ossn-msg-friend-list {
	max-height: 290px;
	overflow-y: auto;
	padding: 4px 0;
}

.ossn-msg-friend-item {
	display: flex;
	align-items: center;
	gap: 10px;
	width: 100%;
	padding: 8px 12px;
	border: 0;
	background: transparent;
	color: inherit;
	text-align: left;
	cursor: pointer;
	transition: background-color 0.12s ease;
}

.ossn-msg-friend-item:hover,
.ossn-msg-friend-item:focus-visible {
	background: var(--msg-surface-hover);
	outline: none;
}

.ossn-msg-friend-meta {
	display: flex;
	flex-direction: column;
	min-width: 0;
	flex: 1;
}

.ossn-msg-friend-name {
	font-size: 14px;
	font-weight: 600;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-friend-username {
	font-size: 12px;
	color: var(--msg-text-muted);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-friend-empty {
	padding: 18px 12px;
	text-align: center;
	font-size: 13px;
	color: var(--msg-text-muted);
}

.ossn-msg-friend-picker .ossn-loading {
	margin: 0 auto;
}

.ossn-msg-search-wrap {
	position: relative;
	display: flex;
	align-items: center;
}

.ossn-msg-search-icon {
	position: absolute;
	left: 12px;
	width: 16px;
	height: 16px;
	fill: var(--msg-text-muted);
	pointer-events: none;
}

.ossn-msg-search-input {
	width: 100%;
	height: 36px;
	padding: 0 14px 0 38px;
	border: 0;
	border-radius: var(--msg-radius-pill);
	background: var(--msg-bg);
	color: var(--msg-text);
	font-size: 14px;
	outline: none;
}

.ossn-msg-search-input::placeholder {
	color: var(--msg-text-muted);
}

.ossn-msg-tabs {
	display: flex;
	align-items: center;
	gap: 8px;
	margin-top: 10px;
}

.ossn-msg-tabs.is-hidden {
	display: none;
}

.ossn-msg-tab {
	border: 0;
	background: transparent;
	color: var(--msg-text-muted);
	font-size: 14px;
	font-weight: 600;
	line-height: 1;
	padding: 8px 14px;
	border-radius: var(--msg-radius-pill);
	cursor: pointer;
	transition: background-color 0.15s ease, color 0.15s ease;
}

.ossn-msg-tab:hover {
	background: var(--msg-surface-hover);
	color: var(--msg-text);
}

.ossn-msg-tab.is-active,
.ossn-msg-tab[aria-selected="true"] {
	background: var(--msg-surface-active);
	color: var(--msg-accent);
}

.ossn-msg-rail-empty {
	padding: 16px 12px;
	text-align: center;
	font-size: 12px;
	color: var(--msg-text-muted);
}

.ossn-msg-rail-error {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
	padding: 10px 12px;
	margin: 8px;
	border-radius: var(--msg-radius-sm);
	background: var(--msg-surface-alt);
	border: 1px solid var(--msg-border);
	font-size: 12px;
	color: var(--msg-text-muted);
}

.ossn-msg-rail-retry {
	border: 1px solid var(--msg-border);
	background: var(--msg-surface);
	color: var(--msg-accent);
	border-radius: 6px;
	padding: 3px 9px;
	font-size: 11px;
	font-weight: 600;
	cursor: pointer;
}

.ossn-msg-rail-list,
.ossn-msg-rail .messages-recent {
	flex: 1 1 auto;
	min-height: 0;
	overflow-y: auto;
	background: var(--msg-surface);
}

.ossn-msg-rail-list .inner,
.ossn-msg-rail .messages-recent .inner {
	display: flex;
	flex-direction: column;
	padding: 6px 0;
}

.ossn-msg-rail-list .ossn-messages-pagination-loading {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 100%;
	margin-top: 10px;
}

.ossn-msg-rail-list .ossn-messages-pagination-loading .ossn-loading {
	position: relative;
	left: auto;
	right: auto;
	top: auto;
	bottom: auto;
	margin: 0 auto;
	float: none;
}

.ossn-msg-shell .ossn-msg-rail-list .container-table-pagination {
	position: relative;
	height: 1px;
	min-height: 1px;
	margin: 0;
	padding: 0;
	overflow: hidden;
	opacity: 0;
	pointer-events: none;
}

.ossn-msg-shell .ossn-msg-rail .ossn-msg-conv-item,
.ossn-msg-shell .ossn-msg-rail .ossn-recent-message-item {
	display: flex;
	flex-direction: row;
	align-items: center;
	gap: 12px;
	padding: 10px 12px;
	margin: 2px 8px;
	min-height: 68px;
	border-radius: var(--msg-radius-sm);
	cursor: pointer;
	text-decoration: none;
	transition: background-color 0.15s ease;
}

.ossn-msg-shell .ossn-msg-rail .ossn-msg-conv-item:hover,
.ossn-msg-shell .ossn-msg-rail .ossn-recent-message-item:hover {
	background: var(--msg-surface-hover);
}

.ossn-msg-shell .ossn-msg-rail .ossn-msg-conv-item.is-active,
.ossn-msg-shell .ossn-msg-rail .ossn-recent-message-item.is-active {
	background: var(--msg-surface-active);
}

.ossn-msg-avatar-wrap {
	position: relative;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	flex: 0 0 48px;
	width: 48px;
	height: 48px;
}

.ossn-msg-avatar {
	width: 48px;
	height: 48px;
	border-radius: 50%;
	object-fit: cover;
	display: block;
}

.ossn-msg-avatar--lg {
	width: 80px;
	height: 80px;
	margin: 0 auto;
}

.ossn-msg-avatar-wrap .ossn-msg-presence,
.ossn-msg-avatar-wrap .ossn-inmessage-status-circle {
	position: absolute;
	right: 0;
	bottom: 0;
	top: auto;
	left: auto;
	transform: none;
	width: 13px;
	height: 13px;
	margin: 0;
	border-radius: 50%;
	border: 2px solid var(--msg-surface);
	background: var(--msg-offline);
}

.ossn-msg-conv-item.ossn-recent-message-status-online .ossn-msg-presence,
.ossn-msg-recent-message-item.ossn-recent-message-status-online .ossn-msg-presence,
.ossn-msg-thread-header.ossn-inmessage-status-online .ossn-msg-presence,
.ossn-msg-thread-header.ossn-inmessage-status-online .ossn-inmessage-status-circle {
	background: var(--msg-online);
}

.ossn-msg-conv-meta {
	flex: 1 1 auto;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 3px;
}

.ossn-msg-conv-row {
	display: flex;
	align-items: baseline;
	justify-content: space-between;
	gap: 8px;
}

.ossn-msg-conv-name {
	font-size: 15px;
	font-weight: 600;
	line-height: 1.2;
	color: var(--msg-text);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-conv-time {
	font-size: 12px;
	color: var(--msg-text-muted);
	flex-shrink: 0;
}

.ossn-msg-conv-preview,
.ossn-msg-conv-preview .reply-text,
.ossn-msg-conv-preview .reply-text-from {
	display: flex;
	align-items: center;
	gap: 4px;
	font-size: 13px;
	line-height: 1.35;
	color: var(--msg-text-muted);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-conv-item.message-new .ossn-msg-conv-name,
.ossn-msg-conv-item.message-new .ossn-msg-conv-preview {
	color: var(--msg-text);
	font-weight: 700;
}

.ossn-msg-unread-badge {
	width: 11px;
	height: 11px;
	border-radius: 50%;
	background: var(--msg-unread-dot);
	flex-shrink: 0;
}

/* --------------------------------------------------------------------------
   Shared Search Dropdown & Hit Cards (Both Left Rail & In-Thread Search)
   -------------------------------------------------------------------------- */
.ossn-msg-shell .ossn-msg-search-results {
	display: none;
	position: relative;
	max-height: 300px;
	overflow-y: auto;
	margin-top: 6px;
	background: var(--msg-surface);
	border: 1px solid var(--msg-border);
	border-radius: 8px;
	box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
	z-index: 25;
}

.ossn-msg-shell .ossn-msg-search-results.is-open {
	display: block;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-hit,
.ossn-msg-shell .ossn-msg-thread-search-results .ossn-msg-search-hit,
.ossn-msg-shell [data-msg-thread-search-results] .ossn-msg-search-hit {
	display: flex;
	flex-direction: row;
	align-items: center;
	justify-content: flex-start;
	gap: 10px;
	width: 100%;
	padding: 8px 12px;
	margin: 0;
	border-radius: 6px;
	border-bottom: 1px solid var(--msg-border);
	font-size: 12.5px;
	line-height: 1.3;
	text-align: left;
	cursor: pointer;
	transition: background-color 0.15s ease;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-hit:last-of-type,
.ossn-msg-shell .ossn-msg-thread-search-results .ossn-msg-search-hit:last-of-type,
.ossn-msg-shell [data-msg-thread-search-results] .ossn-msg-search-hit:last-of-type {
	border-bottom: 0;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-hit:hover,
.ossn-msg-shell .ossn-msg-thread-search-results .ossn-msg-search-hit:hover,
.ossn-msg-shell [data-msg-thread-search-results] .ossn-msg-search-hit:hover {
	background: var(--msg-surface-hover);
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-hit.is-empty,
.ossn-msg-shell .ossn-msg-thread-search-results .ossn-msg-search-hit.is-empty,
.ossn-msg-shell [data-msg-thread-search-results] .ossn-msg-search-hit.is-empty {
	cursor: default;
	justify-content: center;
	text-align: center;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-hit.is-empty:hover,
.ossn-msg-shell .ossn-msg-thread-search-results .ossn-msg-search-hit.is-empty:hover,
.ossn-msg-shell [data-msg-thread-search-results] .ossn-msg-search-hit.is-empty:hover {
	background: transparent;
}

.ossn-msg-shell .ossn-msg-search-hit-avatar {
	width: 36px;
	height: 36px;
	min-width: 36px;
	flex: 0 0 36px;
	border-radius: 50%;
	object-fit: cover;
	background: var(--msg-bg);
}

.ossn-msg-shell .ossn-msg-search-hit-body {
	flex: 1 1 auto;
	min-width: 0;
	width: 100%;
	display: flex;
	flex-direction: column;
	gap: 2px;
	text-align: left;
}

.ossn-msg-shell .ossn-msg-search-hit-top {
	display: flex;
	align-items: baseline;
	justify-content: space-between;
	gap: 10px;
	width: 100%;
}

.ossn-msg-shell .ossn-msg-search-hit-top strong {
	font-size: 13px;
	font-weight: 600;
	color: var(--msg-text);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-shell .ossn-msg-search-hit-date {
	font-size: 11px;
	color: var(--msg-text-muted);
	white-space: nowrap;
	flex-shrink: 0;
}

.ossn-msg-shell .ossn-msg-search-hit-snippet {
	display: block;
	font-size: 12px;
	color: var(--msg-text-muted);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-pagination {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
	padding: 7px 10px;
	border-top: 1px solid var(--msg-border);
	background: var(--msg-surface-alt);
	font-size: 12px;
}

.ossn-msg-shell .ossn-msg-search-results .ossn-msg-search-pagination.is-single-page {
	display: none;
}

.ossn-msg-search-page-info {
	color: var(--msg-text-muted);
	white-space: nowrap;
}

.ossn-msg-search-page-actions {
	display: flex;
	align-items: center;
	gap: 6px;
}

.ossn-msg-search-page-btn {
	padding: 3px 9px;
	border-radius: 6px;
	border: 1px solid var(--msg-border);
	background: var(--msg-surface);
	color: var(--msg-text);
	font-size: 11px;
	font-weight: 600;
	cursor: pointer;
}

.ossn-msg-search-page-btn:hover:not(:disabled) {
	background: var(--msg-surface-hover);
}

.ossn-msg-search-page-btn:disabled {
	opacity: 0.45;
	cursor: default;
}

.white-darkmode .ossn-msg-shell .ossn-msg-search-results,
.white-darkmode .ossn-msg-shell .ossn-msg-thread-search-results,
.white-darkmode .ossn-msg-shell [data-msg-thread-search-results] {
	background: var(--msg-surface);
	border-color: var(--msg-border);
	box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
}

.white-darkmode .ossn-msg-search-page-btn {
	background: var(--msg-surface-alt);
	border-color: var(--msg-border);
	color: var(--msg-text);
}

/* --------------------------------------------------------------------------
   Center Thread & Topbar
   -------------------------------------------------------------------------- */
.ossn-msg-thread {
	position: relative;
	display: flex;
	flex-direction: column;
	min-width: 0;
	min-height: 0;
	background: var(--msg-surface);
}

.ossn-msg-thread-header {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 10px 16px;
	min-height: 64px;
	border-bottom: 1px solid var(--msg-border);
	background: var(--msg-surface);
	box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}

.ossn-msg-thread-user {
	display: flex;
	align-items: center;
	gap: 12px;
	min-width: 0;
}

.ossn-msg-thread-user > div:last-child {
	display: flex;
	flex-direction: column;
	justify-content: center;
	transform: translateY(3px);
}

.ossn-msg-meta-presence {
	display: block;
	font-size: 12.5px;
	line-height: 1.2;
	color: var(--msg-text-muted);
	margin-top: 2px;
}

.ossn-msg-typing {
	min-height: 0;
	font-size: 12px;
	line-height: 1.2;
	color: var(--msg-accent);
}

.ossn-msg-typing:empty {
	display: none;
}

.ossn-msg-meta-presence:has(+ .ossn-msg-typing:not(:empty)) {
	display: none;
}

.ossn-msg-actions {
	display: flex;
	align-items: center;
	gap: 6px;
}

.ossn-msg-icon-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 36px;
	padding: 0;
	border: 0;
	border-radius: 50%;
	background: var(--msg-icon-bg);
	color: var(--msg-icon-color);
	cursor: pointer;
	flex-shrink: 0;
	transition: background-color 0.15s ease, transform 0.12s ease;
}

.ossn-msg-icon-btn:hover {
	background: var(--msg-icon-bg-hover);
}

.ossn-msg-icon-btn svg {
	width: 18px;
	height: 18px;
	fill: currentColor;
}

.ossn-msg-icon-btn--lg {
	width: 40px;
	height: 40px;
}

.ossn-msg-icon-btn--lg svg {
	width: 20px;
	height: 20px;
}

/* Thread topbar icons: larger, bolder, no resting bg, hover/focus/active tint */
.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn {
	width: var(--msg-header-icon-size);
	height: var(--msg-header-icon-size);
	background: transparent;
	color: var(--msg-header-icon-color);
	line-height: 1;
}

.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn i,
.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn .fa,
.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn .fas {
	margin-right: 0;
	font-size: var(--msg-header-glyph-size);
	font-weight: 900;
	line-height: 1;
}

.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn:hover,
.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn:focus-visible,
.ossn-msg-shell .ossn-msg-thread-header .ossn-msg-icon-btn:active {
	background: var(--msg-header-icon-hover-bg);
	color: var(--msg-header-icon-color);
}

/* In-Thread Search */
.ossn-msg-thread-search {
	position: relative;
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 8px 16px;
	border-bottom: 1px solid var(--msg-border);
	background: var(--msg-surface-alt);
	z-index: 20;
}

.ossn-msg-thread-search.is-hidden {
	display: none;
}

.ossn-msg-thread-search-input {
	flex: 1 1 auto;
	height: 34px;
	padding: 0 12px;
	border: 1px solid var(--msg-border);
	border-radius: var(--msg-radius-pill);
	background: var(--msg-surface);
	color: var(--msg-text);
	font-size: 13.5px;
	outline: none;
}

.ossn-msg-thread-search-close {
	border: 0;
	background: transparent;
	color: var(--msg-text-muted);
	cursor: pointer;
	padding: 6px;
}

.ossn-msg-thread-search-results,
[data-msg-thread-search-results] {
	display: none;
	position: absolute;
	top: calc(100% + 4px);
	left: 16px;
	right: 16px;
	max-height: 240px;
	padding: 4px;
	overflow-y: auto;
	background: var(--msg-surface);
	border: 1px solid var(--msg-border);
	border-radius: var(--msg-radius-sm);
	box-shadow: var(--msg-shadow);
	z-index: 30;
}

.ossn-msg-thread-search-results.is-open,
[data-msg-thread-search-results].is-open {
	display: block;
}

/* --------------------------------------------------------------------------
   Message Stream, Bubbles, Outside Timestamp, Actions & Reactions
   -------------------------------------------------------------------------- */
.ossn-msg-stream {
	position: relative;
	flex: 1 1 auto;
	min-height: 0;
	overflow-y: auto;
	padding: 16px 20px;
	background: var(--msg-surface);
	transition: opacity 0.16s ease, transform 0.2s ease;
}

.ossn-msg-stream.is-transitioning {
	opacity: 0.45;
}

.ossn-msg-stream.is-entering {
	opacity: 0;
	transform: translateY(8px);
	transition: none;
}

.ossn-msg-stream .message-inner {
	position: relative;
}

.ossn-msg-stream .message-inner > .ossn-msg-bubble-row:first-child {
	padding-top: 12px;
}

.ossn-msg-stream .container-table-pagination {
	visibility: hidden;
	height: 0;
	overflow: hidden;
	margin: 0;
	padding: 0;
}

.ossn-messages-with-pagination-loading {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 100%;
	padding: 12px 0;
	margin: 4px 0;
}

.ossn-messages-with-pagination-loading .ossn-loading {
	margin: 0 auto;
	float: none;
	display: inline-block;
}

.ossn-msg-bubble-row {
	display: flex;
	margin-bottom: 10px;
}

.ossn-msg-bubble-row.is-sent {
	justify-content: flex-end;
}

.ossn-msg-bubble-row.is-received {
	justify-content: flex-start;
}

.ossn-msg-bubble-col {
	display: flex;
	flex-direction: column;
	max-width: min(74%, 560px);
}

.ossn-msg-bubble-row.is-sent .ossn-msg-bubble-col {
	align-items: flex-end;
}

.ossn-msg-bubble-row.is-received .ossn-msg-bubble-col {
	align-items: flex-start;
}

.ossn-msg-bubble-lane {
	position: relative;
	display: flex;
	align-items: center;
	gap: 6px;
}

.ossn-msg-bubble-row.is-sent .ossn-msg-bubble-lane {
	flex-direction: row;
}

.ossn-msg-bubble-row.is-received .ossn-msg-bubble-lane {
	flex-direction: row-reverse;
}

.ossn-msg-bubble {
	position: relative;
	max-width: 100%;
	padding: 9px 14px;
	border-radius: var(--msg-radius-lg);
	background: var(--msg-bubble-recv);
	color: var(--msg-bubble-recv-text);
	font-size: 14.5px;
	line-height: 1.38;
	word-break: break-word;
}

.ossn-msg-bubble.is-sent {
	background: var(--msg-bubble-sent);
	color: var(--msg-bubble-sent-text);
}

.ossn-msg-bubble.ossn-message-deleted {
	background: var(--msg-bubble-deleted-bg);
	color: var(--msg-bubble-deleted-text);
	font-style: italic;
}

.ossn-msg-bubble.is-jump-target {
	box-shadow: 0 0 0 3px var(--msg-highlight);
	transition: box-shadow 0.6s ease;
}

.message-box-recieved .ossn-message-attachment {
	text-decoration: underline;
}

.message-box-sent .ossn-message-attachment {
	color: #ffffff;
	text-decoration: underline;
}

.ossn-msg-meta-time {
	font-size: 11px;
	line-height: 16px;
	height: 16px;
	color: var(--msg-text-muted);
	margin-top: 2px;
	padding: 0 4px;
	opacity: 0;
	visibility: hidden;
	transition: opacity 0.14s ease;
	user-select: none;
}

.ossn-msg-bubble-row:hover .ossn-msg-meta-time,
.ossn-msg-bubble-row:focus-within .ossn-msg-meta-time,
.ossn-msg-bubble-row.is-touch-active .ossn-msg-meta-time {
	opacity: 1;
	visibility: visible;
}

.ossn-msg-row-actions {
	position: relative;
	display: flex;
	align-items: center;
	gap: 4px;
	flex-shrink: 0;
	opacity: 0;
	pointer-events: none;
	transition: opacity 0.14s ease;
	z-index: 5;
}

.ossn-msg-bubble-row:hover .ossn-msg-row-actions,
.ossn-msg-bubble-row:focus-within .ossn-msg-row-actions,
.ossn-msg-bubble-row.is-touch-active .ossn-msg-row-actions,
.ossn-msg-row-actions.is-open {
	opacity: 1;
	visibility: visible;
	pointer-events: auto;
}

.ossn-msg-shell .ossn-msg-action-trigger {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 28px;
	height: 28px;
	border: 0;
	border-radius: 50%;
	background: transparent;
	color: var(--msg-thread-icon-color);
	font-weight: 400;
	cursor: pointer;
	text-decoration: none;
}

/* FontAwesome 5/6 vertical three-dots rendering */
.ossn-msg-shell .ossn-msg-action-trigger i,
.ossn-msg-shell .ossn-msg-action-trigger .fa,
.ossn-msg-shell .ossn-msg-action-trigger .fas,
.ossn-msg-shell .ossn-msg-action-trigger .fa-solid {
	margin-right: 0;
	font-family: "Font Awesome 5 Free", "FontAwesome";
	font-size: 14px;
	font-weight: 900;
	line-height: 1;
	-webkit-font-smoothing: antialiased;
}

.ossn-msg-shell .ossn-msg-action-trigger .fa-ellipsis-v::before,
.ossn-msg-shell .ossn-msg-action-trigger .fa-ellipsis-vertical::before {
	content: "\f142";
}

.ossn-msg-shell .ossn-msg-action-trigger:hover,
.ossn-msg-shell .ossn-msg-action-trigger:focus-visible {
	background: var(--msg-thread-icon-hover-bg);
	color: var(--msg-header-icon-color);
}

.ossn-msg-shell .ossn-msg-action-trigger .ossn-reacted-item-icon {
	transform: scale(0.5);
	width: 20px;
	height: 20px;
}

/* Reaction Portal & Bubble Badge */
.ossn-msg-reaction-portal {
	position: absolute;
	z-index: 9999;
	pointer-events: auto;
}

.ossn-msg-reaction-portal .ossn-like-reactions-panel {
	position: static;
	display: flex;
	flex-wrap: nowrap;
	align-items: center;
	width: 330px;
	margin: 0;
	opacity: 1;
	visibility: visible;
	pointer-events: auto;
	transform: none;
}

.ossn-msg-reaction-portal .ossn-like-reactions-panel > li {
	list-style: none;
	flex: 0 0 auto;
	transform: scale(0.9);
	cursor: pointer;
}

.ossn-msg-reaction-badge {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	padding: 2px 6px;
	border-radius: var(--msg-radius-pill);
	background: var(--msg-surface);
	box-shadow: 0 1px 3px rgba(0, 0, 0, 0.14);
	line-height: 1;
	vertical-align: middle;
}

.ossn-msg-reaction-icons {
	display: inline-flex;
	align-items: center;
}

.ossn-msg-reaction-icon {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 18px;
	height: 18px;
	border-radius: 50%;
	background: var(--msg-surface);
	margin-left: -4px;
	box-shadow: 0 0 0 1.5px var(--msg-surface);
}

.ossn-msg-reaction-icon:first-child {
	margin-left: 0;
}

.ossn-msg-reaction-icon img,
.ossn-msg-reaction-icon svg {
	width: 16px;
	height: 16px;
	display: block;
}

.ossn-msg-reaction-count {
	font-size: 11px;
	font-weight: 600;
}

.ossn-msg-reaction-icons .ossn-reacted-item-icon {
	transform: scale(0.5);
}

.ossn-msg-bubble-col:has(.ossn-msg-reaction-badge) .ossn-msg-meta-time {
	margin-top: 5px;
}

.ossn-msg-bubble-lane:has(.ossn-msg-reaction-badge) .ossn-msg-bubble {
	margin-bottom: 5px;
}

.ossn-msg-bubble:has(.ossn-msg-reaction-badge) {
	min-width: 64px;
	margin-bottom: 12px;
}

.ossn-msg-bubble > .ossn-msg-reaction-badge {
	position: absolute;
	bottom: -11px;
	right: 6px;
}

.ossn-msg-bubble.is-received > .ossn-msg-reaction-badge {
	right: auto;
	left: 6px;
}

/* --------------------------------------------------------------------------
   Composer Bar (Voice, Attach, GIF, Pill + Inline Smile, Send/Like Swap)
   -------------------------------------------------------------------------- */
.ossn-msg-shell form.message-form-form.ossn-msg-composer,
.ossn-msg-composer {
	display: flex;
	flex-direction: column;
	gap: 8px;
	padding: 10px 14px;
	border-top: 1px solid var(--msg-border);
	background: var(--msg-surface);
	margin: 0;
}

.ossn-msg-composer-wrap {
	display: flex;
	flex-direction: column;
	gap: 8px;
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-composer-bar,
.ossn-msg-shell .ossn-msg-composer .controls {
	display: flex;
	flex-direction: row;
	align-items: center;
	gap: 8px;
	width: 100%;
	padding: 0;
	margin: 0;
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-composer-btn,
.ossn-msg-shell .ossn-msg-composer .ossn-message-icon-attachment,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-quick-action {
	width: 36px;
	height: 36px;
	background: var(--msg-composer-btn-bg);
	color: var(--msg-composer-btn-color);
	flex-shrink: 0;
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-composer-btn:hover,
.ossn-msg-shell .ossn-msg-composer .ossn-message-icon-attachment:hover,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-quick-action:hover {
	background: var(--msg-composer-btn-bg-hover);
}

.ossn-msg-gif-label {
	font-size: 10px;
	font-weight: 700;
	letter-spacing: 0.02em;
	line-height: 1;
}

.ossn-msg-input-pill {
	flex: 1 1 auto;
	min-width: 0;
	display: flex;
	align-items: center;
	gap: 6px;
	padding: 3px 6px 3px 14px;
	border-radius: var(--msg-radius-pill);
	background: var(--msg-bg);
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-input-pill .ossn-msg-textarea,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-input-pill textarea {
	flex: 1 1 auto;
	width: 100%;
	height: 32px;
	min-height: 32px;
	max-height: 108px;
	padding: 6px 0;
	margin: 0;
	border: 0;
	border-radius: 0;
	background: transparent;
	color: var(--msg-text);
	font-size: 14px;
	line-height: 20px;
	resize: none;
	overflow-y: hidden;
	outline: none;
	box-shadow: none;
}

.ossn-msg-input-pill .ossn-msg-textarea::placeholder {
	color: var(--msg-text-muted);
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-inline-smile-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 30px;
	height: 30px;
	padding: 0;
	border: 0;
	border-radius: 50%;
	background: var(--msg-smile-bg);
	color: var(--msg-smile-color);
	font-weight: 400;
	cursor: pointer;
	flex-shrink: 0;
	transition: background-color 0.15s ease;
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-inline-smile-btn svg {
	width: 18px;
	height: 18px;
	stroke: none;
	stroke-width: 0;
	fill: currentColor;
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-inline-smile-btn:hover,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-inline-smile-btn:focus-visible,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-inline-smile-btn:active {
	background: var(--msg-smile-bg-hover);
	color: var(--msg-composer-btn-color);
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-send-btn {
	background: var(--msg-accent);
	color: var(--msg-bubble-sent-text);
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-send-btn:hover {
	background: var(--msg-accent-hover);
}

.ossn-msg-shell .ossn-msg-composer .ossn-msg-send-btn.is-hidden,
.ossn-msg-shell .ossn-msg-composer .ossn-msg-quick-action.is-hidden {
	display: none;
}

/* Hide stray external mute/smile elements injected by legacy hooks */
.ossn-msg-shell .ossn-msg-composer .fa-bell-slash,
.ossn-msg-shell .ossn-msg-composer [class*="mute"],
.ossn-msg-shell .ossn-msg-composer .ossn-smiles-icon:not(.ossn-msg-inline-smile-btn) {
	display: none;
}

.ossn-message-attachment-details {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 6px 12px;
	border-radius: var(--msg-radius-sm);
	background: var(--msg-surface-alt);
	font-size: 13px;
}

.ossn-omessage-attachment-remove {
	cursor: pointer;
}

/* --------------------------------------------------------------------------
   Right Drawer (Chat Info, Media & Files)
   -------------------------------------------------------------------------- */
.ossn-msg-drawer {
	border-left: 1px solid var(--msg-border);
	background: var(--msg-surface);
	padding: 20px 16px;
	overflow-y: auto;
	min-height: 0;
}

.ossn-msg-shell.is-drawer-closed .ossn-msg-drawer,
.ossn-msg-drawer.is-hidden {
	display: none;
}

.ossn-msg-drawer-hero {
	display: flex;
	flex-direction: column;
	align-items: center;
	text-align: center;
	padding-bottom: 16px;
	border-bottom: 1px solid var(--msg-border);
}

.ossn-msg-drawer-name {
	margin: 10px 0 2px;
	font-size: 17px;
	font-weight: 700;
	color: var(--msg-text);
}

.ossn-msg-drawer-status {
	font-size: 12px;
	color: var(--msg-text-muted);
}

.ossn-msg-drawer-quick-actions {
	display: flex;
	gap: 20px;
	margin-top: 14px;
}

.ossn-msg-drawer-action {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 6px;
	border: 0;
	background: transparent;
	color: var(--msg-text);
	font-size: 12px;
	text-decoration: none;
	cursor: pointer;
}

.ossn-msg-shell .ossn-msg-drawer-action .ossn-msg-icon-btn {
	width: var(--msg-drawer-icon-size);
	height: var(--msg-drawer-icon-size);
	background: var(--msg-icon-bg);
	color: var(--msg-icon-color);
}

.ossn-msg-shell .ossn-msg-drawer-action .ossn-msg-icon-btn:hover {
	background: var(--msg-icon-bg-hover);
}

.ossn-msg-shell .ossn-msg-drawer-action .ossn-msg-icon-btn svg {
	width: var(--msg-drawer-glyph-size);
	height: var(--msg-drawer-glyph-size);
	stroke: currentColor;
	stroke-width: 1.25;
}

.ossn-msg-drawer-action span:last-child {
	font-weight: 600;
}

.ossn-msg-drawer-action.is-muted .ossn-msg-icon-btn {
	background: var(--msg-accent);
	color: #ffffff;
}

.ossn-msg-drawer-action.is-muted {
	color: var(--msg-accent);
	font-weight: 600;
}

.ossn-msg-drawer-section {
	border-bottom: 1px solid var(--msg-border);
}

.ossn-msg-drawer-section summary {
	position: relative;
	display: flex;
	align-items: center;
	justify-content: space-between;
	list-style: none;
	padding: 13px 4px;
	font-size: 14px;
	font-weight: 600;
	color: var(--msg-text);
	cursor: pointer;
}

.ossn-msg-drawer-section summary::-webkit-details-marker {
	display: none;
}

.ossn-msg-drawer-section summary::after {
	content: "";
	width: 8px;
	height: 8px;
	margin-right: 4px;
	border-right: 2px solid var(--msg-text-muted);
	border-bottom: 2px solid var(--msg-text-muted);
	transform: rotate(45deg);
	transition: transform 0.18s ease;
}

.ossn-msg-drawer-section[open] summary::after {
	transform: rotate(-135deg);
}

.ossn-msg-drawer-summary-title {
	display: inline-flex;
	align-items: center;
	gap: 8px;
}

.ossn-msg-drawer-count {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	min-width: 20px;
	height: 20px;
	padding: 0 6px;
	border-radius: var(--msg-radius-pill);
	background: var(--msg-surface-active);
	color: var(--msg-accent);
	font-size: 11.5px;
	font-weight: 700;
	line-height: 1;
	margin-right: 0;
}

.ossn-msg-drawer-body {
	padding: 0 4px 12px;
	font-size: 13px;
	color: var(--msg-text-muted);
}

.ossn-msg-drawer-link {
	border: 0;
	background: transparent;
	color: var(--msg-accent);
	padding: 0;
	font-size: 13px;
	font-weight: 600;
	cursor: pointer;
}

.ossn-msg-media-empty {
	display: block;
	font-size: 13px;
	color: var(--msg-text-muted);
}

.ossn-msg-media-label {
	font-size: 12px;
	font-weight: 600;
	color: var(--msg-text-muted);
	margin: 4px 0 8px;
}

.ossn-msg-media-grid {
	display: grid;
	grid-template-columns: repeat(3, minmax(0, 1fr));
	gap: 6px;
	margin-bottom: 12px;
}

.ossn-msg-media-thumb {
	display: block;
	aspect-ratio: 1 / 1;
	border-radius: var(--msg-radius-sm);
	overflow: hidden;
	background: var(--msg-bg);
	border: 1px solid var(--msg-border);
}

.ossn-msg-media-thumb img {
	width: 100%;
	height: 100%;
	object-fit: cover;
	display: block;
	transition: transform 0.18s ease;
}

.ossn-msg-media-thumb:hover img {
	transform: scale(1.04);
}

.ossn-msg-file-list {
	list-style: none;
	margin: 0;
	padding: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
}

.ossn-msg-file-link {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
	padding: 8px 10px;
	border-radius: var(--msg-radius-sm);
	background: var(--msg-surface-alt);
	border: 1px solid var(--msg-border);
	color: var(--msg-text);
	text-decoration: none;
	font-size: 12.5px;
	transition: background-color 0.15s ease, border-color 0.15s ease;
}

.ossn-msg-file-link:hover {
	background: var(--msg-surface-hover);
	border-color: var(--msg-accent);
}

.ossn-msg-file-meta {
	display: flex;
	align-items: center;
	gap: 8px;
	min-width: 0;
}

.ossn-msg-file-meta i {
	color: var(--msg-accent);
	flex-shrink: 0;
}

.ossn-msg-file-name {
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.ossn-msg-file-dl {
	color: var(--msg-text-muted);
	flex-shrink: 0;
	font-size: 12px;
}

/* --------------------------------------------------------------------------
   Empty State & XHR Thread Skeleton
   -------------------------------------------------------------------------- */
.ossn-msg-empty {
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	height: 100%;
	gap: 10px;
	color: var(--msg-text-muted);
}

.ossn-msg-thread-overlay {
	position: absolute;
	inset: 0;
	z-index: 40;
	display: flex;
	flex-direction: column;
	background: var(--msg-surface);
	animation: ossnThreadFadeIn 0.14s ease;
}

.ossn-msg-skeleton-header {
	display: flex;
	align-items: center;
	gap: 12px;
	padding: 13px 16px;
	min-height: 64px;
	border-bottom: 1px solid var(--msg-border);
}

.ossn-msg-skeleton-avatar {
	width: 40px;
	height: 40px;
	border-radius: 50%;
	flex-shrink: 0;
	background: var(--msg-bg);
	animation: ossnMsgBlink 1.15s ease-in-out infinite;
}

.ossn-msg-skeleton-lines {
	display: flex;
	flex-direction: column;
	gap: 6px;
}

.ossn-msg-skeleton-line {
	height: 11px;
	border-radius: var(--msg-radius-pill);
	background: var(--msg-bg);
	animation: ossnMsgBlink 1.15s ease-in-out infinite;
}

.ossn-msg-skeleton-line.is-short {
	width: 130px;
}

.ossn-msg-skeleton-line.is-tiny {
	width: 72px;
	height: 9px;
	animation-delay: 0.15s;
}

.ossn-msg-skeleton-body {
	flex: 1 1 auto;
	display: flex;
	flex-direction: column;
	justify-content: flex-end;
	gap: 12px;
	padding: 20px;
}

.ossn-msg-skeleton-row {
	width: 46%;
	height: 40px;
	border-radius: var(--msg-radius-lg);
	background: var(--msg-bg);
	animation: ossnMsgBlink 1.15s ease-in-out infinite;
}

.ossn-msg-skeleton-row.is-sent {
	align-self: flex-end;
	width: 38%;
	background: var(--msg-surface-active);
	animation-delay: 0.22s;
}

.ossn-msg-skeleton-body .ossn-msg-skeleton-row:nth-child(2) {
	animation-delay: 0.12s;
}

.ossn-msg-skeleton-body .ossn-msg-skeleton-row:nth-child(3) {
	animation-delay: 0.24s;
}

.ossn-msg-skeleton-body .ossn-msg-skeleton-row:nth-child(4) {
	animation-delay: 0.36s;
}

@keyframes ossnMsgBlink {
	0%, 100% {
		opacity: 0.35;
	}
	50% {
		opacity: 0.95;
	}
}

@keyframes ossnThreadFadeIn {
	from {
		opacity: 0;
	}
	to {
		opacity: 1;
	}
}

/* --------------------------------------------------------------------------
   Responsive & Reduced Motion
   -------------------------------------------------------------------------- */
.ossn-msg-mobile-only {
	display: none;
}

@media (max-width: 991px) {
	.ossn-msg-mobile-only {
		display: inline-flex;
	}

	.ossn-msg-shell .ossn-msg-mobile-drawer-bar.ossn-msg-mobile-only {
		display: flex;
		align-items: center;
		gap: 10px;
		padding-bottom: 12px;
		margin-bottom: 14px;
		border-bottom: 1px solid var(--msg-border);
		font-weight: 600;
	}

	.ossn-msg-shell,
	.ossn-msg-shell.is-drawer-closed {
		grid-template-columns: 1fr;
		height: calc(100vh - 96px);
		min-height: 520px;
	}

	.ossn-msg-shell .ossn-msg-thread,
	.ossn-msg-shell .ossn-msg-drawer {
		display: none;
	}

	.ossn-msg-shell.is-mobile-thread .ossn-msg-rail,
	.ossn-msg-shell.is-mobile-thread .ossn-msg-drawer {
		display: none;
	}

	.ossn-msg-shell.is-mobile-thread .ossn-msg-thread {
		display: flex;
	}

	.ossn-msg-shell.is-mobile-drawer .ossn-msg-rail,
	.ossn-msg-shell.is-mobile-drawer .ossn-msg-thread,
	.ossn-msg-shell.is-drawer-closed.is-mobile-drawer .ossn-msg-thread {
		display: none;
	}

	.ossn-msg-shell.is-mobile-drawer .ossn-msg-drawer,
	.ossn-msg-shell.is-drawer-closed.is-mobile-drawer .ossn-msg-drawer {
		display: block;
		border-left: 0;
	}
}

@media (min-width: 992px) {
	.ossn-msg-shell {
		display: grid;
		grid-template-columns: 350px minmax(0, 1fr) minmax(0, 320px);
	}

	.ossn-msg-shell.is-drawer-closed {
		grid-template-columns: 350px minmax(0, 1fr);
	}

	.ossn-msg-shell .ossn-msg-rail,
	.ossn-msg-shell .ossn-msg-thread {
		display: flex;
	}

	.ossn-msg-shell .ossn-msg-drawer {
		display: block;
		min-width: 0;
		overflow-y: auto;
	}

	.ossn-msg-shell.is-drawer-closed .ossn-msg-drawer,
	.ossn-msg-shell .ossn-msg-drawer.is-hidden {
		display: none;
	}
}

@media (prefers-reduced-motion: reduce) {
	.ossn-msg-stream,
	.ossn-msg-thread-overlay,
	.ossn-msg-skeleton-avatar,
	.ossn-msg-skeleton-line,
	.ossn-msg-skeleton-row {
		transition: none;
		animation: none;
		opacity: 0.7;
	}
}
.ossn-msg-shell .ossn-msg-more-wrap .dropdown-toggle::after {
	display: none;
}

.ossn-msg-shell .ossn-msg-more-wrap .dropdown-menu {
	min-width: 150px;
	padding: 4px;
	border-radius: var(--msg-radius-sm);
	background: var(--msg-surface);
	border: 1px solid var(--msg-border);
	box-shadow: var(--msg-shadow);
	z-index: 1060;
}

.ossn-msg-shell .ossn-msg-more-wrap .dropdown-item {
	display: flex;
	align-items: center;
	gap: 8px;
	border-radius: 6px;
	padding: 7px 10px;
	color: var(--msg-text);
	font-size: 13px;
}

.ossn-msg-shell .ossn-msg-more-wrap .dropdown-item:hover,
.ossn-msg-shell .ossn-msg-more-wrap .dropdown-item:focus-visible {
	background: var(--msg-surface-hover);
	color: var(--msg-text);
}

.ossn-msg-shell .ossn-msg-more-wrap .dropdown-item.text-danger {
	color: #dc2626;
}