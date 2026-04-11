<?php
declare(strict_types=1);

if ( ! class_exists( 'SPMC4WP_Tickets_Commerce_Order_Service_Stub', false ) ) {
	class SPMC4WP_Tickets_Commerce_Order_Service_Stub {
		public static string $purchaser_full_name_meta_key = '_tec_tc_order_purchaser_full_name';
		public static string $purchaser_email_meta_key     = '_tec_tc_order_purchaser_email';
	}
}

if ( ! class_exists( 'SPMC4WP_Tickets_Commerce_Module_Service_Stub', false ) ) {
	class SPMC4WP_Tickets_Commerce_Module_Service_Stub {
		public function get_attendees_by_order_id( int $order_id ): array {
			if ( 801 !== $order_id ) {
				return array();
			}

			return array(
				array(
					'attendee_id'     => 301,
					'event_id'        => 55,
					'purchaser_name'  => 'Grace Hopper',
					'purchaser_email' => 'grace@example.com',
				),
				array(
					'attendee_id'     => 302,
					'event_id'        => 55,
					'purchaser_name'  => 'Grace Hopper',
					'purchaser_email' => 'grace@example.com',
				),
			);
		}
	}
}

if ( ! class_exists( 'TEC\\Tickets\\Commerce\\Order', false ) ) {
	class_alias( 'SPMC4WP_Tickets_Commerce_Order_Service_Stub', 'TEC\\Tickets\\Commerce\\Order' );
}

if ( ! class_exists( 'TEC\\Tickets\\Commerce\\Module', false ) ) {
	class_alias( 'SPMC4WP_Tickets_Commerce_Module_Service_Stub', 'TEC\\Tickets\\Commerce\\Module' );
}

$GLOBALS['spmc4wp_event_tickets_provider'] = new SPMC4WP_Tickets_Commerce_Module_Service_Stub();
$GLOBALS['spmc4wp_post_meta']              = array(
	801 => array(
		'_tec_tc_order_purchaser_full_name' => 'Grace Hopper',
		'_tec_tc_order_purchaser_email'     => 'grace@example.com',
	),
);

if ( ! function_exists( 'tribe' ) ) {
	function tribe( string $service ) {
		return $GLOBALS['spmc4wp_event_tickets_provider'];
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $meta_key, $single = false ) {
		unset( $single );

		return $GLOBALS['spmc4wp_post_meta'][ (int) $post_id ][ $meta_key ] ?? '';
	}
}

require_once dirname( __DIR__, 4 ) . '/app/Integrations/EventTickets/CommerceOrderContextService.php';

use SPMC4WP\Integrations\EventTickets\CommerceOrderContextService;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runInSeparateProcess
 * @preserveGlobalState disabled
 */
final class CommerceOrderContextServiceTest extends LegacyTestCase {
	public function test_builds_commerce_order_context(): void {
		$GLOBALS['spmc4wp_event_tickets_provider'] = new SPMC4WP_Tickets_Commerce_Module_Service_Stub();
		$GLOBALS['spmc4wp_post_meta']              = array(
			801 => array(
				'_tec_tc_order_purchaser_full_name' => 'Grace Hopper',
				'_tec_tc_order_purchaser_email'     => 'grace@example.com',
			),
		);

		$service = new CommerceOrderContextService();
		$context = $service->get_by_order_id( 801 );

		$this->assertSame( 801, $context['order_id'] );
		$this->assertSame( 55, $context['post_id'] );
		$this->assertSame( array( 301, 302 ), $context['attendee_ids'] );
		$this->assertSame( 'grace@example.com', $context['primary_attendee']['purchaser_email'] );
	}
}
