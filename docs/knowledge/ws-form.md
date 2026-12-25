# WS Form Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/ws-form`
- Local source in `resources/plugins/mailchimp-for-wp/integrations/ninja-forms`
- Context7 lookup for the WS Form knowledgebase on April 13, 2026

The local plugin source is the primary authority. Context7 did not return the specific builder-extension pages needed for custom field and action registration, so the implementation design relies mainly on source inspection.

## Target Architecture

WS Form should follow the same broad pattern as MC4WP’s Ninja Forms integration:

1. Register a real builder-visible Mailchimp opt-in field.
2. Register a separate Mailchimp action in the WS Form action sidebar.
3. Let that action emit a plugin-local subscribe hook.
4. Let the SPMC4WP runtime `ws-form` integration consume that hook and call the MC4WP subscribe flow.

This intentionally replaces the earlier synthetic render-hook approach because that design does not create a normal WS Form field that authors can manage in the builder.

## Verified WS Form Extension Points

### Field registration

- Source: `resources/plugins/ws-form/includes/class-ws-form-config.php`
- Hook: `wsf_config_field_types`
- Purpose: add or modify builder field types

This is the correct extension point for introducing a custom Mailchimp field type into the WS Form editor.

### Meta key registration

- Source: `resources/plugins/ws-form/includes/class-ws-form-config.php`
- Hook: `wsf_config_meta_keys`
- Purpose: add builder settings, action settings, and custom data-grid definitions

This is required for both the Mailchimp field settings and the Mailchimp action settings.

### Action registration

- Source: `resources/plugins/ws-form/includes/core/class-ws-form-action.php`
- Pattern: extend `WS_Form_Action`, add `wsf_config_meta_keys` in the constructor, and call `parent::register( $this )` on `init`

This is the correct mechanism for adding a custom action into the WS Form action sidebar.

## Builder Field Shape

WS Form’s checkbox field is defined in `resources/plugins/ws-form/includes/class-ws-form-config.php`.

The important traits to reuse are:

- `type = checkbox`
- `submit_array = true`
- `data_source = array( 'type' => 'data_grid', 'id' => ... )`
- checkbox rows render from a data-grid meta key
- `default_value_checkbox` controls prechecked rows

For a Mailchimp opt-in field, the practical builder-native shape is:

- custom field type key such as `spmc4wp_mailchimp_optin`
- placed in the existing `choice` group
- backed by a custom data-grid meta key with one default row
- default row label `Sign me up for the newsletter!`

This lets the field behave like a native WS Form checkbox while remaining distinguishable from generic checkbox fields in action config.

## Action Shape

The closest reference is `resources/plugins/mailchimp-for-wp/integrations/ninja-forms/class-action.php`.

For WS Form, the equivalent action should expose:

- audience / list selection
- opt-in field selection
- email field selection
- double opt-in
- update existing subscribers
- merge-field mapping

WS Form action config is stored under action-specific meta keys such as:

- `action_<action_id>_list`
- `action_<action_id>_field_optin`
- `action_<action_id>_field_email`
- `action_<action_id>_field_mapping`

At submit time, the action can read values from the `WS_Form_Submit` object and emit a stable plugin-local hook.

## Submission and Payload Notes

WS Form submission metadata is stored under keys like `field_<id>`.

Useful APIs:

- `WS_Form_Action::get_submit_value( $submit, 'field_<id>' )`
- `WS_Form_Submit::find_field_value( 'email' )`
- `WS_Form_Submit::find_field_value( 'first_name' )`
- `WS_Form_Submit::find_field_value( 'last_name' )`

Recommended payload strategy:

1. Use explicit action mappings first.
2. Use semantic `find_field_value()` helpers second.
3. Fallback to full-name label heuristics.
4. If only email exists, derive `NAME` and `FNAME` from the email local part.

The normalized output should continue to contain:

- `EMAIL`
- `NAME`
- `FNAME`
- `LNAME`

## Comparison With Ninja Forms Reference

The MC4WP Ninja Forms integration uses:

- a dedicated `mc4wp_optin` field type
- a dedicated Mailchimp action
- `do_action( 'mc4wp_integration_ninja_forms_subscribe', ... )`
- a runtime integration class that temporarily sets action-specific MC4WP options before calling `subscribe()`

The WS Form implementation should mirror that structure as closely as WS Form allows:

- custom field type instead of synthetic render injection
- custom action instead of generic post-submit hooks
- `mc4wp_integration_ws_form_subscribe` as the plugin-local handoff
- runtime integration listening to that action hook and performing the subscribe call

## Risks and Constraints

- WS Form action and builder config are source-driven APIs and less clearly documented publicly than the submit hooks.
- Dynamic Mailchimp merge-field discovery for the action sidebar is possible, but the core requirement is satisfied as long as action-side field mapping is stored in normal WS Form action meta.
- The earlier `wsf_pre_render` and hidden-field bridge approach should not remain the primary path because it does not create a builder-managed field.

## Verified against WS Form LITE 1.12.27 (live, December 25, 2026)

- A repeater row using the `ws_form_field_edit` control is saved under the key `ws_form_field`.
- The custom data grid `default` must be assigned whole. A recursive merge keeps the checkbox field's three default rows.
- The integration is registered as always enabled, like MC4WP's Ninja Forms. The form action is the opt-in switch.
- MC4WP 4.15 queues integration subscribes through WP-Cron or Action Scheduler, so the API call is not made during the submit request.
