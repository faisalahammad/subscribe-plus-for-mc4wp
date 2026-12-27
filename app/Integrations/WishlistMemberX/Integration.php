<?php
/**
 * Wishlist Member X MC4WP integration.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

defined( 'ABSPATH' ) || exit;

/**
 * Handles WishList Member X registrations and lifecycle syncs.
 */
final class Integration extends \MC4WP_User_Integration {
	/**
	 * Consent user meta key.
	 */
	private const CONSENT_META_KEY = '_spmc4wp_wishlist_member_x_optin';

	/**
	 * Job data key holding the tags to apply.
	 */
	private const JOB_TAGS_KEY = '_spmc4wp_tags';

	/**
	 * Job data key marking a lifecycle sync, which may only update current subscribers.
	 */
	private const JOB_SYNC_KEY = '_spmc4wp_sync';

	/**
	 * Job data key marking that automatic tags are on, so outdated ones have to be removed.
	 */
	private const JOB_AUTO_TAGS_KEY = '_spmc4wp_auto_tags';

	/**
	 * Sync data service.
	 *
	 * @var SyncService
	 */
	private SyncService $sync_service;

	/**
	 * One-off sync context for integration filters.
	 *
	 * @var array<string, mixed>
	 */
	private array $sync_context = array();

	/**
	 * Tags for the background job being processed.
	 *
	 * @var array<int, string>
	 */
	private array $job_tags = array();

	/**
	 * Outdated automatic tags to remove in the background job being processed.
	 *
	 * @var array<int, string>
	 */
	private array $job_stale_tags = array();

	/**
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name         = 'WishList Member X';
		$this->description  = __( 'Subscribes users from WishList Member registrations and syncs lifecycle changes.', 'subscribe-plus-for-mc4wp' );
		$this->sync_service = new SyncService();
	}

	/**
	 * Add custom tag defaults to the integration options.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_default_options() {
		return array_merge(
			parent::get_default_options(),
			TagSettings::defaults()
		);
	}

	/**
	 * Register host plugin hooks.
	 *
	 * @return void
	 */
	protected function add_hooks() {
		add_filter( 'wishlistmember_registration_page', array( $this, 'inject_checkbox_into_form' ), 20, 2 );
		add_filter( 'mc4wp_integration_' . $this->slug . '_checkbox_attributes', array( $this, 'filter_checkbox_attributes' ) );

		add_action( 'wishlistmember_user_registered', array( $this, 'subscribe_from_registration' ), 20, 3 );
		add_action( 'wishlistmember_add_user_levels', array( $this, 'sync_added_levels' ), 20, 3 );
		add_action( 'wishlistmember_remove_user_levels', array( $this, 'sync_removed_levels' ), 20, 3 );
		add_action( 'wishlistmember_approve_user_levels', array( $this, 'sync_approved_levels' ), 20, 3 );
		add_action( 'wishlistmember_confirm_user_levels', array( $this, 'sync_confirmed_levels' ), 20, 3 );
		add_action( 'wishlistmember_cancel_user_levels', array( $this, 'sync_cancelled_levels' ), 20, 2 );
		add_action( 'wishlistmember_uncancel_user_levels', array( $this, 'sync_uncancelled_levels' ), 20, 2 );
		add_action( 'wishlistmember_expire_user_levels', array( $this, 'sync_expired_levels' ), 20, 2 );
		add_action( 'wishlistmember_unexpire_user_levels', array( $this, 'sync_unexpired_levels' ), 20, 2 );

		add_filter( 'mc4wp_integration_' . $this->slug . '_data', array( $this, 'filter_integration_data' ), 10, 2 );
		add_filter( 'mc4wp_integration_' . $this->slug . '_subscriber_data', array( $this, 'filter_subscriber_data' ), 10, 1 );
	}

	/**
	 * Inject the MC4WP checkbox into the Wishlist Member registration form.
	 *
	 * @param string $content              Registration page markup.
	 * @param mixed  $registration_methods WishList Member registration context.
	 * @return string
	 */
	public function inject_checkbox_into_form( string $content, $registration_methods = null ): string {
		unset( $registration_methods );

		return RegistrationFormInjector::inject( $content, $this->get_checkbox_html() );
	}

	/**
	 * Add spacing between the opt-in checkbox and label text.
	 *
	 * @param array<string, string> $attributes Checkbox attributes.
	 * @return array<string, string>
	 */
	public function filter_checkbox_attributes( $attributes ): array {
		$attributes = (array) $attributes;
		$style      = isset( $attributes['style'] ) ? trim( (string) $attributes['style'] ) : '';

		if ( '' !== $style && ';' !== substr( $style, -1 ) ) {
			$style .= ';';
		}

		$attributes['style'] = trim( $style . ' margin-right: 5px;' );

		return $attributes;
	}

	/**
	 * Subscribe a newly registered Wishlist Member user when they checked the opt-in.
	 *
	 * @param int        $user_id       User ID.
	 * @param array      $data          Registration data.
	 * @param int|string $mergewith_id  Optional merge target.
	 * @return void
	 */
	public function subscribe_from_registration( $user_id, $data = array(), $mergewith_id = 0 ): void {
		unset( $data, $mergewith_id );

		if ( ! $this->triggered() ) {
			return;
		}

		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof \WP_User ) {
			return;
		}

		$this->run_with_context(
			$user,
			'registered',
			array(),
			function ( \WP_User $context_user ): bool {
				return parent::subscribe( $this->user_merge_vars( $context_user ), $context_user->ID );
			}
		);
	}

	/**
	 * Sync add-level events.
	 *
	 * @param int   $user_id        User ID.
	 * @param array $new_levels     Added levels.
	 * @param array $removed_levels Removed levels.
	 * @return void
	 */
	public function sync_added_levels( $user_id, $new_levels, $removed_levels = array() ): void {
		unset( $removed_levels );
		$this->sync_membership_event( (int) $user_id, 'added', (array) $new_levels );
	}

	/**
	 * Sync remove-level events.
	 *
	 * @param int   $user_id      User ID.
	 * @param array $levels       Removed levels.
	 * @param array $new_levels   Newly active levels.
	 * @return void
	 */
	public function sync_removed_levels( $user_id, $levels, $new_levels = array() ): void {
		unset( $new_levels );
		$this->sync_membership_event( (int) $user_id, 'removed', (array) $levels );
	}

	/**
	 * Sync approval events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Approved levels.
	 * @param mixed $reason  Optional approval context from WishList Member.
	 * @return void
	 */
	public function sync_approved_levels( $user_id, $levels, $reason = null ): void {
		unset( $reason );

		$this->sync_membership_event( (int) $user_id, 'approved', (array) $levels );
	}

	/**
	 * Sync confirmation events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Confirmed levels.
	 * @param mixed $reason  Optional confirmation context from WishList Member.
	 * @return void
	 */
	public function sync_confirmed_levels( $user_id, $levels, $reason = null ): void {
		unset( $reason );

		$this->sync_membership_event( (int) $user_id, 'confirmed', (array) $levels );
	}

	/**
	 * Sync cancellation events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Cancelled levels.
	 * @return void
	 */
	public function sync_cancelled_levels( $user_id, $levels ): void {
		$this->sync_membership_event( (int) $user_id, 'cancelled', (array) $levels );
	}

	/**
	 * Sync uncancel events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Uncancelled levels.
	 * @return void
	 */
	public function sync_uncancelled_levels( $user_id, $levels ): void {
		$this->sync_membership_event( (int) $user_id, 'uncancelled', (array) $levels );
	}

	/**
	 * Sync expiry events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Expired levels.
	 * @return void
	 */
	public function sync_expired_levels( $user_id, $levels ): void {
		$this->sync_membership_event( (int) $user_id, 'expired', (array) $levels );
	}

	/**
	 * Sync unexpire events.
	 *
	 * @param int   $user_id User ID.
	 * @param array $levels  Restored levels.
	 * @return void
	 */
	public function sync_unexpired_levels( $user_id, $levels ): void {
		$this->sync_membership_event( (int) $user_id, 'unexpired', (array) $levels );
	}

	/**
	 * Merge Wishlist Member metadata into the integration payload.
	 *
	 * @param array $data              Existing integration data.
	 * @param int   $related_object_id Related user ID.
	 * @return array<string, mixed>
	 */
	public function filter_integration_data( $data, $related_object_id ): array {
		$context = $this->get_context_for_user( (int) $related_object_id );
		if ( array() === $context ) {
			return (array) $data;
		}

		// Mailchimp is called from a background job, so whatever it needs has to travel with the data.
		$context[ self::JOB_TAGS_KEY ] = TagSettings::resolve_tags( $this->options, (array) ( $context['TAGS'] ?? array() ) );
		$context[ self::JOB_SYNC_KEY ] = 'registered' !== ( $context['WLMEVENT'] ?? '' );

		$context[ self::JOB_AUTO_TAGS_KEY ] = TagSettings::MODE_AUTO_CUSTOM === $this->options['tag_mode'];
		unset( $context['TAGS'] );

		return array_merge( (array) $data, $context );
	}

	/**
	 * Process the background job with its own tags, and never re-subscribe on a lifecycle sync.
	 *
	 * @param array<string, mixed> $args Job arguments from MC4WP_Integration::subscribe().
	 * @return bool
	 */
	public function process_background_subscribe( array $args ) {
		$data    = (array) $args['data'];
		$tags    = (array) ( $data[ self::JOB_TAGS_KEY ] ?? array() );
		$is_sync = ! empty( $data[ self::JOB_SYNC_KEY ] );
		$is_auto = ! empty( $data[ self::JOB_AUTO_TAGS_KEY ] );
		$members = array();

		unset( $data[ self::JOB_TAGS_KEY ], $data[ self::JOB_SYNC_KEY ], $data[ self::JOB_AUTO_TAGS_KEY ] );
		$args['data'] = $data;

		if ( $is_sync || $is_auto ) {
			$members = $this->find_members( (array) $args['list_ids'], (string) ( $data['EMAIL'] ?? '' ) );
		}

		if ( $is_sync ) {
			$members = array_filter(
				$members,
				static function ( $member ): bool {
					return 'subscribed' === ( $member->status ?? '' );
				}
			);

			if ( array() === $members ) {
				return false;
			}

			$args['list_ids'] = array_map( 'strval', array_keys( $members ) );
		}

		$this->job_tags       = $tags;
		$this->job_stale_tags = $is_auto ? $this->find_stale_tags( $members, $tags ) : array();

		try {
			$result = (bool) parent::process_background_subscribe( $args );

			// Later syncs overwrite the contact, so trust only an address that Mailchimp accepted from this sign-up.
			// Otherwise anyone could register with a subscriber's address and change that subscriber.
			if ( $result && ! $is_sync ) {
				update_user_meta( (int) $args['related_object_id'], self::CONSENT_META_KEY, (string) ( $data['EMAIL'] ?? '' ) );
			}

			return $result;
		} finally {
			$this->job_tags       = array();
			$this->job_stale_tags = array();
		}
	}

	/**
	 * Add Wishlist Member tags to the final Mailchimp subscriber payload.
	 *
	 * @param \MC4WP_MailChimp_Subscriber $subscriber Subscriber payload.
	 * @return \MC4WP_MailChimp_Subscriber
	 */
	public function filter_subscriber_data( \MC4WP_MailChimp_Subscriber $subscriber ): \MC4WP_MailChimp_Subscriber {
		if ( array() !== $this->job_tags ) {
			$subscriber->tags = array_values( array_unique( array_merge( (array) $subscriber->tags, $this->job_tags ) ) );
		}

		foreach ( $this->job_stale_tags as $tag ) {
			$subscriber->tags[] = array(
				'name'   => $tag,
				'status' => 'inactive',
			);
		}

		return $subscriber;
	}

	/**
	 * Check whether Wishlist Member is installed.
	 *
	 * @return bool
	 */
	public function is_installed() {
		return function_exists( 'wishlistmember_instance' );
	}

	/**
	 * Sync a post-registration membership event for users who already opted in.
	 *
	 * @param int                $user_id User ID.
	 * @param string             $event   Lifecycle event.
	 * @param array<int, string> $levels  Affected levels.
	 * @return void
	 */
	private function sync_membership_event( int $user_id, string $event, array $levels ): void {
		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User || ! $this->has_consent( $user ) ) {
			return;
		}

		$inactive_levels = in_array( $event, array( 'removed', 'cancelled', 'expired' ), true ) ? $levels : array();

		$this->run_with_context(
			$user,
			$event,
			$inactive_levels,
			function ( \WP_User $context_user ): bool {
				$previous = $this->options['update_existing'];

				$this->options['update_existing'] = 1;
				try {
					return parent::subscribe( $this->user_merge_vars( $context_user ), $context_user->ID );
				} finally {
					$this->options['update_existing'] = $previous;
				}
			}
		);
	}

	/**
	 * Run a Mailchimp subscribe/update operation with per-user sync context.
	 *
	 * @param \WP_User                $user     WordPress user.
	 * @param string                  $event    Lifecycle event key.
	 * @param array<int, string>      $inactive Inactive levels.
	 * @param callable(\WP_User):bool $callback Operation callback.
	 * @return bool
	 */
	private function run_with_context( \WP_User $user, string $event, array $inactive, callable $callback ): bool {
		$this->sync_context = array(
			'user_id' => $user->ID,
			'payload' => $this->sync_service->build_context( $user, $event, $inactive ),
		);

		try {
			return (bool) $callback( $user );
		} finally {
			$this->sync_context = array();
		}
	}

	/**
	 * Return the active sync context for a specific user.
	 *
	 * @param int $user_id User ID.
	 * @return array<string, mixed>
	 */
	private function get_context_for_user( int $user_id ): array {
		if ( empty( $this->sync_context['user_id'] ) || (int) $this->sync_context['user_id'] !== $user_id ) {
			return array();
		}

		return (array) $this->sync_context['payload'];
	}

	/**
	 * Look up the address on each list.
	 *
	 * Lists where the address is missing, or where Mailchimp cannot tell, are left out. A sync skips
	 * those lists rather than risk re-subscribing someone.
	 *
	 * @param array<int, string> $list_ids Mailchimp list IDs.
	 * @param string             $email    Subscriber email address.
	 * @return array<int|string, object> Mailchimp members keyed by list ID.
	 */
	private function find_members( array $list_ids, string $email ): array {
		$members = array();

		foreach ( $list_ids as $list_id ) {
			try {
				$members[ $list_id ] = $this->get_api()->get_list_member( $list_id, $email );
			} catch ( \MC4WP_API_Resource_Not_Found_Exception $e ) {
				continue;
			} catch ( \MC4WP_API_Exception $e ) {
				$this->get_log()->error( sprintf( '%s > Could not look up the subscriber, Mailchimp API error: %s', $this->name, $e->getMessage() ) );
			}
		}

		return $members;
	}

	/**
	 * Collect the outdated automatic tags of the given Mailchimp members.
	 *
	 * @param array<int|string, object> $members      Mailchimp members.
	 * @param array<int, string>        $current_tags Tags that describe the current state.
	 * @return array<int, string>
	 */
	private function find_stale_tags( array $members, array $current_tags ): array {
		$member_tags = array();

		// Mailchimp returns at most 50 tags here. Tags beyond that are not removed.
		foreach ( $members as $member ) {
			$member_tags = array_merge( $member_tags, array_column( (array) ( $member->tags ?? array() ), 'name' ) );
		}

		return SyncPayloadBuilder::find_stale_tags( $member_tags, $current_tags );
	}

	/**
	 * Check that the user opted in with their current email address.
	 *
	 * @param \WP_User $user WordPress user.
	 * @return bool
	 */
	private function has_consent( \WP_User $user ): bool {
		return '' !== $user->user_email && get_user_meta( $user->ID, self::CONSENT_META_KEY, true ) === $user->user_email;
	}
}
