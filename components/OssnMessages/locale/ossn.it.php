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
$it = array(
		'user:messages'                => 'Messaggi',
		'inbox'                        => 'Posta in arrivo',
		'send'                         => 'Invia',
		'ossn:message:between'         => 'Messaggi %s',
		'messages'                     => 'Messaggi',
		'message:placeholder'          => 'Inserisci il testo qui',
		'no:messages'                  => 'Non hai nessun messaggio.',
		'ossnmessages:deleted'         => 'Il messaggio è stato eliminato',

		'ossnmessages:delete:all'      => 'Rimuovi per tutti',
		'ossnmessages:delete:all:note' => "Rimuoverai definitivamente questo messaggio per l'altro membro. L'altro membro potrà vedere che hai rimosso un messaggio.",

		'ossnmessages:delete:me'       => 'Rimuovi per te',
		'ossnmessages:delete:me:note'  => "Questo messaggio verrà rimosso per te. L'altro membro potrà comunque vederlo.",
		'ossnmessages:replied:you'     => 'Tu: %s',

		'message:fileattachment'       => 'Allegato',
		'ossn:msg:filter:all'          => 'Tutti',
		'ossn:msg:filter:unread'       => 'Non letti',
		'ossn:msg:search:placeholder'  => 'Cerca su Messenger',
		'ossn:msg:select:conversation' => 'Seleziona una conversazione per iniziare a inviare messaggi',
		'ossn:msg:typing'              => 'Sta scrivendo...',
		'ossn:msg:attach'              => 'Allega file',
		'ossn:msg:info'                => 'Info chat',
		'ossn:msg:delete:conversation' => 'Elimina conversazione',
		'ossn:msg:toggle:rail'         => 'Mostra/nascondi conversazioni',
		'ossn:msg:mute'                => 'Silenzia',
		'ossn:msg:chat:info'           => 'Info chat',
		'ossn:msg:media:files'         => 'Contenuti multimediali e file',
		'ossn:msg:privacy:support'     => 'Privacy e assistenza',
		'ossn:msg:smile'               => 'Inserisci emoji',
		'ossn:msg:no:media'            => 'Ancora nessun contenuto multimediale o file.',
		'ossn:msg:search:in_chat'      => 'Cerca nella conversazione',
		'ossn:msg:online'              => 'Online',
		'ossn:msg:new:message'         => 'Nuovo messaggio',
		'ossn:msg:search:friends'      => 'Cerca amici...',
		'ossn:msg:friends:loading'     => 'Caricamento amici...',
		'ossn:msg:friends:empty'       => 'Nessun amico trovato',
		'ossn:msg:friends:error'       => 'Impossibile caricare gli amici',
		'ossn:msg:muted'               => 'Silenziato',
		'ossn:msg:unmute'              => 'Riattiva audio',
		'ossn:msg:profile'             => 'Profilo',
);
ossn_register_languages('it', $it);
