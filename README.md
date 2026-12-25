# Subscribe Plus for MC4WP

Add-on for [MC4WP: Mailchimp for WordPress](https://wordpress.org/plugins/mailchimp-for-wp/). Visitors can join your Mailchimp audience while they fill in a form, register as a member or RSVP to an event.

MC4WP holds the Mailchimp API key and sends the requests. This plugin connects other plugins to it.

## Requirements

| | Minimum |
|---|---|
| WordPress | 6.3 |
| PHP | 8.0 |
| MC4WP: Mailchimp for WordPress | active and connected to Mailchimp |

## Installation

1. Install and activate MC4WP, then connect your Mailchimp account.
2. Upload `subscribe-plus-for-mc4wp.zip` under **Plugins > Add New > Upload Plugin**.
3. Activate **Subscribe Plus for MC4WP**.

## Integrations

| Plugin | How it works | Where to set it up | Developed against |
|---|---|---|---|
| Fluent Forms | Native field | Form builder | 7.0.1 |
| Everest Forms | Native field | Form builder | 3.7.1 |
| Formidable Forms | Native field | Form builder | 7.3 |
| HappyForms | Native part | Form builder | 1.26.17 |
| JetFormBuilder | Native block | Form editor | 3.6.9.2 |
| WS Form | Native field and form action | Form builder | 1.12.27 |
| Bit Form | Automatic checkbox | MC4WP > Integrations | 3.8.1 |
| Forminator | Automatic checkbox | MC4WP > Integrations | 1.59.1 |
| Event Tickets | Checkbox | MC4WP > Integrations | 5.31.4.1 |
| WishList Member X | Checkbox and lifecycle sync | MC4WP > Integrations | 3.30.0 |

### Native fields

Fluent Forms, Everest Forms, Formidable Forms, HappyForms and JetFormBuilder get a **Mailchimp** field. There is nothing to enable on the MC4WP side.

1. Edit a form and add the Mailchimp field.
2. Set the checkbox label, Mailchimp list, double opt-in and pre-check on the field.
3. Make sure the form has an email field.

A contact is subscribed only when the field is ticked. Pre-check is not recommended, because a pre-checked box may not count as consent in your country.

The JetFormBuilder block does not work inside a repeater.

### WS Form

1. Add the **Mailchimp Opt-in** field to the form.
2. Add the **Subscribe to Mailchimp** action.
3. In the action, choose the audience, the opt-in field and the email field.
4. Optional: double opt-in, update existing subscribers, and merge field mapping (for example `FNAME`, `LNAME`).

### Bit Form and Forminator

No field API was found in the free builders, so MC4WP's checkbox is added to the form. Enable the integration under **MC4WP > Integrations** and choose the lists, label and other options there.

- Forminator: spam, draft and abandoned entries are not subscribed. Entries that only await payment are.
- Bit Form: a saved draft subscribes only once it is submitted. Forms with entry storage turned off cannot subscribe anyone.

### Event Tickets

Enable it under **MC4WP > Integrations**. The checkbox shows on RSVP forms and on Tickets Commerce checkout. RSVP sign-ups are sent when tickets are generated. Tickets Commerce sign-ups are sent when the order is completed.

Not covered: WooCommerce tickets from Event Tickets Plus. Paid payment gateways have not been tested yet.

### WishList Member X

Enable it under **MC4WP > Integrations**. The checkbox shows on registration forms.

After a member opts in, these changes are synced: level added, removed, approved, confirmed, cancelled, uncancelled, expired and unexpired. Sync only updates people who are still subscribed. It never re-subscribes anyone.

Tags have three modes: none, custom only, or automatic plus custom. Automatic tags:

| Tag | Meaning |
|---|---|
| `wlm-event-{event}` | Latest membership event |
| `wlm-status-{event}` | Latest membership status |
| `wlm-level-{id}`, `wlm-level-{name}` | Active levels |
| `wlm-inactive-{id}` | Cancelled or expired levels |

In automatic mode, outdated `wlm-` tags are set to inactive.

The plugin also sends `WLMEVENT`, `WLMSTATUS`, `WLMLEVELS` and `WLMLEVELNAMES`. Add these merge fields to your audience if you want to store them.

Not tested yet: registration with an existing account, and email confirmation.

## Data and privacy

The email address and, when available, the name are sent to Mailchimp through MC4WP. WS Form also sends mapped fields, and WishList Member sends membership data and tags. Nothing is sent without a sign-up or, for members who opted in, a membership change.

## Troubleshooting

- MC4WP sends sign-ups in the background. Check that WP-Cron runs.
- With double opt-in, the contact appears as subscribed only after confirming by email.
- Turn on the MC4WP debug log to see API errors.

## Development

```bash
composer install
composer lint    # WordPress Coding Standards
composer test    # PHPUnit
composer build   # release zip in the project root
```

```
app/
  Core/           Bootstrap
  Integrations/   One folder per plugin
  Runtime/        IntegrationLoader.php
assets/           Scripts and styles
tests/            Unit and integration tests
docs/knowledge/   Notes on each target plugin
```

See [agent.md](agent.md) for the integration rules, [integration-mode.md](integration-mode.md) for adding an integration and [CONTRIBUTING.md](CONTRIBUTING.md) for checks before a pull request.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
