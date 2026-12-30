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
$ko = array(
		'user:messages'                => '메시지',
		'inbox'                        => '받은 편지함',
		'send'                         => '보내기',
		'ossn:message:between'         => '메시지 %s',
		'messages'                     => '메시지',
		'message:placeholder'          => '여기에 텍스트 입력',
		'no:messages'                  => '메시지가 없습니다.',
		'ossnmessages:deleted'         => '메시지가 삭제되었습니다',

		'ossnmessages:delete:all'      => '모든 사람에게서 삭제',
		'ossnmessages:delete:all:note' => '상대방에게서도 이 메시지가 영구적으로 삭제됩니다. 상대방이 회원님이 메시지를 삭제했다는 사실을 볼 수 있습니다.',

		'ossnmessages:delete:me'       => '나에게서 삭제',
		'ossnmessages:delete:me:note'  => '이 메시지가 내 화면에서 삭제됩니다. 상대방은 계속 볼 수 있습니다.',
		'ossnmessages:replied:you'     => '나: %s',

		'message:fileattachment'       => '파일 첨부',
		'ossn:msg:filter:all'          => '전체',
		'ossn:msg:filter:unread'       => '읽지 않음',
		'ossn:msg:search:placeholder'  => 'Messenger 검색',
		'ossn:msg:select:conversation' => '메시지를 보내려면 대화를 선택하세요',
		'ossn:msg:typing'              => '입력 중...',
		'ossn:msg:attach'              => '파일 첨부',
		'ossn:msg:info'                => '채팅 정보',
		'ossn:msg:delete:conversation' => '대화 삭제',
		'ossn:msg:toggle:rail'         => '대화 목록 전환',
		'ossn:msg:mute'                => '알림 끄기',
		'ossn:msg:chat:info'           => '채팅 정보',
		'ossn:msg:media:files'         => '미디어 및 파일',
		'ossn:msg:privacy:support'     => '개인정보 보호 및 지원',
		'ossn:msg:smile'               => '이모지 삽입',
		'ossn:msg:no:media'            => '아직 미디어 또는 파일이 없습니다.',
		'ossn:msg:search:in_chat'      => '대화 내용 검색',
		'ossn:msg:online'              => '온라인',
		'ossn:msg:new:message'         => '새 메시지',
		'ossn:msg:search:friends'      => '친구 검색...',
		'ossn:msg:friends:loading'     => '친구 불러오는 중...',
		'ossn:msg:friends:empty'       => '친구를 찾을 수 없습니다',
		'ossn:msg:friends:error'       => '친구를 불러올 수 없습니다',
		'ossn:msg:muted'               => '알림 꺼짐',
		'ossn:msg:unmute'              => '알림 켜기',
		'ossn:msg:profile'             => '프로필',
);
ossn_register_languages('ko', $ko);
