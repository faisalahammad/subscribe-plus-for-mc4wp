# Fluent Forms Integration Knowledge

Checked against Fluent Forms 7.0.1.

## Current implementation

The integration adds a native Mailchimp field to the Fluent Forms editor. The label, list, double opt-in and pre-check are set on the field. No checkbox is added automatically.

- `OptinField` extends `BaseFieldManager`. Element: `spmc4wp_optin`. A ticked field submits `on`.
- It renders through the Terms and Conditions component.
- The submission is read on `fluentform/submission_inserted`. Submissions that Fluent Forms stored as spam are skipped.

## Conversational forms

- The field is shown as a Yes/No question of the type `terms_and_condition`.
- `fluentform/conversational_accepted_field_elements` keeps the field in the editor.
- `fluentform/conversational_field_types` must know the element. Without it, Fluent Forms drops the field from the form and its answer from the submission.
