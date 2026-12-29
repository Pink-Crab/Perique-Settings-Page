<?php

declare( strict_types=1 );

/**
 * Shared tests for saving unchanged values and for saves which fail.
 *
 * @author Glynn Quelch <glynn.quelch@gmail.com>
 * @license http://www.opensource.org/licenses/mit-license.html  MIT License
 * @package PinkCrab\Perique_Settings_Page
 */

namespace PinkCrab\Perique_Settings_Page\Tests\Fixtures;

use PinkCrab\Perique_Settings_Page\Setting\Setting_Repository;

trait Unchanged_Value_Tests {

	/**
	 * Builds a new instance of the repository being tested.
	 *
	 * @return Setting_Repository
	 */
	abstract protected function new_repository(): Setting_Repository;

	/**
	 * The option name the repository stores the 'unchanged' key under.
	 *
	 * @return string
	 */
	abstract protected function unchanged_option_name(): string;

	/**
	 * Makes every database insert and update fail.
	 *
	 * @return void
	 */
	protected function block_database_writes(): void {
		\add_filter(
			'query',
			static fn( $query ) => preg_match( '/^\s*(INSERT|UPDATE)\s/i', $query ) ? '' : $query
		);
	}

	/** @return array<string, array{0: mixed}> */
	public static function unchanged_values(): array {
		return array(
			'string'       => array( 'Glynn' ),
			'integer'      => array( 42 ),
			'zero'         => array( 0 ),
			'float'        => array( 1.5 ),
			'empty string' => array( '' ),
			'false'        => array( false ),
			'true'         => array( true ),
			'null'         => array( null ),
			'array'        => array( array( 'a', 'b' ) ),
			'empty array'  => array( array() ),
			'mixed array'  => array(
				array(
					'int'    => 1,
					'false'  => false,
					'null'   => null,
					'nested' => array( 'float' => 1.5 ),
				),
			),
			'object'       => array( (object) array( 'name' => 'Glynn' ) ),
		);
	}

	/**
	 * @testdox Saving a value which is already stored counts as saved.
	 * @dataProvider unchanged_values
	 *
	 * @param mixed $value
	 */
	public function test_saving_same_value_twice_succeeds( $value ): void {
		$repo = $this->new_repository();
		$this->assertTrue( $repo->set( 'unchanged', $value ), 'First save' );
		$this->assertTrue( $repo->set( 'unchanged', $value ), 'Second save' );

		// Read back from the database, as the next request would.
		\wp_cache_flush();
		$this->assertTrue( $this->new_repository()->set( 'unchanged', $value ), 'Save in a new request' );
	}

	/** @testdox Saving false over a stored value replaces it, and can be repeated. */
	public function test_saving_false_over_stored_value(): void {
		$repo = $this->new_repository();
		$repo->set( 'unchanged', 'on' );

		$this->assertTrue( $repo->set( 'unchanged', false ) );
		\wp_cache_flush();
		$this->assertTrue( $this->new_repository()->set( 'unchanged', false ) );
		$this->assertEmpty( $this->new_repository()->get( 'unchanged' ) );
	}

	/**
	 * @testdox A new value which can not be written is reported as failed.
	 * @dataProvider values_which_need_writing
	 *
	 * @param mixed $value
	 */
	public function test_failed_first_save_returns_false( $value ): void {
		$this->block_database_writes();
		$this->assertFalse( $this->new_repository()->set( 'unchanged', $value ) );
	}

	/**
	 * Values WordPress tries to write when the option does not exist.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function values_which_need_writing(): array {
		return array(
			'string'       => array( 'Glynn' ),
			'integer'      => array( 42 ),
			'zero'         => array( 0 ),
			'empty string' => array( '' ),
			'null'         => array( null ),
			'array'        => array( array( 'a', 'b' ) ),
		);
	}

	/**
	 * @testdox A changed value which can not be written is reported as failed.
	 * @dataProvider changed_values
	 *
	 * @param mixed $stored
	 * @param mixed $changed
	 */
	public function test_failed_update_returns_false( $stored, $changed ): void {
		$this->new_repository()->set( 'unchanged', $stored );
		\wp_cache_flush();

		$this->block_database_writes();
		$this->assertFalse( $this->new_repository()->set( 'unchanged', $changed ) );
		$this->assertEquals( $stored, $this->new_repository()->get( 'unchanged' ) );
	}

	/** @return array<string, array{0: mixed, 1: mixed}> */
	public static function changed_values(): array {
		return array(
			'string'                => array( 'old', 'new' ),
			'number'                => array( 42, 43 ),
			'same number formatted' => array( '1', '01' ),
			'to empty string'       => array( 'old', '' ),
			'to false'              => array( 'old', false ),
			'to zero'               => array( '1', 0 ),
			'array'                 => array( array( 'a' ), array( 'b' ) ),
			'array to empty string' => array( array( 'a' ), '' ),
		);
	}

	/** @testdox An unchanged value which WordPress sanitises on every save counts as saved. */
	public function test_unchanged_value_with_option_sanitiser(): void {
		\add_filter(
			'sanitize_option_' . $this->unchanged_option_name(),
			static fn( $value ) => is_array( $value ) ? array_map( 'trim', $value ) : trim( $value )
		);

		$this->assertTrue( $this->new_repository()->set( 'unchanged', ' Glynn ' ) );
		$this->assertTrue( $this->new_repository()->set( 'unchanged', ' Glynn ' ) );
		$this->assertSame( 'Glynn', $this->new_repository()->get( 'unchanged' ) );
	}
}
