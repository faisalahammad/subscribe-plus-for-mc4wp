# Forminator Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/forminator`
- Plugin header/version constants from `resources/plugins/forminator/constants.php`
- Verified source inspection on April 12, 2026

Context7 did not return a usable Forminator documentation target for this plugin, so this document relies on local source as the primary authority.

## Overview

Forminator stores forms as module models and processes custom-form submissions through a dedicated front action pipeline. For Subscribe Plus for MC4WP, the important point is that Forminator exposes:

1. A render-time filter for custom-form wrappers.
2. A validated submission pipeline with nonce checks.
3. A saved entry model before post-save hooks complete.
4. A native Mailchimp addon flow that can coexist with, and potentially duplicate, an SPMC4WP subscription.

## Architecture

### Bootstrap and runtime

- Main plugin file: `resources/plugins/forminator/forminator.php`
- Version/constants file: `resources/plugins/forminator/constants.php`
- Stable runtime detection:
  - `FORMINATOR_VERSION`
  - `Forminator_CForm_Front_Action`

### Custom-form rendering

- Base render class: `resources/plugins/forminator/library/render/class-render-form.php`
- Custom-form front renderer: `resources/plugins/forminator/library/modules/custom-forms/front/front-render.php`
- Render flow:
  - Loads the `Forminator_Form_Model`
  - Builds field wrappers
  - Applies `forminator_cform_render_fields`
  - Renders wrappers
  - Renders submit button markup separately

### Custom-form submission

- Ajax/bootstrap layer: `resources/plugins/forminator/library/abstracts/abstract-class-front-action.php`
- Custom-form action handler: `resources/plugins/forminator/library/modules/custom-forms/front/front-action.php`
- Entry model: `resources/plugins/forminator/library/model/class-form-entry-model.php`

## Submission Data Flow

Verified from `front-action.php` and `abstract-class-front-action.php`:

1. Forminator prepares and sanitizes request data.
2. Nonce validation runs in `validate_nonce()`.
3. `handle_form()` performs field validation and submission handling.
4. Connected addon `on_module_submit()` callbacks run before the entry is saved.
5. The `Forminator_Form_Entry_Model` is saved.
6. `forminator_custom_form_submit_before_set_fields` fires with:
   - saved entry model
   - form ID
   - current field data array
7. Entry fields are stored on the entry.
8. Connected addon `after_entry_saved()` callbacks run.
9. Ajax response hooks such as `forminator_form_after_save_entry` fire.

For SPMC4WP, `forminator_custom_form_submit_before_set_fields` is the best source-backed subscription hook because it provides the saved entry model and the normalized field payload in one place.

## Render Hooks and Extension Points

### Best fit render hook

`forminator_cform_render_fields`

- Location: `Forminator_CForm_Front::render_fields()`
- Signature: `( array $wrappers, int $form_id )`
- Purpose: modify the custom-form wrapper structure before markup is rendered

This is the cleanest non-invasive surface for injecting an SPMC4WP checkbox into custom forms without editing Forminator source.

### Other relevant render surfaces

- `forminator_render_fields_markup`
  - Filter over the final rendered field markup
- `forminator_render_button_markup`
  - Filter over submit button markup

These are usable, but `forminator_cform_render_fields` is safer because it is form-specific and runs before final HTML assembly.

## Field Model Notes

Custom-form fields are stored as objects that can usually be converted with `to_formatted_array()`. Useful properties include:

- `element_id`
- `type`
- `field_label`
- `value_type`

Forminator’s built-in fields generally use element IDs like:

- `email-1`
- `name-1`
- `checkbox-1`

This matters because internal helpers infer behavior from the field prefix. An injected SPMC4WP checkbox should not pretend to be a native stored field unless we also register it in Forminator’s field schema, which we are not doing.

## Recommended Checkbox Shape

Use the `forminator_cform_render_fields` filter to append a wrapper containing an `html` field whose rendered HTML includes:

- a hidden `0` input for `_mc4wp_subscribe_forminator`
- a checkbox `1` input for `_mc4wp_subscribe_forminator`
- Forminator-compatible wrapper classes

Reasoning:

- The field appears inside the normal custom-form fields area.
- It avoids pretending the checkbox is part of Forminator’s saved schema.
- We can still read the raw request for opt-in after Forminator accepts the submission.

## Submission Payload Notes

By the time `forminator_custom_form_submit_before_set_fields` runs, Forminator passes a field data array that already reflects normalized submission values. This is suitable for building the MC4WP payload.

Useful payload characteristics:

- Entries typically include `name` and `value`
- Some entries also include `field_type`
- Name/email fields may already be normalized into scalar strings or structured arrays

Best practice for SPMC4WP:

- Prefer explicit `email` field types first
- Prefer explicit `name` field types or first/last-name-like field names next
- Fall back to any valid email-like scalar in the payload
- Leave the name empty when no name field was submitted. Never build it from the email
- Multiple name fields submit `first-name` and `last-name` keys, with hyphens

## Native Mailchimp Integration

Forminator ships a native Mailchimp addon in:

- `resources/plugins/forminator/addons/pro/mailchimp`

Relevant verified behavior:

- Native Mailchimp form hooks render extra form fields with `on_after_render_form_fields()`
- Native Mailchimp processing runs during Forminator’s addon lifecycle before/after entry persistence

Implication for SPMC4WP:

- Sites can enable both Forminator’s Mailchimp addon and SPMC4WP on the same form
- Duplicate subscribe attempts are therefore possible
- This should be documented as a coexistence risk

## Risks and Gotchas

- Injected SPMC4WP fields are not part of Forminator’s saved field schema, so opt-in detection must read the raw request rather than rely on Forminator’s normalized saved-field list.
- `forminator_form_after_save_entry` does not expose the saved entry model or normalized field array, so it is less useful than `forminator_custom_form_submit_before_set_fields`.
- Forminator custom forms include specialized types such as login, registration, payments, and leads; any SPMC4WP integration should stay focused on the generic custom-form flow and avoid polls/quizzes.
- Native Mailchimp addon coexistence can lead to double-subscribe behavior.

## Recommended Integration Shape for SPMC4WP

Based on verified hooks and the current SPMC4WP architecture, the safest approach is:

1. Register a new `forminator` integration with the standard `Integration`, `Hooks`, and `SubscriptionDataBuilder` split.
2. Inject the checkbox at render time via `forminator_cform_render_fields`.
3. Keep the MC4WP field name as `_mc4wp_subscribe_forminator`.
4. Detect opt-in from the raw accepted request.
5. Subscribe on `forminator_custom_form_submit_before_set_fields`.
6. Build the MC4WP payload from Forminator’s field data array plus form field metadata.

This matches the repo’s existing pattern of automatic checkbox injection while avoiding unsupported assumptions about Forminator’s internal field schema.

## Why the checkbox is auto-added

No field API was found in the free builder, so this is the exception to the native field rule in `agent.md`.

- The checkbox is an injected `html` field. Forminator filters its content with `wp_kses_post()`, which removes inputs.
- So the field holds a placeholder, and `forminator_render_fields_markup` swaps in the checkbox after filtering.
- `forminator_custom_form_submit_before_set_fields` also runs for spam, draft and abandoned entries. Only `active` and `pending` (awaiting payment) entries subscribe.
