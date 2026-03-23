# MC4WP Knowledge Base

## Scope

This document is based on the source currently in:

- `resources/plugins/mailchimp-for-wp`
- Plugin header version: `4.12.0`

Only hooks, APIs, and flows verified in source are included here. Historical items mentioned only in changelogs are intentionally excluded unless they still exist in code.

## Overview

MC4WP ("Mailchimp for WordPress") is a WordPress plugin that collects subscriber data and sends it to Mailchimp. It supports two main entry points:

- Native MC4WP forms stored as a custom post type (`mc4wp-form`)
- Integrations with third-party forms and user flows such as Contact Form 7, WooCommerce, BuddyPress, WPForms, Gravity Forms, Ninja Forms, WordPress comments, and others

At a high level, the plugin does five things:

1. Renders forms or opt-in checkboxes.
2. Collects and sanitizes request data.
3. Maps submitted fields to Mailchimp member fields, interests, tags, and marketing permissions.
4. Sends synchronous requests to Mailchimp's API v3.
5. Exposes filters and actions around rendering, validation, payload building, and post-subscribe events.

## Architecture

### Bootstrap

Main bootstrap lives in `mailchimp-for-wp.php`.

- Runs on `plugins_loaded` at priority `8`
- Defines `MC4WP_VERSION`, `MC4WP_PLUGIN_DIR`, and `MC4WP_PLUGIN_FILE`
- Loads `autoload.php`, `includes/default-actions.php`, and `includes/default-filters.php`
- Instantiates and registers:
  - `forms` service as `MC4WP_Form_Manager`
  - `integrations` service as `MC4WP_Integration_Manager`
  - `api` service as `mc4wp_get_api_v3`
  - `log` service as `mc4wp_get_debug_log`
- Loads admin-only classes when `is_admin()`
- Boots built-in integrations from `integrations/bootstrap.php`

### Service Container

`mc4wp()` returns an `MC4WP_Container` instance.

- `mc4wp('forms')` -> form manager
- `mc4wp('integrations')` -> integration manager
- `mc4wp('api')` -> `MC4WP_API_V3`
- `mc4wp('log')` -> `MC4WP_Debug_Log`

The container is accessible, but much of the internal system is marked `@ignore` or effectively internal. Prefer public helper functions and hooks over reaching into services directly.

### Major Subsystems

| Area | Key files/classes | Responsibility |
| --- | --- | --- |
| Bootstrap | `mailchimp-for-wp.php`, `autoload.php` | Plugin startup and service wiring |
| Global helpers | `includes/functions.php` | Options, API access, logging, request helpers, shared utilities |
| Forms | `includes/forms/*` | Form storage, rendering, submission handling, assets, shortcode/block/widget support |
| Mailchimp transport | `includes/class-mailchimp.php`, `includes/api/*` | Higher-level subscribe logic plus low-level Mailchimp API client |
| Mapping | `includes/class-list-data-mapper.php`, `includes/class-mailchimp-subscriber.php` | Convert request data into Mailchimp member payloads |
| Integrations | `includes/integrations/*`, `integrations/*` | Checkbox integrations and third-party form/user flow hooks |
| Admin | `includes/admin/*`, `includes/views/*` | Settings pages, tools, admin assets, migrations |

### Data Storage

- General plugin settings: option `mc4wp`
- Integration settings: option `mc4wp_integrations`
- Default form ID: option `mc4wp_default_form_id`
- Forms: custom post type `mc4wp-form`
- Form settings: post meta `_mc4wp_settings`
- Form messages: post meta keys like `text_subscribed`, `text_error`, etc.

### Caching and Scheduled Refresh

`MC4WP_MailChimp` caches Mailchimp metadata in transients:

- `mc4wp_mailchimp_lists`
- `mc4wp_list_{list_id}_mf` for merge fields
- `mc4wp_list_{list_id}_ic` for interest categories
- `mc4wp_list_{list_id}_mp` for marketing permissions

On activation, the plugin schedules the daily action `mc4wp_refresh_mailchimp_lists`. That action is wired in `includes/default-actions.php` to `mc4wp_refresh_mailchimp_lists()`.

## Core Classes and Flow

### Core classes

| Class | Role |
| --- | --- |
| `MC4WP_Form_Manager` | Registers form CPT, shortcode, block, widget, REST endpoint, assets, and submission listener |
| `MC4WP_Form` | Represents a form instance, loads settings/messages, parses request data, validates, exposes form config |
| `MC4WP_Form_Element` | Generates final `<form>` HTML, hidden fields, response markup, and element attributes |
| `MC4WP_Form_Listener` | Detects submitted forms on `init`, validates, subscribes, logs, fires hooks, and redirects if needed |
| `MC4WP_Form_Output_Manager` | Renders forms via shortcode/PHP/block |
| `MC4WP_Form_Asset_Manager` | Loads form CSS/JS and exposes the front-end JS event API |
| `MC4WP_List_Data_Mapper` | Maps normalized form/integration data to per-list `MC4WP_MailChimp_Subscriber` payloads |
| `MC4WP_MailChimp_Subscriber` | Value object for Mailchimp member payloads |
| `MC4WP_MailChimp` | High-level Mailchimp operations: subscribe, unsubscribe, list metadata lookup, caches |
| `MC4WP_API_V3` | WordPress-side wrapper around Mailchimp API v3 resources |
| `MC4WP_API_V3_Client` | Low-level HTTP client using `wp_remote_request()` |
| `MC4WP_Integration_Manager` | Registers integration fixtures and initializes enabled integrations |
| `MC4WP_Integration` | Base class for third-party opt-in integrations |
| `MC4WP_User_Integration` | Shared base for integrations built from `WP_User` data |

### Built-in integration slugs

Registered in `integrations/bootstrap.php`:

- `wp-comment-form`
- `wp-registration-form`
- `buddypress`
- `easy-digital-downloads`
- `contact-form-7`
- `events-manager`
- `memberpress`
- `peepso`
- `affiliatewp`
- `give`
- `simple-basic-contact-form`
- `custom`
- `woocommerce`
- `prosopo-procaptcha`
- `wpforms`
- `gravity-forms`
- `ninja-forms`

## How Forms Work

### Form definition

Each MC4WP form is a `mc4wp-form` post.

- Form HTML lives in `post_content`
- Form settings are loaded from `_mc4wp_settings`
- Form messages are loaded from `text_*` meta with defaults from `config/default-form-messages.php`

Default form settings include:

- `lists`
- `double_optin`
- `update_existing`
- `replace_interests`
- `hide_after_success`
- `redirect`
- `required_fields`
- `subscriber_tags`
- `remove_subscriber_tags`
- `email_typo_check`

### Rendering

Forms can be rendered through:

- Shortcode: `[mc4wp_form]`
- Gutenberg block: `mailchimp-for-wp/form`
- Widget: `MC4WP_Form_Widget`
- PHP: `mc4wp_show_form()`

`MC4WP_Form_Output_Manager` resolves the form, builds a `MC4WP_Form_Element`, and outputs the generated HTML.

### Hidden fields injected into rendered forms

`MC4WP_Form_Element` injects hidden/internal fields at render time:

- `_mc4wp_honeypot`
- `_mc4wp_timestamp`
- `_mc4wp_form_id`
- `_mc4wp_form_element_id`
- Optional `_mc4wp_lists` if lists are overridden at render time
- Optional `_mc4wp_email_type` if email type is overridden at render time

### Dynamic content tags in forms

Global tags come from `MC4WP_Dynamic_Content_Tags`:

- `{cookie}`
- `{email}`
- `{current_url}`
- `{current_path}`
- `{date}`
- `{time}`
- `{language}`
- `{ip}`
- `{user}`
- `{post}`

Form-specific tags come from `MC4WP_Form_Tags`:

- `{response}`
- `{data key='...' default='...'}`
- `{subscriber_count}`

## Internal Flow: Form -> Processing -> Mailchimp

1. A form is rendered by shortcode, block, widget, or `mc4wp_show_form()`.
2. `MC4WP_Form_Element` outputs the form HTML plus MC4WP hidden fields.
3. A standard POST hits WordPress.
4. On `init`, `MC4WP_Form_Listener::action_init()` checks for `_mc4wp_form_id`.
5. The form instance is loaded with `mc4wp_get_form()`.
6. Request data is sanitized via `mc4wp_sanitize_deep()` and `stripslashes_deep()`.
7. `MC4WP_Form::handle_request()`:
   - stores raw data
   - strips `_`-prefixed fields from payload data
   - uppercases payload keys
   - applies runtime config overrides from `_mc4wp_lists`, `_mc4wp_action`, `_mc4wp_form_element_id`, and `_mc4wp_email_type`
8. `MC4WP_Form::validate()` checks:
   - at least one list selected
   - anti-spam user agent
   - timestamp window
   - honeypot emptiness
   - valid email
   - required fields
9. If validation passes and action is `subscribe`, `MC4WP_Form_Listener::process_subscribe_form()` runs.
10. Form data is normalized via `MC4WP_Form::get_data()` and `mc4wp_form_data`.
11. `MC4WP_List_Data_Mapper` builds one `MC4WP_MailChimp_Subscriber` object per target list.
12. Each subscriber object is enriched with:
   - `status` from `double_optin`
   - `email_type`
   - `ip_signup`
   - form-configured tags from `subscriber_tags` and `remove_subscriber_tags`
13. Final payload objects pass through:
   - `mc4wp_subscriber_data`
   - `mc4wp_form_subscriber_data`
14. `MC4WP_MailChimp::list_subscribe()` sends the Mailchimp request.
15. Success/failure notices are added to the form.
16. Actions fire for API errors, success, updates, and final response.
17. If the request does not ask for JSON and the form has a redirect URL, the listener redirects on success.

## How Subscription Is Triggered

### Native MC4WP forms

Subscription is triggered by the presence of `_mc4wp_form_id` in the incoming POST. There is no custom AJAX submit path in core. The default flow is server-side POST handling on `init`.

### REST endpoint

`MC4WP_Form_Manager` registers:

- `POST /wp-json/mc4wp/v1/form`

This endpoint does not implement a separate submission pipeline. It relies on the normal listener having already processed the request during WordPress bootstrap, then returns:

- `200` with `true` on success
- `400` with the first form error on failure
- `404` if no submitted MC4WP form was found in the current request

### Third-party integrations

Each integration subclass hooks into its host plugin or WordPress event system, gathers data, and eventually calls the base `MC4WP_Integration::subscribe()` method.

Examples:

- Contact Form 7 hooks `wpcf7_mail_sent`
- WP comment integration hooks `comment_post`
- WooCommerce hooks order-processed events
- WPForms hooks `wpforms_process`
- Ninja Forms uses an intermediate action `mc4wp_integration_ninja_forms_subscribe`

## How Data Is Sent to Mailchimp

### Payload mapping

`MC4WP_List_Data_Mapper` converts normalized data into a per-list payload.

Supported payload areas:

- `email_address` from `EMAIL`
- `merge_fields` based on actual Mailchimp merge fields for the selected list
- `interests` from `INTERESTS`
- `marketing_permissions` from `MARKETING_PERMISSIONS`
- `language` from `MC_LANGUAGE`

Important details:

- Merge fields are looked up from Mailchimp per list, then only matching submitted keys are included.
- Interest mapping supports:
  - direct interest IDs
  - interest IDs inside category arrays
  - interest names inside category arrays
- Marketing permissions are matched by ID or text.
- Field values are formatted through `MC4WP_Field_Formatter` and `mc4wp_format_field_value`.

### Mailchimp subscribe logic

`MC4WP_MailChimp::list_subscribe()` is the main transport method.

Behavior:

- Checks if the subscriber already exists on the list.
- If already subscribed and `update_existing` is false:
  - sets error code `214`
  - returns failure
- If already subscribed and `update_existing` is true:
  - keeps status as `subscribed`
  - merges or replaces interests depending on `replace_interests`
- If the existing subscriber is `pending` and the new request is also `pending`:
  - temporarily sets the member to `unsubscribed`
  - then resubmits, which forces a new double opt-in email
- Creates a new member with `add_new_list_member()` or updates an existing one with `update_list_member()`
- Sends tags in a separate Mailchimp tags API call after member create/update

### HTTP layer

`MC4WP_API_V3_Client`:

- Builds the Mailchimp data center URL from the API key suffix
- Uses Basic Auth with username `mc4wp`
- Sends requests via `wp_remote_request()`
- Applies `mc4wp_use_sslverify` and `mc4wp_http_request_args`
- Throws typed exceptions for connection errors, 404s, and generic API errors

## Integrations Architecture

### Manager and registration

`MC4WP_Integration_Manager` holds `MC4WP_Integration_Fixture` objects, not raw integration instances.

Flow:

1. Integrations are registered through `mc4wp_register_integration()`.
2. Each registration stores slug, class, enabled state, and options.
3. On `after_setup_theme`, enabled and installed integrations are loaded and initialized.

### Base integration contract

`MC4WP_Integration` is the main extension base class.

Key responsibilities:

- Parse and merge integration options
- Render checkbox HTML
- Resolve selected lists
- Gather raw request data
- Build Mailchimp payloads through the same mapper used by forms
- Send subscription requests
- Log outcomes
- Fire integration-specific hooks

### Generic "custom" integration

`MC4WP_Custom_Integration` exists for generic third-party forms.

What it does:

- Watches for a truthy `mc4wp-subscribe` field on `init`
- Rejects bot-like user agents
- Rejects requests without a referrer
- Rejects requests whose referrer does not contain the site hostname
- Uses `MC4WP_Field_Guesser` to infer `EMAIL`, `NAME`, `FNAME`, and `LNAME`
- Supports explicitly namespaced fields with the prefix `mc4wp-`

That makes it useful when a third-party form cannot support a full custom integration class but can submit fields alongside the MC4WP trigger field.

## Public API

### Public PHP helpers

| API | Purpose |
| --- | --- |
| `mc4wp_get_options()` / `mc4wp_get_settings()` | Read general settings |
| `mc4wp_get_api_key()` | Read API key, preferring `MC4WP_API_KEY` constant |
| `mc4wp_get_api_v3()` | Get `MC4WP_API_V3` instance |
| `mc4wp_get_debug_log()` | Get debug log instance |
| `mc4wp_get_form($id)` | Get a form instance |
| `mc4wp_get_forms($args)` | Query form instances |
| `mc4wp_show_form($id, $config, $echo)` | Render a form |
| `mc4wp_get_submitted_form()` | Access the currently submitted form, if any |
| `mc4wp_get_integrations()` | Get registered integration fixtures |
| `mc4wp_get_integration($slug)` | Load a specific integration |
| `mc4wp_register_integration($slug, $class, $always_enabled)` | Register an integration |
| `mc4wp_deregister_integration($slug)` | Deregister an integration |
| `mc4wp_refresh_mailchimp_lists()` | Refresh cached Mailchimp lists and related metadata |
| `mc4wp_get_edit_form_url()` / `mc4wp_get_add_form_url()` | Admin convenience URLs |

### API wrapper classes

`MC4WP_API_V3` is a real public surface if deeper Mailchimp access is needed. Verified methods include:

- `is_connected()`
- `get_list()`
- `get_lists()`
- `get_list_merge_fields()`
- `get_list_interest_categories()`
- `get_list_interest_category_interests()`
- `get_list_member()`
- `get_list_members()`
- `add_new_list_member()`
- `add_list_member()`
- `update_list_member()`
- `delete_list_member()`
- `get_list_member_tags()`
- `update_list_member_tags()`
- several ecommerce-related methods

Use this only when the hook-based pipeline is not enough. For normal form and integration behavior, the higher-level MC4WP hooks are the safer extension point.

### Front-end JavaScript API

When form scripts load, MC4WP exposes `window.mc4wp.forms`.

Verified methods:

- `get(id)`
- `getByElement(element)`
- `on(event, callback)`
- `trigger(event, args)`

Verified form object methods:

- `setData(data)`
- `getData()`
- `getSerializedData()`
- `setResponse(html)`
- `reset()`

Verified emitted events:

- `submit`
- `started`
- `change`
- `submitted`
- `success`
- `error`
- `subscribed`
- `updated_subscriber`

Events are emitted both globally and in a form-specific namespace of `formId.event`.

## Important Hooks

The lists below contain verified plugin-defined hooks that are useful for integrations and extensions.

### Form and payload hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `mc4wp_lists` | filter | Global override for selected Mailchimp lists |
| `mc4wp_form_lists` | filter | Override selected lists for form submissions only |
| `mc4wp_form_settings` | filter | Adjust loaded form settings |
| `mc4wp_form_messages` | filter | Adjust default form messages |
| `mc4wp_form_redirect_url` | filter | Override post-success redirect URL |
| `mc4wp_form_errors` | filter | Add or change validation errors |
| `mc4wp_form_ignored_field_names` | filter | Ignore additional submitted field names |
| `mc4wp_form_required_fields` | filter | Override required fields |
| `mc4wp_form_data` | filter | Modify normalized form data before mapping |
| `mc4wp_subscriber_data` | filter | Modify final subscriber object for both forms and integrations |
| `mc4wp_form_subscriber_data` | filter | Modify final subscriber object for forms only |
| `mc4wp_form_content` | filter | Modify visible form HTML content |
| `mc4wp_form_response_html` | filter | Modify rendered response markup |
| `mc4wp_form_response_position` | filter | Move response block before or after fields |
| `mc4wp_form_before_fields` | filter | Inject HTML before visible fields |
| `mc4wp_form_after_fields` | filter | Inject HTML after visible fields |
| `mc4wp_form_action` | filter | Override `<form action="">` attribute |
| `mc4wp_form_element_attributes` | filter | Override form element attributes |
| `mc4wp_form_css_classes` | filter | Override form CSS classes |
| `mc4wp_form_stylesheets` | filter | Control which built-in stylesheets load |
| `mc4wp_load_form_stylesheets` | action | Runs after form styles are enqueued |
| `mc4wp_load_form_scripts` | filter/action | Used both to allow/disable script loading and as a server-side hook during script enqueue/output |
| `mc4wp_form_auto_scroll` | filter | Control post-submit auto-scroll behavior |
| `mc4wp_email_typo_checker_domains` | filter | Control typo-check domain list |
| `mc4wp_output_form` | action | Runs immediately before a form is output |
| `mc4wp_form_api_error` | action | Fires when Mailchimp API returns an error during form subscribe |
| `mc4wp_form_added_subscriber` | action | Fires when a form creates a new Mailchimp subscriber |
| `mc4wp_form_updated_subscriber` | action | Fires when a form updates an existing subscriber |
| `mc4wp_form_subscribed` | action | Fires after form subscribe/update succeeds |
| `mc4wp_form_success` | action | Fires after a form submission finishes without errors |
| `mc4wp_form_error` | action | Fires after a form submission finishes with errors |
| `mc4wp_form_error_{$error}` | action | Error-specific form hook |
| `mc4wp_form_respond` | action | Final hook before response/redirect handling |

### Integration hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `mc4wp_integration_options` | filter | Override all integration options before they are read |
| `mc4wp_integration_{$slug}_options` | filter | Override options for one integration |
| `mc4wp_integration_checkbox_label` | filter | Modify checkbox label for integrations |
| `mc4wp_integration_checkbox_attributes` | filter | Modify checkbox attributes for integrations |
| `mc4wp_integration_{$slug}_checkbox_attributes` | filter | Modify checkbox attributes for one integration |
| `mc4wp_integration_show_checkbox` | filter | Decide whether to show an integration checkbox |
| `mc4wp_integration_before_checkbox_wrapper` | action | Output before generic checkbox wrapper |
| `mc4wp_integration_{$slug}_before_checkbox_wrapper` | action | Output before one integration's checkbox wrapper |
| `mc4wp_integration_after_checkbox_wrapper` | action | Output after generic checkbox wrapper |
| `mc4wp_integration_{$slug}_after_checkbox_wrapper` | action | Output after one integration's checkbox wrapper |
| `mc4wp_integration_lists` | filter | Override selected lists for integrations |
| `mc4wp_integration_{$slug}_lists` | filter | Override selected lists for one integration |
| `mc4wp_integration_data` | filter | Modify normalized integration data before mapping |
| `mc4wp_integration_{$slug}_data` | filter | Modify data for one integration |
| `mc4wp_integration_subscriber_data` | filter | Modify final subscriber object for integrations |
| `mc4wp_integration_{$slug}_subscriber_data` | filter | Modify subscriber object for one integration |
| `mc4wp_integration_subscribed` | action | Fires after an integration subscribe succeeds |
| `mc4wp_integration_user_data` | filter | Adjust `WP_User`-derived data for user-based integrations |
| `mc4wp_integration_buddypress_should_subscribe` | filter | Allow BuddyPress-related plugins to defer or block subscribe |
| `mc4wp_integration_buddypress_subscribe_user` | action | Trigger BuddyPress subscription later |
| `mc4wp_integration_ninja_forms_subscribe` | action | Intermediate hook used by Ninja Forms integration |
| `mc4wp_integration_gravity-forms_options` | filter | Adjust Gravity Forms checkbox label/precheck options |

### Global, transport, and admin hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `mc4wp_settings` | filter | Modify general settings after defaults are merged |
| `mc4wp_email_type` | filter | Override email type (`html` or `text`) |
| `mc4wp_debug_log_file` | filter | Override debug log file path |
| `mc4wp_debug_log_level` | filter | Override minimum debug log level |
| `mc4wp_debug_log_message` | filter | Rewrite or suppress log messages |
| `mc4wp_use_sslverify` | filter | Control SSL verification on Mailchimp requests |
| `mc4wp_http_request_args` | filter | Modify HTTP args for Mailchimp API requests |
| `mc4wp_format_field_value` | filter | Adjust formatted Mailchimp field values |
| `mc4wp_lists_count_cache_time` | filter | Override Mailchimp lists cache TTL |
| `mc4wp_subscriber_count` | filter | Override computed subscriber count |
| `mc4wp_admin_required_capability` | filter | Change required admin capability |
| `mc4wp_admin_menu_items` | filter | Add/remove MC4WP admin menu items |
| `mc4wp_save_settings` | action | Fires before general settings are saved |
| `mc4wp_admin_enqueue_assets` | action | Enqueue custom assets on MC4WP admin pages |
| `mc4wp_admin_{$action}` | action | Handle `_mc4wp_action` admin requests |
| `mc4wp_dashboard_setup` | action | Register MC4WP dashboard widgets |
| `mc4wp_save_form` | action | Fires after a form is updated |
| `mc4wp_form_sanitized_data` | filter | Adjust sanitized form admin data before saving |

### Admin layout hooks

These are useful for add-ons that need to extend MC4WP's admin UI:

- `mc4wp_admin_before_other_settings`
- `mc4wp_admin_other_settings`
- `mc4wp_admin_after_general_settings`
- `mc4wp_admin_before_integration_settings`
- `mc4wp_admin_before_{$slug}_integration_settings`
- `mc4wp_admin_after_integration_settings`
- `mc4wp_admin_after_{$slug}_integration_settings`
- `mc4wp_admin_sidebar`
- `mc4wp_admin_footer`
- `mc4wp_admin_edit_form_tabs`
- `mc4wp_admin_edit_form_after_title`
- `mc4wp_admin_edit_form_output_{$tab}_tab`
- `mc4wp_admin_form_before_mailchimp_settings_rows`
- `mc4wp_admin_form_after_mailchimp_settings_rows`
- `mc4wp_admin_form_before_behaviour_settings_rows`
- `mc4wp_admin_form_after_behaviour_settings_rows`
- `mc4wp_admin_form_before_messages_settings_rows`
- `mc4wp_admin_form_after_messages_settings_rows`
- `mc4wp_admin_form_after_appearance_settings_rows`
- `mc4wp_admin_show_forms_page`
- `mc4wp_admin_show_forms_page-{$view}`

## Extension Points for Integrations

### Recommended extension levels

1. Use existing filters/actions if you only need to tweak payloads, lists, rendering, or outcomes.
2. Register a custom integration class if you need to hook into a third-party plugin's lifecycle.
3. Use the generic `custom` integration only when explicit integration code is not possible and field guessing is acceptable.
4. Use `MC4WP_API_V3` directly only when you need Mailchimp endpoints outside the standard subscribe pipeline.

### Best fit hooks by use case

| Use case | Best hook/API |
| --- | --- |
| Change which lists receive a form subscriber | `mc4wp_form_lists` |
| Change which lists receive one integration's subscribers | `mc4wp_integration_{$slug}_lists` |
| Add or transform merge field data for forms | `mc4wp_form_data` |
| Add or transform merge field data for one integration | `mc4wp_integration_{$slug}_data` |
| Modify final Mailchimp member payload | `mc4wp_form_subscriber_data` or `mc4wp_integration_{$slug}_subscriber_data` |
| Validate or block form submissions | `mc4wp_form_errors` |
| React after a successful form submit | `mc4wp_form_subscribed` |
| React after a successful integration subscribe | `mc4wp_integration_subscribed` |
| Add admin settings UI around integrations | `mc4wp_admin_before_integration_settings` / `mc4wp_admin_after_integration_settings` |
| Add new first-class integration | `mc4wp_register_integration()` with a class extending `MC4WP_Integration` |

## How Third-Party Plugins Can Hook Into It

### Option 1: Register a first-class integration

This is the cleanest path when you control the host plugin integration.

Flow:

1. Register a slug/class pair with `mc4wp_register_integration()`.
2. Extend `MC4WP_Integration` or `MC4WP_User_Integration`.
3. In `add_hooks()`, hook into the host plugin's submission or account lifecycle.
4. Gather normalized data shaped like MC4WP expects, with at minimum `EMAIL`.
5. Call the inherited `subscribe($data, $related_object_id)`.

Why this is preferred:

- Reuses list resolution, Mailchimp mapping, logging, double opt-in handling, update-existing behavior, and existing hooks.
- Keeps behavior consistent with core integrations.

### Option 2: Hook existing form pipeline

If the site already uses MC4WP forms, hook the form pipeline instead of creating a new transport.

Common points:

- `mc4wp_form_data`
- `mc4wp_form_lists`
- `mc4wp_form_subscriber_data`
- `mc4wp_form_errors`
- `mc4wp_form_subscribed`

### Option 3: Hook existing integration pipeline

If a built-in integration already handles the source event, narrow your changes to that integration.

Common points:

- `mc4wp_integration_{$slug}_data`
- `mc4wp_integration_{$slug}_lists`
- `mc4wp_integration_{$slug}_subscriber_data`

### Option 4: Front-end JS hooks

For UX enhancements, analytics, or custom behavior after submit, use `window.mc4wp.forms.on(...)`.

Examples of useful events:

- `submit`
- `success`
- `error`
- `subscribed`
- `updated_subscriber`
- `submitted`

## Best Practices for Extending MC4WP

- Prefer hooks and helper functions over internal classes marked `@ignore`.
- Prefer the narrowest hook available:
  - use `mc4wp_form_subscriber_data` instead of `mc4wp_subscriber_data` if you only want forms
  - use `mc4wp_integration_{$slug}_data` instead of `mc4wp_integration_data` if you only want one integration
- If you filter subscriber objects, return a valid `MC4WP_MailChimp_Subscriber` instance. Returning a non-instance causes that list subscription to be skipped.
- If you need to stop or validate a form submission, use `mc4wp_form_errors` instead of bypassing the listener.
- Do not call Mailchimp directly from third-party integrations unless you need behavior outside MC4WP's pipeline. The base integration class already handles mapping, logging, list selection, update-existing logic, and hooks.
- When using the generic custom integration, prefer explicit `mc4wp-` namespaced fields over relying only on guessed names.
- Assume list schema is list-specific. `MC4WP_List_Data_Mapper` fetches actual Mailchimp merge fields and only sends recognized fields for each list.
- Be aware that form tags are form-only. Core integrations do not automatically add form-configured subscriber tags unless you do so through filters.
- Unsubscribe forms are no longer a supported feature in current core. `MC4WP_Form_Listener::process_unsubscribe_form()` now only records an unauthorized error and deprecation notice.
- Some hook names in historical changelogs are not present in the scanned source. Treat the current source as authoritative.

## Practical Takeaways

- The stable extension surface is mostly hooks plus a small set of helper functions.
- Native forms and third-party integrations converge on the same payload mapper and Mailchimp transport.
- The most important hooks for future integrations are:
  - `mc4wp_form_data`
  - `mc4wp_form_lists`
  - `mc4wp_form_subscriber_data`
  - `mc4wp_integration_{$slug}_data`
  - `mc4wp_integration_{$slug}_lists`
  - `mc4wp_integration_{$slug}_subscriber_data`
  - `mc4wp_form_subscribed`
  - `mc4wp_integration_subscribed`
- For a robust custom integration, extend `MC4WP_Integration` and call `subscribe()` instead of rebuilding the Mailchimp request flow yourself.
