# Adding an integration

Use this when building a new integration or converting an old one. The direction is in `agent.md`, the coding rules are in `system-prompt.md`.

## 1. Classify

Is the target a form plugin or a non-form plugin? Use the rule in `agent.md`. This decides the design, so do it before anything else.

## 2. Analyze

Read the source in `/resources/plugins/<plugin>/`. Never guess hooks. Write down with file and line:

- Form plugin: how to register a builder field, how field settings are saved, how the value arrives on submit
- Non-form plugin: the hook to render the checkbox, and the hook that runs after registration or order completion
- How to tell spam, draft and unpaid entries apart
- Whether the host sanitizes our markup
- Where email and name come from

Save it to `/docs/knowledge/<plugin>.md`. Show the analysis and ask before coding.

## 3. Build

Follow the reference for the type:

| Type | Our reference | MC4WP reference |
|---|---|---|
| Form | `app/Integrations/WsForm/` | `integrations/gravity-forms`, `integrations/wpforms` |
| Non-form | none yet, follow MC4WP | `integrations/memberpress`, `integrations/buddypress` |

Do not copy `WishlistMemberX`. Its level and tag sync is specific to that plugin.

Register the integration in `app/Runtime/IntegrationLoader.php`.

## 4. Test

- PHPUnit for the data builder, opt-in detection and hooks
- Real WordPress with the target plugin and a mocked Mailchimp API: renders once, checked subscribes with the right email and name, unchecked sends nothing

Update the status table in `agent.md`.
