<?php
/**
 * Wishlist Member sync payload builder.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

/**
 * Builds normalized subscriber payloads for WishList Member syncs.
 */
final class SyncPayloadBuilder {
	/**
	 * Build normalized MC4WP data for a Wishlist Member user sync.
	 *
	 * @param object               $user             User-like object with standard WP user properties.
	 * @param array<int, string>   $level_ids        Current level IDs.
	 * @param array<string,string> $level_names     Resolved level names keyed by level ID.
	 * @param string               $event            Lifecycle event key.
	 * @param array<int, string>   $inactive_levels  Levels that just lost access.
	 * @return array<string, mixed>
	 */
	public static function build( object $user, array $level_ids, array $level_names, string $event, array $inactive_levels = array() ): array {
		$level_ids       = array_values( array_unique( array_filter( array_map( 'strval', $level_ids ), 'strlen' ) ) );
		$inactive_levels = array_values( array_unique( array_filter( array_map( 'strval', $inactive_levels ), 'strlen' ) ) );

		$resolved_names = array();
		foreach ( $level_ids as $level_id ) {
			if ( isset( $level_names[ $level_id ] ) && '' !== trim( $level_names[ $level_id ] ) ) {
				$resolved_names[] = $level_names[ $level_id ];
			}
		}

		$payload = array(
			'EMAIL'         => (string) ( $user->user_email ?? '' ),
			'NAME'          => self::build_name( $user ),
			'FNAME'         => (string) ( $user->first_name ?? '' ),
			'LNAME'         => (string) ( $user->last_name ?? '' ),
			'WLMEVENT'      => $event,
			'WLMSTATUS'     => $event,
			'WLMLEVELS'     => implode( '|', $level_ids ),
			'WLMLEVELNAMES' => implode( '|', $resolved_names ),
			'TAGS'          => self::build_tags( $level_ids, $level_names, $event, $inactive_levels ),
		);

		return $payload;
	}

	/**
	 * Find automatic tags on a Mailchimp member that no longer match the current state.
	 *
	 * A "wlm-inactive-{id}" tag stays until that level is active again.
	 *
	 * @param array<int, string> $member_tags  Tag names on the Mailchimp member.
	 * @param array<int, string> $current_tags Tags that describe the current state.
	 * @return array<int, string>
	 */
	public static function find_stale_tags( array $member_tags, array $current_tags ): array {
		$stale = array();

		foreach ( array_diff( $member_tags, $current_tags ) as $tag ) {
			if ( 1 !== preg_match( '/^wlm-(event|status|level|inactive)-(.+)$/', $tag, $matches ) ) {
				continue;
			}

			if ( 'inactive' !== $matches[1] || in_array( 'wlm-level-' . $matches[2], $current_tags, true ) ) {
				$stale[] = $tag;
			}
		}

		return array_values( array_unique( $stale ) );
	}

	/**
	 * Build the display name value.
	 *
	 * @param object $user User-like object.
	 * @return string
	 */
	private static function build_name( object $user ): string {
		$first = trim( (string) ( $user->first_name ?? '' ) );
		$last  = trim( (string) ( $user->last_name ?? '' ) );

		if ( '' !== $first && '' !== $last ) {
			return $first . ' ' . $last;
		}

		if ( '' !== $first ) {
			return $first;
		}

		return (string) ( $user->user_login ?? '' );
	}

	/**
	 * Build Mailchimp tags for the current state.
	 *
	 * @param array<int, string>   $level_ids       Current level IDs.
	 * @param array<string,string> $level_names     Resolved level names keyed by level ID.
	 * @param string               $event           Lifecycle event key.
	 * @param array<int, string>   $inactive_levels Levels that just lost access.
	 * @return array<int, string>
	 */
	private static function build_tags( array $level_ids, array $level_names, string $event, array $inactive_levels ): array {
		$tags = array(
			'wlm-event-' . self::slugify( $event ),
			'wlm-status-' . self::slugify( $event ),
		);

		$active_levels = array_diff( $level_ids, $inactive_levels );

		foreach ( $active_levels as $level_id ) {
			$tags[] = 'wlm-level-' . $level_id;
		}

		foreach ( $active_levels as $level_id ) {
			if ( isset( $level_names[ $level_id ] ) ) {
				$tags[] = 'wlm-level-' . self::slugify( $level_names[ $level_id ] );
			}
		}

		foreach ( $inactive_levels as $level_id ) {
			$tags[] = 'wlm-inactive-' . $level_id;
		}

		return array_values( array_unique( $tags ) );
	}

	/**
	 * Convert an arbitrary label into a Mailchimp-safe tag segment.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function slugify( string $value ): string {
		$value = strtolower( trim( $value ) );
		$value = preg_replace( '/[^a-z0-9]+/', '-', $value ) ?? '';

		return trim( $value, '-' );
	}
}
