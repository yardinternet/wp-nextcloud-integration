# wp-nextcloud-integration

[![Code Style](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/format-php.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/format-php.yml)
[![PHPStan](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/phpstan.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/phpstan.yml)
[![Tests](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/run-tests.yml/badge.svg?no-cache)](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/run-tests.yml)
[![Code Coverage Badge](https://github.com/yardinternet/wp-nextcloud-integration/blob/badges/coverage.svg)](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/badges.yml)
[![Lines of Code Badge](https://github.com/yardinternet/wp-nextcloud-integration/blob/badges/lines-of-code.svg)](https://github.com/yardinternet/wp-nextcloud-integration/actions/workflows/badges.yml)

This package for WordPress (Sage & Acorn) loads files from Nextcloud directly into the Wordpress media library.
The files are not copied and are not stored on the webserver (unless caching is enabled). Media is served through a
facade route whose URI path can be defined in the configuration.

## Requirements

- [Sage](https://github.com/roots/sage) >= 10.0
- [Acorn](https://github.com/roots/acorn) >= 5.0

## Installation

To install this package using Composer, follow these steps:

1. Add the following to the `repositories` section of your `composer.json`:

    ```json
    {
      "type": "vcs",
      "url": "git@github.com:yardinternet/wp-nextcloud-integration.git"
    }
    ```

2. Install this package with Composer:

    ```sh
    composer require yard/wp-nextcloud-integration
    ```

3. Run the Acorn WP-CLI command to discover this package:

    ```shell
    wp acorn package:discover
    ```

4. Add the required fields to your .env file

    ```.env
    NEXTCLOUD_DOMAIN=https://nextcloud.domain.nl/
    WEBDAV_BASE_URI=remote.php/dav/
    WEBDAV_USER_PATH=files/user/
    WEBDAV_DATA_DIR=wordpress
    WEBDAV_UPLOAD_DIR=uploads/
    WEBDAV_USERNAME=
    WEBDAV_PASSWORD=
    ```

You can publish the config file with:

```shell
wp acorn vendor:publish --provider="Yard\Nextcloud\NextcloudServiceProvider"
```

## Usage

The package should work out of the box.
But, make sure your webserver is allowed to reach your Nextcloud instance.

## Features

- [x] Listing remote Nextcloud files in Wordpress media library.
- [x] Checking for remote changes and automatically synchronize.
- [x] Optionally, disabled all possibility to edit or remove synced files from within Wordpress (Nextcloud is the source
  of truth).
- [x] Making files accessible through a facade route.
    - It is only allowed to serve mime types that are present in the list returned by `get_allowed_mime_types()`
- [x] Caching the response of this route, to reduce the load on the Webdav/Nextcloud server.
- [x] Allow for nested directories in Nextcloud, represent these paths in filenames in WordPress
- [x] Private assets, only logged in WordPress (with the [configured](./config/wp-nextcloud-integration.php) roles)
  users are allowed to access these files
- [x] Optionally, allow uploading files to Nextcloud from WordPress
- [x] Optionally, allow deleting files in Nextcloud from WordPress
- [x] Button to move files previously uploaded files (in Wordpress) to Nextcloud.
- [x] Select box to change visibility (public/private)

## Upload to Nextcloud from WordPress

Although [disabled by default](./config/wp-nextcloud-integration.php), it is possible to upload files to Nextcloud from
within WordPress. Files will be uploaded to the defined 'uploads' directory, this directory must already exist in
Nextcloud and thus should be manually created.

The file names of uploaded assets will contain a timestamp, this to ensure all files have unique names. Of course, this
file name could be changed later.

## Deleting and editing media

It is possible to delete synced assets, when the 'allow_deleting' setting is enabled in
the [config](./config/wp-nextcloud-integration.php)
The deleted asset will be deleted in WordPress and Nextcloud.

It is also possible to edit all fields of synchronized attachments in the media editor, [except](./src/Hooks.php) for
the post title.
This because the post title contains relevant semantical information, such as the directory where asset is located in
Nextcloud.

## Private assets

It's possible to only make assets, synced from Nextcloud, available for logged in (WordPress) users.
One can mark a directory as private by using the [defined label](./config/wp-nextcloud-integration.php) (e.g. `private`)
as the directory name.

```text 
wordpress/
├─ file.png/
├─ private/
│  ├─ file.pdf
│  ├─ file2.pdf
│  ├─ file3.pdf
├─ documents/
│  ├─ file.pdf
│  ├─ file2.pdf
├─ file2.png
├─ file3.jpg
├─ file4.pdf
```

All the files in the `private/` directory are only accessible by logged in users.

## About us

[![banner](https://raw.githubusercontent.com/yardinternet/.github/refs/heads/main/profile/assets/small-banner-github.svg)](https://www.yard.nl/werken-bij/)
