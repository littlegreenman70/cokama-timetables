<?php
/**
 * Minimal WP-CLI stub for PHPStan.
 *
 * @package Cokama\Timetables
 */

/**
 * The WP-CLI facade.
 */
class WP_CLI {

	/**
	 * Log a message.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function log( $message ) {
	}

	/**
	 * Print a warning.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function warning( $message ) {
	}

	/**
	 * Print a success line.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function success( $message ) {
	}

	/**
	 * Stop with an error.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function error( $message ) {
	}

	/**
	 * Register a command.
	 *
	 * @param string          $name     Command name.
	 * @param callable        $callable Callback.
	 * @param array<mixed>    $args     Arguments.
	 * @return void
	 */
	public static function add_command( $name, $callable, $args = array() ) {
	}
}
