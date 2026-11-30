/**
 * Open Source Social Network
 *
 * @package   Open Source Social Network (OSSN)
 * @author    OSSN Core Team <info@openteknik.com>
 * @copyright (C) OpenTeknik LLC
 * @license   Open Source Social Network License (OSSN LICENSE)  http://www.opensource-socialnetwork.org/licence
 * @link      https://www.opensource-socialnetwork.org/
 */

/* Sidebar Menu Icon (Font Awesome 5/6) */
.menu-section-item-vault:before {
		content: "\f3ed" !important;
		font-family: "Font Awesome 5 Free", "Font Awesome 6 Free", FontAwesome !important;
		font-weight: 900 !important;
}

:root {
		--vt-bg-card: #ffffff;
		--vt-bg-subtle: #f8fafc;
		--vt-bg-hover: #f4f4f5;
		--vt-border: #e4e4e7;
		--vt-border-strong: #d4d4d8;
		--vt-text-primary: #18181b;
		--vt-text-secondary: #71717a;
		--vt-btn-primary-bg: #18181b;
		--vt-btn-primary-hover: #27272a;
		--vt-btn-primary-text: #ffffff;
		--vt-badge-bg: #f4f4f5;
		--vt-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03);
}

.white-darkmode,
.dark-mode {
		--vt-bg-card: #18181b;
		--vt-bg-subtle: #202024;
		--vt-bg-hover: #27272a;
		--vt-border: #2e2e32;
		--vt-border-strong: #3f3f46;
		--vt-text-primary: #f4f4f5;
		--vt-text-secondary: #a1a1aa;
		--vt-btn-primary-bg: #f4f4f5;
		--vt-btn-primary-hover: #ffffff;
		--vt-btn-primary-text: #18181b;
		--vt-badge-bg: #27272a;
		--vt-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
}

.ossnv-wrapper {
		width: 100%;
		margin: 0 auto 24px;
}

.ossnv-card {
		background: var(--vt-bg-card);
		border: 1px solid var(--vt-border);
		border-radius: 14px;
		box-shadow: var(--vt-shadow);
		overflow: hidden;
}

.ossnv-header {
		padding: 20px 24px;
		border-bottom: 1px solid var(--vt-border);
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 14px;
}

.ossnv-title-group {
		display: flex;
		align-items: center;
		gap: 14px;
}

.ossnv-icon-box {
		width: 42px;
		height: 42px;
		border-radius: 11px;
		background: var(--vt-badge-bg);
		border: 1px solid var(--vt-border);
		color: var(--vt-text-primary);
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 18px;
		flex-shrink: 0;
}

.ossnv-heading {
		font-size: 18px;
		font-weight: 700;
		color: var(--vt-text-primary);
}

.ossnv-zk-badge {
		display: inline-flex;
		align-items: center;
		font-size: 11.5px;
		font-weight: 600;
		padding: 3px 9px;
		border-radius: 999px;
		background: rgba(16, 185, 129, 0.12);
		color: #059669;
}

.white-darkmode .ossnv-zk-badge,
.dark-mode .ossnv-zk-badge,
[data-bs-theme="dark"] .ossnv-zk-badge {
		color: #34d399;
}

.ossnv-subtitle {
		font-size: 13px;
		color: var(--vt-text-secondary);
}

.ossnv-header-actions {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
}

/* Neutral Modern Buttons (Zero Blue) */
.ossnv-primary-btn {
		height: 38px;
		padding: 0 16px;
		border-radius: 9px;
		border: none;
		background: var(--vt-btn-primary-bg);
		color: var(--vt-btn-primary-text);
		font-size: 13.5px;
		font-weight: 600;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		white-space: nowrap;
		transition: all 0.15s ease;
}

.ossnv-primary-btn:hover {
		background: var(--vt-btn-primary-hover);
		transform: translateY(-1px);
}

.ossnv-primary-btn:disabled {
		opacity: 0.6;
		cursor: not-allowed;
		transform: none;
}

.ossnv-secondary-btn {
		height: 38px;
		padding: 0 14px;
		border-radius: 9px;
		border: 1px solid var(--vt-border-strong);
		background: var(--vt-bg-card);
		color: var(--vt-text-primary);
		font-size: 13px;
		font-weight: 600;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		white-space: nowrap;
		transition: all 0.15s ease;
}

.ossnv-secondary-btn:hover {
		background: var(--vt-bg-hover);
}

/* Lock & Setup Gate */
.ossnv-gate {
		padding: 40px 24px;
		display: flex;
		justify-content: center;
}

.ossnv-gate-box {
		width: 100%;
		max-width: 440px;
		text-align: center;
}

.ossnv-gate-icon {
		width: 54px;
		height: 54px;
		margin: 0 auto 14px;
		border-radius: 14px;
		background: var(--vt-bg-subtle);
		border: 1px solid var(--vt-border-strong);
		color: var(--vt-text-primary);
		display: flex;
		align-items: center;
		justify-content: center;
		font-size: 22px;
}

.ossnv-gate-title {
		font-size: 18px;
		font-weight: 700;
		color: var(--vt-text-primary);
		margin-bottom: 6px;
}

.ossnv-gate-sub {
		font-size: 13.5px;
		color: var(--vt-text-secondary);
		margin-bottom: 18px;
}

.ossnv-gate-form {
		display: flex;
		flex-direction: column;
		gap: 10px;
		margin-bottom: 16px;
}

.ossnv-alert {
		padding: 10px 14px;
		border-radius: 9px;
		background: rgba(239, 68, 68, 0.1);
		border: 1px solid rgba(239, 68, 68, 0.28);
		color: #ef4444;
		font-size: 13px;
		margin-bottom: 12px;
		text-align: left;
}

.ossnv-trust-notice {
		padding: 12px 14px;
		border-radius: 10px;
		background: var(--vt-bg-subtle);
		border: 1px solid var(--vt-border);
		color: var(--vt-text-secondary);
		font-size: 12.5px;
		line-height: 1.5;
		display: flex;
		align-items: flex-start;
		gap: 10px;
		text-align: left;
}

.ossnv-trust-icon {
		color: #10b981;
		font-size: 15px;
		margin-top: 2px;
		flex-shrink: 0;
}

.ossnv-link-muted {
		background: transparent;
		border: none;
		color: var(--vt-text-secondary);
		font-size: 12.5px;
		text-decoration: underline;
		cursor: pointer;
}

.ossnv-link-muted:hover {
		color: #ef4444;
}

.ossnv-privacy-strip {
		padding: 8px 24px;
		background: rgba(16, 185, 129, 0.08);
		border-bottom: 1px solid var(--vt-border);
		color: #059669;
		font-size: 12.5px;
		font-weight: 500;
		display: flex;
		align-items: center;
}

.white-darkmode .ossnv-privacy-strip,
.dark-mode .ossnv-privacy-strip,
[data-bs-theme="dark"] .ossnv-privacy-strip {
		color: #34d399;
}

/* Composer & Inputs */
.ossnv-composer-wrap {
		padding: 18px 24px;
		background: var(--vt-bg-subtle);
		border-bottom: 1px solid var(--vt-border);
}

.ossnv-composer-grid {
		display: grid;
		grid-template-columns: repeat(3, 1fr);
		gap: 10px;
		margin-bottom: 10px;
}

.ossn-form.ossnv-composer input.ossnv-input,
.ossn-form.ossnv-composer textarea.ossnv-textarea,
.ossnv-input,
.ossnv-textarea {
		width: 100%;
		height: 40px;
		padding: 0 13px !important;
		margin-bottom: 0 !important;
		background: var(--vt-bg-card);
		border: 1px solid var(--vt-border-strong);
		color: var(--vt-text-primary);
		border-radius: 9px;
		font-size: 13.5px;
		box-shadow: none;
}

.ossn-form.ossnv-composer textarea.ossnv-textarea,
.ossnv-textarea {
		height: auto;
		padding: 10px 13px !important;
		resize: vertical;
}

.ossnv-secret-group {
		position: relative;
		display: flex;
		align-items: center;
}

.ossnv-secret-input {
		padding-right: 68px !important;
}

.ossnv-input-icon-btn {
		position: absolute;
		right: 6px;
		background: transparent;
		border: none;
		color: var(--vt-text-secondary);
		width: 28px;
		height: 28px;
		border-radius: 6px;
		display: flex;
		align-items: center;
		justify-content: center;
		cursor: pointer;
}

.ossnv-input-icon-btn:first-of-type {
		right: 34px;
}

.ossnv-input-icon-btn:hover {
		color: var(--vt-text-primary);
		background: var(--vt-bg-hover);
}

/* Interactive Tag Pill Box */
.ossnv-tag-box {
		min-height: 40px;
		padding: 5px 10px;
		margin-bottom: 10px;
		background: var(--vt-bg-card);
		border: 1px solid var(--vt-border-strong);
		border-radius: 9px;
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 6px;
}

.ossnv-tag-chips {
		display: inline-flex;
		flex-wrap: wrap;
		gap: 6px;
}

.ossn-form.ossnv-composer input.ossnv-tag-raw-input,
.ossnv-tag-raw-input {
		border: none !important;
		background: transparent !important;
		color: var(--vt-text-primary);
		font-size: 13px;
		flex: 1 1 180px;
		min-width: 140px;
		height: 28px !important;
		padding: 0 4px !important;
		margin: 0 !important;
		outline: none !important;
		box-shadow: none !important;
}

.ossnv-composer-footer {
		display: flex;
		flex-direction: column;
		gap: 10px;
}

.ossnv-composer-btns {
		display: flex;
		align-items: center;
		gap: 8px;
}

/* Search & Tag Filter Bar */
.ossnv-toolbar {
		padding: 14px 24px;
		background: var(--vt-bg-subtle);
		border-bottom: 1px solid var(--vt-border);
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 12px;
}

.ossnv-search-wrap {
		position: relative;
		flex: 1 1 240px;
		max-width: 340px;
}

.ossnv-search-icon {
		position: absolute;
		left: 13px;
		top: 50%;
		transform: translateY(-50%);
		color: var(--vt-text-secondary);
		font-size: 13px;
}

.ossnv-search-input {
		width: 100%;
		height: 36px;
		padding: 0 13px 0 34px !important;
		border-radius: 9px;
		border: 1px solid var(--vt-border-strong);
		background: var(--vt-bg-card);
		color: var(--vt-text-primary);
		font-size: 13px;
}

.ossnv-filter-bar {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 6px;
}

.ossnv-filter-pill {
		border: 1px solid var(--vt-border-strong);
		background: var(--vt-bg-card);
		color: var(--vt-text-secondary);
		font-size: 12px;
		font-weight: 600;
		padding: 5px 12px;
		border-radius: 999px;
		cursor: pointer;
		transition: all 0.15s ease;
}

.ossnv-filter-pill:hover {
		color: var(--vt-text-primary);
		background: var(--vt-bg-hover);
}

.ossnv-filter-pill.active {
		background: var(--vt-btn-primary-bg);
		border-color: var(--vt-btn-primary-bg);
		color: var(--vt-btn-primary-text);
}

/* Colorful User-Defined Tag Pills (8 deterministic palettes) */
.ossnv-tag-pill {
		display: inline-flex;
		align-items: center;
		gap: 5px;
		font-size: 11.5px;
		font-weight: 600;
		padding: 3px 10px;
		border-radius: 999px;
		border: 1px solid transparent;
		cursor: pointer;
		transition: all 0.15s ease;
}

.ossnv-tag-pill.active {
		box-shadow: 0 0 0 2px var(--vt-text-primary);
}

.ossnv-tag-remove {
		cursor: pointer;
		font-weight: 700;
		opacity: 0.75;
}

.ossnv-tag-remove:hover {
		opacity: 1;
}

.ossnv-tag-c0 { background: rgba(16, 185, 129, 0.14); color: #059669; }
.ossnv-tag-c1 { background: rgba(245, 158, 11, 0.15); color: #d97706; }
.ossnv-tag-c2 { background: rgba(139, 92, 246, 0.14); color: #7c3aed; }
.ossnv-tag-c3 { background: rgba(244, 63, 94, 0.14); color: #e11d48; }
.ossnv-tag-c4 { background: rgba(6, 182, 212, 0.14); color: #0891b2; }
.ossnv-tag-c5 { background: rgba(249, 115, 22, 0.14); color: #ea580c; }
.ossnv-tag-c6 { background: rgba(236, 72, 153, 0.14); color: #db2777; }
.ossnv-tag-c7 { background: rgba(132, 204, 22, 0.15); color: #4d7c0f; }

.white-darkmode .ossnv-tag-c0, .dark-mode .ossnv-tag-c0 { color: #34d399; }
.white-darkmode .ossnv-tag-c1, .dark-mode .ossnv-tag-c1 { color: #fbbf24; }
.white-darkmode .ossnv-tag-c2, .dark-mode .ossnv-tag-c2 { color: #a78bfa; }
.white-darkmode .ossnv-tag-c3, .dark-mode .ossnv-tag-c3 { color: #fb7185; }
.white-darkmode .ossnv-tag-c4, .dark-mode .ossnv-tag-c4 { color: #22d3ee; }
.white-darkmode .ossnv-tag-c5, .dark-mode .ossnv-tag-c5 { color: #fb923c; }
.white-darkmode .ossnv-tag-c6, .dark-mode .ossnv-tag-c6 { color: #f472b6; }
.white-darkmode .ossnv-tag-c7, .dark-mode .ossnv-tag-c7 { color: #a3e635; }

/* Vault Item List */
.ossnv-list {
		display: flex;
		flex-direction: column;
}

.ossnv-item {
		padding: 16px 24px;
		border-bottom: 1px solid var(--vt-border);
		display: flex;
		align-items: flex-start;
		gap: 14px;
		transition: background 0.15s ease;
}

.ossnv-item:last-child {
		border-bottom: none;
}

.ossnv-item:hover {
		background: var(--vt-bg-hover);
}

.ossnv-avatar {
		width: 42px;
		height: 42px;
		border-radius: 11px;
		background: var(--vt-bg-subtle);
		border: 1px solid var(--vt-border-strong);
		color: var(--vt-text-primary);
		font-weight: 700;
		font-size: 14px;
		display: flex;
		align-items: center;
		justify-content: center;
		flex-shrink: 0;
}

.ossnv-item-body {
		flex: 1;
		min-width: 0;
		display: flex;
		flex-direction: column;
		gap: 6px;
}

.ossnv-item-top {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 7px;
}

.ossnv-item-title {
		font-size: 15px;
		font-weight: 700;
		color: var(--vt-text-primary);
}

.ossnv-note-indicator {
		font-size: 11px;
		color: var(--vt-text-secondary);
		background: var(--vt-badge-bg);
		padding: 2px 8px;
		border-radius: 6px;
}

.ossnv-meta {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 14px;
		font-size: 13px;
		color: var(--vt-text-secondary);
}

.ossnv-username-wrap {
		display: inline-flex;
		align-items: center;
		gap: 5px;
}

.ossnv-mini-copy {
		background: transparent;
		border: none;
		color: var(--vt-text-secondary);
		padding: 2px 5px;
		border-radius: 5px;
		cursor: pointer;
}

.ossnv-mini-copy:hover {
		color: var(--vt-text-primary);
		background: var(--vt-badge-bg);
}

.ossnv-secret-preview {
		display: inline-flex;
		align-items: center;
		font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
		font-size: 12.5px;
		background: var(--vt-bg-subtle);
		border: 1px solid var(--vt-border);
		padding: 2px 9px;
		border-radius: 6px;
		color: var(--vt-text-primary);
}

.ossnv-notes-revealed {
		margin-top: 4px;
		padding: 10px 12px;
		border-radius: 8px;
		background: var(--vt-bg-subtle);
		border: 1px solid var(--vt-border);
		font-size: 13px;
		color: var(--vt-text-primary);
		white-space: pre-wrap;
		word-break: break-word;
}

.ossnv-item-actions {
		display: flex;
		align-items: center;
		gap: 4px;
		flex-shrink: 0;
}

.ossnv-action-btn {
		background: transparent;
		border: none;
		color: var(--vt-text-secondary);
		font-size: 14px;
		width: 32px;
		height: 32px;
		border-radius: 8px;
		display: flex;
		align-items: center;
		justify-content: center;
		cursor: pointer;
		transition: all 0.15s ease;
}

.ossnv-action-btn:hover {
		color: var(--vt-text-primary);
		background: var(--vt-badge-bg);
}

.ossnv-fav-btn:hover,
.ossnv-fav-btn.active {
		color: #f59e0b;
		background: rgba(245, 158, 11, 0.12);
}

.ossnv-delete:hover {
		color: #ef4444;
		background: rgba(239, 68, 68, 0.1);
}

.ossnv-inline-edit {
		width: 100%;
		display: flex;
		flex-direction: column;
		gap: 10px;
}

.ossnv-empty {
		padding: 48px 24px;
		text-align: center;
		color: var(--vt-text-secondary);
}

.ossnv-empty-icon {
		font-size: 34px;
		margin-bottom: 10px;
		opacity: 0.5;
}

@media (max-width: 768px) {
		.ossnv-composer-grid {
				grid-template-columns: 1fr;
		}
		.ossnv-header,
		.ossnv-composer-wrap,
		.ossnv-toolbar,
		.ossnv-item {
				padding-left: 16px;
				padding-right: 16px;
		}
}
/* Override OSSN default .ossn-form i { margin-right: 5px; } */
.ossn-form.ossnv-composer i,
.ossnv-input-icon-btn i,
.ossnv-action-btn i,
.ossnv-mini-copy i,
.ossnv-gate-icon i,
.ossnv-icon-box i {
		margin-right: 0;
}

/* Inline WebView-Safe Confirmation Panels */
.ossnv-confirm-panel {
		margin-top: 12px;
		padding: 14px 16px;
		border-radius: 10px;
		background: rgba(239, 68, 68, 0.07);
		border: 1px solid rgba(239, 68, 68, 0.25);
		text-align: left;
}

.ossnv-confirm-title {
		font-size: 13.5px;
		font-weight: 700;
		color: #dc2626;
		margin-bottom: 4px;
}

.white-darkmode .ossnv-confirm-title,
.dark-mode .ossnv-confirm-title {
		color: #f87171;
}

.ossnv-confirm-text {
		font-size: 12.5px;
		color: var(--vt-text-secondary);
		margin-bottom: 12px;
		line-height: 1.45;
}

.ossnv-confirm-actions {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
}

.ossnv-danger-btn {
		height: 36px;
		padding: 0 14px;
		border-radius: 8px;
		border: none;
		background: #dc2626;
		color: #ffffff;
		font-size: 13px;
		font-weight: 600;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
}

.ossnv-danger-btn:hover {
		background: #b91c1c;
}

.ossnv-danger-btn:disabled {
		opacity: 0.6;
		cursor: not-allowed;
}

.ossnv-export-banner {
		padding: 14px 24px;
		background: var(--vt-bg-subtle);
		border-bottom: 1px solid var(--vt-border);
		display: flex;
		align-items: center;
		justify-content: space-between;
		flex-wrap: wrap;
		gap: 12px;
}

.ossnv-export-banner-text {
		display: flex;
		flex-direction: column;
		gap: 2px;
		font-size: 12.5px;
		color: var(--vt-text-secondary);
		max-width: 620px;
}

.ossnv-export-banner-text strong {
		font-size: 13.5px;
		color: var(--vt-text-primary);
}