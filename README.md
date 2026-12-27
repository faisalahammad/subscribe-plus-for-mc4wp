<div align="center">

# Subscribe Plus for MC4WP

**Turn your forms, memberships and events into Mailchimp sign-ups.**

An add-on for [MC4WP: Mailchimp for WordPress](https://wordpress.org/plugins/mailchimp-for-wp/) that works with 10 popular WordPress plugins.

![Version](https://img.shields.io/badge/version-1.0.0-2271b1)
![WordPress](https://img.shields.io/badge/WordPress-6.3%2B-21759b?logo=wordpress&logoColor=white)
![Tested up to](https://img.shields.io/badge/tested%20up%20to-7.2-21759b)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777bb4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)

[Features](#features) · [Integrations](#integrations) · [Screenshots](#screenshots) · [Installation](#installation) · [Setup](#setup) · [FAQ](#faq) · [Development](#development)

<br>

<img src=".wordpress-org/screenshot-1.png" alt="All integrations listed on the MC4WP Integrations screen" width="820">

</div>

## About

Your visitors already fill in forms, register as members and RSVP to events. Subscribe Plus for MC4WP lets them join your Mailchimp audience at the same moment.

MC4WP keeps your Mailchimp API key and sends the requests. This plugin connects your other plugins to it, so there is no second account, no second API key and no new settings page.

## Features

| | |
|---|---|
| 🧩 **Native form fields** | Add a Mailchimp field or block in your form builder, like any other field. |
| 🎯 **Settings per field** | Choose the label, list, double opt-in and pre-check for each form. |
| ✅ **Consent first** | A native field subscribes only when the visitor ticks it. |
| 🔁 **Membership sync** | WishList Member X level changes update Mailchimp tags and merge fields. |
| 🎟️ **Events** | Collect sign-ups on RSVP forms and Tickets Commerce checkout. |
| 🪶 **No extra setup** | Uses the Mailchimp connection you already have in MC4WP. |

## Integrations

| Plugin | How it works | Where to set it up | Developed against |
|---|---|---|---|
| [Fluent Forms](#fluent-forms) | Native field | Form builder | 7.0.1 |
| [Everest Forms](#everest-forms) | Native field | Form builder | 3.7.1 |
| [Formidable Forms](#formidable-forms) | Native field | Form builder | 7.3 |
| [HappyForms](#happyforms) | Native part | Form builder | 1.26.17 |
| [JetFormBuilder](#jetformbuilder) | Native block | Form editor | 3.6.9.2 |
| [WS Form](#ws-form) | Native field and form action | Form builder | 1.12.27 |
| [Bit Form](#bit-form-and-forminator) | Automatic checkbox | MC4WP > Integrations | 3.8.1 |
| [Forminator](#bit-form-and-forminator) | Automatic checkbox | MC4WP > Integrations | 1.59.1 |
| [Event Tickets](#event-tickets) | Checkbox | MC4WP > Integrations | 5.31.4.1 |
| [WishList Member X](#wishlist-member-x) | Checkbox and lifecycle sync | MC4WP > Integrations | 3.30.0 |

## Screenshots

Click any image to see it in full size.

### Native form fields

<table>
<tr>
<td width="50%" valign="top" align="center">
<h4 id="fluent-forms">Fluent Forms</h4>
<a href=".wordpress-org/screenshot-2.png"><img src=".wordpress-org/screenshot-2.png" alt="Mailchimp field and its settings in the Fluent Forms editor"></a>
</td>
<td width="50%" valign="top" align="center">
<h4 id="everest-forms">Everest Forms</h4>
<a href=".wordpress-org/screenshot-3.png"><img src=".wordpress-org/screenshot-3.png" alt="Mailchimp field and its settings in the Everest Forms builder"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top" align="center">
<h4 id="formidable-forms">Formidable Forms</h4>
<a href=".wordpress-org/screenshot-4.png"><img src=".wordpress-org/screenshot-4.png" alt="Mailchimp field and its settings in the Formidable Forms builder"></a>
</td>
<td width="50%" valign="top" align="center">
<h4 id="happyforms">HappyForms</h4>
<a href=".wordpress-org/screenshot-5.png"><img src=".wordpress-org/screenshot-5.png" alt="Mailchimp field and live preview in HappyForms"></a>
</td>
</tr>
<tr>
<td colspan="2" align="center">
<h4 id="jetformbuilder">JetFormBuilder</h4>
<a href=".wordpress-org/screenshot-6.png"><img src=".wordpress-org/screenshot-6.png" alt="Mailchimp block and its settings in the JetFormBuilder editor"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top" align="center">
<h4>WS Form: opt-in field</h4>
<a href=".wordpress-org/screenshot-7.png"><img src=".wordpress-org/screenshot-7.png" alt="Mailchimp Opt-in field in the WS Form layout editor"></a>
</td>
<td width="50%" valign="top" align="center">
<h4>WS Form: subscribe action</h4>
<a href=".wordpress-org/screenshot-8.png"><img src=".wordpress-org/screenshot-8.png" alt="Subscribe to Mailchimp action settings in WS Form"></a>
</td>
</tr>
</table>

### Checkbox integrations

These are set up on the **MC4WP > Integrations** screen. Expand to view.

<details>
<summary><b>Show Bit Form, Forminator, Event Tickets and WishList Member X settings</b></summary>
<br>
<table>
<tr>
<td width="50%" valign="top" align="center">
<p><b>Bit Form</b></p>
<a href=".wordpress-org/screenshot-9.png"><img src=".wordpress-org/screenshot-9.png" alt="Bit Form checkbox settings"></a>
</td>
<td width="50%" valign="top" align="center">
<p><b>Forminator</b></p>
<a href=".wordpress-org/screenshot-10.png"><img src=".wordpress-org/screenshot-10.png" alt="Forminator checkbox settings"></a>
</td>
</tr>
<tr>
<td width="50%" valign="top" align="center">
<p><b>Event Tickets</b></p>
<a href=".wordpress-org/screenshot-11.png"><img src=".wordpress-org/screenshot-11.png" alt="Event Tickets checkbox settings"></a>
</td>
<td width="50%" valign="top" align="center">
<p><b>WishList Member X</b></p>
<a href=".wordpress-org/screenshot-12.png"><img src=".wordpress-org/screenshot-12.png" alt="WishList Member X checkbox and tag settings"></a>
</td>
</tr>
</table>
</details>

## Installation

**Requirements**

| | Minimum |
|---|---|
| WordPress | 6.3 |
| PHP | 8.0 |
| MC4WP: Mailchimp for WordPress | Active and connected to Mailchimp |

**Steps**

1. Install and activate [MC4WP](https://wordpress.org/plugins/mailchimp-for-wp/), then connect your Mailchimp account.
2. Download `subscribe-plus-for-mc4wp.zip` from the [latest release](https://github.com/faisalahammad/subscribe-plus-for-mc4wp/releases/latest). To build it from source instead, run:
   ```bash
   composer install && composer build
   ```
3. In WordPress, go to **Plugins > Add New > Upload Plugin** and upload the zip.
4. Activate **Subscribe Plus for MC4WP**.

## Setup

### Native fields

For Fluent Forms, Everest Forms, Formidable Forms, HappyForms and JetFormBuilder. There is nothing to enable in MC4WP.

1. Edit a form and add the **Mailchimp** field.
2. Set the checkbox label, Mailchimp list, double opt-in and pre-check on the field.
3. Make sure the form has an email field.

> [!NOTE]
> Pre-check is not recommended, because a pre-checked box may not count as consent in your country. The JetFormBuilder block does not work inside a repeater.

### WS Form

1. Add the **Mailchimp Opt-in** field to the form.
2. Add the **Subscribe to Mailchimp** action.
3. In the action, choose the audience, the opt-in field and the email field.
4. Optional: turn on double opt-in, update existing subscribers, or map merge fields such as `FNAME` and `LNAME`.

### Bit Form and Forminator

No field API was found in the free builders, so MC4WP's checkbox is added to the form. Enable the integration under **MC4WP > Integrations**, then choose the lists and label.

- **Forminator:** spam, draft and abandoned entries are not subscribed. Entries that only await payment are.
- **Bit Form:** a saved draft subscribes only once it is submitted. Forms with entry storage turned off cannot subscribe anyone.

### Event Tickets

Enable it under **MC4WP > Integrations**. The checkbox shows on RSVP forms and on Tickets Commerce checkout.

- RSVP sign-ups are sent when tickets are generated.
- Tickets Commerce sign-ups are sent when the order is completed.

> [!IMPORTANT]
> WooCommerce tickets from Event Tickets Plus are not covered. Paid payment gateways have not been tested yet.

### WishList Member X

Enable it under **MC4WP > Integrations**. The checkbox shows on registration forms.

After a member opts in, these changes are synced: level added, removed, approved, confirmed, cancelled, uncancelled, expired and unexpired. Sync only updates people who are still subscribed. It never re-subscribes anyone.

<details>
<summary><b>Tags and merge fields</b></summary>
<br>

Tags have three modes: none, custom only, or automatic plus custom.

| Automatic tag | Meaning |
|---|---|
| `wlm-event-{event}` | Latest membership event |
| `wlm-status-{event}` | Latest membership status |
| `wlm-level-{id}`, `wlm-level-{name}` | Active levels |
| `wlm-inactive-{id}` | Cancelled or expired levels |

In automatic mode, outdated `wlm-` tags are set to inactive.

The plugin also sends `WLMEVENT`, `WLMSTATUS`, `WLMLEVELS` and `WLMLEVELNAMES`. Add these merge fields to your audience if you want to store them.

</details>

> [!IMPORTANT]
> Registration with an existing account, and email confirmation, have not been tested yet.

## Consent and privacy

- A native field subscribes only when the visitor ticks it.
- Spam and draft entries are not subscribed.
- Bit Form, Forminator, Event Tickets and WishList Member X follow MC4WP's integration settings. If you turn on **implicit** mode there, people are subscribed without a checkbox.
- Data goes to Mailchimp through MC4WP only on a sign-up, or on a membership change for a member who opted in.

| Data sent | When |
|---|---|
| Email address and visitor IP address | Every sign-up (MC4WP adds the IP) |
| Name | When the form or account provides it |
| Mapped form fields | WS Form |
| Membership event, level IDs, level names and tags | WishList Member X |

Mailchimp is provided by Intuit: [Terms of use](https://mailchimp.com/legal/terms/) and [Privacy statement](https://www.intuit.com/privacy/statement/).

## FAQ

<details>
<summary><b>Do I need MC4WP?</b></summary>
<br>
Yes. The free MC4WP: Mailchimp for WordPress plugin must be active.
</details>

<details>
<summary><b>Does the plugin have its own settings page?</b></summary>
<br>
No. Settings are on the form field, the form action or the MC4WP > Integrations screen.
</details>

<details>
<summary><b>Why is someone not subscribed yet?</b></summary>
<br>

- With double opt-in, the contact appears as subscribed only after confirming by email.
- MC4WP sends sign-ups in the background, so check that WP-Cron runs.
- Turn on the MC4WP debug log to see API errors.

</details>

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

## Contributing

Read [CONTRIBUTING.md](CONTRIBUTING.md) for the checks to run before a pull request, [agent.md](agent.md) for the integration rules and [integration-mode.md](integration-mode.md) for adding a new integration.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

<div align="center">

Made by [Faisal Ahammad](https://github.com/faisalahammad)

</div>
