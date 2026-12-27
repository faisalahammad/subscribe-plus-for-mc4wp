=== Subscribe Plus for MC4WP ===
Contributors: faisalahammad
Tags: mailchimp, mc4wp, newsletter, opt-in, forms
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds Mailchimp for WordPress (MC4WP) sign-ups to popular form, membership and event plugins.

== Description ==

Subscribe Plus for MC4WP is an add-on for [MC4WP: Mailchimp for WordPress](https://wordpress.org/plugins/mailchimp-for-wp/). It lets visitors join your Mailchimp audience while they fill in a form, register as a member or RSVP to an event.

MC4WP holds your Mailchimp API key and sends the requests. This plugin connects other plugins to it.

= Form builders with a native Mailchimp field =

Add the field from the form builder. The label, Mailchimp list, double opt-in and pre-check are set on the field itself.

* Fluent Forms
* Everest Forms
* Formidable Forms
* HappyForms
* JetFormBuilder (block)
* WS Form (field plus a "Subscribe to Mailchimp" form action)

= Form builders with an automatic checkbox =

These plugins have no field API that we could use in the free version, so MC4WP's checkbox is added to the form. Turn them on under MC4WP > Integrations.

* Bit Form
* Forminator

= Membership and event plugins =

Turn them on under MC4WP > Integrations.

* Event Tickets: RSVP and Tickets Commerce checkout
* WishList Member X: registration sign-up, level changes and tags

= Consent =

* A native field subscribes only when the visitor ticks it.
* Spam and draft entries are not subscribed.
* Bit Form, Forminator, Event Tickets and WishList Member follow MC4WP's integration settings. If you turn on implicit mode there, people are subscribed without a checkbox.
* Membership changes only update people who opted in and are still subscribed. They never re-subscribe anyone.

= External service =

This plugin sends data to Mailchimp through MC4WP. Nothing is sent unless a sign-up happens through one of the integrations you set up, or a member who opted in has a membership change.

The data sent is the email address, the name when the form or account provides it, and the visitor's IP address, which MC4WP adds to the sign-up. WS Form also sends the fields you map. WishList Member also sends the membership event, level IDs, level names and tags.

Mailchimp is provided by Intuit: [Terms of use](https://mailchimp.com/legal/terms/), [Privacy statement](https://www.intuit.com/privacy/statement/).

== Installation ==

1. Install and activate "MC4WP: Mailchimp for WordPress", then connect it to your Mailchimp account.
2. Upload the `subscribe-plus-for-mc4wp` folder to `/wp-content/plugins/`, or upload the zip under Plugins > Add New > Upload Plugin.
3. Activate "Subscribe Plus for MC4WP".
4. For a form builder with a native field, edit a form and add the Mailchimp field. For WS Form, also add the "Subscribe to Mailchimp" action.
5. For every other integration, go to MC4WP > Integrations, open the integration, enable it and choose your lists.

== Frequently Asked Questions ==

= Do I need MC4WP? =

Yes. The free "MC4WP: Mailchimp for WordPress" plugin must be active.

= Does the plugin have its own settings page? =

No. Settings are on the form field, the form action or the MC4WP > Integrations screen.

= Why is someone not subscribed yet? =

With double opt-in on, Mailchimp waits until the person confirms by email. MC4WP also sends the request in the background, so check that WP-Cron runs and look at the MC4WP debug log.

= Can I use the JetFormBuilder block inside a repeater? =

No. That is not supported.

= Are WooCommerce tickets from Event Tickets Plus supported? =

No. Only RSVP and Tickets Commerce are supported.

== Screenshots ==

1. All integrations on the MC4WP > Integrations screen.
2. Fluent Forms: the Mailchimp field and its settings in the form editor.
3. Everest Forms: the Mailchimp field and its settings in the form builder.
4. Formidable Forms: the Mailchimp field and its settings in the form builder.
5. HappyForms: the Mailchimp field and its settings, with the live preview.
6. JetFormBuilder: the Mailchimp block and its settings in the block editor.
7. WS Form: the Mailchimp Opt-in field in the layout editor.
8. WS Form: the "Subscribe to Mailchimp" action with audience, opt-in field, email field and merge field mapping.
9. Bit Form: checkbox settings under MC4WP > Integrations.
10. Forminator: checkbox settings under MC4WP > Integrations.
11. Event Tickets: checkbox settings for RSVP and Tickets Commerce checkout.
12. WishList Member X: checkbox settings and Mailchimp tags for members.

== Changelog ==

= 0.1.0 =
* First release.
* Native Mailchimp fields for Fluent Forms, Everest Forms, Formidable Forms, HappyForms, JetFormBuilder and WS Form.
* Checkbox integrations for Bit Form, Forminator, Event Tickets and WishList Member X.

== Upgrade Notice ==

= 0.1.0 =
First release.
