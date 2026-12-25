# Formidable Forms Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/formidable`
- Plugin header version `6.29`
- Official Formidable developer docs reviewed on April 11, 2026 via Context7

Only hooks, APIs, and behavior verified from source or official docs are included here.

## Current implementation

The integration adds a native Mailchimp field to the Formidable builder. The label, list, double opt-in and pre-check are set on the field. No checkbox is added automatically. This section replaces any advice below about injecting or mapping a checkbox.

- `OptinField` extends `FrmFieldType`. Field type: `spmc4wp_optin`. Hooks: `frm_available_fields`, `frm_get_field_type_class`, `frm_get_default_value`, `frm_after_create_entry`.
- The settings are read from `$field->field_options`. They are only saved when `extra_field_opts()` declares them.
- The field heading is hidden with the `label` option set to `none`, because the checkbox has its own label.

## Overview

Formidable Forms is a WordPress form builder that stores:

- forms in `frm_forms`
- fields in `frm_fields`
- entries in `frm_items`
- entry meta in `frm_item_metas`
- automation/integration actions as the `frm_form_actions` post type

The core submission flow is:

1. The frontend form posts standard WordPress form data plus `item_meta[...]` field values.
2. Formidable validates and sanitizes entry input.
3. `FrmEntry::create_entry()` inserts the entry row and entry meta rows.
4. `frm_after_create_entry` fires.
5. Formidable's own action system runs on that hook through `FrmFormActionsController::trigger_create_actions()`.

For SPMC4WP, the important point is that Formidable already gives us a stable post-save hook with a saved entry ID, form ID, and retrievable entry meta.

## Architecture

### Bootstrap

- Main plugin file: `resources/plugins/formidable/formidable.php`
- Plugin bootstrap function: `load_formidable_forms()`
- Main hook loader: `FrmHooksController::trigger_load_hook()`
- Version: `6.29`

### Key models and controllers

- `FrmHooksController`
  - Registers runtime hooks, including entry processing and form action triggering
- `FrmEntriesController`
  - Processes frontend submissions on `wp_loaded`
- `FrmEntry`
  - Creates, updates, loads, and prepares entries
- `FrmEntryMeta`
  - Reads and writes field values for entries
- `FrmField`
  - Loads field definitions and exposes field metadata like `id`, `type`, and `field_key`
- `FrmFieldType`
  - Base class for rendering frontend field input
- `FrmFormActionsController`
  - Registers and triggers built-in actions, including Mailchimp

## Submission data flow

Verified from `classes/controllers/FrmHooksController.php` and `classes/models/FrmEntry.php`:

1. Formidable processes entries on `wp_loaded` via `FrmEntriesController::process_entry`.
2. Input is sanitized in `FrmEntry::sanitize_entry_post()`.
3. Before insert, entry values pass through:
   - `frm_pre_create_entry`
4. Entry row is inserted into `frm_items`.
5. Entry meta is saved with `FrmEntryMeta::update_entry_metas( $entry_id, $values['item_meta'] )`.
6. After save, Formidable fires:
   - `frm_after_create_entry`
   - `frm_after_create_entry_{form_id}`
7. Formidable then triggers its own form action system from that same event:
   - `FrmFormActionsController::trigger_create_actions`

Implication for SPMC4WP:

- `frm_after_create_entry` is the safest subscription hook.
- By then the entry exists, meta has already been saved, and we can read values from Formidable APIs instead of raw `$_POST`.

## Frontend form structure

Verified from `classes/views/frm-entries/new.php`, `classes/views/frm-entries/form.php`, and `classes/models/fields/FrmFieldType.php`:

- Formidable renders a normal `<form>` element.
- Standard hidden fields include:
  - `frm_action`
  - `form_id`
  - `form_key`
  - `item_key`
- Actual field inputs are submitted in:
  - `item_meta[<field_id>]`
- Multi-value fields append `[]` as needed.

This matters because Formidable does not use arbitrary field names for saved fields. Field values are keyed by field ID in `item_meta`, while the stable developer-facing identifier is usually the field's `field_key`.

## Field model

### Stable identifiers

Verified from `FrmField::getOne()` and `FrmEntryMeta::get_entry_meta_by_field()`:

- Every field has:
  - numeric `id`
  - string `field_key`
  - string `type`
  - label/name
- Formidable APIs support fetching fields by numeric ID or `field_key`.

### Available core field types relevant here

Verified from `FrmField::field_selection()`:

- `email`
- `checkbox`
- `name`
- `text`
- `hidden`
- `user_id`
- `phone`
- `select`
- `radio`

### Email-capable field typing

Verified from field classes and `FrmFieldFactory::field_has_property()` usage:

- `email` fields explicitly validate and sanitize email input.
- Several other field types advertise `holds_email_values = true`, but that only means Formidable considers them potentially usable in some action UIs.

Implication for SPMC4WP:

- We should prefer real `email` fields when auto-detecting the subscriber email.
- We should not treat all "email-capable" field types as equally trustworthy for subscription purposes.

## Entry value APIs

### Reading a saved entry

Verified from `FrmEntry::getOne( $id, true )`:

- `FrmEntry::getOne( $entry_id, true )` returns an entry object with a `metas` array.
- By default `metas` is keyed by numeric field ID.
- If the `frm_include_meta_keys` filter is enabled, Formidable also adds `field_key` entries into the same array.

### Reading a single value

Verified from `FrmEntryMeta::get_entry_meta_by_field()`:

- `FrmEntryMeta::get_entry_meta_by_field( $entry_id, $field_id_or_key )`
- Supports numeric field ID or string `field_key`
- Normalizes the value using Formidable field preparation logic before returning it

This is the most useful read API for SPMC4WP because it avoids direct DB queries and supports `field_key`.

### Loading form fields

Verified from `FrmField` methods:

- `FrmField::getOne( $id_or_key )`
- `FrmField::get_all_for_form( $form_id, ... )`
- `FrmField::get_all_types_in_form( $form_id, $type, ... )`

These are enough to discover:

- whether a form has email fields
- which checkbox field should be treated as opt-in
- whether a configured field key still exists

## Key hooks and extension points

### Entry lifecycle hooks

Verified from source and official docs:

- `frm_pre_create_entry`
  - Filter entry values before insert
- `frm_after_create_entry`
  - Best post-submit integration hook
- `frm_after_create_entry_{form_id}`
  - Form-specific variant
- `frm_after_update_entry`
  - Useful if later supporting edit-based sync flows

Best fit for SPMC4WP:

- Use `frm_after_create_entry` with early returns by form and integration config.

### Frontend rendering hooks

Verified from `classes/views/frm-entries/form.php`:

- `frm_fields_in_form`
  - Filter the list of fields shown in the frontend form
- `frm_entry_form`
  - Fires near the end of form markup
- `frm_before_submit_btn`
  - Fires before submit output
- `frm_after_submit_btn`
  - Fires after submit output
- `frm_entries_footer_scripts`
  - Footer script injection point for a form

### Field customization hooks

Verified from source and official docs:

- `frm_setup_new_fields_vars`
  - Filter prepared field data for display on new entries
- `frm_validate_field_entry`
  - Add validation rules for a specific posted field
- `frm_field_input_html`
  - Add raw HTML attributes inside input markup
- `frm_default_field_options`
  - Extend default field options
- `frm_[type]_primary_field_options`
  - Add field-specific settings in the builder

## Existing Mailchimp action support

Verified from `FrmFormActionsController::register_actions()`:

- Formidable registers a built-in `mailchimp` action class: `FrmDefMlcmpAction`
- The Mailchimp action belongs to Formidable's "Email Marketing" action group
- Built-in actions are triggered after `frm_after_create_entry`

Implications:

- Formidable already has a first-party Mailchimp integration path.
- If a site enables both Formidable's native Mailchimp action and SPMC4WP on the same form, duplicate subscribe attempts are possible.
- This conflict should be documented and, if feasible later, surfaced in SPMC4WP settings or diagnostics.

## Recommended integration shape for SPMC4WP

Based on verified source, the safest implementation shape is:

1. Do not modify Formidable core or rely on undocumented add-on classes.
2. Use a normal Formidable checkbox field for consent.
3. Store per-form configuration in SPMC4WP for:
   - Formidable form ID
   - consent checkbox field key or field ID
   - email field key or field ID
4. Hook subscription logic on `frm_after_create_entry`.
5. Read values using:
   - `FrmEntry::getOne( $entry_id, true )`
   - `FrmEntryMeta::get_entry_meta_by_field( $entry_id, $field_key_or_id )`
   - `FrmField::get_all_for_form( $form_id )` for validation and discovery

Why this is the best fit:

- It avoids guessing at raw `$_POST` shape unless absolutely necessary.
- It uses the saved, normalized Formidable data layer.
- It aligns with SPMC4WP's existing pattern of explicit per-form mapping instead of invasive form-builder changes.

## Rendering options for the consent checkbox

There are two realistic approaches based on verified hooks:

### Option A: Reuse a native Formidable checkbox field

Pros:

- Lowest risk
- Saved automatically in Formidable entry meta
- No custom frontend injection required

Cons:

- Requires per-form admin mapping to a chosen checkbox field

### Option B: Inject extra checkbox markup near submit

Likely insertion points:

- `frm_before_submit_btn`
- `frm_after_submit_btn`
- `frm_entry_form`

Risks:

- A custom injected field would not automatically become a real Formidable field.
- It would not be saved in `item_meta[...]` unless we bridge it ourselves.
- That means extra validation, persistence, and edit/display edge cases.

Recommendation:

- Prefer Option A.
- Use a real Formidable checkbox field and map it in SPMC4WP.

## Risks and gotchas

### 1. Field IDs are stable per form, but field keys are the better config target

Field IDs are numeric and internal. Field keys are more portable and are supported by Formidable lookup APIs.

### 2. Checkbox values may be array-shaped

Formidable submits and stores checkbox values as multi-value data when appropriate. Opt-in detection must treat non-empty array or matching configured value as consent, not just strict boolean truthiness.

### 3. Built-in Mailchimp actions may already run

`frm_after_create_entry` is also where Formidable begins triggering its action stack. SPMC4WP needs to assume sites may have native Formidable Mailchimp actions configured.

### 4. Embedded forms and child entries exist

Formidable distinguishes child entries and embedded form flows. The action stack itself has child-entry logic. Any SPMC4WP integration should decide whether to ignore embedded child entries unless explicitly supported.

### 5. Raw `$_POST` exists, but saved APIs are safer

Official docs often show `$_POST['item_meta'][field_id]` examples, but source-backed integrations should prefer saved entry/meta APIs after submission.

## Implementation notes for later approval

When implementation is approved, these source-backed assumptions should be validated with tests:

- `is_installed()` should detect Formidable with `class_exists( 'FrmHooksController' )` or `class_exists( 'FrmEntry' )`.
- The main hook should be `frm_after_create_entry`.
- Subscription data should come from saved entry/meta, not direct DB queries.
- Consent lookup should support field key and field ID.
- Email resolution should prefer explicitly mapped email field, then fall back to auto-detecting a single `email` field in the form.
- The integration should avoid double-subscribe surprises when native Formidable Mailchimp actions are configured.

## Sources

### Local source

- `resources/plugins/formidable/formidable.php`
- `resources/plugins/formidable/classes/controllers/FrmHooksController.php`
- `resources/plugins/formidable/classes/controllers/FrmFormActionsController.php`
- `resources/plugins/formidable/classes/models/FrmEntry.php`
- `resources/plugins/formidable/classes/models/FrmEntryMeta.php`
- `resources/plugins/formidable/classes/models/FrmField.php`
- `resources/plugins/formidable/classes/models/fields/FrmFieldType.php`
- `resources/plugins/formidable/classes/views/frm-entries/new.php`
- `resources/plugins/formidable/classes/views/frm-entries/form.php`

### Official docs

- Formidable docs for `frm_after_create_entry`
- Formidable docs for `frm_pre_create_entry`
- Formidable docs for `frm_field_input_html`
