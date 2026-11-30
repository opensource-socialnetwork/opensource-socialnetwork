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
?>
<div class="ossnv-composer-grid">
		<div class="ossnv-field">
				<input type="text" id="ossnv-add-title" class="ossnv-input" placeholder="<?php echo ossn_print('ossnvault:title:placeholder'); ?>" autocomplete="off" required>
		</div>
		<div class="ossnv-field">
				<input type="text" id="ossnv-add-username" class="ossnv-input" placeholder="<?php echo ossn_print('ossnvault:username:placeholder'); ?>" autocomplete="off">
		</div>
		<div class="ossnv-field ossnv-secret-group">
				<input type="password" id="ossnv-add-secret" class="ossnv-input ossnv-secret-input" placeholder="<?php echo ossn_print('ossnvault:secret:placeholder'); ?>" autocomplete="new-password" required>
				<button type="button" class="ossnv-input-icon-btn" id="ossnv-toggle-add-secret" title="<?php echo ossn_print('ossnvault:reveal'); ?>">
						<i class="fa fa-eye"></i>
				</button>
				<button type="button" class="ossnv-input-icon-btn" id="ossnv-gen-add-secret" title="<?php echo ossn_print('ossnvault:generate'); ?>">
						<i class="fa fa-random"></i>
				</button>
		</div>
</div>

<!-- Tag Pill Input -->
<div class="ossnv-tag-box" id="ossnv-add-tag-box">
		<div class="ossnv-tag-chips" id="ossnv-add-tag-chips"></div>
		<input type="text" id="ossnv-add-tag-input" class="ossnv-tag-raw-input" placeholder="<?php echo ossn_print('ossnvault:tags:placeholder'); ?>" autocomplete="off">
</div>

<div class="ossnv-composer-footer">
		<textarea id="ossnv-add-desc" rows="2" class="ossnv-textarea" placeholder="<?php echo ossn_print('ossnvault:note:placeholder'); ?>"></textarea>
		<div class="ossnv-composer-btns">
				<button type="submit" class="ossnv-primary-btn" id="ossnv-add-submit">
						<i class="fa fa-lock me-1"></i><?php echo ossn_print('ossnvault:add'); ?>
				</button>
				<button type="button" class="ossnv-secondary-btn" id="ossnv-composer-cancel">
						<?php echo ossn_print('ossnvault:cancel'); ?>
				</button>
		</div>
</div>
