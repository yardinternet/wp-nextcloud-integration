<?php

declare(strict_types=1);

return [
	'asset_url' => '/webdav/asset',
	'webdav' => [
		'login' => [
			'baseUri' => env('WEBDAV_BASE_URI', ''), // should have a trailing /
			'userName' => env('WEBDAV_USERNAME', ''),
			'password' => env('WEBDAV_PASSWORD', ''),
		]
	]
];
