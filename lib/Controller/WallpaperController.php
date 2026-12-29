<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Controller;

use OCA\ThemingDomain\Service\Domains;
use OCA\ThemingDomain\Service\ImageLibrary;
use OCA\ThemingDomain\Service\WallpaperService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\NoTwoFactorRequired;
use OCP\AppFramework\Http\Attribute\OpenAPI;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\NotFoundResponse;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use OCP\IUserSession;

#[OpenAPI(scope: OpenAPI::SCOPE_IGNORE)]
class WallpaperController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly Domains $domains,
		private readonly WallpaperService $wallpaperService,
		private readonly ImageLibrary $library,
		private readonly IUserSession $userSession,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Get the current wallpaper of the domain the request was made to
	 *
	 * @NoTwoFactorRequired Nextcloud 33 does not have the attribute yet
	 *
	 * @return JSONResponse<Http::STATUS_OK, array{imageUrl: string|null, validFor: int}, array{}>
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[NoTwoFactorRequired]
	#[FrontpageRoute(verb: 'GET', url: '/wallpaper')]
	public function state(): JSONResponse {
		$current = $this->wallpaperService->getCurrent($this->domains->getCurrent(), !$this->userSession->isLoggedIn());
		$image = $current['image'] ?? null;

		return new JSONResponse([
			'imageUrl' => $image !== null ? $this->library->getUrl($image) : null,
			'validFor' => $current['validFor'] ?? 0,
		]);
	}

	/**
	 * Get a wallpaper
	 *
	 * Images never change, a new image gets a new id. They are streamed, as FileDisplayResponse
	 * loads the whole file into memory before Nextcloud 35.
	 *
	 * @NoTwoFactorRequired Nextcloud 33 does not have the attribute yet
	 *
	 * @return StreamResponse<Http::STATUS_OK, array{Content-Type: string, Content-Length: numeric-string}>|NotFoundResponse<Http::STATUS_NOT_FOUND, array{}>
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[NoTwoFactorRequired]
	#[FrontpageRoute(verb: 'GET', url: '/wallpaper/{id}')]
	public function image(string $id): StreamResponse|NotFoundResponse {
		$file = $this->library->getFile($id);
		$content = $file?->read();
		if ($file === null || !is_resource($content)) {
			return new NotFoundResponse();
		}

		$response = new StreamResponse($content, Http::STATUS_OK, [
			'Content-Type' => $this->library->getMimeType($id),
			'Content-Length' => (string)$file->getSize(),
		]);
		$response->setETag($file->getETag());
		$response->cacheFor(31536000, true, true);
		return $response;
	}
}
