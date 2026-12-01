<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use Sabre\DAV\Client;
use Spatie\ArrayToXml\ArrayToXml;
use Webmozart\Assert\Assert;
use Yard\Logging\Log;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\FileData;
use Yard\Nextcloud\Data\Tag;
use Yard\Nextcloud\Data\WebDavFileData;
use Yard\Nextcloud\Enums\FileVisibility;
use Yard\Nextcloud\Traits\Helpers;

#[Singleton]
class WebdavManager
{
	use Helpers;

	private Client $client;

	/**
	 * @var string[] PROP find parameters
	 */
	private array $propFindDataParameters;

	public function __construct()
	{
		$this->client = new Client([
			'baseUri' => config('wp-nextcloud-integration.nextcloud.login.base_uri'),
			'userName' => config('wp-nextcloud-integration.nextcloud.login.user_name'),
			'password' => config('wp-nextcloud-integration.nextcloud.login.password'),
			'authType' => 1, // set auth mode to basic auth. This to ensure other endpoint request also work
		]);

		$this->propFindDataParameters = [
			WebDavDataKeys::$CONTENT_TYPE,
			WebDavDataKeys::$LAST_MODIFIED,
			NextcloudDataKeys::$CHECKSUM,
			NextcloudDataKeys::$ID,
			NextcloudDataKeys::$DISPLAYNAME,
			NextcloudDataKeys::$OWNER_ID,
			NextcloudDataKeys::$FILE_COUNT,
			NextcloudDataKeys::$SYSTEMTAGS,
		];
	}

	private function getUserPathDav(string $path): string
	{
		return config('wp-nextcloud-integration.nextcloud.user_path') . $path;
	}

	public function getFileInformation(string $directory): WebDavFileData|null
	{
		try {
			$items = collect($this->client->propFind($directory, $this->propFindDataParameters, 1));
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return null;
		}

		$structuredItemData = $this->determineDirectoryAndSanitizeDir($items);

		return WebDavFileData::from($structuredItemData->first());
	}

	/**
	 * @param string $directory directory to request data from
	 *
	 * @return Collection<string, Directory>|null a list of directories containing all the files
	 */
	public function getDirectoryContent(string $directory): Collection|null
	{
		try {
			// request data
			$items = collect($this->client->propFind($this->getUserPathDav($directory), $this->propFindDataParameters, PHP_INT_MAX)); // @phpstan-ignore argument.type
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return null;
		}

		$structuredItemData = $this->determineDirectoryAndSanitizeDir($items);

		return $this->convertToDirectory($structuredItemData);
	}

	/**
	 * Sanitize propFind response
	 *
	 * @param Collection<string, mixed> $items propFind item data
	 *
	 * @return Collection<string, mixed> sanitized data ready for formating with FilesystemItem
	 */
	private function determineDirectoryAndSanitizeDir(Collection $items): Collection
	{
		return $items->map(function (array $item, string $key) {
			$pathInfo = $this->pathInformation($key);

			// if $fileName suitable on '.' it's probably a directory
			$isDirectory = count(explode('.', $pathInfo['filename'])) <= 1;

			return [
				'path' => $key,
				'parentDirectory' => $pathInfo['basedir'],
				'isDirectory' => $isDirectory,
				...$this->sanitizeItem($item),
			];
		});
	}

	/**
	 * @param Collection<string, array<string, mixed>> $items list of items
	 *
	 * @return Collection<string, Directory> list of directories
	 */
	private function convertToDirectory(Collection $items): Collection
	{
		$directories = collect([]);

		// get list of all directories
		$items->each(function (array $item, string $key) use ($items, $directories) {
			if (true !== $item['isDirectory']) {
				return;
			}

			// store dir and remove from items list
			$directories->push(Directory::from([
				...$item,
				'files' => [],
			]));
			$items->forget($key);
		});

		// assign files to directory
		$items->each(function ($item) use ($directories) {
			$directories->first(fn (Directory $dir) => untrailingslashit($dir->path) === $item['parentDirectory'])
				->files->push(WebDavFileData::from($item));
		});

		return $directories;
	}

	/**
	 * @param array<string, mixed> $item unstructured data array from propFind function
	 *
	 * @return array<string, mixed> array with additional data attributes needed for FilesystemItem data object
	 */
	private function sanitizeItem(array $item): array
	{
		/** @var Collection<int, array<string, string|array<string, string>>> $systemTagsArr */
		$systemTagsArr = $item[NextcloudDataKeys::$SYSTEMTAGS];
		$systemTags = collect($systemTagsArr);

		/** @var Collection<int, string> $tags */
		$tags = $systemTags->map(fn ($tag) => $tag['value']);

		$visibility = $this->getVisibilityFromTagList($tags);

		$newItem = [
			'owner' => [
				'id' => $item[NextcloudDataKeys::$OWNER_ID],
				'displayName' => $item[NextcloudDataKeys::$DISPLAYNAME],
			],
			'tags' => $systemTags->map(fn ($tag) => Tag::from(['id' => $tag['attributes']['{http://owncloud.org/ns}id'] ?? '', 'value' => $tag['value']])),
			'visibility' => $visibility,
		];

		// unset old values
		unset($item[NextcloudDataKeys::$OWNER_ID]);
		unset($item[NextcloudDataKeys::$DISPLAYNAME]);

		// merge remaining values with array
		return array_merge($newItem, $item);
	}

	/**
	 * @param Collection<int, string> $tags
	 *
	 * @return FileVisibility visibility label
	 */
	private function getVisibilityFromTagList(Collection $tags): FileVisibility
	{
		$visibilityLabel = $tags->first(fn ($tag) => ! ! FileVisibility::tryFrom($tag));

		if (null === $visibilityLabel) {
			return FileVisibility::UNDEFINED;
		}

		return FileVisibility::tryFrom($visibilityLabel) ?? FileVisibility::UNDEFINED;
	}

	/**
	 * @param int $fileId Nextcloud fileId
	 *
	 * @return string absolute path to file or empty string if not found
	 */
	public function getAbsoluteAssetPathFromFileId(int $fileId): string
	{
		// search query
		$body = [
			'd:basicsearch' => [
				'd:select' => [
					'd:prop' => [
						'd:displayname' => '',
					],
				],
				'd:from' => [
					'd:scope' => [
						'd:href' => config('wp-nextcloud-integration.nextcloud.user_path'),
						'd:depth' => '1',
					],
				],
				'd:where' => [
					'd:eq' => [
						'd:prop' => [
							'oc:fileid' => '',
						],
						'd:literal' => $fileId,
					],
				],
			],
		];

		$xmlString = ArrayToXml::convert($body, [
			'rootElementName' => 'd:searchrequest',
			'_attributes' => [
				'xmlns:d' => 'DAV:',
				'xmlns:oc' => 'http://owncloud.org/ns',
			],
		]);

		$searchResult = $this->client->request('SEARCH',  config('wp-nextcloud-integration.nextcloud.login.baseUri', ''), $xmlString, [
			'content-Type' => 'text/xml',
		]);

		$xmlData = $searchResult['body'] ?? '';

		if ('' === $xmlData) {
			return '';
		}

		xml_parse_into_struct(xml_parser_create(), $xmlData, $xmlDataArray);

		return collect((array) $xmlDataArray)->first(fn (array $tags) => 'D:HREF' === $tags['tag'])['value'] ?? '';
	}

	public function getAsset(string $filepath, bool $absolutePath = false): FileData
	{
		return FileData::from($this->client->request('GET', $absolutePath ? $filepath : $this->getUserPathDav($filepath)));
	}

	/**
	 * Use a Nextcloud core API to get previews
	 */
	public function getPreview(int $fileId, int $height, int $width): FileData
	{
		$previewEndpoint = trailingslashit(config('wp-nextcloud-integration.nextcloud.nextcloud_domain')) . config('wp-nextcloud-integration.nextcloud.nextcloud_preview_endpoint');

		return FileData::from($this->client->request('GET', $previewEndpoint . "?fileId={$fileId}&x={$width}&y={$height}"));
	}

	/**
	 * Upload to file to
	 *
	 * @param string $fileName name of file
	 * @param string $contents file contents
	 *
	 * @return string|bool returns file path if uploaded successfully, or false if not
	 */
	public function upload(string $fileName, string $contents): string|bool
	{
		$path = trailingslashit('/' . config('wp-nextcloud-integration.nextcloud.nextcloud_base_uri') .
				config('wp-nextcloud-integration.nextcloud.user_path') .
				config('wp-nextcloud-integration.nextcloud.data_directory')) .
			config('wp-nextcloud-integration.nextcloud.upload.upload_directory') .
			time() . '_' . // add timestamp to make sure filename is unique
			sanitize_file_name($fileName);

		try {
			$response = $this->client->request('PUT', $path, $contents);
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return false;
		}

		// The file is created when status is 201.
		if (201 === $response['statusCode']) {
			return $path;
		}

		Log::error('Error during WebDav upload: ' . $response['statusCode'] . '. Body: ' . $response['body']);

		return false;
	}

	public function delete(int $fileId): bool
	{
		$path = $this->getAbsoluteAssetPathFromFileId($fileId);

		if ('' === $path) {
			return false;
		}

		try {
			$response = $this->client->request('DELETE', $path);
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return false;
		}

		// The file has been deleted.
		if (204 === $response['statusCode']) {
			return true;
		}

		Log::error('Error while deleting WebDav file: ' . $response['statusCode'] . '. Body: ' . $response['body']);

		return false;
	}

	public function changeFileVisibility(int $fileId, FileVisibility $visibility, bool $recursiveCall = false): bool
	{
		if (FileVisibility::UNDEFINED === $visibility) {
			Log::error('Its not allowed to change the file visibility to UNDEFINED');

			return false;
		}

		$currentTagsFiles = $this->getTagsByFileId($fileId);

		if (null === $currentTagsFiles) {
			Log::error('Failed to retrieve tags for this file');

			return false;
		}

		if ($currentTagsFiles->map(fn (Tag $tag) => $tag->value)->contains($visibility->value)) {
			Log::error('Visibility is already set to: ' . $visibility->value . '. Can not change visibility value to same value.');

			return false;
		}

		$transientName = "webdav_tagId_{$visibility->value}";
		$tagId = get_transient($transientName);

		if (false === is_numeric($tagId) || 0 > $tagId) {
			$tagId = $this->getOrCreateTag($visibility->value);

			if (0 > $tagId) {
				Log::error('Error creating or retrieving tag');

				return false;
			}

			set_transient($transientName, $tagId, (HOUR_IN_SECONDS / 2));
		}

		$tagId = $this->getOrCreateTag($visibility->value);

		if (0 > $tagId) {
			return false;
		}

		try {
			$response = $this->client->request('PUT', "systemtags-relations/files/{$fileId}/{$tagId}");
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return false;
		}

		// Tag may not exist, tran
		if (412 === $response['statusCode']) {
			if (true === $recursiveCall) {
				Log::error('Error, something went wrong adding the tag to the file: ' . $response['statusCode'] . '. Body: ' . $response['body']);

				return false;
			}

			Log::info('Webdav assigned tag does not exist, this maybe a caching issue. Retrying... ' . $response['statusCode'] . '. Body: ' . $response['body']);

			// delete stale cache
			delete_transient($transientName);

			// retry
			return $this->changeFileVisibility($fileId, $visibility, true);
		}

		// if 201 successful
		if (201 === $response['statusCode']) {
			// delete old visibility tags
			$visibilityTagNames = collect(FileVisibility::cases())->map(fn (FileVisibility $visibility) => $visibility->value);

			$isDeleteSuccessful = $this->deleteTagsFromFile(
				$fileId,
				$currentTagsFiles
					->filter(fn (Tag $tag) => $visibilityTagNames->contains($tag->value))
			);

			if (true === $isDeleteSuccessful) {
				return true;
			}

			Log::error('Error while deleting old visibility tags');

			return false;
		}

		Log::error('Error while adding tag to WebDav file: ' . $response['statusCode'] . '. Body: ' . $response['body']);

		return false;
	}

	public function getOrCreateTag(string $name): int
	{
		// Get all tags
		$tagId = $this->getTagIdByName($name);

		if (0 > $tagId) {
			$tagId = $this->createTag($name);
		}

		if (0 > $tagId) {
			return -1;
		}

		return $tagId;
	}

	/**
	 * @param string $name name of tag
	 *
	 * @return int tagId, if -1 there was no tag found
	 */
	private function getTagIdByName(string $name): int
	{
		try {
			$tags = collect($this->client->propFind('systemtags/', [
				'{http://owncloud.org/ns}id',
				'{http://owncloud.org/ns}display-name',
			], 1));
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return -1;
		}

		return (int) ($tags->first(fn (array $tag) => ($tag['{http://owncloud.org/ns}display-name'] ?? null) === $name)['{http://owncloud.org/ns}id'] ?? -1);
	}

	/**
	 * @param string $name name of tag
	 *
	 * @return int tagId, if -1 the creation failed
	 */
	private function createTag(string $name): int
	{
		// Create it
		try {
			$content = json_encode([
				'name' => $name,
				'userVisible' => true,
				'userAssignable' => true,
				'canAssign' => true,
			]);

			Assert::string($content);

			$response = $this->client->request('POST', 'systemtags/', $content, ['Content-Type' => 'application/json']);
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return -1;
		}

		if (201 !== $response['statusCode']) {
			Log::error('Webdav failed to create tag: ' . $response['statusCode'] . '. Body: ' . $response['body']);

			return -1;
		}

		// get location path
		$location = $response['headers']['content-location'][0];

		return (int) basename($location);
	}

	/**
	 * @param int $fileId Nextcloud fileId
	 *
	 * @return Collection<int, Tag>|null
	 */
	private function getTagsByFileId(int $fileId): Collection|null
	{
		$path = $this->getAbsoluteAssetPathFromFileId($fileId);
		$fileInformation = $this->getFileInformation($path);

		if (null === $fileInformation) {
			return null;
		}

		return $fileInformation->tags;
	}

	/**
	 * @param int $fileId file ID
	 * @param Collection<int, Tag> $tags list of tags to delete
	 *
	 * @return bool indicates if delete was successful
	 */
	private function deleteTagsFromFile(int $fileId, Collection $tags): bool
	{
		return $tags->every(function (Tag $tag) use ($fileId) {
			try {
				$response = $this->client->request('DELETE', "systemtags-relations/files/{$fileId}/{$tag->id}");
			} catch (\Exception $e) {
				Log::error($e->getMessage());

				return false;
			}

			if (204 === $response['statusCode']) {
				return true;
			}

			return false;
		});
	}
}
