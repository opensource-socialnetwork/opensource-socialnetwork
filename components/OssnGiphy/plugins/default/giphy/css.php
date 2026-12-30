/** <style> **/
/** <style> **/
:root,
body:not(.white-darkmode) {
	--giphy-bg: #ffffff;
	--giphy-surface: #f0f2f5;
	--giphy-surface-hover: #e4e6eb;
	--giphy-border: #dadde1;
	--giphy-text: #050505;
	--giphy-text-muted: #65676b;
	--giphy-accent: #0866ff;
	--giphy-shadow: 0 12px 28px rgba(0, 0, 0, 0.18), 0 2px 6px rgba(0, 0, 0, 0.1);
}

body.white-darkmode {
	--giphy-bg: #242526;
	--giphy-surface: #3a3b3c;
	--giphy-surface-hover: #4e4f50;
	--giphy-border: #3e4042;
	--giphy-text: #e4e6eb;
	--giphy-text-muted: #b0b3b8;
	--giphy-accent: #2e89ff;
	--giphy-shadow: 0 14px 34px rgba(0, 0, 0, 0.55), 0 2px 8px rgba(0, 0, 0, 0.35);
}

.giphy-container {
	display: none;
	position: fixed;
	width: 280px;
	max-width: calc(100vw - 16px);
	background: var(--giphy-bg);
	color: var(--giphy-text);
	border: 1px solid var(--giphy-border);
	border-radius: 12px;
	padding: 10px;
	box-shadow: var(--giphy-shadow);
	z-index: 10060;
	box-sizing: border-box;
	overflow: hidden;
}

.giphy-container.is-open {
	display: block;
}

.giphy-container-inner {
	display: flex;
	flex-direction: column;
	gap: 8px;
	height: 312px;
	position: relative;
}

.search-giphy {
	display: block;
	width: calc(100% - 34px);
	min-height: 32px;
	background-color: var(--giphy-surface);
	color: var(--giphy-text);
	border: 1px solid var(--giphy-border);
	border-radius: 16px;
	padding: 6px 12px;
	font-size: 13px;
	line-height: 1.3;
	outline: none;
	box-sizing: border-box;
}

.search-giphy:focus {
	border-color: var(--giphy-accent);
	background-color: var(--giphy-bg);
}

.search-giphy:empty::before {
	content: attr(placeholder);
	color: var(--giphy-text-muted);
}

.close-giphy-container {
	position: absolute;
	top: 2px;
	right: 0;
	width: 28px;
	height: 28px;
	border-radius: 50%;
	background: var(--giphy-surface);
	color: var(--giphy-text-muted);
	display: inline-flex;
	align-items: center;
	justify-content: center;
	cursor: pointer;
	text-decoration: none;
	transition: background-color 0.14s ease, color 0.14s ease;
}

.close-giphy-container:hover {
	background: var(--giphy-surface-hover);
	color: var(--giphy-text);
}

.close-giphy-container .fa.mr-0,
.ossn-msg-gif-btn .fa.mr-0 {
	margin-right: 0 !important;
}

.giphy-container-inner .giphy-list {
	flex: 1 1 auto;
	min-height: 0;
	display: grid;
	grid-template-columns: repeat(2, minmax(0, 1fr));
	gap: 6px;
	align-content: start;
	overflow-y: auto;
	overflow-x: hidden;
	padding-right: 2px;
}

.giphy-list img {
	width: 100%;
	height: 92px;
	object-fit: cover;
	border-radius: 8px;
	background: var(--giphy-surface);
	cursor: pointer;
	transition: transform 0.12s ease, opacity 0.12s ease;
}

.giphy-list img:hover {
	transform: scale(1.02);
	opacity: 0.95;
}

.giphy-list .ossn-pagination li {
	visibility: hidden;
}

.giphy-list .pagination,
.giphy-list .container-table-pagination {
	grid-column: 1 / -1;
	margin: 0;
}

.giphy-container-inner .ossn-loading,
.giphy-container-inner .ossn-loading-initial {
	grid-column: 1 / -1;
	margin: 16px auto;
}

.giphy-icon {
	background: url('<?php echo ossn_site_url();?>components/OssnGiphy/images/gif.png') center / contain no-repeat;
	float: right;
	position: relative;
	margin-right: 5px;
	margin-top: 4px;
	width: 25px;
	height: 25px;
	padding: 5px;
	cursor: pointer;
}

.ossn-msg-gif-btn {
	cursor: pointer;
	color: var(--giphy-text-muted);
	transition: color 0.14s ease;
}

.ossn-msg-gif-btn:hover {
	color: var(--giphy-accent);
}

.giphy-powerd-text,
.giphy-powered-text {
	flex: 0 0 auto;
	font-size: 11px;
	color: var(--giphy-text-muted);
	line-height: 1.2;
}
.giphy-container-inner .giphy-list {
	padding-right: 4px;
	scrollbar-width: thin;
	scrollbar-color: rgba(101, 103, 107, 0.45) rgba(0, 0, 0, 0.05);
}

.giphy-container-inner .giphy-list::-webkit-scrollbar {
	width: 6px;
}

.giphy-container-inner .giphy-list::-webkit-scrollbar-track {
	background: rgba(0, 0, 0, 0.05);
	border-radius: 999px;
}

.giphy-container-inner .giphy-list::-webkit-scrollbar-thumb {
	background: rgba(101, 103, 107, 0.45);
	border-radius: 999px;
}

.giphy-container-inner .giphy-list::-webkit-scrollbar-thumb:hover {
	background: rgba(101, 103, 107, 0.72);
}

body.white-darkmode .giphy-container-inner .giphy-list {
	scrollbar-color: rgba(228, 230, 235, 0.28) rgba(255, 255, 255, 0.04);
}

body.white-darkmode .giphy-container-inner .giphy-list::-webkit-scrollbar-track {
	background: rgba(255, 255, 255, 0.04);
}

body.white-darkmode .giphy-container-inner .giphy-list::-webkit-scrollbar-thumb {
	background: rgba(228, 230, 235, 0.28);
}

body.white-darkmode .giphy-container-inner .giphy-list::-webkit-scrollbar-thumb:hover {
	background: rgba(228, 230, 235, 0.46);
}

