<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Service;

use OCA\ThemingDomain\AppInfo\Application;
use OCP\AppFramework\Services\IAppConfig;
use OCP\IConfig;
use OCP\IL10N;

/**
 * The theme of a domain, from the settings page and from theming.domain.config.php
 *
 * The config file wins where both set something.
 *
 * @psalm-type Theme = array{variables: array<string, string>, css: string}
 */
class ThemeService {
	private const CSS_FILES_KEY = 'css_files';
	private const MAX_CSS_LENGTH = 100000;
	private const MAX_CSS_FILE_SIZE = 1024 * 1024;

	public function __construct(
		private readonly SettingsStore $store,
		private readonly IAppConfig $appConfig,
		private readonly IConfig $config,
		private readonly Domains $domains,
		private readonly IL10N $l10n,
	) {
	}

	/**
	 * Get the theme set on the settings page
	 *
	 * @return Theme
	 */
	public function getSettings(string $domain): array {
		$theme = $this->store->get(SettingsStore::THEME, $domain) ?? [];
		$variables = [];
		foreach ((array)($theme['variables'] ?? []) as $name => $value) {
			if (is_string($value)) {
				$variables[(string)$name] = $value;
			}
		}

		return [
			'variables' => $variables,
			'css' => (string)($theme['css'] ?? ''),
		];
	}

	/**
	 * @param array<array-key, mixed> $variables name => value
	 * @throws \InvalidArgumentException
	 */
	public function setSettings(string $domain, array $variables, string $css): void {
		$this->domains->validate($domain);
		if (strlen($css) > self::MAX_CSS_LENGTH) {
			throw new \InvalidArgumentException($this->l10n->t('The CSS is too long.'));
		}
		if (!mb_check_encoding($css, 'UTF-8')) {
			throw new \InvalidArgumentException($this->l10n->t('The CSS is not valid UTF-8 text.'));
		}

		$checked = [];
		foreach ($variables as $name => $value) {
			$name = trim((string)$name);
			if (!is_string($value) || !preg_match('/^--[A-Za-z0-9_-]+$/', $name)) {
				throw new \InvalidArgumentException($this->l10n->t('Invalid variable name: %s', [mb_scrub($name)]));
			}
			$value = trim($value);
			if ($value === '' || preg_match('/[;{}\\r\\n]/', $value) || !mb_check_encoding($value, 'UTF-8')) {
				throw new \InvalidArgumentException($this->l10n->t('Invalid value for %s', [$name]));
			}
			$checked[$name] = $value;
		}

		if ($checked === [] && trim($css) === '') {
			$this->store->delete(SettingsStore::THEME, $domain);
		} else {
			$this->store->set(SettingsStore::THEME, $domain, ['variables' => $checked, 'css' => $css]);
		}
	}

	/**
	 * Get the theme set in theming.domain.config.php
	 *
	 * @return array<array-key, mixed>|null null if the file has no entry for the domain
	 */
	public function getFileSettings(string $domain): ?array {
		$domains = $this->config->getSystemValue(Application::APP_ID, []);
		$theme = is_array($domains) ? (array_change_key_case($domains)[$domain] ?? null) : null;

		return is_array($theme) ? $theme : null;
	}

	/**
	 * Get the CSS for a domain
	 *
	 * Domains without a theme in the settings or the file get the one of Domains::OTHERS.
	 */
	public function getCss(string $domain): string {
		$file = $this->getFileSettings($domain);
		if ($file === null && $this->store->get(SettingsStore::THEME, $domain) === null) {
			$domain = Domains::OTHERS;
			$file = $this->getFileSettings($domain);
		}
		$theme = $this->getSettings($domain);
		$file ??= [];

		$variables = $theme['variables'];
		if (is_array($file['variables'] ?? null)) {
			foreach ($file['variables'] as $name => $value) {
				if (is_string($value)) {
					$variables[(string)$name] = $value;
				}
			}
		}

		$parts = [];
		if ($variables !== []) {
			$lines = '';
			foreach ($variables as $name => $value) {
				$lines .= "\t$name: $value;\n";
			}
			$parts[] = ":root {\n$lines}\n";
		}
		if (trim($theme['css']) !== '') {
			$parts[] = $theme['css'];
		}
		$fileCss = $this->readCssFile($file['css'] ?? null);
		if ($fileCss !== '') {
			$parts[] = $fileCss;
		}

		return implode("\n", $parts);
	}

	/**
	 * Copy the CSS files in the folder of this app to the app config
	 *
	 * Up to version 35.2 CSS files had to be in that folder, but updates from the app store replace it.
	 *
	 * @return list<string> the files that could not be copied
	 */
	public function importCssFiles(): array {
		$copies = $this->appConfig->getAppValueArray(self::CSS_FILES_KEY, lazy: true);
		$failed = [];
		foreach ((array)$this->config->getSystemValue(Application::APP_ID, []) as $theme) {
			$path = is_array($theme) ? ($theme['css'] ?? null) : null;
			if (!is_string($path) || !is_file($this->getOldCssPath($path))) {
				continue;
			}
			$css = file_get_contents($this->getOldCssPath($path), length: self::MAX_CSS_FILE_SIZE + 1);
			if ($css === false || strlen($css) > self::MAX_CSS_FILE_SIZE || !mb_check_encoding($css, 'UTF-8')) {
				$failed[] = $path;
				continue;
			}
			$copies[$path] = $css;
		}
		if ($copies !== []) {
			$this->appConfig->setAppValueArray(self::CSS_FILES_KEY, $copies, lazy: true);
		}

		return $failed;
	}

	/**
	 * Find out where a CSS file of the configuration file is
	 *
	 * @return 'ok'|'old'|'missing' old: in the folder of this app, or only a copy of such a file is left
	 */
	public function getCssFileState(string $path): string {
		if (is_file($this->getOldCssPath($path))) {
			return 'old';
		}
		if ($this->isCssFile($path)) {
			return 'ok';
		}

		return isset($this->appConfig->getAppValueArray(self::CSS_FILES_KEY, lazy: true)[$path]) ? 'old' : 'missing';
	}

	private function readCssFile(mixed $path): string {
		if (!is_string($path)) {
			return '';
		}

		$oldPath = $this->getOldCssPath($path);
		if (is_file($oldPath)) {
			return (string)file_get_contents($oldPath);
		}
		if ($this->isCssFile($path)) {
			return (string)file_get_contents($path);
		}

		return (string)($this->appConfig->getAppValueArray(self::CSS_FILES_KEY, lazy: true)[$path] ?? '');
	}

	/**
	 * Only CSS files, as everyone can read their content
	 */
	private function isCssFile(string $path): bool {
		// PHP warns about paths outside of open_basedir
		return str_ends_with($path, '.css') && @is_file($path);
	}

	private function getOldCssPath(string $path): string {
		return dirname(__DIR__, 2) . '/css/' . ltrim($path, '/');
	}
}
