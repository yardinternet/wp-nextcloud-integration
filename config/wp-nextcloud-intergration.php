<?php

declare(strict_types=1);

return [
	/*
	 * URL path, visible, custom routs that serves the assets
	 */
	'asset_url' => '/webdav/asset',

	/*
	 * The Wordpress user that 'owns' the files (the post entries) synced by this plugin
	 */
	'wordpress' => [
		'nextcloud_bot_username' => 'nextcloud',
	],
	'webdav' => [
		/*
		 * Login details for WebDav/Nextcloud
		 */
		'login' => [
			'baseUri' => trailingslashit(env('WEBDAV_BASE_URI', '')), // https://nextcloud.domain.tld/
			'userName' => env('WEBDAV_USERNAME', ''),
			'password' => env('WEBDAV_PASSWORD', ''),
		],

		/*
		 *  Path to user in Nextcloud (e.g. admin user: files/admin/)
		 */
		'userPath' => trailingslashit(env('WEBDAV_USER_PATH', '')),

		/*
		 *  Wordpress data dir in Nextcloud
		 */
		'dataDir' => env('WEBDAV_DATA_DIR', 'wordpress'),
	],
	'attachment' => [
		/*
		 * Value of '_wp_attached_file' meta entry of synced files
		 */
		'file_path_tmp_placeholder' => 'NEXTCLOUD',

		/*
		 * Name of meta key that stores Hash value of synced files
		 */
		'hash_meta_key_name' => '_webdav_attachment_hash',
	],
	'caching' => [
		/*
		 * Enable local (on webserver) caching of synced files.
		 * This reduces the load on the Webdav/Nextcloud server.
		 */
		'enabled' => true,

		/*
		 * Laravel filesystem disk used to cache synced images
		 */
		'disk' => 'public',

		/*
		 * Time (seconds) files need to be stored
		 */
		'max_age' => DAY_IN_SECONDS,
	],
];
