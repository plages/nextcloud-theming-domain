<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Domain Theming contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\ThemingDomain\Tests\unit;

use OCA\ThemingDomain\Service\ImageLibrary;
use OCP\Files\IAppData;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\IURLGenerator;
use PHPUnit\Framework\Attributes\DataProvider;

class ImageLibraryTest extends TestCase {
	private ImageLibrary $library;
	/** @var array<string, string> */
	private array $files = [];
	private string $dir;

	protected function setUp(): void {
		$folder = $this->createStub(ISimpleFolder::class);
		$folder->method('newFile')->willReturnCallback(function (string $name, $content): ISimpleFile {
			$this->files[$name] = stream_get_contents($content);
			return $this->createStub(ISimpleFile::class);
		});
		$folder->method('getFile')->willReturnCallback(function (string $name): ISimpleFile {
			$file = $this->createStub(ISimpleFile::class);
			$file->method('delete')->willReturnCallback(function () use ($name): void {
				unset($this->files[$name]);
			});
			return $file;
		});
		$appData = $this->createStub(IAppData::class);
		$appData->method('getFolder')->willReturn($folder);

		$this->library = new ImageLibrary($appData, $this->store(), $this->createStub(IURLGenerator::class), $this->l10n());
		$this->dir = sys_get_temp_dir() . '/theming_domain_test_' . bin2hex(random_bytes(4));
		mkdir($this->dir);
	}

	protected function tearDown(): void {
		array_map(unlink(...), glob($this->dir . '/*') ?: []);
		rmdir($this->dir);
	}

	private function image(string $type): string {
		$image = imagecreatetruecolor(4, 3);
		$path = "$this->dir/image";
		match ($type) {
			'png' => imagepng($image, $path),
			'jpg' => imagejpeg($image, $path),
			'gif' => imagegif($image, $path),
			'webp' => imagewebp($image, $path),
		};

		return $path;
	}

	public function testAdd(): void {
		$image = $this->library->add($this->image('png'), ' Sunset ');

		$this->assertMatchesRegularExpression('/^[0-9a-f]{32}\.png$/', $image['id']);
		$this->assertSame('Sunset', $image['name']);
		$this->assertSame([$image], $this->library->getAll());
		$this->assertSame(file_get_contents("$this->dir/image"), $this->files[$image['id']]);
		$this->assertSame('image/png', $this->library->getMimeType($image['id']));
	}

	public function testTheExtensionMatchesTheContent(): void {
		$this->assertSame('given.jpg', $this->library->add($this->image('jpg'), 'Photo', 'given')['id']);
	}

	public function testDelete(): void {
		$id = $this->library->add($this->image('gif'), 'a')['id'];
		$this->library->delete($id);

		$this->assertSame([], $this->library->getAll());
		$this->assertSame([], $this->files);
	}

	public function testNamesAreValidUtf8(): void {
		$this->assertSame('a?', $this->library->add($this->image('png'), "a\xff")['name']);
	}

	public static function invalidFiles(): array {
		return [
			'svg' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
			'html' => ['<html><body>Hello</body></html>'],
			'php' => ['<?php echo 1;'],
			'empty' => [''],
			'fake png' => ["\x89PNG\r\n\x1a\n" . 'not really'],
		];
	}

	#[DataProvider('invalidFiles')]
	public function testRejectsOtherFiles(string $content): void {
		file_put_contents("$this->dir/file", $content);

		$this->expectException(\InvalidArgumentException::class);
		$this->library->add("$this->dir/file", 'file');
	}

	public static function ids(): array {
		return [
			['0123456789abcdef.jpg', true],
			['guest-abc.png', true],
			['../config.php', false],
			['a.svg', false],
			['a.jpg/b', false],
			['.jpg', false],
			["a.jpg\n", false],
		];
	}

	#[DataProvider('ids')]
	public function testIsValidId(string $id, bool $valid): void {
		$this->assertSame($valid, ImageLibrary::isValidId($id));
	}
}
