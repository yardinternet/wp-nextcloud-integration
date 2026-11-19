<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Http\Middleware;

use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Yard\Nextcloud\Enums\QueryParameters;

class CacheFileResponseMiddleware
{
	public function __construct(
		protected Filesystem $filesystem
	) {
	}

	/**
	 * Handle caching of response. Cache can be disabled through config or by passing a ?cache=0 query parameter.
	 *
	 * @param Request $request HTTP request
	 * @param Closure $next route function
	 *
	 * @return Response route response
	 */
	public function handle(Request $request, Closure $next): Response
	{
		// skip if caching is off
		// getBoolean returns false if param is not set, so 'has' checks first if param is set
		if (false === config('wp-nextcloud-integration.caching.enabled') || (true === $request->query->has(QueryParameters::CACHE->value) && false === $request->query->getBoolean(QueryParameters::CACHE->value))) {
			return $next($request);
		}

		$cacheFileName = $request->path() . '.cache';
		$cachedData = $this->getCachedFile($cacheFileName);

		if (null !== $cachedData) {
			return response($cachedData['content'], Response::HTTP_OK)->header('Content-Type', $cachedData['contentType']);
		}

		// run request function
		$response = $next($request);

		// store response as cache if Response is 200
		if ($response->status() === Response::HTTP_OK) {
			$this->filesystem->put($cacheFileName, json_encode([
				'content' => base64_encode($response->content() ?? ''),
				'contentType' => $response->headers->get('Content-Type'),
				'timestamp' => time(),
			]) ?: '');
		}

		return $response;
	}

	/**
	 * @param string $cacheFileName filename
	 *
	 * @return array<string, string>|null cached File data
	 */
	private function getCachedFile(string $cacheFileName): array|null
	{
		$getCachedData = $this->filesystem->get($cacheFileName);
		$getCachedData = json_decode($getCachedData ?? '');

		if (null === $getCachedData) {
			return null;
		}

		// if cache expired delete file
		if (config('wp-nextcloud-integration.caching.max_age') < (time() - $getCachedData->timestamp)) {
			$this->filesystem->delete($cacheFileName);

			return null;
		}

		return [
			'content' => base64_decode($getCachedData->content) ?: '',
			'contentType' => $getCachedData->contentType ?? 'text/html',
		];
	}
}
