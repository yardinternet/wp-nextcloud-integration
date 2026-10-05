<?php

declare(strict_types=1);

return [
	'asset_url' => '/webdav/asset',
	'wordpress' => [
		'nextcloud_bot_username' => 'nextcloud',
	],
	'webdav' => [
		'login' => [
			'baseUri' => env('WEBDAV_BASE_URI', ''), // should have a trailing /
			'userName' => env('WEBDAV_USERNAME', ''),
			'password' => env('WEBDAV_PASSWORD', ''),
		],
		'userPath' => env('WEBDAV_USER_PATH', ''),
	],
	'attachment_file_path_tmp_placeholder' => 'NEXTCLOUD',
];
