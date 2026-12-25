# Bit Form Integration Knowledge

## Overview
Bit Form is a drag-and-drop WordPress form builder. Submissions are processed through its core FormManager classes which handle entry creation, validation, and storage.

## Architecture
- **Namespace**: `BitCode\BitForm\`
- **Core Processing Classes**: 
  - `BitCode\BitForm\Frontend\Form\FrontendFormManager::handleSubmission()` (processes the raw `$_POST` data).
  - `BitCode\BitForm\Core\Form\FormManager::saveFormEntry()` (saves the entry down to the DB).
  - `BitCode\BitForm\Core\Integration\IntegrationHandler` (used for their own integrations).

## Data Flow
1. Form is submitted via AJAX or normal POST.
2. `FrontendFormManager::handleSubmission()` intercepts the request.
3. Empty submissions, honeypots, captchas are validated.
4. `saveFormEntry()` is called, which inserts into the database and handles file uploads.
5. Successful submit hooks are fired both at the core DB level and the frontend handler level.

## Key Hooks & Extension Points

### `bitform_after_save_entry_success`
Fired in `BitCode\BitForm\Core\Form\FormManager::saveFormEntry()`.
```php
/**
 * @param \BitCode\BitForm\Core\Form\FormManager $formInstance
 * @param array $submitted_data The data submitted.
 * @param int|string $form_id The Form ID.
 * @param int $entry_id The Database Entry ID.
 */
do_action('bitform_after_save_entry_success', $this, $submitted_data, $this->form_id, $entry_id);
```

### `bitform_submit_success`
Fired in `BitCode\BitForm\Frontend\Form\FrontendFormManager::handleSubmission()`.
```php
/**
 * @param int|string $form_id
 * @param int $entry_id
 * @param array $newPost The post/submitted data mapped to field keys.
 * @param array $_FILES The uploaded files.
 */
do_action('bitform_submit_success', $this->_form_id, $entryID, $newPost, $_FILES);
```

## Risks & Gotchas
- Field names/labels in Bit Form are highly dynamic. They are stored as specific keys (e.g., `bf-name-1`, `bf-email-2`). Custom fields like an MC4WP checkbox might get transformed into internal keys.
- To detect opt-in, we need to inspect the `$submitted_data` or `$newPost` array for the `_mc4wp_subscribe_bit_form` key (depending on what slug is assigned). If Bit Form strips fields not defined in its internal schema, we might need to intercept the raw `$_POST` instead of relying solely on `$submitted_data` which might be filtered by `formatSubmittedData()`.
- From `FrontendFormManager::validateFormSubmission`: Bit Form filters submissions by checking against `array_keys($form_fields)`. If our custom checkbox `_mc4wp_subscribe_bit_form` is NOT in the Bit Form builder schema, it will be `unset()` out of `$submitted_data`. Thus, checking `$_POST` directly in the hook might be necessary to see the raw checkbox.

## Why the checkbox is auto-added

No field API was found in the free builder, so this is the exception to the native field rule in `agent.md`.

- The checkbox sits in the submit button helper text, which Bit Form filters without allowing inputs.
- So the helper text holds a placeholder. `pre_kses` swaps in the checkbox on the final whole-form pass, the one whose allow list has `input`.
- `bitform_after_save_entry_success` also runs for drafts. A draft subscribes once it is submitted, through `bitform_update_entry` and `bitform_after_update_entry_success`.
- Forms with entry storage turned off never fire these hooks, so they cannot subscribe anyone.
- Name fields are plain text fields. They are matched by label ("First Name", "Last Name") or autocomplete.
