<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Sabre\DAV\Client;
use Spatie\ArrayToXml\ArrayToXml;
use Yard\Nextcloud\Data\Directory;
use Yard\Nextcloud\Data\FileData;

class Webdav
{
	private static Webdav $webdav;

	private Client $client;

	private function __construct()
	{
		$this->client = new Client(config('wp-nextcloud-intergration.webdav.login', []));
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
		return config('wp-nextcloud-intergration.webdav.userPath', 'files/admin/') . $path;
	}

	public function getDirectoryContent(string $directory): Directory
	{
		// request data
		$props = $this->client->propFind($this->getUserPathDav($directory), [
			'{DAV:}getcontenttype',
			'{DAV:}getlastmodified',
			'{http://owncloud.org/ns}checksums',
			'{http://owncloud.org/ns}id',
			'{http://owncloud.org/ns}owner-display-name',
			'{http://owncloud.org/ns}owner-id',
			'{http://nextcloud.org/ns}contained-file-count',
		], 1);

		// Sanitize and restructure data array
		$sanitizedPropsList = [];
		foreach ($props as $key => $value) {
			$newProp = [
				'path' => $key,
				'owner' => [
					'id' => $value['{http://owncloud.org/ns}owner-id'],
					'displayName' => $value['{http://owncloud.org/ns}owner-display-name'],
				],
			];

			// unset old values
			unset($value['{http://owncloud.org/ns}owner-id']);
			unset($value['{http://owncloud.org/ns}owner-display-name']);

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
						'd:href' => config('wp-nextcloud-intergration.webdav.userPath', 'files/admin/'),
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

		$searchResult = $this->client->request('SEARCH',  config('wp-nextcloud-intergration.webdav.login.baseUri', ''), $xmlString, [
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
}
