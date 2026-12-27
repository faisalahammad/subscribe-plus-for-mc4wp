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
			if ( $GLOBALS['spmc4wp_refused'] ) {
				return false;
			}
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
					return (object) array(
						'status' => $GLOBALS['spmc4wp_member'],
						'tags'   => array_map(
							static function ( string $name ): object {
								return (object) array(
									'id'   => 1,
									'name' => $name,
								);
							},
							$GLOBALS['spmc4wp_member_tags']
						),
					);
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
		$user->user_email = $GLOBALS['spmc4wp_email'];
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

if ( ! function_exists( 'wishlistmember_instance' ) ) {
	function wishlistmember_instance(): object {
		return new class() {
			public function get_membership_levels( $id, $names = null, $active_only = null, $no_cache = null, $no_userlevels = null ): array {
				unset( $names, $active_only, $no_cache );
				return array_merge( array_keys( $GLOBALS['spmc4wp_levels'] ), $no_userlevels ? array() : array( 'U-' . $id ) );
			}

			public function level_cancelled( $level, $id ): bool {
				unset( $id );
				return 'cancelled' === $GLOBALS['spmc4wp_levels'][ $level ];
			}

			public function level_expired( $level, $id ): bool {
				unset( $id );
				return 'expired' === $GLOBALS['spmc4wp_levels'][ $level ];
			}

			public function get_option( $name ): array {
				unset( $name );
				return array(
					'1' => array( 'name' => 'Gold' ),
					'2' => array( 'name' => 'Silver' ),
				);
			}
		};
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
		$GLOBALS['spmc4wp_levels']    = array( '1' => 'active' );

		$GLOBALS['spmc4wp_member_tags'] = array();
		$GLOBALS['spmc4wp_refused']     = false;
		$GLOBALS['spmc4wp_email']       = 'ada@example.com';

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

	private function register_member(): void {
		$this->integration->subscribe_from_registration( 9 );
		$this->run_last_job();
		$GLOBALS['spmc4wp_sent'] = array();
	}

	public function test_a_refused_sign_up_or_changed_email_is_never_synced(): void {
		$GLOBALS['spmc4wp_refused'] = true;
		$this->integration->subscribe_from_registration( 9 );
		$this->assertFalse( $this->run_last_job() );
		$this->integration->sync_added_levels( 9, array( '1' ) );
		$this->assertCount( 1, $GLOBALS['spmc4wp_jobs'], 'Mailchimp refused the sign-up, no sync.' );

		$GLOBALS['spmc4wp_refused'] = false;
		$this->register_member();
		$this->integration->sync_added_levels( 9, array( '1' ) );
		$this->assertCount( 3, $GLOBALS['spmc4wp_jobs'] );

		$GLOBALS['spmc4wp_email'] = 'someone-else@example.com';
		$this->integration->sync_added_levels( 9, array( '1' ) );
		$this->assertCount( 3, $GLOBALS['spmc4wp_jobs'], 'The opt-in was for another address, no sync.' );
	}

	public function test_registration_job_sends_tags_without_internal_keys(): void {
		$GLOBALS['spmc4wp_member'] = 'unsubscribed';
		$this->integration->subscribe_from_registration( 9 );

		$this->assertTrue( $this->run_last_job() );
		$this->assertContains( 'vip', $GLOBALS['spmc4wp_sent'][0]['tags'] );
		$this->assertContains( 'wlm-event-registered', $GLOBALS['spmc4wp_sent'][0]['tags'] );
		$this->assertArrayNotHasKey( '_spmc4wp_tags', $GLOBALS['spmc4wp_sent'][0]['data'] );
		$this->assertArrayNotHasKey( '_spmc4wp_sync', $GLOBALS['spmc4wp_sent'][0]['data'] );
		$this->assertArrayNotHasKey( '_spmc4wp_auto_tags', $GLOBALS['spmc4wp_sent'][0]['data'] );
	}

	public function test_internal_user_level_is_not_sent(): void {
		$this->integration->subscribe_from_registration( 9 );
		$this->run_last_job();

		$this->assertSame(
			array( 'wlm-event-registered', 'wlm-status-registered', 'wlm-level-1', 'wlm-level-gold', 'vip' ),
			$GLOBALS['spmc4wp_sent'][0]['tags']
		);
		$this->assertSame( '1', $GLOBALS['spmc4wp_sent'][0]['data']['WLMLEVELS'] );
	}

	public function test_outdated_automatic_tags_are_removed(): void {
		$GLOBALS['spmc4wp_member_tags'] = array( 'newsletter', 'wlm-event-registered', 'wlm-level-2', 'wlm-level-silver' );
		$this->register_member();
		$this->integration->sync_removed_levels( 9, array( '2' ) );
		$this->run_last_job();

		$tags = $GLOBALS['spmc4wp_sent'][0]['tags'];
		$this->assertContains( 'wlm-inactive-2', $tags );
		$this->assertSame(
			array( 'wlm-event-registered', 'wlm-level-2', 'wlm-level-silver' ),
			array_column( array_filter( $tags, 'is_array' ), 'name' )
		);
		$this->assertSame( array( 'inactive' ), array_values( array_unique( array_column( array_filter( $tags, 'is_array' ), 'status' ) ) ) );
	}

	public function test_cancelled_and_expired_levels_stay_inactive_on_later_events(): void {
		$this->register_member();

		foreach ( array( 'cancelled', 'expired' ) as $index => $state ) {
			$GLOBALS['spmc4wp_levels'] = array(
				'1' => 'active',
				'2' => $state,
			);
			$this->integration->sync_approved_levels( 9, array( '1' ) );
			$this->run_last_job();

			$this->assertSame(
				array( 'wlm-event-approved', 'wlm-status-approved', 'wlm-level-1', 'wlm-level-gold', 'wlm-inactive-2', 'vip' ),
				$GLOBALS['spmc4wp_sent'][ $index ]['tags']
			);
		}
	}

	public function test_tags_are_not_removed_when_automatic_tags_are_off(): void {
		$GLOBALS['spmc4wp_member_tags'] = array( 'wlm-event-registered' );

		$this->integration->options['tag_mode'] = 'custom';
		$this->integration->subscribe_from_registration( 9 );
		$this->run_last_job();

		$this->assertSame( array( 'vip' ), $GLOBALS['spmc4wp_sent'][0]['tags'] );
	}

	public function test_lifecycle_sync_only_updates_current_subscribers(): void {
		$this->integration->sync_added_levels( 9, array( '1' ) );
		$this->assertCount( 0, $GLOBALS['spmc4wp_jobs'], 'No consent, no job.' );

		$this->register_member();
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
