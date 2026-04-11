<?php
/**
 * Wishlist Member sync data service.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

/**
 * Orchestrates Mailchimp sync operations for WishList Member users.
 */
final class SyncService {
	/**
	 * Build the payload context for a given user and lifecycle event.
	 *
	 * @param \WP_User           $user            WordPress user.
	 * @param string             $event           Lifecycle event key.
	 * @param array<int, string> $inactive_levels Levels that just lost access.
	 * @return array<string, mixed>
	 */
	public function build_context( \WP_User $user, string $event, array $inactive_levels = array() ): array {
		$current_levels = $this->get_current_levels( $user->ID );
		$all_level_ids  = array_values( array_unique( array_merge( $current_levels, $inactive_levels ) ) );

		return SyncPayloadBuilder::build(
			$user,
			$current_levels,
			$this->get_level_names( $all_level_ids ),
			$event,
			$inactive_levels
		);
	}

	/**
	 * Return current Wishlist Member levels for a user.
	 *
	 * @param int $user_id User ID.
	 * @return array<int, string>
	 */
	private function get_current_levels( int $user_id ): array {
		if ( ! function_exists( 'wishlistmember_instance' ) ) {
			return array();
		}

		$levels = wishlistmember_instance()->get_membership_levels( $user_id );

		if ( ! is_array( $levels ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'strval', $levels ), 'strlen' ) ) );
	}

	/**
	 * Resolve level names from Wishlist Member settings.
	 *
	 * @param array<int, string> $level_ids Level IDs.
	 * @return array<string, string>
	 */
	private function get_level_names( array $level_ids ): array {
		if ( ! function_exists( 'wishlistmember_instance' ) ) {
			return array();
		}

		$levels      = wishlistmember_instance()->get_option( 'wpm_levels' );
		$level_names = array();

		if ( ! is_array( $levels ) ) {
			return $level_names;
		}

		foreach ( $level_ids as $level_id ) {
			if ( isset( $levels[ $level_id ]['name'] ) ) {
				$level_names[ (string) $level_id ] = (string) $levels[ $level_id ]['name'];
			}
		}

		return $level_names;
	}
}
