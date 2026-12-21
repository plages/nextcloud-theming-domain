<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Utility\ITimeFactory;

/**
 * The wallpaper settings per domain
 *
 * @psalm-type WallpaperSettings = array{mode: string, images: list<string>, guestImage: string, interval: positive-int}
 */
class WallpaperService {
	/** Domains: use the settings of Domains::OTHERS. Domains::OTHERS: leave the background alone. */
	public const MODE_DEFAULT = 'default';
	/** Rotate a selection of the wallpapers */
	public const MODE_SELECTION = 'selection';
	/** No wallpapers, show the background of the theme */
	public const MODE_NONE = 'none';

	public const MODES = [self::MODE_DEFAULT, self::MODE_SELECTION, self::MODE_NONE];

	/** @var positive-int */
	public const MIN_INTERVAL = 10;
	public const MAX_INTERVAL = 604800;

	private const CONFIG_KEY = 'wallpapers';
	private const DEFAULT_INTERVAL = 3600;

	public function __construct(
		private readonly IAppConfig $appConfig,
		private readonly Domains $domains,
		private readonly ImageLibrary $library,
		private readonly ITimeFactory $time,
	) {
	}

	public function hasSettings(string $domain): bool {
		return isset($this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true)[$domain]);
	}

	/**
	 * @return WallpaperSettings
	 */
	public function getSettings(string $domain): array {
		$settings = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true)[$domain] ?? [];
		$mode = (string)($settings['mode'] ?? self::MODE_DEFAULT);
		// Without the images that have been deleted since
		$available = $this->library->getIds();
		$guestImage = (string)($settings['guestImage'] ?? '');

		return [
			// "global" was the name in 35.1
			'mode' => in_array($mode, self::MODES, true) ? $mode : self::MODE_DEFAULT,
			'images' => array_values(array_intersect(array_filter((array)($settings['images'] ?? []), is_string(...)), $available)),
			'guestImage' => in_array($guestImage, $available, true) ? $guestImage : '',
			'interval' => max(self::MIN_INTERVAL, (int)($settings['interval'] ?? self::DEFAULT_INTERVAL)),
		];
	}

	/**
	 * @param string[] $images
	 * @throws \InvalidArgumentException
	 */
	public function setSettings(string $domain, string $mode, array $images, string $guestImage, int $interval): void {
		$this->domains->validate($domain);
		if (!in_array($mode, self::MODES, true)) {
			throw new \InvalidArgumentException('Unknown mode');
		}
		if ($interval < self::MIN_INTERVAL || $interval > self::MAX_INTERVAL) {
			throw new \InvalidArgumentException('Invalid interval');
		}

		$available = $this->library->getIds();
		$all = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true);
		$all[$domain] = [
			'mode' => $mode,
			'images' => array_values(array_intersect($available, $images)),
			'guestImage' => in_array($guestImage, $available, true) ? $guestImage : '',
			'interval' => $interval,
		];
		$this->appConfig->setAppValueArray(self::CONFIG_KEY, $all, lazy: true);
	}

	/**
	 * Get the wallpaper to show now
	 *
	 * @return array{image: string|null, validUntil: int}|null
	 *                                                         image: null to show the background of the theme,
	 *                                                         validUntil: 0 if the image does not change,
	 *                                                         null if this app does not change the background
	 */
	public function getCurrent(string $domain, bool $isGuest): ?array {
		$settings = $this->getSettings($domain);
		$available = $this->library->getIds();
		$images = array_values(array_intersect($settings['images'], $available));

		// A selection without images falls back too
		$useDefault = $settings['mode'] === self::MODE_DEFAULT
			|| ($settings['mode'] === self::MODE_SELECTION && $images === []);
		if ($useDefault) {
			return $domain === Domains::OTHERS ? null : $this->getCurrent(Domains::OTHERS, $isGuest);
		}

		if ($settings['mode'] === self::MODE_NONE) {
			return ['image' => null, 'validUntil' => 0];
		}

		if ($isGuest && in_array($settings['guestImage'], $available, true)) {
			return ['image' => $settings['guestImage'], 'validUntil' => 0];
		}
		if ($images === [] || count($images) === 1) {
			return ['image' => $images[0] ?? null, 'validUntil' => 0];
		}

		return Rotation::at($images, $settings['interval'], $this->time->getTime(), $domain);
	}
}
