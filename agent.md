# Project Memory

Plugin: Subscribe Plus for MC4WP

Base Plugin:

- mailchimp-for-wordpress

Integrations:

- wishlist-member-x
- the-events-calendar
- events-calendar-pro
- event-tickets-plus
- eventin-pro

Architecture:

- Modular integrations
- Toggle-based system
- Gutenberg UI (@wordpress/components)

Rules:

- No direct plugin modification
- Use hooks only
- Tests required

External Plugins Location:
/resources/plugins

Building Plugin:
- When building the plugin zip file, ensure to EXCLUDE development and testing files: `resources/*`, `tests/*`, `docs/*`, `bin/*`, `.tmp-package/*`, `assets/src/*`, `node_modules/*`, `*.md`, `.github/*`, `.git/*`, `.gitignore`, and `.DS_Store`.
