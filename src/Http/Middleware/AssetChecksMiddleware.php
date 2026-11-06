<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Webmozart\Assert\Assert;
use Yard\Nextcloud\Utils\AttachmentsManager;

class AssetChecksMiddleware
{
	public function __construct(
		private AttachmentsManager $attachments,
	) {
	}

	public function handle(Request $request, Closure $next): Response
	{
		$explodedUri = explode('/', untrailingslashit($request->getPathInfo()));
		$attachmentPostId = array_pop($explodedUri);

		if (false === $this->doesAssetExistAndMayUserAccessIt($attachmentPostId)) {
			return response(null, 404);
		}

		return $next($request);
	}

	// checks if attachment exists in WP
	private function doesAssetExistAndMayUserAccessIt(string $attachmentPostId): bool
	{
		$wpAttachment = $this->attachments->getAttachmentByFileId($attachmentPostId);

		if (false === $this->doesAssetExist($wpAttachment)) {
			return false;
		}

		Assert::isInstanceOf($wpAttachment, \WP_Post::class);

		if (false === $this->isAssetPrivate($wpAttachment)) {
			return true;
		}

		return wp_get_current_user()->has_cap(config('wp-nextcloud-integration.attachment.private.user_capability_key'));
	}

	// checks if attachment exists in WP
	private function doesAssetExist(\WP_Post|null $wpAttachment): bool
	{
		return null !== $wpAttachment;
	}

	// checks if asset is in private dir
	private function isAssetPrivate(\WP_Post $wpAttachment): bool
	{
		$filePath = get_post_meta($wpAttachment->ID, '_wp_attached_file', true);
		$pathItems = explode('/', $filePath ?? '');

		return in_array(config('wp-nextcloud-integration.nextcloud.private_directory_label'), $pathItems);
	}
}
