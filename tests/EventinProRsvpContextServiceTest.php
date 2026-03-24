<?php
declare(strict_types=1);

$GLOBALS['spmc4wp_posts'] = array(
	701 => (object) array(
		'ID'          => 701,
		'post_type'   => 'etn_rsvp',
		'post_parent' => 0,
		'post_title'  => 'Ada Lovelace',
	),
	702 => (object) array(
		'ID'          => 702,
		'post_type'   => 'etn_rsvp',
		'post_parent' => 701,
		'post_title'  => 'Grace Hopper',
	),
);

$GLOBALS['spmc4wp_post_meta'] = array(
	701 => array(
		'event_id'           => 55,
		'attendee_email'     => 'ada@example.com',
		'etn_rsvp_value'     => 'going',
		'number_of_attendee' => 2,
	),
	702 => array(
		'event_id'       => 55,
		'attendee_email' => 'grace@example.com',
	),
	55 => array(),
);

function get_posts(array $args): array {
	$posts = array();

	foreach ($GLOBALS['spmc4wp_posts'] as $post) {
		if (($args['post_type'] ?? '') !== $post->post_type) {
			continue;
		}

		if (isset($args['post_parent']) && (int) $args['post_parent'] !== (int) $post->post_parent) {
			continue;
		}

		$matches = true;
		foreach ((array) ($args['meta_query'] ?? array()) as $meta_query) {
			if (! is_array($meta_query) || ! isset($meta_query['key'])) {
				continue;
			}

			$value = $GLOBALS['spmc4wp_post_meta'][$post->ID][$meta_query['key']] ?? null;
			if ((string) $value !== (string) $meta_query['value']) {
				$matches = false;
				break;
			}
		}

		if ($matches) {
			$posts[] = $post;
		}
	}

	return $posts;
}

function get_post_meta($post_id, $meta_key, $single = false) {
	unset($single);

	return $GLOBALS['spmc4wp_post_meta'][(int) $post_id][$meta_key] ?? '';
}

function get_the_title($post_id): string {
	if (isset($GLOBALS['spmc4wp_posts'][(int) $post_id])) {
		return (string) $GLOBALS['spmc4wp_posts'][(int) $post_id]->post_title;
	}

	if (55 === (int) $post_id) {
		return 'AI Summit';
	}

	return '';
}

require_once dirname(__DIR__) . '/app/Integrations/EventinPro/RsvpContextService.php';

use SPMC4WP\Integrations\EventinPro\RsvpContextService;

function assert_same($expected, $actual, string $message): void {
	if ($expected !== $actual) {
		fwrite(STDERR, $message . PHP_EOL . 'Expected: ' . var_export($expected, true) . PHP_EOL . 'Actual: ' . var_export($actual, true) . PHP_EOL);
		exit(1);
	}
}

$service = new RsvpContextService();
$context = $service->get_by_event_and_email(55, 'ada@example.com');

assert_same(701, $context['rsvp_id'], 'Context should preserve the parent RSVP post ID.');
assert_same(55, $context['event_id'], 'Context should preserve the Eventin event ID.');
assert_same('AI Summit', $context['event_title'], 'Context should expose the event title.');
assert_same('going', $context['rsvp_status'], 'Context should expose the saved RSVP status.');
assert_same(2, $context['attendee_count'], 'Context should expose the saved attendee count.');
assert_same(array(701, 702), $context['attendee_ids'], 'Context should expose the parent and child attendee IDs.');
assert_same('ada@example.com', $context['primary_attendee']['attendee_email'], 'Context should expose the primary attendee email.');

echo 'EventinProRsvpContextServiceTest passed' . PHP_EOL;
