<!--
  - SPDX-FileCopyrightText: 2024 Michael Epstein <mepstein@live.cl>
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Changelog

All notable changes to this app are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 35.3.1 - 2026-12-30

### Fixed

- Rotating wallpapers no longer disappear from the login page and other guest pages after a moment.
- The background no longer shines through while one wallpaper fades to the next.

## 35.3.0 - 2026-12-29

### Added

- CSS files can be anywhere on the server: set `css` in the configuration file to the full path.
- Setting to delete all settings and wallpapers when the app is disabled or removed.
- Security policy.

### Changed

- The app can no longer be enabled for some groups only, as it also themes the login page.
- CSS files should no longer be in the `css` folder of this app, because updates replace it. Move them **before** you update from the app store. If you update with `git pull`, the upgrade copies them. The settings page tells you which ones to move.

### Fixed

- Changes made at the same moment, for example on several web servers, no longer undo each other.
- Domains with capitals in the configuration work.
- Names with characters such as & are shown correctly on the settings page.
- Large wallpapers no longer need as much memory on Nextcloud 33 and 34.
- Rotating wallpapers no longer keep sessions alive if `session_keepalive` is off.
- Wallpapers no longer change in an open page if the user prefers reduced motion.
- Browsers with a clock that is ahead no longer ask for the next wallpaper every second.
- Browsers no longer ask for the next wallpaper all at the same moment.
- Uploading an image with an invalid file name no longer fails halfway.

## 35.2.0 - 2026-12-21

### Added

- The app has its own wallpaper library and no longer needs the Rotating Wallpapers app. When you upgrade, its wallpapers and settings are imported. Afterwards you can remove Rotating Wallpapers.
- Colors, CSS variables and additional CSS can be set per domain on the settings page. The configuration file keeps working and wins where both set something.
- **All other domains** sets the theme and wallpapers of all domains without their own settings, also in the configuration file with the key `*`.

### Changed

- The address of the stylesheet changes with its content, so `version` in the configuration file is no longer needed.

## 35.1.1

### Added

- Wallpapers can also change every 15 seconds, every 30 seconds or every minute.

## 35.1.0

### Added

- Every domain can have its own wallpapers if the [Rotating Wallpapers](https://apps.nextcloud.com/apps/rotatingwallpapers) app is enabled. See the administration settings, section "Theming".

## 35.0.0

### Added

- Compatible with Nextcloud 34 and 35 and with PHP 8.4 and 8.5.
- The theme now also applies to the two-factor authentication page.

### Changed

- Use PHP attributes instead of annotations and `routes.php`.

### Removed

- Nextcloud 31 and 32 are end of life and no longer supported.
- The app no longer writes `theming.domain.config.php` on installation, as this needed a private Nextcloud API. Existing files keep working.

## 33.0.0

### Changed

- Compatible with Nextcloud 33.
- Replace SCSS variables with CSS.

### Removed

- SCSS support, because Nextcloud 33 no longer has ScssPhp.

## 31.0.1

- Initial release
