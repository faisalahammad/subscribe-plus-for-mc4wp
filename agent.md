# Project Memory

Plugin: Subscribe Plus for MC4WP

Base Plugin:
- mailchimp-for-wordpress

Integrations:
- bit-form
- divi
- elementor
- event-tickets
- eventin-pro
- everest-forms
- fluentform
- formidable
- forminator
- happyforms
- jetformbuilder
- jetpack
- kadence-blocks
- metform
- quillforms
- sureforms
- the-events-calendar
- userfeedback-lite
- wishlist-member-x
- ws-form

Architecture:
- Modular integrations
- Toggle-based system
- Gutenberg UI (@wordpress/components)

Paths:
- External plugins: /resources/plugins/
- Skills: .agents/skills/wp-plugin-development/SKILL.md
- Tests: /tests/Unit/ and /tests/Integration/
- Knowledge docs: /docs/knowledge/

Build manifest (single source of truth):

  Include — only these enter the zip:
    subscribe-plus-for-mc4wp.php
    app/
    assets/build/
    languages/
    vendor/           (autoload only; vendor/bin/ excluded below)

  Exclude — never in the zip:
    resources/
    tests/
    docs/
    bin/
    .tmp-package/
    assets/src/
    node_modules/
    vendor/bin/
    .github/
    .git/
    .agents/
    *.md
    *.zip
    .gitignore
    .editorconfig
    .DS_Store
    phpcs.xml
    phpunit.xml
    composer.json
    composer.lock