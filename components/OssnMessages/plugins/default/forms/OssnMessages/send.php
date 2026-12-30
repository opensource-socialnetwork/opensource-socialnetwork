
<?php
$guid = (int) $params['user']->guid;
?>

<div class="ossn-msg-composer-wrap">
    <div
        class="ossn-message-attachment-details"
        data-guid="<?php echo $guid; ?>"
        style="display: none;"
    ></div>

    <div class="ossn-msg-composer-bar controls" data-msg-composer-bar>
        <?php echo ossn_plugin_view('input/security_token'); ?>

        <?php if (com_is_active('VoiceMessages')) { ?>
            <div class="ossn-message-attach-photo">
                <div class="mic-container">
                    <div class="circle ossn-msg-icon-btn ossn-msg-composer-btn ossn-msg-voice-btn">
                        <i class="fas fa-microphone"></i>
                    </div>
                </div>
            </div>
        <?php } ?>

        <button
            type="button"
            id="ossn-msg-attach-btn-<?php echo $guid; ?>"
            class="ossn-msg-icon-btn ossn-msg-composer-btn ossn-message-icon-attachment"
            data-guid="<?php echo $guid; ?>"
            title="<?php echo ossn_print('ossn:msg:attach'); ?>"
        >
            <svg viewBox="0 0 24 24">
                <path d="M16.5 6v11.5a4 4 0 01-8 0V5a2.5 2.5 0 015 0v10.5a1 1 0 01-2 0V6H10v9.5a2.5 2.5 0 005 0V5a4 4 0 00-8 0v12.5a5.5 5.5 0 0011 0V6h-1.5z"/>
            </svg>
        </button>

        <?php if (com_is_active('OssnGiphy') && ossn_giphy_api_key()) { ?>
            <button
                type="button"
                id="ossn-msg-gif-btn-<?php echo $guid; ?>"
                class="ossn-msg-icon-btn ossn-msg-composer-btn ossn-msg-gif-btn"
                data-guid="<?php echo $guid; ?>"
                data-msg-gif-trigger
                title="<?php echo ossn_print('ossn:msg:gif'); ?>"
            >
                <span class="ossn-msg-gif-label">GIF</span>
            </button>
        <?php } ?>

        <div class="ossn-msg-input-pill">
            <textarea
                rows="1"
                name="message"
                class="ossn-msg-textarea"
                data-msg-typing-input
                data-guid="<?php echo $guid; ?>"
                placeholder="<?php echo ossn_print('message:placeholder'); ?>"
            ></textarea>

            <button
                type="button"
                id="ossn-msg-smile-btn-<?php echo $guid; ?>"
                class="ossn-msg-inline-smile-btn ossn-msg-smile-btn"
                data-guid="<?php echo $guid; ?>"
                data-msg-smile-trigger
                title="<?php echo ossn_print('ossn:msg:smile'); ?>"
            >
                <svg viewBox="0 0 24 24">
                    <path d="M12 2a10 10 0 100 20 10 10 0 000-20zm-3.5 6.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm7 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3zM12 17.5a5.2 5.2 0 01-4.6-2.8l1.35-.72A3.7 3.7 0 0012 16a3.7 3.7 0 003.25-2.02l1.35.72A5.2 5.2 0 0112 17.5z"/>
                </svg>
            </button>
        </div>

        <input
            type="hidden"
            name="to"
            value="<?php echo $guid; ?>"
        />

        <div class="ossn-loading ossn-hidden"></div>

        <button
            type="submit"
            class="ossn-msg-icon-btn ossn-msg-send-btn is-hidden"
            data-msg-send-btn
            title="<?php echo ossn_print('send'); ?>"
        >
            <svg viewBox="0 0 24 24">
                <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2 .01 7z"/>
            </svg>
        </button>

        <button
            type="button"
            class="ossn-msg-icon-btn ossn-msg-composer-btn ossn-msg-quick-action"
            data-msg-quick-action
            data-guid="<?php echo $guid; ?>"
            title="<?php echo ossn_print('like'); ?>"
        >
            <svg viewBox="0 0 24 24">
                <path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>
            </svg>
        </button>

        <input
            type="file"
            name="attachment"
            accept="image/*,.docx,.pdf"
            class="ossn-omessage-attachment d-none"
            data-guid="<?php echo $guid; ?>"
        />
    </div>
</div>