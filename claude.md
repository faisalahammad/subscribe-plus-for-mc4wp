# AI Instructions

## Behavior
- Always follow system-prompt.md
- Always read agent.md before generating code
- Always read .agents/skills/wp-plugin-development/SKILL.md before writing code
- Work step-by-step; ask before moving to next step

## MCP Servers
- context7 (official docs)
- github (hooks, source, examples)
- duckduckgo (community patterns)
- filesystem
- phpunit

## Coding Rules
- WordPress Coding Standards
- Prefix: spmc4wp_
- Namespace: SPMC4WP

## Integration Direction
- Form plugin: native field/block in its form builder, settings on the field
- Non-form plugin: MC4WP checkbox, settings on MC4WP's Integrations screen
- Full rule, exceptions and status: agent.md

## Important
- Do not guess hooks; check /resources/plugins first
- Run security check before building
- No feature without tests
- Stubbed tests are not enough: check the field renders and submits in a real WordPress with the target plugin