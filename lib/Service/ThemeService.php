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

/**
 * The theme of a domain, from the settings page and from theming.domain.config.php
 *
 * The config file wins where both set something.
 *
 * @psalm-type Theme = array{variables: array<string, string>, css: string}
 */
class ThemeService {
	private const CONFIG_KEY = 'themes';
	private const MAX_CSS_LENGTH = 100000;

	public function __construct(
		private readonly IAppConfig $appConfig,
		private readonly IConfig $config,
		private readonly Domains $domains,
	) {
	}

	/**
	 * Get the theme set on the settings page
	 *
	 * @return Theme
	 */
	public function getSettings(string $domain): array {
		$theme = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true)[$domain] ?? [];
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
			throw new \InvalidArgumentException('The CSS is too long');
		}

		$checked = [];
		foreach ($variables as $name => $value) {
			$name = trim((string)$name);
			if (!is_string($value) || !preg_match('/^--[A-Za-z0-9_-]+$/', $name)) {
				throw new \InvalidArgumentException('Invalid variable name: ' . $name);
			}
			$value = trim($value);
			if ($value === '' || preg_match('/[;{}\\r\\n]/', $value)) {
				throw new \InvalidArgumentException('Invalid value for ' . $name);
			}
			$checked[$name] = $value;
		}

		$all = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true);
		if ($checked === [] && trim($css) === '') {
			unset($all[$domain]);
		} else {
			$all[$domain] = ['variables' => $checked, 'css' => $css];
		}
		$this->appConfig->setAppValueArray(self::CONFIG_KEY, $all, lazy: true);
	}

	/**
	 * Get the theme set in theme.domain.config.php
	 *
	 * @return array<array-key, mixed>|null null if the file has no entry for the domain
	 */
	public function getFileSettings(string $domain): ?array {
		$domains = $this->config->getSystemValue(Application::APP_ID, []);
		$theme = is_array($domains) ? ($domains[$domain] ?? null) : null;

		return is_array($theme) ? $theme : null;
	}

	/**
	 * Get the CSS for a domain
	 *
	 * Domains without a theme in the settings or the file get the one of Domains::OTHERS.
	 */
	public function getCss(string $domain): string {
		$file = $this->getFileSettings($domain);
		$settings = $this->appConfig->getAppValueArray(self::CONFIG_KEY, lazy: true);
		if ($file === null && !isset($settings[$domain])) {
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

	private function readCssFile(mixed $path): string {
		if (!is_string($path)) {
			return '';
		}
		$file = dirname(__DIR__, 2) . '/css/' . ltrim($path, '/');
		$css = is_file($file) ? file_get_contents($file) : false;

		return $css === false ? '' : $css;
	}
}
