<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Sabre\DAV\Client;
use Spatie\ArrayToXml\ArrayToXml;
use Yard\Logging\Log;
use Yard\Nextcloud\Constants\NextcloudDataKeys;
use Yard\Nextcloud\Constants\WebDavDataKeys;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\FileData;

class Webdav
{
	private static Webdav $webdav;

	private Client $client;

	private function __construct()
	{
		$this->client = new Client(config('wp-nextcloud-intergration.nextcloud.login', []));
	}

	public static function getInstance(): Webdav
	{
		if (false === isset(Webdav::$webdav)) {
			Webdav::$webdav = Webdav::$webdav ?? new Webdav();
		}

		return Webdav::$webdav;
	}

	private function getUserPathDav(string $path): string
	{
		return config('wp-nextcloud-intergration.nextcloud.userPath', 'files/admin/') . $path;
	}

	public function getDirectoryContent(string $directory): Directory|null
	{
		try {
			// request data
			$props = $this->client->propFind($this->getUserPathDav($directory), [
				WebDavDataKeys::$CONTENT_TYPE,
				WebDavDataKeys::$LAST_MODIFIED,
				NextcloudDataKeys::$CHECKSUM,
				NextcloudDataKeys::$ID,
				NextcloudDataKeys::$DISPLAYNAME,
				NextcloudDataKeys::$OWNER_ID,
				NextcloudDataKeys::$FILE_COUNT,
			], 1);
		}
		catch (\Exception $e) {
			Log::error($e->getMessage());
			return null;
		}

		// Sanitize and restructure data array
		$sanitizedPropsList = [];
		foreach ($props as $key => $value) {
			$newProp = [
				'path' => $key,
				'owner' => [
					'id' => $value[NextcloudDataKeys::$OWNER_ID],
					'displayName' => $value[NextcloudDataKeys::$DISPLAYNAME],
				],
			];

			// unset old values
			unset($value[NextcloudDataKeys::$OWNER_ID]);
			unset($value[NextcloudDataKeys::$DISPLAYNAME]);

			// merge remaining values with array
			$newProp = array_merge($newProp, $value);

			$sanitizedPropsList[] = $newProp;
		}

		// store current dir
		$currentDir = $sanitizedPropsList[0];
		unset($sanitizedPropsList[0]);

		return Directory::from([
			...$currentDir,
			'files' => $sanitizedPropsList,
		]);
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
						'd:href' => config('wp-nextcloud-intergration.nextcloud.userPath', 'files/admin/'),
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

		$searchResult = $this->client->request('SEARCH',  config('wp-nextcloud-intergration.nextcloud.login.baseUri', ''), $xmlString, [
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
		$previewEndpoint = config('wp-nextcloud-intergration.nextcloud.nextcloudDomain', '') . config('wp-nextcloud-intergration.nextcloud.nextcloudPreviewEndpoint', '');
		$auth = config('wp-nextcloud-intergration.nextcloud.login.userName', '') . ':' . config('wp-nextcloud-intergration.nextcloud.login.password');

		return FileData::from($this->client->request('GET', $previewEndpoint . "?fileId={$fileId}&x={$height}&y={$width}", '', [
			'Authorization' => 'Basic ' . base64_encode($auth), // basic Auth username:password, base64 encoded
		]));
	}
}
