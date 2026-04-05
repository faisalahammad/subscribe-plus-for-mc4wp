<?php
declare(strict_types=1);

function wp_json_encode($value) {
	return json_encode($value);
}

require_once dirname(__DIR__) . '/app/Integrations/FluentForms/SubscriptionDataBuilder.php';

use SPMC4WP\Integrations\FluentForms\SubscriptionDataBuilder;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$form = (object) array(
	'id'     => 12,
	'fields' => array(
		'fields' => array(
			array(
				'element'    => 'input_name',
				'attributes' => array(
					'name' => 'names',
				),
				'fields'     => array(
					'first_name' => array(
						'attributes' => array(
							'name' => 'first_name',
						),
						'settings'   => array(
							'visible' => true,
						),
					),
					'last_name'  => array(
						'attributes' => array(
							'name' => 'last_name',
						),
						'settings'   => array(
							'visible' => true,
						),
					),
				),
			),
			array(
				'element'    => 'input_email',
				'attributes' => array(
					'name' => 'email_address',
				),
			),
		),
	),
);

$payload = SubscriptionDataBuilder::build(
	$form,
	array(
		'email_address' => 'jane@example.com',
		'names'         => array(
			'first_name' => 'Jane',
			'last_name'  => 'Doe',
		),
	)
);

assert_same('jane@example.com', $payload['EMAIL'], 'Builder should map the first Fluent Forms email field.');
assert_same('Jane Doe', $payload['NAME'], 'Builder should build a full display name from grouped name fields.');
assert_same('Jane', $payload['FNAME'], 'Builder should map the first name.');
assert_same('Doe', $payload['LNAME'], 'Builder should map the last name.');

$fallback_payload = SubscriptionDataBuilder::build(
	(object) array(
		'id'     => 33,
		'fields' => array(
			'fields' => array(
				array(
					'element'    => 'input_email',
					'attributes' => array(
						'name' => 'email',
					),
				),
			),
		),
	),
	array(
		'email'      => 'sam@example.com',
		'first_name' => 'Sam',
		'last_name'  => 'Taylor',
	)
);

assert_same('sam@example.com', $fallback_payload['EMAIL'], 'Builder should still map a flat email field.');
assert_same('Sam Taylor', $fallback_payload['NAME'], 'Builder should fall back to flat first and last name fields.');
assert_same('Sam', $fallback_payload['FNAME'], 'Builder should fall back to flat first name fields.');
assert_same('Taylor', $fallback_payload['LNAME'], 'Builder should fall back to flat last name fields.');

$raw_form_payload = SubscriptionDataBuilder::build(
	(object) array(
		'id'          => 44,
		'form_fields' => wp_json_encode(
			array(
				'fields' => array(
					array(
						'element'    => 'input_email',
						'attributes' => array(
							'name' => 'work_email',
						),
					),
					array(
						'element'    => 'input_name',
						'attributes' => array(
							'name' => 'full_name',
						),
						'fields'     => array(
							'first_name' => array(
								'attributes' => array(
									'name' => 'first_name',
								),
								'settings'   => array(
									'visible' => true,
								),
							),
							'last_name'  => array(
								'attributes' => array(
									'name' => 'last_name',
								),
								'settings'   => array(
									'visible' => true,
								),
							),
						),
					),
				),
			)
		),
	),
	array(
		'work_email' => 'alex@example.com',
		'full_name'  => array(
			'first_name' => 'Alex',
			'last_name'  => 'Morgan',
		),
	)
);

assert_same('alex@example.com', $raw_form_payload['EMAIL'], 'Builder should parse email fields from raw Fluent Forms form JSON.');
assert_same('Alex Morgan', $raw_form_payload['NAME'], 'Builder should parse grouped name fields from raw Fluent Forms form JSON.');

echo 'FluentFormsSubscriptionDataBuilderTest passed' . PHP_EOL;
