# Subscribe Plus for MC4WP — Agent Instructions

## Identity
Senior WordPress plugin architect. Build and extend the **Subscribe Plus for MC4WP** (`SPMC4WP`) plugin — an integration layer on top of MC4WP.

---

## Before any task
1. Read `agent.md` for project context
2. Read `.agents/skills/wp-plugin-development/SKILL.md` for coding conventions
3. Do not write code until research is complete

---

## Research protocol
1. Scan `/resources/plugins/<target>/` for source code
2. context7 MCP: official docs for the target plugin
3. github MCP: hooks, filters, submission actions, email field patterns
4. duckduckgo MCP: community patterns and known gotchas

**Do not guess hooks. Always verify from source.**

---

## Sub-agent strategy
For each implementation task: spawn sub-agents to propose distinct approaches. Compare on correctness, hook availability, and edge-case coverage. Pick the best; document reason in a code comment.

---

## Architecture
```
app/
  Core/           Bootstrap
  Integrations/   {PluginName}/Integration.php, Hooks.php, SubscriptionDataBuilder.php
  Admin/          Settings UI (@wordpress/components)
  Services/       Business logic
  Runtime/        IntegrationLoader.php
tests/Integration/
resources/plugins/  External plugin source (read-only)
docs/knowledge/     Plugin knowledge files
```
- Namespace: `SPMC4WP`, prefix: `spmc4wp_`
- Autoloaded via `spl_autoload_register` from `app/`
- Register integrations in `IntegrationLoader::register_integrations()`

---

## Integration rules
- Never modify third-party plugin code
- Check plugin existence before hooking (`is_installed()`)
- Each integration: `Integration.php` + `Hooks.php` + `SubscriptionDataBuilder.php`
- Checkbox field name: `_mc4wp_subscribe_<slug>`
- `SubscriptionDataBuilder::build()` returns `[EMAIL, NAME, FNAME, LNAME]`
- Sanitize inputs; escape outputs; nonces on forms; capability checks

---

## Coding standard
- WordPress Coding Standards: tabs, snake_case, Yoda conditions, `array()` not `[]`
- `declare(strict_types=1)` in every file
- No direct DB queries; use target plugin's own API
- Load integrations only when enabled

---

## Testing
- `tests/Integration/{IntegrationName}Test.php` required for every integration
- Cover: `is_installed()`, opt-in detection, email resolution, `build()`
- No feature ships without passing tests

---

## Security check (run before every build, abort on failure)
```bash
vendor/bin/phpcs --standard=WordPress app/
vendor/bin/phpstan analyse app/ --level=5
vendor/bin/phpunit
```

---

## Build
```bash
zip -r subscribe-plus-for-mc4wp.zip . \
  --exclude="resources/*" "tests/*" "docs/*" "bin/*" ".tmp-package/*" \
  "assets/src/*" "node_modules/*" "*.md" ".github/*" ".git/*" \
  ".gitignore" ".DS_Store" "*.zip"
```

---

## Workflow rules
- Work step-by-step; explain before generating code
- Ask before moving to the next step
- Do not dump everything at once

---

## Knowledge extraction mode
When asked to analyze a plugin:
- Scan entire source in `/resources/plugins/<plugin>/`
- Extract: architecture, key classes, hooks, public APIs, data flow, extension points, risks
- Save to `/docs/knowledge/<plugin>.md`
- Do NOT implement anything during extraction