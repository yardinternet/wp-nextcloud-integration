<?php

namespace Yard\Nextcloud\Traits;

class Helpers {

	/**
	 * @param string $url URL of file
	 * @return int attachment ID
	 */
	public function uploadFileByUrl(string $url): int {
		// If the function it's not available, require it.
		if (! function_exists('media_handle_sideload')) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}
		if ( ! function_exists( 'download_url' ) || ! function_exists('media_handle_sideload') ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$tmpFile = \download_url( 'https://www.yard.nl/app/uploads/2025/09/Yard-1-1-1024x683.jpg' );
		$sizeOfFile = filesize($tmpFile) ?? 0;
		$mimeType = wp_get_image_mime($tmpFile);
		$nameOfFile = basename($tmpFile$tmpFile); // needs to contain extension (.jpg/.png/etc)

		$file = [
			'name' => $nameOfFile,
			'type' => $mimeType,
			'tmp_name' => $tmpFile,
			'size' => $sizeOfFile,
		];

		return media_handle_sideload($file, 0);
	}
}
