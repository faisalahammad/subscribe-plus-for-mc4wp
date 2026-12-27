# Project Memory

Plugin: Subscribe Plus for MC4WP

Base Plugin:
- mailchimp-for-wordpress

## Integration types (decides the design, check this first)

**Form plugin** (has a form builder): register a native Mailchimp field or block in the builder.
- The admin adds the field to the form. Never auto-add a checkbox to every form.
- Label, Mailchimp list, double opt-in and pre-check are set on the field, not globally.
- Reference: MC4WP's own `integrations/gravity-forms` and `integrations/wpforms`, and our `app/Integrations/WsForm/`.
- Replace the old auto-added checkbox when the native field ships. Do not keep both.
- Exception: if the free builder has no field API, auto-add a checkbox and say why in `docs/knowledge/<plugin>.md`.

**Non-form plugin** (membership, tickets, community): render MC4WP's standard checkbox.
- Reference: MC4WP's own `integrations/buddypress`, `integrations/memberpress` and `integrations/events-manager`.
- Settings live on MC4WP's Integrations screen. Do not build a second settings page.

Both types send data through `MC4WP_Integration::subscribe()`. It queues a background job, so anything the job needs must be in `$data`. Object state is gone when the job runs.

Consent rules for every integration:
- Do not subscribe spam, drafts or imported entries. An entry that only awaits payment may subscribe.
- A native field subscribes only when it is ticked. It has no implicit mode.
- An implicit checkbox integration renders no field and subscribes every real submission.
- Never build a name from the email address. Leave it empty.
- Later syncs may update a current subscriber, never re-subscribe someone.

## Integration status

| Plugin | Type | Today | Target |
|---|---|---|---|
| ws-form | form | native field + action | done |
| fluentform | form | native field | done |
| everest-forms | form | native field | done |
| formidable | form | native field | done |
| jetformbuilder | form | native block | done, not inside repeaters |
| happyforms | form | native part | done |
| forminator | form, no field API found | auto checkbox | done (exception) |
| bit-form | form, no field API found | auto checkbox | done (exception) |
| event-tickets | non-form | checkbox | done, paid gateways untested |
| wishlist-member-x | non-form | checkbox | done, existing-account registration and email confirmation untested |

Not built yet:
- Form: sureforms, metform, quillforms, kadence-blocks, jetpack, elementor-pro, divi
- Survey, low value: userfeedback-lite
- Not needed: the-events-calendar (sign-ups go through event-tickets), elementor free (no form widget)

Architecture:
- Modular integrations
- Enabled and configured through MC4WP's Integrations screen

Paths:
- External plugins: /resources/plugins/
- Tests: /tests/Unit/ and /tests/Integration/
- Knowledge docs: /docs/knowledge/

Build manifest (single source of truth):

  Include — only these enter the zip:
    subscribe-plus-for-mc4wp.php
    app/
    assets/build/
    languages/
    vendor/           (autoload only; vendor/bin/ excluded below)
    composer.json     (WordPress.org expects it next to vendor/)
    readme.txt
    LICENSE

  Exclude — never in the zip:
    resources/
    tests/
    docs/
    bin/
    assets/src/
    node_modules/
    vendor/bin/
    .wordpress-org/   (screenshots, uploaded to the SVN assets/ folder)
    .github/
    .git/
    *.md
    *.zip
    .gitignore
    .editorconfig
    .DS_Store
    phpcs.xml
    phpunit.xml
    composer.lock
