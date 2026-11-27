<?php

declare(strict_types=1);

use Yard\Nextcloud\Enums\FileVisibility;

return [
	/*
	 * API base URL
	 */
	'api_base_url' => 'webdav',

	/*
	 * URL path, visible, custom routes that serves the assets
	 */
	'asset_url' => 'asset',

	/*
	 * The Wordpress user that 'owns' the files (the post entries) synced by this plugin
	 */
	'wordpress' => [
		'nextcloud_bot_username' => 'nextcloud',
	],
	'nextcloud' => [
		/*
		 * Login details for WebDav/Nextcloud
		 */
		'login' => [
			// needs to be full url
			'base_uri' => trailingslashit(env('NEXTCLOUD_DOMAIN') . env('WEBDAV_BASE_URI')),
			'user_name' => env('WEBDAV_USERNAME'),
			'password' => env('WEBDAV_PASSWORD'),
		],

		/*
		 * Base path, e.g. remote.php/dav/
		 */
		'nextcloud_base_uri' => trailingslashit(env('WEBDAV_BASE_URI')),

		/*
		 * Domain of Nextcloud instance
		 */
		'nextcloud_domain' => env('NEXTCLOUD_DOMAIN'),

		/*
		 * Nextcloud preview endpoint
		 */
		'nextcloud_preview_endpoint' => 'core/preview',

		/*
		 *  Path to user in Nextcloud (e.g. admin user: files/admin/)
		 */
		'user_path' => trailingslashit(env('WEBDAV_USER_PATH')),

		/*
		 *  Wordpress data dir in Nextcloud
		 */
		'data_directory' => env('WEBDAV_DATA_DIR', 'wordpress'),

		'visibility' => [
			/*
			 * When a directory has this name all files within that directory are deemed to be private,
			 * they are only accessible for logged in WordPress users, with the defined user roles (user_roles_allowed_to_access_private_attachments).
			 */
			'private_directory_label' => 'private',

			/*
			 * Central private directory (make sure, name is the same as 'directory_label')
			 * When changing file visibility within WordPress the file will be moved to this folder.
			 * If marked as 'private'
			 *
			 * Make sure this directory exists in Nextcloud
			 */
			'private_central_directory' => '/private',

			/*
			 * Central private directory (make sure, name is the same as 'directory_label')
			 * When changing file visibility within WordPress the file will be moved to this folder.
			 * If marked as 'private'
			 *
			 * Make sure this directory exists in Nextcloud
			 */
			'public_central_directory' => '/public',

			/**
			 * Default visibility, if not defined otherwise
			 */
			'default_visibility' => FileVisibility::PUBLIC,
		],

		'upload' => [
			/*
			 * Allow users in WordPress to upload files to Nextcloud
			 */
			'enabled' => false,

			/*
			 * Directory where uploads should be placed.
			 * This directory should exist in Nextcloud
			 */
			'upload_directory' => trailingslashit(env('WEBDAV_UPLOAD_DIR', 'uploads')),
		],

		/*
		 * Allow deleting Nextcloud files from within WordPress
		 */
		'allow_deleting' => false,
	],
	'attachment' => [
		/*
		 * Value of meta field (with 'metakey_webdav_item_label' key)
		 * Used to label attachments that are synced
		 */
		'metadata_webdav_item_label' => 'NEXTCLOUD',

		/*
		 * Metadata key of meta entry that stores 'metadata_webdav_item_label'
		 */
		'metakey_webdav_item_label' => '_webdav_item',

		/*
		 * Metadata key of meta entry that stores 'metadata_webdav_item_label'
		 */
		'metakey_nextcloud_file_id' => '_nextcloud_file_id',

		/**
		 * Status of attachment
		 */
		'metakey_attachment_status' => '_attachment_status',

		'preview' => [
			/*
			 * Enable previews
			 */
			'enabled' => true,
		],

		'private' => [
			/*
			 * Name of the capability that grants users access to private WebDav attachments
			 */
			'user_capability_key' => 'webdav_view_private',

			/*
			 * When a role is added this role gets the capability defined in 'user_capability_key'.
			 */
			'user_roles_allowed_to_access_private_attachments' => [
				'administrator',
				'yard_superuser',
			],

			/*
			 * Hook name filter for 'user_roles_allowed_to_access_private_attachments' value
			 *
			 * It is possible to use this hook to filter the contents of the 'user_roles_allowed_to_access_private_attachments' list
			 */
			'hook_name_user_roles_filter' => 'wp_nextcloud_integration_user_roles',
		],

		/*
		 * Name of meta key that stores Hash value of synced files
		 */
		'hash_meta_key_name' => '_webdav_attachment_hash',

		/*
		* Name of meta key that stores visibility value (see enum)
		*/
		'visibility_meta_key_name' => '_webdav_file_visibility',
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
		'disk' => 'local',

		/*
		 * Time (seconds) files need to be stored
		 */
		'max_age' => DAY_IN_SECONDS,
	],
];
