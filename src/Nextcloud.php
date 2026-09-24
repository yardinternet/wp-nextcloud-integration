<?php

declare(strict_types=1);

namespace Yard\Nextcloud;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;
use Webmozart\Assert\Assert;

class Nextcloud
{
	/**
	 * Create a new Nextcloud instance.
	 */
	public function __construct(protected Application $app)
	{
	}

	/**
	 * Retrieve a random inspirational quote.
	 */
	public function getQuote(): string
	{
		$quotes = config('wp-nextcloud-intergration.quotes');

		Assert::isArray($quotes);

		$quote = Arr::random(
			$quotes
		);

		Assert::string($quote);

		return $quote;
	}

	/**
	 * Retrieve a post content.
	 */
	public function getPostContent(int $postId): string
	{
		$post = \get_post($postId);

		return  $post ? $post->post_content : 'Post not found';
	}
}
