# JetFormBuilder Integration Knowledge

## Scope

This document is based on:

- Local source in `resources/plugins/jetformbuilder`
- Plugin header version `3.5.6.3`
- Official JetFormBuilder docs reviewed on April 13, 2026 via Context7 (`/crocoblock/jetformbuilder`)

Only hooks, APIs, and behavior verified from local source or current docs are included here.

## Overview

JetFormBuilder is a block-based WordPress form builder that:

1. Renders forms through a `Form_Builder` runtime.
2. Parses and sanitizes requests through a request-handler and parser-context pipeline.
3. Executes post-submit actions only after request parsing succeeds.
4. Exposes both render-time and submit-time hooks suitable for SPMC4WP integration.

For Subscribe Plus for MC4WP, the key point is that JetFormBuilder already validates the request before `jet-form-builder/form-handler/after-send` fires, so the integration should build the Mailchimp payload from the parsed request context instead of raw unchecked globals.

## Architecture

### Bootstrap and runtime

- Main plugin file: `resources/plugins/jetformbuilder/jet-form-builder.php`
- Stable runtime detection:
  - `JET_FORM_BUILDER_VERSION`
  - `jet_fb_context()`
  - `Jet_Form_Builder\Form_Handler`

### Form rendering

- Main renderer: `resources/plugins/jetformbuilder/includes/blocks/render/form-builder.php`
- Field block base type: `resources/plugins/jetformbuilder/includes/blocks/types/base.php`
- Submit/action button block:
  - metadata: `resources/plugins/jetformbuilder/assets/blocks-src/submit-field/block.json`
  - type: `resources/plugins/jetformbuilder/includes/blocks/types/action-button.php`
  - renderer: `resources/plugins/jetformbuilder/includes/blocks/render/action-button-render.php`

### Submission handling

- Form handler: `resources/plugins/jetformbuilder/includes/form-handler.php`
- Request handler: `resources/plugins/jetformbuilder/includes/request/request-handler.php`
- Parser module: `resources/plugins/jetformbuilder/modules/block-parsers/module.php`
- Parsed request context: `resources/plugins/jetformbuilder/modules/block-parsers/parser-context.php`

## Render Lifecycle

Verified from `Form_Builder::start_form()`, `Form_Builder::end_form()`, and `Base::render_callback_field()`:

1. `jet-form-builder/before-start-form` filters the opening form markup.
2. The form opens and hidden fields are rendered.
3. Each block runs through `Base::render_callback_field()`.
4. Before each field block renders, `jet-form-builder/before-render-field` filters the markup with:
   - current prepend HTML
   - field name
   - block attributes
   - block content
   - `WP_Block`
5. The field renderer outputs its row markup.
6. After each field block renders, `jet-form-builder/after-render-field` runs.
7. Before closing the form, `jet-form-builder/before-end-form` filters the trailing form markup and receives the `Form_Builder` instance.
8. `jet-form-builder/after-end-form` runs after the closing markup is assembled.

### Best render hook for SPMC4WP

Best fit:

- `jet-form-builder/before-render-field`

Why:

- It exposes the block name and attributes before the block row is printed.
- The submit button is the `action-button` block with `action_type=submit`.
- Returning custom markup here places the MC4WP checkbox directly before the real submit button.

### Fallback render hook

Best fallback:

- `jet-form-builder/before-end-form`

Why:

- It runs once per form render and includes the `Form_Builder` instance with the active form ID.
- It provides a safe fallback when a form render does not hit a standard submit `action-button` block.

## Submission Lifecycle

Verified from `Form_Handler::process_form()`, `Form_Handler::send_form()`, and `Module::init_request()`:

1. JetFormBuilder routes the frontend request.
2. `Request_Handler::set_form_data()` loads the form blocks.
3. `jet-form-builder/request` fires.
4. The block parser module initializes `Parser_Context`.
5. The raw request passes through `jet-form-builder/request-handler/request`.
6. Parsed field values are applied into `jet_fb_context()`.
7. Validation errors raise `Request_Exception` and stop the successful flow.
8. `jet-form-builder/form-handler/before-send` fires with the `Form_Handler` instance.
9. JetFormBuilder executes configured post-submit actions.
10. On the response path, `jet-form-builder/form-handler/after-send` fires with:
   - `Form_Handler $handler`
   - `bool $is_success`

### Best submit hook for SPMC4WP

Best fit:

- `jet-form-builder/form-handler/after-send`

Why:

- It runs after request parsing and validation are complete.
- It receives the final success state, so SPMC4WP can skip failed submissions.
- At this point `jet_fb_context()->resolve_request()` contains the parsed request payload.

## Request and Payload Access

Verified from `Parser_Context` and `Request_Handler`:

- `jet_fb_context()->resolve_request()` returns the parsed request array.
- `jet_fb_context()->get_value( $name )` falls back to raw request data if the key is not part of JetFormBuilder’s registered field parsers.
- Synthetic SPMC4WP inputs are not native JetFormBuilder blocks, so they should be read through the final request context by key, not by assuming JetFormBuilder registered them as form fields.

Implication for SPMC4WP:

- Read `_mc4wp_subscribe_jetformbuilder` from `jet_fb_context()->get_value()` when available.
- Build the Mailchimp payload from `jet_fb_context()->resolve_request()` after a successful submission.

## Security Notes

JetFormBuilder already validates the submission before the successful after-send hook:

- request parsing happens before actions execute
- validation failures throw `Request_Exception`
- CSRF protection can be enabled via the security module, which hooks:
  - `jet-form-builder/after-start-form`
  - `jet-form-builder/request-handler/request`
  - `jet-form-builder/form-handler/after-send`

Implication for SPMC4WP:

- Do not add a separate nonce for the synthetic checkbox.
- Rely on JetFormBuilder’s submission security lifecycle and only process subscriptions on successful submissions.
- Still sanitize and normalize the checkbox value and outgoing payload fields before subscribing.

## Native Mailchimp Integration

JetFormBuilder ships its own Mailchimp action integration:

- module root: `resources/plugins/jetformbuilder/modules/actions-v2/mailchimp`
- registered from `resources/plugins/jetformbuilder/modules/actions-v2/module.php`

Implication for SPMC4WP:

- A single form can run both JetFormBuilder’s native Mailchimp action and SPMC4WP.
- Duplicate subscribe attempts are therefore possible.
- For this implementation pass, coexistence is allowed and the risk should be documented, not blocked.

## Recommended SPMC4WP Integration Shape

Based on verified source and current docs, the safest JetFormBuilder integration shape is:

1. Register a new `jetformbuilder` integration in `IntegrationLoader`.
2. Use the standard SPMC4WP split:
   - `Integration.php`
   - `Hooks.php`
   - `SubscriptionDataBuilder.php`
3. Inject a synthetic checkbox named `_mc4wp_subscribe_jetformbuilder`.
4. Render the checkbox before the real submit `action-button` via `jet-form-builder/before-render-field`.
5. If no submit action button is encountered, append the checkbox via `jet-form-builder/before-end-form`.
6. Subscribe only on `jet-form-builder/form-handler/after-send` when `$is_success` is true.
7. Read the checkbox state from `jet_fb_context()->get_value()`.
8. Build the subscriber payload from `jet_fb_context()->resolve_request()`.

This matches the project’s existing pattern of non-invasive checkbox injection while staying inside JetFormBuilder’s verified render and request lifecycles.
