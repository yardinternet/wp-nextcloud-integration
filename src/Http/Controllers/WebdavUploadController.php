<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Yard\Nextcloud\Enums\NonceActionLabels;
use Yard\Nextcloud\Traits\UploadAttachment;

class WebdavUploadController
{
	use UploadAttachment;

	/**
	 * Uploads existing asset to Nextcloud
	 *
	 * @param int $attachmentId WordPress attachment ID
	 */
	public function upload(Request $request, int $attachmentId): RedirectResponse|Response
	{
		$nonce = $request->query->getString('_wpnonce');

		// If Nonce was mode made between 0-12 hours ago do not allow request
		if (false === current_user_can('upload_files') || 1 !== wp_verify_nonce($nonce, NonceActionLabels::UPLOAD_TO_NEXTCLOUD->value)) {
			return response(null, 403);
		}

		$result = $this->uploadAttachment($attachmentId);

		if (false === $result) {
			return response(__('Something went wrong uploading the file', 'wp-nextcloud-integration'), 500);
		}

		return response()->redirectTo(wp_get_referer() ?: get_admin_url(null, 'upload.php'));
	}
}
