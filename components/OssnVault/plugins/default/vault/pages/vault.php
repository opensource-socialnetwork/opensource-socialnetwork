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
$vault       = new OssnVault();
$user_guid   = ossn_loggedin_user()->guid;
$meta        = $vault->getVaultMeta($user_guid);
$is_setup    = ($meta !== false);
$items       = $is_setup ? $vault->getUserItems($user_guid) : false;
$total_count = $items ? count($items) : 0;

$all_tags = array();
if($items) {
		foreach($items as $it) {
				if(!empty($it->tags)) {
						foreach(explode(',', $it->tags) as $t) {
								$t = trim($t);
								if($t !== '') {
										$all_tags[mb_strtolower($t, 'UTF-8')] = $t;
								}
						}
				}
		}
}
?>
<div class="ossnv-wrapper"
	 id="ossnv-app"
	 data-user="<?php echo $user_guid; ?>"
	 data-setup="<?php echo $is_setup ? '1' : '0'; ?>"
	 data-salt="<?php echo $is_setup ? $meta->salt : ''; ?>"
	 data-verifier="<?php echo $is_setup ? $meta->description : ''; ?>"
	 data-verifier-iv="<?php echo $is_setup ? $meta->iv : ''; ?>">

		<div class="ossnv-card">
				<!-- Top Header -->
				<div class="ossnv-header">
						<div class="ossnv-title-group">
								<div class="ossnv-icon-box">
										<i class="fa fa-shield"></i>
								</div>
								<div>
										<div class="d-flex align-items-center flex-wrap gap-2">
												<h4 class="ossnv-heading mb-0"><?php echo ossn_print('ossnvault:title'); ?></h4>
												<span class="ossnv-zk-badge">
														<i class="fa fa-lock me-1"></i><?php echo ossn_print('ossnvault:privacy:badge'); ?>
												</span>
										</div>
										<span class="ossnv-subtitle">
												<span id="ossnv-total-stat"><?php echo $total_count; ?></span> <?php echo ossn_print('ossnvault:subtitle:items'); ?> &bull;
												<?php echo ossn_print('ossnvault:subtitle:encrypted'); ?>
										</span>
								</div>
						</div>

						<!-- Unlocked Controls -->
						<div class="ossnv-header-actions d-none" id="ossnv-unlocked-controls">
								<button type="button" id="ossnv-export-btn" class="ossnv-secondary-btn <?php echo ($total_count === 0) ? 'd-none' : ''; ?>">
										<i class="fa fa-download me-1"></i><?php echo ossn_print('ossnvault:export'); ?>
								</button>
								<button type="button" id="ossnv-lock-btn" class="ossnv-secondary-btn">
										<i class="fa fa-lock me-1"></i><?php echo ossn_print('ossnvault:lock'); ?>
								</button>
								<button type="button" id="ossnv-toggle-composer" class="ossnv-primary-btn">
										<i class="fa fa-plus me-1"></i><?php echo ossn_print('ossnvault:add:toggle'); ?>
								</button>
						</div>
				</div>

				<!-- STATE 1: First-Time PIN Setup -->
				<div id="ossnv-setup-view" class="ossnv-gate <?php echo $is_setup ? 'd-none' : ''; ?>">
						<div class="ossnv-gate-box">
								<div class="ossnv-gate-icon"><i class="fa fa-key"></i></div>
								<h5 class="ossnv-gate-title"><?php echo ossn_print('ossnvault:setup:heading'); ?></h5>
								<p class="ossnv-gate-sub"><?php echo ossn_print('ossnvault:setup:subheading'); ?></p>

								<div id="ossnv-setup-alert" class="ossnv-alert d-none"></div>

								<form id="ossnv-setup-form" class="ossnv-gate-form">
										<input type="password" id="ossnv-setup-pin" class="ossnv-input" placeholder="<?php echo ossn_print('ossnvault:setup:pin'); ?>" autocomplete="new-password" required>
										<input type="password" id="ossnv-setup-confirm" class="ossnv-input" placeholder="<?php echo ossn_print('ossnvault:setup:confirm'); ?>" autocomplete="new-password" required>
										<button type="submit" class="ossnv-primary-btn w-100 justify-content-center" id="ossnv-setup-submit">
												<i class="fa fa-shield me-1"></i><?php echo ossn_print('ossnvault:setup:btn'); ?>
										</button>
								</form>

								<div class="ossnv-trust-notice">
										<i class="fa fa-info-circle ossnv-trust-icon"></i>
										<span><?php echo ossn_print('ossnvault:privacy:note:setup'); ?></span>
								</div>
						</div>
				</div>

				<!-- STATE 2: Unlock Screen -->
				<div id="ossnv-unlock-view" class="ossnv-gate <?php echo !$is_setup ? 'd-none' : ''; ?>">
						<div class="ossnv-gate-box">
								<div class="ossnv-gate-icon"><i class="fa fa-lock"></i></div>
								<h5 class="ossnv-gate-title"><?php echo ossn_print('ossnvault:unlock:heading'); ?></h5>
								<p class="ossnv-gate-sub"><?php echo ossn_print('ossnvault:unlock:subheading'); ?></p>

								<div id="ossnv-unlock-alert" class="ossnv-alert d-none"></div>

								<form id="ossnv-unlock-form" class="ossnv-gate-form">
										<div class="ossnv-secret-group">
												<input type="password" id="ossnv-unlock-pin" class="ossnv-input ossnv-secret-input" placeholder="<?php echo ossn_print('ossnvault:unlock:pin'); ?>" autocomplete="current-password" required>
												<button type="button" class="ossnv-input-icon-btn" id="ossnv-toggle-unlock-pin">
														<i class="fa fa-eye"></i>
												</button>
										</div>
										<button type="submit" class="ossnv-primary-btn w-100 justify-content-center" id="ossnv-unlock-submit">
												<i class="fa fa-unlock me-1"></i><?php echo ossn_print('ossnvault:unlock:btn'); ?>
										</button>
								</form>

								<div class="ossnv-trust-notice">
										<i class="fa fa-shield ossnv-trust-icon"></i>
										<span><?php echo ossn_print('ossnvault:privacy:note:unlock'); ?></span>
								</div>

								<div class="mt-3">
										<button type="button" id="ossnv-reset-toggle" class="ossnv-link-muted">
												<?php echo ossn_print('ossnvault:reset:link'); ?>
										</button>

										<div id="ossnv-reset-panel" class="ossnv-confirm-panel d-none">
												<div class="ossnv-confirm-title">
														<i class="fa fa-exclamation-triangle me-1"></i><?php echo ossn_print('ossnvault:reset:title'); ?>
												</div>
												<p class="ossnv-confirm-text"><?php echo ossn_print('ossnvault:reset:confirm'); ?></p>
												<div class="ossnv-confirm-actions">
														<button type="button" id="ossnv-reset-btn" class="ossnv-danger-btn">
																<?php echo ossn_print('ossnvault:reset:confirm:btn'); ?>
														</button>
														<button type="button" id="ossnv-reset-cancel" class="ossnv-secondary-btn">
																<?php echo ossn_print('ossnvault:cancel'); ?>
														</button>
												</div>
										</div>
								</div>
						</div>
				</div>

				<!-- STATE 3: Unlocked Vault Workspace -->
				<div id="ossnv-workspace" class="d-none">
						<!-- Subtle Privacy Status Strip -->
						<div class="ossnv-privacy-strip">
								<i class="fa fa-check-circle me-1"></i>
								<span><?php echo ossn_print('ossnvault:privacy:note:banner'); ?></span>
						</div>

						<!-- Inline Export CSV Confirmation Panel -->
						<div id="ossnv-export-panel" class="ossnv-export-banner d-none">
								<div class="ossnv-export-banner-text">
										<strong><?php echo ossn_print('ossnvault:export:title'); ?></strong>
										<span><?php echo ossn_print('ossnvault:export:confirm'); ?></span>
								</div>
								<div class="ossnv-confirm-actions">
										<button type="button" id="ossnv-export-confirm-btn" class="ossnv-primary-btn">
												<i class="fa fa-download me-1"></i><?php echo ossn_print('ossnvault:export:confirm:btn'); ?>
										</button>
										<button type="button" id="ossnv-export-cancel-btn" class="ossnv-secondary-btn">
												<?php echo ossn_print('ossnvault:cancel'); ?>
										</button>
								</div>
						</div>

						<!-- Collapsible New Item Form -->
						<div id="ossnv-composer-wrap" class="ossnv-composer-wrap d-none">
								<?php
								echo ossn_view_form('vault/add', array(
										'id'        => 'ossnv-add-form',
										'class'     => 'ossnv-composer',
										'action'    => ossn_site_url('action/vault/add'),
										'component' => 'OssnVault',
								));
								?>
						</div>

						<!-- Search & Tag Filter Bar -->
						<div class="ossnv-toolbar">
								<div class="ossnv-search-wrap">
										<i class="fa fa-search ossnv-search-icon"></i>
										<input type="text" id="ossnv-search" class="ossnv-search-input" placeholder="<?php echo ossn_print('ossnvault:search:placeholder'); ?>" autocomplete="off">
								</div>

								<div class="ossnv-filter-bar" id="ossnv-filter-bar">
										<button type="button" class="ossnv-filter-pill active ossnv-filter" data-filter="all">
												<?php echo ossn_print('ossnvault:filter:all'); ?>
										</button>
										<button type="button" class="ossnv-filter-pill ossnv-filter" data-filter="favorites">
												<i class="fa fa-star me-1"></i><?php echo ossn_print('ossnvault:filter:favorites'); ?>
										</button>
										<span id="ossnv-dynamic-tag-filters" class="d-inline-flex flex-wrap gap-1">
												<?php foreach($all_tags as $tag_key => $tag_label): ?>
														<button type="button" class="ossnv-tag-pill ossnv-filter" data-filter="tag:<?php echo $tag_key; ?>" data-tag="<?php echo $tag_label; ?>">
																#<?php echo $tag_label; ?>
														</button>
												<?php endforeach; ?>
										</span>
								</div>
						</div>

						<!-- Vault Items List -->
						<div class="ossnv-list" id="ossnv-list">
								<?php if($items): ?>
										<?php foreach($items as $item): ?>
												<?php
												$is_fav    = ($item->is_favorite == '1');
												$initials  = strtoupper(mb_substr(strip_tags(html_entity_decode($item->title, ENT_QUOTES, 'UTF-8')), 0, 2, 'UTF-8'));
												$raw_tags  = !empty($item->tags) ? (string)$item->tags : '';
												$item_tags = ($raw_tags !== '') ? array_filter(array_map('trim', explode(',', $raw_tags))) : array();
												$has_notes = !empty($item->description);
												?>
												<div class="ossnv-item <?php echo $is_fav ? 'is-favorite' : ''; ?>"
													 data-guid="<?php echo $item->guid; ?>"
													 data-favorite="<?php echo $is_fav ? '1' : '0'; ?>"
													 data-tags="<?php echo mb_strtolower($raw_tags, 'UTF-8'); ?>">

														<!-- Encrypted & Raw Data Store -->
														<div class="ossnv-raw-title d-none"><?php echo $item->title; ?></div>
														<div class="ossnv-raw-username d-none"><?php echo $item->username; ?></div>
														<div class="ossnv-raw-secret d-none"><?php echo $item->secret; ?></div>
														<div class="ossnv-raw-secret-iv d-none"><?php echo $item->secret_iv; ?></div>
														<div class="ossnv-raw-desc d-none"><?php echo $item->description; ?></div>
														<div class="ossnv-raw-desc-iv d-none"><?php echo $item->desc_iv; ?></div>
														<div class="ossnv-raw-tags d-none"><?php echo $raw_tags; ?></div>

														<div class="ossnv-avatar"><?php echo $initials; ?></div>

														<div class="ossnv-item-body">
																<div class="ossnv-item-top">
																		<span class="ossnv-item-title"><?php echo $item->title; ?></span>
																		<?php foreach($item_tags as $tg): ?>
																				<span class="ossnv-tag-pill ossnv-item-tag" data-tag="<?php echo $tg; ?>">#<?php echo $tg; ?></span>
																		<?php endforeach; ?>
																		<?php if($has_notes): ?>
																				<span class="ossnv-note-indicator">
																						<i class="fa fa-file-text-o me-1"></i><?php echo ossn_print('ossnvault:has:notes'); ?>
																				</span>
																		<?php endif; ?>
																</div>

																<div class="ossnv-meta">
																		<?php if(!empty($item->username)): ?>
																				<span class="ossnv-username-wrap">
																						<i class="fa fa-user-o me-1"></i>
																						<span class="ossnv-username-text"><?php echo $item->username; ?></span>
																						<button type="button" class="ossnv-mini-copy ossnv-copy-user" title="<?php echo ossn_print('ossnvault:copy:username'); ?>">
																								<i class="fa fa-clone"></i>
																						</button>
																				</span>
																		<?php endif; ?>

																		<span class="ossnv-secret-preview">
																				<i class="fa fa-key me-1"></i>
																				<span class="ossnv-secret-mask">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
																				<span class="ossnv-secret-plain d-none"></span>
																		</span>
																</div>

																<div class="ossnv-notes-revealed d-none"></div>
														</div>

														<div class="ossnv-item-actions">
																<button type="button" class="ossnv-action-btn ossnv-copy-secret" title="<?php echo ossn_print('ossnvault:copy:secret'); ?>">
																		<i class="fa fa-copy"></i>
																</button>
																<button type="button" class="ossnv-action-btn ossnv-reveal-btn" title="<?php echo ossn_print('ossnvault:reveal'); ?>">
																		<i class="fa fa-eye"></i>
																</button>
																<button type="button" class="ossnv-action-btn ossnv-fav-btn <?php echo $is_fav ? 'active' : ''; ?>" data-guid="<?php echo $item->guid; ?>" title="<?php echo ossn_print('ossnvault:favorite'); ?>">
																		<i class="fa fa-star"></i>
																</button>
																<button type="button" class="ossnv-action-btn ossnv-edit-btn" data-guid="<?php echo $item->guid; ?>" title="<?php echo ossn_print('ossnvault:edit'); ?>">
																		<i class="fa fa-edit"></i>
																</button>
																<button type="button" class="ossnv-action-btn ossnv-delete" data-guid="<?php echo $item->guid; ?>" title="<?php echo ossn_print('ossnvault:delete'); ?>">
																		<i class="fa fa-trash"></i>
																</button>
														</div>
												</div>
										<?php endforeach; ?>
								<?php else: ?>
										<div class="ossnv-empty" id="ossnv-empty">
												<div class="ossnv-empty-icon"><i class="fa fa-shield"></i></div>
												<p class="mb-0"><?php echo ossn_print('ossnvault:empty'); ?></p>
										</div>
								<?php endif; ?>
						</div>
				</div>
		</div>
</div>