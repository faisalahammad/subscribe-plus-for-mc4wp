# HappyForms Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/happyforms`
- Plugin header version `1.26.13`
- Verified source inspection on April 12, 2026

Context7 did not return a usable HappyForms documentation target for this plugin, so this document relies on local source as the primary authority.

## Current implementation

The integration adds a native Mailchimp field to the HappyForms builder. The label, list, double opt-in and pre-check are set on the field. No checkbox is added automatically. This section replaces any advice below about injecting or mapping a checkbox.

- `OptinField` extends `HappyForms_Form_Part`. Part type: `mailchimp_optin`.
- Register the part on `init` at the default priority. HappyForms loads its part library on `init` at priority 0, so it does not exist earlier.
- `assets/build/happyforms-optin.js` adds the Backbone model and view for the Customizer.
- HappyForms silently drops submissions from headless browsers and still shows the success message. Tests must hide `navigator.webdriver` and use a normal user agent.

## Overview

HappyForms stores forms as the custom post type `happyform` and renders them from structured form meta, especially the saved `parts` array. Frontend submission handling is not a classic non-AJAX POST flow. Instead, the frontend script serializes the form into an AJAX-style request carrying:

- `action=happyforms_message`
- `happyforms_form_id`
- `happyforms_step`
- per-part values generated from registered HappyForms part objects

Server-side, `HappyForms_Message_Controller::admin_post()` receives that request, runs anti-spam checks, dispatches the `happyforms_step` action, and the default submit step validates each registered part and fires `happyforms_submission_success` on a valid, non-spam submission.

For Subscribe Plus for MC4WP, the important takeaway is:

1. HappyForms already provides clean render hooks around the form and submit button.
2. Successful submissions expose both the validated submission array and the full form configuration.
3. Custom raw fields can be injected into the form markup without registering a new HappyForms part type.
4. Because the validated submission array only contains registered HappyForms parts, any custom SPMC4WP checkbox injected as raw HTML must be read from the request rather than from `$submission`.

## Architecture

### Bootstrap and runtime

- Main plugin file: `resources/plugins/happyforms/happyforms.php`
- Main runtime class: `HappyForms`
- Singleton accessor: `HappyForms()`
- Core loader: `HappyForms_Core`

Bootstrap wiring:

- `add_action( 'init', array( HappyForms(), 'initialize_plugin' ), 0 )`
- `add_filter( 'customize_loaded_components', array( HappyForms(), 'initialize_customize_screen' ) )`

### Core objects relevant to integration

- `HappyForms_Form_Controller`
  - Registers the `happyform` post type
  - Loads and renders forms
  - Filters form and part attributes
- `HappyForms_Form_Part_Library`
  - Registers built-in part classes
  - Resolves part types into frontend templates and sanitization/validation behavior
- `HappyForms_Message_Controller`
  - Handles submissions for `action=happyforms_message`
  - Validates parts
  - Fires success and error hooks
- `HappyForms_Form_Setup`
  - Adds setup/meta fields and some frontend success behavior
- `HappyForms_Form_Email`
  - Manages form-level email settings and email-part selection UI

### Form storage model

Forms are stored as a custom post type:

- Post type: `happyform`

Important meta fields include:

- `parts`
- `layout`
- setup and messages meta added through the `happyforms_meta_fields` filter

Each form part is stored as an array with keys like:

- `id`
- `type`
- `label`
- `required`
- part-type-specific fields such as `options`, `placeholder`, `css_class`

HappyForms part field names are generated at render time by:

- `happyforms_get_part_name( $part, $form )`

Default naming convention:

- `{form_id}_{part_id}`

This matters because it differs from the SPMC4WP convention `_mc4wp_subscribe_<slug>`.

## Frontend render flow

Verified from `core/templates/single-form.php` and related helpers:

1. The outer wrapper fires `happyforms_form_before`.
2. The form element is opened.
3. `happyforms_form_open` fires.
4. Hidden fields are rendered:
   - `action`
   - `happyforms_form_id`
   - `happyforms_step`
   - `client_referer`
   - `current_post_id`
5. The parts list is filtered through `happyforms_get_form_parts`.
6. `happyforms_parts_before` fires.
7. Each part is rendered through `happyforms_the_form_part()`.
8. `happyforms_parts_after` fires.
9. The submit partial renders and fires:
   - `happyforms_form_submit_before`
   - submit button
   - `happyforms_form_submit_after`
10. `happyforms_form_close` fires.
11. The outer wrapper ends with `happyforms_form_after`.

## Best render extension points

These are the most useful hooks for SPMC4WP:

- `happyforms_parts_before`
- `happyforms_parts_after`
- `happyforms_form_submit_before`
- `happyforms_form_submit_after`
- `happyforms_form_open`
- `happyforms_form_close`

Best fit for SPMC4WP:

- `happyforms_form_submit_before`

Why:

- It injects markup inside the `<form>` and inside the normal `.happyforms-flex` flow.
- It places the checkbox immediately before the submit button, which matches common opt-in UX.
- It avoids having to register a custom HappyForms part class.
- It avoids mutating the saved HappyForms `parts` schema.

## Part system and field naming

HappyForms has a full part library, but using it for SPMC4WP would be heavier than necessary.

Verified behaviors:

- Standard parts are registered in `HappyForms_Form_Part_Library`.
- The free plugin includes `email`, `checkbox`, `radio`, `select`, `single_line_text`, `multi_line_text`, `number`, and others.
- Part field names default to `{form_id}_{part_id}`.
- The part name can be overridden with the `happyforms_part_name` filter.

Important implication:

- If SPMC4WP wants to keep its project-level checkbox field name `_mc4wp_subscribe_happyforms`, it is easier to inject a raw HTML checkbox than to piggyback on a native HappyForms part.

## Submission transport and request shape

Verified from `inc/assets/js/frontend.js` and `HappyForms_Message_Controller`:

- HappyForms intercepts form submit on the frontend.
- It serializes a request payload with `URLSearchParams`.
- It collects registered HappyForms parts by reading `[data-happyforms-type]` elements and calling each part serializer.
- It appends anti-spam hash and platform info.
- The server handles the request through the `happyforms_message` action path.

Important implication:

- A custom raw SPMC4WP checkbox can still submit if it lives inside the `<form>`, because browser form serialization includes normal form inputs.
- That custom field will not become part of HappyForms’ own per-part serialized data model, so SPMC4WP should read the raw request key directly.

## Submission validation and lifecycle

Verified from `inc/classes/class-message-controller.php`:

1. `admin_post()` exits unless `$_REQUEST['action'] === 'happyforms_message'`.
2. It loads the form using `happyforms_form_id`.
3. It stores the current step from `happyforms_step`.
4. It runs anti-spam validation:
   - honeypot
   - hash
   - browser checks
5. It sets `HAPPYFORMS_STEPPING` and fires `do_action( 'happyforms_step', $form )`.
6. `default_submission_step()` handles the `'submit'` step.
7. `validate_submission()` loops over registered form parts and validates each one.
8. If invalid:
   - session errors are stored
   - `happyforms_submission_error` fires
   - JSON error response is returned
9. If valid:
   - success notice is stored
   - optional owner and user emails are sent
   - `happyforms_submission_success` fires with `( $submission, $form, array() )`
   - `happyforms_json_response` filters the success response
   - JSON success response is returned

## Best submission hook

Best fit for SPMC4WP:

- `happyforms_submission_success`

Why:

- It fires only after HappyForms has validated the registered form parts.
- It gives SPMC4WP the normalized `$submission` array and the full `$form` configuration.
- It runs after anti-spam checks, and only for non-spam submissions.
- It avoids subscribing on invalid requests.

Important caveat:

- The third argument is currently just `array()`, not a saved submission object or ID.
- Source inspection in this free plugin did not reveal a saved-entry ID being passed through this hook.

## Validated submission shape

The validated submission array is keyed by part ID:

- `$submission[ $part_id ] = happyforms_stringify_part_value( ... )`

Implications:

- Values are not keyed by field label or field type.
- To find the email field, SPMC4WP must inspect `$form['parts']` and match those part IDs against `$submission`.
- Checkbox/select/radio values may already be stringified for display-oriented output, depending on part type.

## Email field resolution

Verified from `HappyForms_Part_Email` and `HappyForms_Form_Email`:

- Native email parts use type `email`.
- Email fields sanitize with `sanitize_text_field()`.
- Email validation uses `happyforms_is_email()`.
- HappyForms already has email-part awareness for its own confirmation-email settings.

Best practice for SPMC4WP:

1. Prefer the first part in `$form['parts']` where `type === 'email'`.
2. Use that part’s `id` to read the validated value from `$submission`.
3. If multiple email parts exist, implementation should choose a deterministic rule and test it explicitly.

The current source suggests there may be multiple email parts on a form, so “first email part wins” or “single email part only” should be an explicit design decision during implementation.

## Native marketing and coexistence risk

HappyForms free ships an `integrations/` area and its readme explicitly advertises direct Mailchimp integration as an upgraded capability.

Implication:

- Sites may eventually have HappyForms native Mailchimp integration available through the paid product while also enabling SPMC4WP.
- Double-subscribe behavior is therefore a realistic coexistence risk.

SPMC4WP should document that risk and avoid making assumptions that HappyForms is the only Mailchimp path on the page.

## Recommended integration shape for SPMC4WP

Based on verified source, the safest approach is:

1. Register a `happyforms` integration using the repo’s standard `Integration`, `Hooks`, and `SubscriptionDataBuilder` split.
2. Inject a raw SPMC4WP checkbox on `happyforms_form_submit_before`.
3. Keep the field name `_mc4wp_subscribe_happyforms` to stay aligned with project convention.
4. Include a hidden `0` field plus checkbox `1` field so unchecked state is explicit.
5. Subscribe on `happyforms_submission_success`.
6. Read opt-in from the raw request key `_mc4wp_subscribe_happyforms`, not from `$submission`.
7. Build subscriber data from the validated HappyForms `$submission` array plus the matching `$form['parts']` metadata.
8. Use the HappyForms form ID as the most reliable related object identifier unless implementation later proves a saved message ID is available in the same request lifecycle.

Why this is the best fit:

- It uses existing render hooks rather than modifying saved HappyForms builder state.
- It respects the project’s checkbox naming convention.
- It only subscribes after HappyForms validation succeeds.
- It avoids pretending that the SPMC4WP checkbox is a native HappyForms part.

## Risks and gotchas

### 1. Custom checkbox is outside HappyForms part validation

If SPMC4WP injects raw HTML instead of a native HappyForms part, HappyForms will not validate or normalize that checkbox for us. SPMC4WP must sanitize and normalize the request value itself.

### 2. No source-backed submission ID in the success hook

`happyforms_submission_success` does not expose a saved message object or ID in the free plugin code inspected here. If SPMC4WP needs a stable related object ID, the safe default is the HappyForms form ID unless later implementation proves a better source-backed identifier.

### 3. Multiple email fields

HappyForms does not enforce a single email field in the inspected code. The integration must use an explicit deterministic rule for choosing the email source.

### 4. AJAX-first submit flow

HappyForms relies on frontend serialization and JSON responses. Injected markup should be standard form controls inside the `<form>` so they ride along with normal browser submission rather than requiring separate JavaScript.

### 5. No WordPress nonce in the inspected free submit flow

The inspected free submission flow uses honeypot, hash, and browser checks, but not a classic WordPress nonce field for public form submission. SPMC4WP should not assume a nonce is present in HappyForms requests.

### 6. Premium feature overlap

HappyForms advertises native Mailchimp integration in its paid offering. Sites using both paths may trigger duplicate subscriptions.

## Implementation notes for later approval

When implementation is approved, these source-backed assumptions should be validated with tests:

- `is_installed()` should detect HappyForms via `function_exists( 'HappyForms' )`, `class_exists( 'HappyForms' )`, or another stable runtime marker from the main plugin.
- Render hook should use `happyforms_form_submit_before` unless local tests show a different placement is needed.
- Submission hook should use `happyforms_submission_success`.
- Opt-in detection should read `_mc4wp_subscribe_happyforms` from the request and treat `'1'` as subscribed.
- Payload builder should resolve the email from HappyForms parts of type `email`.
- Integration should not subscribe on validation failure or spam-blocked requests.

## Sources

- `resources/plugins/happyforms/happyforms.php`
- `resources/plugins/happyforms/inc/classes/class-happyforms.php`
- `resources/plugins/happyforms/inc/classes/class-message-controller.php`
- `resources/plugins/happyforms/core/classes/class-form-controller.php`
- `resources/plugins/happyforms/core/classes/class-form-part-library.php`
- `resources/plugins/happyforms/core/classes/class-form-part.php`
- `resources/plugins/happyforms/core/classes/parts/class-part-email.php`
- `resources/plugins/happyforms/core/classes/parts/class-part-checkbox.php`
- `resources/plugins/happyforms/core/classes/class-form-setup.php`
- `resources/plugins/happyforms/core/classes/class-form-email.php`
- `resources/plugins/happyforms/core/helpers/helper-form-templates.php`
- `resources/plugins/happyforms/core/templates/single-form.php`
- `resources/plugins/happyforms/core/templates/partials/form-submit.php`
- `resources/plugins/happyforms/core/templates/parts/frontend-email.php`
- `resources/plugins/happyforms/core/templates/parts/frontend-checkbox.php`
- `resources/plugins/happyforms/inc/assets/js/frontend.js`
