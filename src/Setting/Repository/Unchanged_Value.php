<?php

declare( strict_types=1 );

/**
 * Tells an unchanged option value apart from a failed save.
 *
 * update_option() and update_site_option() return false for both.
 *
 * @author Glynn Quelch <glynn.quelch@gmail.com>
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 * @package PinkCrab\Perique_Settings_Page
 */

namespace PinkCrab\Perique_Settings_Page\Setting\Repository;

use PinkCrab\Perique_Settings_Page\Util\Cast;

trait Unchanged_Value {

	/**
	 * Checks if the option already holds the value.
	 *
	 * @param string $option The full option name.
	 * @param mixed  $data   The value being saved.
	 * @param mixed  $stored The value WordPress returns for the option.
	 * @param bool   $exists Whether the option exists.
	 * @return bool
	 */
	protected function is_unchanged( string $option, $data, $stored, bool $exists ): bool {
		$data   = \maybe_serialize( \sanitize_option( $option, $data ) );
		$stored = \maybe_serialize( $stored );

		if ( $data === $stored ) {
			return true;
		}

		// WordPress stores numbers, booleans and null as strings.
		return $exists && Cast::to_string( $data, '' ) === Cast::to_string( $stored, '' );
	}
}
