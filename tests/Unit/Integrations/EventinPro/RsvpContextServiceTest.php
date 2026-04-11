<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_posts'] = array(
	701 => (object) array(
		'ID'          => 701,
		'post_type'   => 'etn_rsvp',
		'post_parent' => 0,
		'post_title'  => 'Ada Lovelace',
	),
	702 => (object) array(
		'ID'          => 702,
		'post_type'   => 'etn_rsvp',
		'post_parent' => 701,
		'post_title'  => 'Grace Hopper',
	),
);

$GLOBALS['spmc4wp_post_meta'] = array(
	701 => array(
		'event_id'           => 55,
		'attendee_email'     => 'ada@example.com',
		'etn_rsvp_value'     => 'going',
		'number_of_attendee' => 2,
	),
	702 => array(
		'event_id'       => 55,
		'attendee_email' => 'grace@example.com',
	),
	55 => array(),
);

if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args ): array {
		$posts = array();

		foreach ( $GLOBALS['spmc4wp_posts'] as $post ) {
			if ( ( $args['post_type'] ?? '' ) !== $post->post_type ) {
				continue;
			}

			if ( isset( $args['post_parent'] ) && (int) $args['post_parent'] !== (int) $post->post_parent ) {
				continue;
			}

			$matches = true;
			foreach ( (array) ( $args['meta_query'] ?? array() ) as $meta_query ) {
				if ( ! is_array( $meta_query ) || ! isset( $meta_query['key'] ) ) {
					continue;
				}

				$value = $GLOBALS['spmc4wp_post_meta'][ $post->ID ][ $meta_query['key'] ] ?? null;
				if ( (string) $value !== (string) $meta_query['value'] ) {
					$matches = false;
					break;
				}
			}

			if ( $matches ) {
				$posts[] = $post;
			}
		}

		return $posts;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $meta_key, $single = false ) {
		unset( $single );

		return $GLOBALS['spmc4wp_post_meta'][ (int) $post_id ][ $meta_key ] ?? '';
	}
}

if ( ! function_exists( 'get_the_title' ) ) {
	function get_the_title( $post_id ): string {
		if ( isset( $GLOBALS['spmc4wp_posts'][ (int) $post_id ] ) ) {
			return (string) $GLOBALS['spmc4wp_posts'][ (int) $post_id ]->post_title;
		}

		return 55 === (int) $post_id ? 'AI Summit' : '';
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EventinPro/RsvpContextService.php';

use SPMC4WP\Integrations\EventinPro\RsvpContextService;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class RsvpContextServiceTest extends LegacyTestCase {
	public function test_builds_rsvp_context(): void {
		$GLOBALS['spmc4wp_posts'] = array(
			701 => (object) array(
				'ID'          => 701,
				'post_type'   => 'etn_rsvp',
				'post_parent' => 0,
				'post_title'  => 'Ada Lovelace',
			),
			702 => (object) array(
				'ID'          => 702,
				'post_type'   => 'etn_rsvp',
				'post_parent' => 701,
				'post_title'  => 'Grace Hopper',
			),
		);
		$GLOBALS['spmc4wp_post_meta'] = array(
			701 => array(
				'event_id'           => 55,
				'attendee_email'     => 'ada@example.com',
				'etn_rsvp_value'     => 'going',
				'number_of_attendee' => 2,
			),
			702 => array(
				'event_id'       => 55,
				'attendee_email' => 'grace@example.com',
			),
			55 => array(),
		);

		$service = new RsvpContextService();
		$context = $service->get_by_event_and_email( 55, 'ada@example.com' );

		$this->assertSame( 701, $context['rsvp_id'] );
		$this->assertSame( 55, $context['event_id'] );
		$this->assertSame( 'AI Summit', $context['event_title'] );
		$this->assertSame( 'going', $context['rsvp_status'] );
		$this->assertSame( 2, $context['attendee_count'] );
		$this->assertSame( array( 701, 702 ), $context['attendee_ids'] );
		$this->assertSame( 'ada@example.com', $context['primary_attendee']['attendee_email'] );
	}
}
