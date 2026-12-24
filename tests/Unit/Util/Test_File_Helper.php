<?php

declare( strict_types=1 );

/**
 * Unit tests for the File_Helper class.
 *
 * @author Glynn Quelch <glynn.quelch@gmail.com>
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 * @package PinkCrab\Perique_Settings_Page
 *
 * @group Unit
 * @group Util
 */

namespace PinkCrab\Perique_Settings_Page\Tests\Unit\Util;

use WP_UnitTestCase;
use PinkCrab\Perique_Settings_Page\Util\File_Helper;

class Test_File_Helper extends WP_UnitTestCase {

	/** @testdox assets_path() returns the absolute path to the assets directory. */
	public function test_assets_path_returns_absolute_path(): void {
		$path = File_Helper::assets_path();
		$this->assertIsString( $path );
		$this->assertStringEndsWith( '/assets', $path );
	}

	/** @testdox assets_url() returns a URL string. */
	public function test_assets_url_returns_string(): void {
		$url = File_Helper::assets_url();
		$this->assertIsString( $url );
	}

	/** @testdox get_file_url() converts an absolute filesystem path to a URL by replacing ABSPATH with site_url. */
	public function test_get_file_url_converts_path_to_url(): void {
		$path = ABSPATH . 'wp-content/plugins/example/file.php';
		$url  = File_Helper::get_file_url( $path );
		$this->assertIsString( $url );
		$this->assertStringContainsString( 'wp-content/plugins/example/file.php', $url );
	}

	/** @testdox get_file_url() returns a URL for a path inside ABSPATH. */
	public function test_get_file_url_with_abspath_subpath(): void {
		$url = File_Helper::get_file_url( ABSPATH . 'sub/path' );
		$this->assertStringContainsString( 'sub/path', $url );
	}

	/** @testdox map_path_to_url() maps a file under a content directory that is outside ABSPATH. */
	public function test_map_path_to_url_with_content_dir_outside_abspath(): void {
		$url = File_Helper::map_path_to_url(
			'/srv/shared/content/plugins/example/assets/core.css',
			array(
				'/srv/shared/content' => 'https://example.com/content',
				'/srv/site/wp'        => 'https://example.com/wp',
			)
		);
		$this->assertSame( 'https://example.com/content/plugins/example/assets/core.css', $url );
	}

	/** @testdox map_path_to_url() uses the first matching directory, so the most specific wins when directories are nested. */
	public function test_map_path_to_url_most_specific_directory_wins(): void {
		$url = File_Helper::map_path_to_url(
			'/srv/site/wp-content/plugins/example/file.css',
			array(
				'/srv/site/wp-content/plugins' => 'https://cdn.example.com/plugins',
				'/srv/site/wp-content'         => 'https://example.com/wp-content',
				'/srv/site'                    => 'https://example.com',
			)
		);
		$this->assertSame( 'https://cdn.example.com/plugins/example/file.css', $url );
	}

	/** @testdox map_path_to_url() does not match a directory whose name is only a prefix of another. */
	public function test_map_path_to_url_ignores_partial_directory_name(): void {
		$url = File_Helper::map_path_to_url(
			'/a/content-old/file.css',
			array(
				'/a/content' => 'https://example.com/content',
				'/a'         => 'https://example.com',
			)
		);
		$this->assertSame( 'https://example.com/content-old/file.css', $url );
	}

	/** @testdox map_path_to_url() maps a path equal to the directory to the directory URL. */
	public function test_map_path_to_url_with_path_equal_to_directory(): void {
		$url = File_Helper::map_path_to_url(
			'/a/content',
			array( '/a/content/' => 'https://example.com/content/' )
		);
		$this->assertSame( 'https://example.com/content', $url );
	}

	/** @testdox map_path_to_url() returns the normalised path when no directory matches. */
	public function test_map_path_to_url_returns_path_when_nothing_matches(): void {
		$url = File_Helper::map_path_to_url(
			'/elsewhere\\dir/file.css',
			array( '/a/content' => 'https://example.com/content' )
		);
		$this->assertSame( '/elsewhere/dir/file.css', $url );
	}
}
