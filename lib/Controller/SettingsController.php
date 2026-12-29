<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Controller;

use OCA\ThemingDomain\Service\DataCleaner;
use OCA\ThemingDomain\Service\ImageLibrary;
use OCA\ThemingDomain\Service\Importer;
use OCA\ThemingDomain\Service\ThemeService;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IL10N;
use OCP\IRequest;

/**
 * @psalm-type ThemingDomainImage = array{id: string, name: string, url: string}
 */
#[OpenAPI(scope: OpenAPI::SCOPE_ADMINISTRATION)]
class SettingsController extends OCSController {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ThemeService $themeService,
		private readonly WallpaperService $wallpaperService,
		private readonly ImageLibrary $library,
		private readonly Importer $importer,
		private readonly DataCleaner $dataCleaner,
		private readonly IL10N $l10n,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Set the theme of a domain
	 *
	 * @param string $domain Domain, or * for all domains without their own theme
	 * @param array<string, string> $variables CSS variables, name => value
	 * @param string $css Additional CSS
	 * @return DataResponse<Http::STATUS_OK, list<empty>, array{}>|DataResponse<Http::STATUS_BAD_REQUEST, array{error: string}, array{}>
	 *
	 * 200: Theme set
	 * 400: Invalid theme
	 */
	#[ApiRoute(verb: 'PUT', url: '/api/v1/theme')]
	public function setTheme(string $domain, array $variables = [], string $css = ''): DataResponse {
		try {
			$this->themeService->setSettings($domain, $variables, $css);
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse([]);
	}

	/**
	 * Set the wallpapers of a domain
	 *
	 * @param string $domain Domain, or * for all domains without their own settings
	 * @param string $mode One of default, selection or none
	 * @param list<string> $images Ids of the wallpapers to rotate
	 * @param string $guestImage Id of the wallpaper for guests, empty to show them the rotation
	 * @param int $interval Seconds a wallpaper is shown
	 * @return DataResponse<Http::STATUS_OK, list<empty>, array{}>|DataResponse<Http::STATUS_BAD_REQUEST, array{error: string}, array{}>
	 *
	 * 200: Wallpapers set
	 * 400: Invalid settings
	 */
	#[ApiRoute(verb: 'PUT', url: '/api/v1/wallpapers')]
	public function setWallpapers(
		string $domain,
		string $mode,
		array $images = [],
		string $guestImage = '',
		int $interval = 3600,
	): DataResponse {
		try {
			$this->wallpaperService->setSettings($domain, $mode, array_filter($images, is_string(...)), $guestImage, $interval);
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse([]);
	}

	/**
	 * Upload a wallpaper
	 *
	 * Send the image as the file "image" of a multipart form.
	 *
	 * @return DataResponse<Http::STATUS_OK, ThemingDomainImage, array{}>|DataResponse<Http::STATUS_BAD_REQUEST, array{error: string}, array{}>
	 *
	 * 200: Wallpaper added
	 * 400: Not a supported image
	 */
	#[ApiRoute(verb: 'POST', url: '/api/v1/images')]
	public function uploadImage(): DataResponse {
		$file = $this->request->getUploadedFile('image');
		if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
			return new DataResponse(['error' => $this->l10n->t('The upload failed. The file may be larger than the upload limit of the server.')], Http::STATUS_BAD_REQUEST);
		}

		try {
			$image = $this->library->add((string)$file['tmp_name'], pathinfo((string)$file['name'], PATHINFO_FILENAME));
		} catch (\InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse($this->library->withUrl($image));
	}

	/**
	 * Delete a wallpaper
	 *
	 * @param string $id Id of the wallpaper
	 * @return DataResponse<Http::STATUS_OK, list<empty>, array{}>
	 *
	 * 200: Wallpaper deleted, or it did not exist
	 */
	#[ApiRoute(verb: 'DELETE', url: '/api/v1/images/{id}')]
	public function deleteImage(string $id): DataResponse {
		$this->library->delete($id);
		return new DataResponse([]);
	}

	/**
	 * Import the wallpapers of the Rotating Wallpapers app that have not been imported yet
	 *
	 * @return DataResponse<Http::STATUS_OK, list<ThemingDomainImage>, array{}>
	 *
	 * 200: Wallpapers imported
	 */
	#[ApiRoute(verb: 'POST', url: '/api/v1/images/import')]
	public function importImages(): DataResponse {
		$ids = $this->importer->importImages();
		$images = array_filter($this->library->getAll(), static fn (array $image): bool => in_array($image['id'], $ids, true));

		return new DataResponse(array_values(array_map($this->library->withUrl(...), $images)));
	}

	/**
	 * Choose what happens to the settings and wallpapers when this app is disabled or removed
	 *
	 * @param bool $enabled Whether to delete them
	 * @return DataResponse<Http::STATUS_OK, list<empty>, array{}>
	 *
	 * 200: Choice saved
	 */
	#[ApiRoute(verb: 'PUT', url: '/api/v1/delete-data')]
	public function setDeleteData(bool $enabled): DataResponse {
		$this->dataCleaner->setEnabled($enabled);
		return new DataResponse([]);
	}
}
