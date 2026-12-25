# Everest Forms Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/everest-forms`
- Plugin header version `3.4.4`
- Official Everest Forms docs and developer references reviewed on April 11, 2026

Only hooks, APIs, and behavior verified from source or official docs are included here.

## Current implementation

The integration adds a native Mailchimp field to the Everest Forms builder. The label, list, double opt-in and pre-check are set on the field. No checkbox is added automatically. This section replaces any advice below about injecting or mapping a checkbox.

- `OptinField` extends `EVF_Form_Fields` and is added through `everest_forms_fields`. Field type: `spmc4wp-optin`.
- The settings are read from `$form_data['form_fields'][ $id ]` on `everest_forms_process_complete`.
- Everest Forms does not escape select option labels in the builder, so list names are escaped by the field.

## Overview

Everest Forms is a form builder plugin that stores each form as a custom post type (`everest_form`) with JSON-encoded builder data in `post_content`. Submission processing is handled centrally by `EVF_Form_Task`, which:

1. Loads and validates the target form.
2. Builds a normalized `form_data` structure from the stored JSON.
3. Validates and formats field submissions by field type.
4. Produces a normalized `$form_fields` array keyed by field ID.
5. Saves an entry, sends notifications, and fires completion hooks.

For this integration, the important takeaway is that Everest Forms already exposes a clean post-validation, post-formatting hook surface before and after entry persistence.

## Architecture

### Bootstrap

- Main plugin file: `resources/plugins/everest-forms/everest-forms.php`
- Main class: `EverestForms`
- Singleton accessor: `evf()`
- Core objects are initialized from `includes/class-everest-forms.php`

### Core submission classes

- `EVF_Form_Handler`
  - Reads and creates forms (`everest_form` posts)
  - Supports `content_only` reads so callers can work directly with decoded JSON
- `EVF_Fields`
  - Registers available builder field classes through the `everest_forms_fields` filter
- `EVF_Form_Task`
  - Primary submission pipeline
  - Validates, formats, saves, emails, and fires submission hooks
- `EVF_Form_Fields`
  - Base class for field types
  - Registers builder-preview, display, validation, and formatting hooks per field type

### Form storage model

Forms are stored in `post_content` JSON with keys including:

- `id`
- `form_fields`
- `settings`

Each field typically contains:

- `id`
- `type`
- `label`
- `meta-key`

The `meta-key` is important because Everest Forms uses it as the stable field identifier for integrations and entry meta.

## Submission data flow

Verified from `includes/class-evf-form-task.php`:

1. Everest Forms loads the form and decodes `post_content`.
2. It builds `form_data` via `everest_forms_process_before_form_data`.
3. It exposes raw submission data through:
   - `everest_forms_process_before_filter`
   - `everest_forms_process_before`
   - `everest_forms_process_before_{form_id}`
4. It validates each field through `everest_forms_process_validate_{field_type}`.
5. It formats each field through `everest_forms_process_format_{field_type}`.
6. After formatting, it runs the main addon surface:
   - `everest_forms_process_filter`
   - `everest_forms_process`
   - `everest_forms_process_{form_id}`
   - `everest_forms_process_after_filter`
7. It saves the entry with `entry_save(...)`.
8. It sends notification emails with `entry_email(...)`.
9. It fires completion hooks:
   - `everest_forms_process_complete`
   - `everest_forms_process_complete_{form_id}`

## Normalized submission structure

By the time `everest_forms_process`, `everest_forms_process_after_filter`, or `everest_forms_process_complete` runs, Everest Forms has built a normalized `$form_fields` array.

Each normalized item looks like:

- `id`
- `name`
- `meta_key`
- `type`
- `value`

Important detail:

- The array is keyed by Everest field ID, but the integration-friendly identifier is `meta_key`.
- Checkbox, radio, and select values may be formatted strings or arrays depending on field handling. Any integration should normalize opt-in detection carefully.

The raw `$entry` payload still includes `form_fields` keyed by field ID before normalization.

## Key hooks and extension points

### Submission lifecycle hooks

These are the main integration surfaces:

- `everest_forms_process_before`
- `everest_forms_process_before_{form_id}`
- `everest_forms_process_filter`
- `everest_forms_process`
- `everest_forms_process_{form_id}`
- `everest_forms_process_after_filter`
- `everest_forms_process_complete`
- `everest_forms_process_complete_{form_id}`

Best fit for SPMC4WP:

- `everest_forms_process_complete` is the safest subscription trigger.
- At that point validation is done, fields are formatted, the entry has been saved, and `entry_id` is available.

### Field registration hooks

Verified from `EVF_Fields` and `EVF_Form_Fields`:

- `everest_forms_fields`
  - Register additional builder field classes
- `everest_forms_builder_fields_options_{type}`
  - Render builder options UI for a field type
- `everest_forms_builder_fields_preview_{type}`
  - Render builder preview for a field type
- `everest_forms_display_field_{type}`
  - Render a field on the frontend
- `everest_forms_process_validate_{type}`
  - Validate a field submission
- `everest_forms_process_format_{type}`
  - Format a field submission
- `everest_forms_field_properties_{type}`
  - Alter generated HTML field properties before render

### Builder and settings extension hooks

Useful if we ever need deeper builder integration:

- `everest_forms_builder_tabs_array`
- `everest_forms_builder_sidebar_{slug}`
- `everest_forms_builder_content_{slug}`
- `everest_forms_inline_integrations_settings`
- `everest_forms_settings_connections_{slug}`

For this project, these appear unnecessary unless we choose to build a first-class Everest Forms addon UI inside their builder. The simpler and safer path is to reuse a normal Everest checkbox field plus our own global SPMC4WP settings.

## Public helper functions relevant to integration

Verified from `includes/evf-core-functions.php`:

- `evf_get_form_fields( $form, $whitelist = array() )`
  - Returns real posting fields from a form
- `evf_get_form_data_by_meta_key( $form_id, $meta_key, $fields = array() )`
  - Returns the label for a field meta key
- `evf_get_field_type_by_meta_key( $form_id, $meta_key )`
  - Returns the field type for a field meta key
- `evf_get_all_email_fields_by_form_id( $form_id )`
  - Returns email-field meta keys and labels
- `evf_get_all_form_fields_by_form_id( $form_id )`
  - Returns all meta-key => label mappings
- `evf()->form->get( $form_id, array( 'content_only' => true ) )`
  - Returns decoded form JSON

These helpers are enough to inspect forms safely without querying Everest Forms tables directly.

## Meta key behavior

Meta keys are central to integration stability.

Verified in source and official docs:

- Fields have editable `meta-key` values.
- Meta keys are expected to be unique within a form.
- Changing a meta key can break integrations and historical entry lookups.
- Official docs explicitly warn that changing a meta key can break existing integrations and disconnect previous entry data.

Implication for SPMC4WP:

- If we depend on a checkbox field, we should depend on its `meta_key`, not the label text.
- A predictable key like `_mc4wp_subscribe_everest_forms` would be ideal if Everest Forms accepts it.
- We need to verify whether their meta-key UI permits a leading underscore. The official docs say meta keys should begin with a letter, while source-side sanitization uses `sanitize_key()` in some save paths. That mismatch is a risk and should be tested before assuming the underscore-prefixed key can live inside Everest Forms builder data.

## Existing Mailchimp capability in Everest Forms

Official Everest Forms docs already describe a native Mailchimp connection flow:

- Connect Mailchimp under Everest Forms settings.
- Add a normal checkbox field to the form.
- Use conditional logic on the Mailchimp connection so users are only subscribed when the checkbox is checked.

Implications:

- Everest Forms already has its own Mailchimp addon/product path.
- SPMC4WP must coexist cleanly with sites that do not use that addon.
- We should guard against double-subscribe behavior if both native Mailchimp integration and SPMC4WP are enabled on the same form.

## Recommended integration shape for SPMC4WP

Based on verified hooks and current SPMC4WP architecture, the safest approach is:

1. Do not register a custom Everest Forms field type.
2. Ask users to add a normal Everest checkbox field to the form.
3. Store a per-form mapping in SPMC4WP settings for:
   - Everest form ID
   - checkbox field meta key
   - email field selection or auto-detection
4. Subscribe on `everest_forms_process_complete`.
5. Build the MC4WP payload from the normalized `$form_fields` array using `meta_key`.

Why this is the best fit:

- It avoids modifying Everest builder internals.
- It works with validated and formatted submission data.
- It avoids relying on raw `$_POST`.
- It keeps SPMC4WP aligned with the plugin’s existing integration style.

## Risks and gotchas

### 1. Meta-key naming constraints

The project-level convention wants checkbox field names like `_mc4wp_subscribe_<slug>`, but Everest Forms meta-key guidance says keys should begin with a letter. This is the biggest compatibility risk and needs real verification during implementation.

### 2. Checkbox value shape

Everest checkbox fields submit values as arrays at input level and may be formatted into strings later. Opt-in detection must not assume a strict boolean.

### 3. Multiple email fields

Everest Forms supports multiple email fields. We should not guess blindly if more than one exists.

### 4. Native Mailchimp addon conflict

If the official Everest Forms Mailchimp addon is active on the same form, double subscription is possible unless we explicitly document or guard against it.

### 5. Form-specific hooks vs global hooks

Global hooks are sufficient, but form-specific variants such as `everest_forms_process_complete_{form_id}` exist. Using the global hook with early returns is simpler and matches SPMC4WP’s existing modular style.

## Implementation notes for later approval

When implementation is approved, these source-backed assumptions should be validated with tests:

- `is_installed()` should detect Everest Forms via `class_exists( 'EverestForms' )` or `function_exists( 'evf' )`.
- Submission hook should use `everest_forms_process_complete`.
- Payload builder should consume normalized `$form_fields`.
- Email resolution should prefer explicit mapping, then fall back to a single detected email field from `evf_get_all_email_fields_by_form_id()`.
- Opt-in detection should use the configured checkbox `meta_key`, not field label text.

## Sources

- Local source:
  - `resources/plugins/everest-forms/everest-forms.php`
  - `resources/plugins/everest-forms/includes/class-everest-forms.php`
  - `resources/plugins/everest-forms/includes/class-evf-fields.php`
  - `resources/plugins/everest-forms/includes/abstracts/class-evf-form-fields.php`
  - `resources/plugins/everest-forms/includes/class-evf-form-task.php`
  - `resources/plugins/everest-forms/includes/evf-core-functions.php`
  - `resources/plugins/everest-forms/includes/fields/class-evf-field-checkbox.php`
- Official docs:
  - https://docs.everestforms.net/docs/how-to-edit-meta-key-of-the-form-fields/
  - https://docs.everestforms.net/docs/how-to-add-a-mailchimp-subscribe-checkbox/
  - https://developer.everestforms.net/reference/hooks/
