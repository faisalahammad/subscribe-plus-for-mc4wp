<?php
declare(strict_types=1);

if ( ! class_exists( 'WP_User', false ) ) {
	class WP_User {
		public int $ID            = 0;
		public string $user_email = '';
		public string $user_login = '';
		public string $first_name = '';
		public string $last_name  = '';
	}
}

if ( ! class_exists( 'MC4WP_MailChimp_Subscriber', false ) ) {
	class MC4WP_MailChimp_Subscriber {
		public array $tags = array();
	}
}

if ( ! class_exists( 'MC4WP_API_Exception', false ) ) {
	class MC4WP_API_Exception extends Exception {}
	class MC4WP_API_Resource_Not_Found_Exception extends MC4WP_API_Exception {}
}

if ( ! class_exists( 'MC4WP_User_Integration', false ) ) {
	abstract class MC4WP_User_Integration {
		public string $name        = '';
		public string $description = '';
		public string $slug        = '';
		public array $options      = array();

		public function __construct( $slug, array $options ) {
			$this->slug    = $slug;
			$this->options = array_merge( $this->get_default_options(), $options );
		}

		protected function get_default_options() {
			return array(
				'implicit'        => 0,
				'update_existing' => 0,
			);
		}

		public function triggered(): bool {
			return true;
		}

		public function get_checkbox_html(): string {
			return '';
		}

		protected function user_merge_vars( WP_User $user ): array {
			return array( 'EMAIL' => $user->user_email );
		}

		// Queues, like MC4WP: Mailchimp is only called by process_background_subscribe().
		protected function subscribe( array $data, $related_object_id = 0 ): bool {
			$GLOBALS['spmc4wp_jobs'][] = array(
				'data'              => $this->filter_integration_data( $data, $related_object_id ),
				'related_object_id' => $related_object_id,
				'list_ids'          => array( 'list-1' ),
			);
			return true;
		}

		public function process_background_subscribe( array $args ) {
			foreach ( $args['list_ids'] as $list_id ) {
				$GLOBALS['spmc4wp_sent'][] = array(
					'list_id' => $list_id,
					'data'    => $args['data'],
					'tags'    => $this->filter_subscriber_data( new MC4WP_MailChimp_Subscriber() )->tags,
				);
			}
			return true;
		}

		protected function get_api(): object {
			return new class() {
				public function get_list_member( $list_id, $email ): object {
					unset( $list_id, $email );
					if ( $GLOBALS['spmc4wp_member'] instanceof Exception ) {
						throw $GLOBALS['spmc4wp_member'];
					}
					return (object) array( 'status' => $GLOBALS['spmc4wp_member'] );
				}
			};
		}

		protected function get_log(): object {
			return new class() {
				public function error( string $message ): void {
					$GLOBALS['spmc4wp_log'][] = $message;
				}
			};
		}
	}
}

if ( ! function_exists( 'get_userdata' ) ) {
	function get_userdata( int $user_id ): WP_User {
		$user             = new WP_User();
		$user->ID         = $user_id;
		$user->user_email = 'ada@example.com';
		$user->first_name = 'Ada';
		return $user;
	}
}

if ( ! function_exists( 'update_user_meta' ) ) {
	function update_user_meta( $user_id, $key, $value ): void {
		$GLOBALS['spmc4wp_user_meta'][ $user_id ][ $key ] = $value;
	}
}

if ( ! function_exists( 'get_user_meta' ) ) {
	function get_user_meta( $user_id, $key, $single = false ) {
		unset( $single );
		return $GLOBALS['spmc4wp_user_meta'][ $user_id ][ $key ] ?? '';
	}
}

$spmc4wp_dir = dirname( __DIR__, 3 ) . '/app/Integrations/WishlistMemberX/';
foreach ( array( 'SyncPayloadBuilder', 'SyncService', 'TagSettings', 'RegistrationFormInjector', 'Integration' ) as $spmc4wp_class ) {
	require_once $spmc4wp_dir . $spmc4wp_class . '.php';
}

use SPMC4WP\Integrations\WishlistMemberX\Integration;
use SPMC4WP\Integrations\WishlistMemberX\RegistrationFormInjector;
use SPMC4WP\Tests\Support\LegacyTestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class WishlistMemberXIntegrationTest extends LegacyTestCase {
	private Integration $integration;

	protected function setUp(): void {
		parent::setUp();

		$GLOBALS['spmc4wp_jobs']      = array();
		$GLOBALS['spmc4wp_sent']      = array();
		$GLOBALS['spmc4wp_log']       = array();
		$GLOBALS['spmc4wp_user_meta'] = array();
		$GLOBALS['spmc4wp_member']    = 'subscribed';

		$this->integration = new Integration(
			'wishlist-member-x',
			array(
				'tag_mode'    => 'auto_custom',
				'custom_tags' => 'vip',
			)
		);
	}

	private function run_last_job(): bool {
		return $this->integration->process_background_subscribe( end( $GLOBALS['spmc4wp_jobs'] ) );
	}

	public function test_registration_job_sends_tags_without_internal_keys(): void {
		$GLOBALS['spmc4wp_member'] = 'unsubscribed';
		$this->integration->subscribe_from_registration( 9 );

		$this->assertTrue( $this->run_last_job() );
		$this->assertContains( 'vip', $GLOBALS['spmc4wp_sent'][0]['tags'] );
		$this->assertContains( 'wlm-event-registered', $GLOBALS['spmc4wp_sent'][0]['tags'] );
		$this->assertArrayNotHasKey( '_spmc4wp_tags', $GLOBALS['spmc4wp_sent'][0]['data'] );
		$this->assertArrayNotHasKey( '_spmc4wp_sync', $GLOBALS['spmc4wp_sent'][0]['data'] );
	}

	public function test_lifecycle_sync_only_updates_current_subscribers(): void {
		$this->integration->sync_added_levels( 9, array( '1' ) );
		$this->assertCount( 0, $GLOBALS['spmc4wp_jobs'], 'No consent, no job.' );

		$this->integration->subscribe_from_registration( 9 );
		$this->integration->sync_cancelled_levels( 9, array( '1' ) );

		foreach ( array( 'unsubscribed', 'pending', 'cleaned', new MC4WP_API_Resource_Not_Found_Exception() ) as $member ) {
			$GLOBALS['spmc4wp_member'] = $member;
			$this->assertFalse( $this->run_last_job() );
		}
		$this->assertCount( 0, $GLOBALS['spmc4wp_log'] );

		$GLOBALS['spmc4wp_member'] = new MC4WP_API_Exception( 'timeout' );
		$this->assertFalse( $this->run_last_job() );
		$this->assertCount( 1, $GLOBALS['spmc4wp_log'] );
		$this->assertCount( 0, $GLOBALS['spmc4wp_sent'] );

		$GLOBALS['spmc4wp_member'] = 'subscribed';
		$this->assertTrue( $this->run_last_job() );
		$this->assertContains( 'wlm-event-cancelled', $GLOBALS['spmc4wp_sent'][0]['tags'] );
	}

	public function test_dollar_signs_in_the_label_survive_injection(): void {
		$form = '<form id="frm_new_user_reg"><input type="submit" id="wlm_new_user_submit_button"></form>';

		$this->assertStringContainsString( 'Save $10 \\1 now', RegistrationFormInjector::inject( $form, '<label>Save $10 \\1 now</label>' ) );
	}
}
