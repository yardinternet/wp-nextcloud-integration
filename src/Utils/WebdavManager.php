<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;
use Sabre\DAV\Client;
use Spatie\ArrayToXml\ArrayToXml;
use Yard\Logging\Log;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\FileData;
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
		$tags = collect($item[NextcloudDataKeys::$SYSTEMTAGS])->map(fn ($tag) => $tag['value']);
		$visibility = $this->getVisibilityFromTagList($tags);

		$newItem = [
			'owner' => [
				'id' => $item[NextcloudDataKeys::$OWNER_ID],
				'displayName' => $item[NextcloudDataKeys::$DISPLAYNAME],
			],
			'tags' => collect($item[NextcloudDataKeys::$SYSTEMTAGS])->map(fn ($tag) => $tag['value']),
			'visibility' => $visibility,
		];

		// unset old values
		unset($item[NextcloudDataKeys::$OWNER_ID]);
		unset($item[NextcloudDataKeys::$DISPLAYNAME]);

		// merge remaining values with array
		return array_merge($newItem, $item);
	}

	/**
	 * @param Collection<string> $tags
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
	 * @param string $fileId Nextcloud fileId
	 *
	 * @return string absolute path to file or empty string if not found
	 */
	public function getAbsoluteAssetPathFromFileId(string $fileId): string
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
	public function getPreview(string $fileId, int $height, int $width): FileData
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

	public function delete(string $fileId): bool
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

	/**
	 * @return bool|string returns false on failure, otherwise relative destination path
	 */
	public function move(string $fileId, string $destination): bool|string
	{
		$path = $this->getAbsoluteAssetPathFromFileId($fileId);
		$relativeDestination = trailingslashit($destination) . $this->pathGetFilename($path);
		$baseUri = $this->client->getAbsoluteUrl($this->getUserPathDav(
			config('wp-nextcloud-integration.nextcloud.data_directory')
		));

		return $this->webdavMoveRequest($path, $relativeDestination, $baseUri, $destination);
	}

	/**
	 * @return bool|string returns false on failure, otherwise relative destination path
	 */
	private function webdavMoveRequest(string $path, string $relativeDestination, string $baseUri, string $destination): bool|string
	{
		$fullDestinationPath = $baseUri . $relativeDestination;

		// path empty or destination and source are the same
		if ('' === $path || (untrailingslashit(config('wp-nextcloud-integration.nextcloud.nextcloud_domain')) . $path) === $fullDestinationPath) {
			return false;
		}

		try {
			$response = $this->client->request('MOVE', $path, null, [
				'Destination' => $fullDestinationPath,
				'Overwrite' => 'F', // Do not overwrite files
			]);
		} catch (\Exception $e) {
			Log::error($e->getMessage());

			return false;
		}

		// webDav move failed
		if ([] === $response) {
			return false;
		}

		// The file has been moved.
		if (201 === $response['statusCode']) {
			return $relativeDestination;
		}

		// A file with the same name exists in the destination
		if (412 === $response['statusCode']) {
			// add timestamp to make sure filename is unique
			$pathWithNewFileName = trailingslashit($destination) . time() . '_' . $this->pathGetFilename($path);

			// Recursive until the move is successful
			return $this->webdavMoveRequest($path, $pathWithNewFileName, $baseUri, $destination);
		}

		Log::error('Error while moving WebDav file: ' . $response['statusCode'] . '. Body: ' . $response['body']);

		return false;
	}
}
