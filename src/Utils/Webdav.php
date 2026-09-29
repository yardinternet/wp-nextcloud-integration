<?php

declare(strict_types=1);

namespace Yard\Nextcloud\Utils;

use Sabre\DAV\Client;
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
		return Webdav::$webdav ?? new Webdav();
	}

	public function getDirectoryContent(string $directory): Directory
	{
		// request data
		$props = $this->client->propFind($directory, [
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

	public function getAsset(string $filepath): FileData
	{
		return FileData::from($this->client->request('GET', $filepath));
	}
}
