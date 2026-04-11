<?php
/**
 * Wishlist Member X MC4WP integration.
 *
 * @package SPMC4WP\Integrations\WishlistMemberX
 */

declare(strict_types=1);

namespace SPMC4WP\Integrations\WishlistMemberX;

/**
 * Handles WishList Member X registrations and lifecycle syncs.
 */
final class Integration extends \MC4WP_User_Integration {
	/**
	 * Consent user meta key.
	 */
	private const CONSENT_META_KEY = '_spmc4wp_wishlist_member_x_optin';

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
	 * Constructor.
	 *
	 * @param string $slug    Integration slug.
	 * @param array  $options MC4WP integration options.
	 */
	public function __construct( $slug, array $options ) {
		parent::__construct( $slug, $options );

		$this->name         = 'WishList Member X';
		$this->description  = 'Subscribes users from WishList Member registrations and syncs lifecycle changes.';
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
		add_filter( 'mc4wp_integration_' . $this->slug . '_subscriber_data', array( $this, 'filter_subscriber_data' ), 10, 2 );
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

		$result = $this->run_with_context(
			$user,
			'registered',
			array(),
			function ( \WP_User $context_user ): bool {
				return parent::subscribe( $this->user_merge_vars( $context_user ), $context_user->ID );
			}
		);

		if ( $result ) {
			update_user_meta( $user->ID, self::CONSENT_META_KEY, 1 );
		}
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

		unset( $context['TAGS'] );

		return array_merge( (array) $data, $context );
	}

	/**
	 * Add Wishlist Member tags to the final Mailchimp subscriber payload.
	 *
	 * @param \MC4WP_MailChimp_Subscriber $subscriber        Subscriber payload.
	 * @param int                         $related_object_id Related user ID.
	 * @return \MC4WP_MailChimp_Subscriber
	 */
	public function filter_subscriber_data( \MC4WP_MailChimp_Subscriber $subscriber, $related_object_id ): \MC4WP_MailChimp_Subscriber {
		$context = $this->get_context_for_user( (int) $related_object_id );
		if ( array() === $context ) {
			return $subscriber;
		}

		$resolved_tags = TagSettings::resolve_tags(
			$this->options,
			(array) ( $context['TAGS'] ?? array() )
		);

		if ( array() === $resolved_tags ) {
			return $subscriber;
		}

		$subscriber->tags = array_values( array_unique( array_merge( (array) $subscriber->tags, $resolved_tags ) ) );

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
		if ( ! $this->has_consent( $user_id ) ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User ) {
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
	 * Check stored user consent for lifecycle sync.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private function has_consent( int $user_id ): bool {
		return ! empty( get_user_meta( $user_id, self::CONSENT_META_KEY, true ) );
	}
}
