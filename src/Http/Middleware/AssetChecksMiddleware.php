<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Webmozart\Assert\Assert;
use Yard\Nextcloud\Enums\QueryParameters;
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

		$wpAttachment = $this->attachments->getAttachmentByFileId($attachmentPostId);

		if (false === $this->doesAssetExist($wpAttachment)) {
			return $this->notFoundResponse();
		}

		Assert::isInstanceOf($wpAttachment, \WP_Post::class);

		if (false === $this->isAssetPrivate($wpAttachment)) {
			return $next($request);
		}

		// Private assets should never be cached, this because the cache storage may be publicly accessible
		$request->merge([QueryParameters::CACHE->value => false]);

		return wp_get_current_user()->has_cap(config('wp-nextcloud-integration.attachment.private.user_capability_key')) ? $next($request) : $this->notFoundResponse();
	}

	private function notFoundResponse(): Response
	{
		return response(null, 404);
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
