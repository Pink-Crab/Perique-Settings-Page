<?php

declare(strict_types=1);

/**
 * Series of helper functions regarding files and directories.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS
 * "AS IS" AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT
 * LIMITED TO, THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR
 * A PARTICULAR PURPOSE ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT
 * OWNER OR CONTRIBUTORS BE LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL,
 * SPECIAL, EXEMPLARY, OR CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT
 * LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR SERVICES; LOSS OF USE,
 * DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER CAUSED AND ON ANY
 * THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY, OR TORT
 * (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 *
 * @author Glynn Quelch <glynn.quelch@gmail.com>
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 * @package PinkCrab\Perique_Settings_Page
 */

namespace PinkCrab\Perique_Settings_Page\Util;

class File_Helper {

	/**
	 * Gets the URL of a file or directory.
	 *
	 * @param string $file
	 * @return string|null
	 */
	public static function get_file_url( string $file ): ?string {
		// Most specific first. constant() as PHPStan cannot see WPMU_PLUGIN_URL.
		$directories                    = array();
		$directories[ WPMU_PLUGIN_DIR ] = (string) \constant( 'WPMU_PLUGIN_URL' );
		$directories[ WP_PLUGIN_DIR ]   = plugins_url();
		$directories[ WP_CONTENT_DIR ]  = content_url();
		$directories[ ABSPATH ]         = site_url();

		return esc_url_raw( self::map_path_to_url( $file, $directories ) );
	}

	/**
	 * Maps a path to a URL using the first directory that contains it.
	 *
	 * @param string               $file
	 * @param array<string,string> $directories Directory path => URL, most specific first.
	 * @return string The normalised path if no directory matches.
	 */
	public static function map_path_to_url( string $file, array $directories ): string {
		$file = wp_normalize_path( $file );

		foreach ( $directories as $directory => $url ) {
			$directory = untrailingslashit( wp_normalize_path( $directory ) );

			if ( $file === $directory || 0 === strpos( $file, $directory . '/' ) ) {
				return untrailingslashit( $url ) . substr( $file, strlen( $directory ) );
			}
		}

		return $file;
	}

	/**
	 * Base assets path.
	 *
	 * @return string
	 */
	public static function assets_path(): string {
		return \dirname( __DIR__, 2 ) . '/assets';
	}

	/**
	 * Base assets URL.
	 *
	 * @return string
	 */
	public static function assets_url(): string {
		return self::get_file_url( self::assets_path() ) ?? '';
	}
}
