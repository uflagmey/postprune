<?php
/**
 *
 * Post Prune. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Uwe Flagmeyer
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace uflagmey\postprune\prune;

/**
 * The rules for the per-forum settings, in one place: used when the ACP forum
 * form is saved and by the ACP preview with the values in the form.
 * Static, no service: an outdated container after a file upload still finds it.
 */
class settings
{
	/**
	 * @var array Default per-forum settings, the one place for the code (rc1). The published migrations m1/m3 keep
	 *			their literal values (published migrations are never changed); tests/prune/defaults_test.php checks
	 *			that they match.
	 */
	const DEFAULTS = [
		'uflagmey_pp_mode'			=> query_builder::MODE_OFF,
		'uflagmey_pp_days'			=> 30,
		'uflagmey_pp_keep_first'	=> 1,
		'uflagmey_pp_skip_sticky'	=> 1,
		'uflagmey_pp_count_sync'	=> 0,
		'uflagmey_pp_scope'			=> query_builder::SCOPE_FORUM,
		'uflagmey_pp_rule'			=> query_builder::RULE_AGE,
		'uflagmey_pp_keep_count'	=> 100,
	];

	/** @var int Range of the post age in days (USINT column uflagmey_pp_days) */
	const DAYS_MIN = 1;
	const DAYS_MAX = 65535;

	/** @var int A posted value that is no plain number; every rule in errors() rejects it (rc1) */
	const INVALID = -1;

	/** @var array Settings the ACP preview takes from the form; mode and count_sync do not change the count */
	const PREVIEW_KEYS = [
		'uflagmey_pp_scope',
		'uflagmey_pp_rule',
		'uflagmey_pp_days',
		'uflagmey_pp_keep_count',
		'uflagmey_pp_keep_first',
		'uflagmey_pp_skip_sticky',
	];

	/**
	 * @var array The three variants of the ACP form (rc2) and the scope/rule each one stands for. The form field
	 *			uflagmey_pp_variant is only another input for these two columns; nothing else is stored.
	 */
	const VARIANTS = [
		1 => ['uflagmey_pp_scope' => query_builder::SCOPE_FORUM, 'uflagmey_pp_rule' => query_builder::RULE_AGE],
		2 => ['uflagmey_pp_scope' => query_builder::SCOPE_MARKED, 'uflagmey_pp_rule' => query_builder::RULE_AGE],
		3 => ['uflagmey_pp_scope' => query_builder::SCOPE_MARKED, 'uflagmey_pp_rule' => query_builder::RULE_COUNT],
	];

	/** @var array Settings that only apply to some variants (rc2): key => variants; all others apply to every variant */
	const APPLIES = [
		'uflagmey_pp_keep_count'	=> [3],
		'uflagmey_pp_skip_sticky'	=> [1],
	];

	/** @var array Yes/no settings and the language key of their error */
	const SWITCHES = [
		'uflagmey_pp_keep_first'	=> 'UFLAGMEY_PP_ERR_KEEP_FIRST',
		'uflagmey_pp_skip_sticky'	=> 'UFLAGMEY_PP_ERR_SKIP_STICKY',
		'uflagmey_pp_count_sync'	=> 'UFLAGMEY_PP_ERR_COUNT_SYNC',
	];

	/**
	 * A posted setting as an integer, strictly (rc1): only a plain sequence of digits (at most 9) is a
	 * number. Anything else (an array, which the request class hands over as the empty default, "7.9",
	 * "12abc", "-5", an empty field) becomes INVALID, so saving and the preview show an error instead of
	 * silently storing a cast value.
	 *
	 * @param mixed $value	request::variable($key, '')
	 * @return int
	 */
	public static function posted_int($value)
	{
		return (is_string($value) && preg_match('/^[0-9]{1,9}$/', $value)) ? (int) $value : self::INVALID;
	}

	/**
	 * Scope and rule of a variant of the ACP form (rc2).
	 *
	 * @param int $variant	posted_int() of the posted uflagmey_pp_variant
	 * @return array|null	['uflagmey_pp_scope' => int, 'uflagmey_pp_rule' => int]; null for an unknown variant
	 */
	public static function variant_settings($variant)
	{
		return isset(self::VARIANTS[$variant]) ? self::VARIANTS[$variant] : null;
	}

	/**
	 * The variant a stored scope/rule pair stands for (rc2), to preselect it in the form.
	 *
	 * @param array $forum	uflagmey_pp_scope and uflagmey_pp_rule (missing: default)
	 * @return int	1, 2 or 3; 0 if the pair is no variant ("whole forum" + "count", unknown values)
	 */
	public static function variant(array $forum)
	{
		$pair = [
			'uflagmey_pp_scope'	=> (int) ($forum['uflagmey_pp_scope'] ?? self::DEFAULTS['uflagmey_pp_scope']),
			'uflagmey_pp_rule'	=> (int) ($forum['uflagmey_pp_rule'] ?? self::DEFAULTS['uflagmey_pp_rule']),
		];
		$variant = array_search($pair, self::VARIANTS, true);

		return $variant === false ? 0 : (int) $variant;
	}

	/**
	 * Does a setting apply to a variant (rc2)? Settings not in APPLIES apply to every variant.
	 *
	 * @param string	$key
	 * @param int		$variant
	 * @return bool
	 */
	public static function applies($key, $variant)
	{
		return !isset(self::APPLIES[$key]) || in_array((int) $variant, self::APPLIES[$key], true);
	}

	/**
	 * The variants a setting applies to (rc2), for the form's show/hide.
	 *
	 * @param string $key
	 * @return array	List of variants
	 */
	public static function applies_to($key)
	{
		return array_values(array_filter(array_keys(self::VARIANTS), function ($variant) use ($key) {
			return self::applies($key, $variant);
		}));
	}

	/**
	 * The variants with a given scope or rule (rc2), for the form's show/hide.
	 *
	 * @param string	$key	uflagmey_pp_scope or uflagmey_pp_rule
	 * @param int		$value
	 * @return array	List of variants
	 */
	public static function variants_with($key, $value)
	{
		return array_keys(array_filter(self::VARIANTS, function ($pair) use ($key, $value) {
			return $pair[$key] === (int) $value;
		}));
	}

	/**
	 * Errors of a set of settings. Only the keys present are checked, so the
	 * same rules apply to the complete forum data when saving and to the
	 * preview values (stored settings overlaid with the form).
	 * uflagmey_pp_variant (rc2) is only passed in when the posted variant is unknown: then exactly one
	 * error for it and none for scope and rule, which keep their stored values.
	 *
	 * @param array $settings	uflagmey_pp_* => value
	 * @return array	List of [language key, argument, …], empty if valid
	 */
	public static function errors(array $settings)
	{
		$errors = [];
		$int = function ($key) use ($settings) {
			return (int) $settings[$key];
		};

		if (array_key_exists('uflagmey_pp_variant', $settings) && self::variant_settings($int('uflagmey_pp_variant')) === null)
		{
			$errors[] = ['UFLAGMEY_PP_ERR_VARIANT'];
			unset($settings['uflagmey_pp_scope'], $settings['uflagmey_pp_rule']);
		}

		if (array_key_exists('uflagmey_pp_mode', $settings)
			&& !in_array($int('uflagmey_pp_mode'), [query_builder::MODE_OFF, query_builder::MODE_DRYRUN, query_builder::MODE_ACTIVE], true))
		{
			$errors[] = ['UFLAGMEY_PP_ERR_MODE'];
		}

		if (array_key_exists('uflagmey_pp_scope', $settings)
			&& !in_array($int('uflagmey_pp_scope'), [query_builder::SCOPE_FORUM, query_builder::SCOPE_MARKED], true))
		{
			$errors[] = ['UFLAGMEY_PP_ERR_SCOPE'];
		}

		if (array_key_exists('uflagmey_pp_days', $settings)
			&& ($int('uflagmey_pp_days') < self::DAYS_MIN || $int('uflagmey_pp_days') > self::DAYS_MAX))
		{
			$errors[] = ['UFLAGMEY_PP_ERR_DAYS', self::DAYS_MAX];
		}

		if (array_key_exists('uflagmey_pp_rule', $settings))
		{
			$rule = $int('uflagmey_pp_rule');
			if (!in_array($rule, [query_builder::RULE_AGE, query_builder::RULE_COUNT], true))
			{
				$errors[] = ['UFLAGMEY_PP_ERR_RULE'];
			}
			else if ($rule === query_builder::RULE_COUNT && (int) ($settings['uflagmey_pp_scope'] ?? query_builder::SCOPE_FORUM) !== query_builder::SCOPE_MARKED)
			{
				$errors[] = ['UFLAGMEY_PP_ERR_RULE_SCOPE'];
			}
		}

		if (array_key_exists('uflagmey_pp_keep_count', $settings)
			&& ($int('uflagmey_pp_keep_count') < query_builder::KEEP_COUNT_MIN || $int('uflagmey_pp_keep_count') > query_builder::KEEP_COUNT_MAX))
		{
			$errors[] = ['UFLAGMEY_PP_ERR_KEEP_COUNT', query_builder::KEEP_COUNT_MIN, query_builder::KEEP_COUNT_MAX];
		}

		foreach (self::SWITCHES as $key => $error)
		{
			if (array_key_exists($key, $settings) && !in_array($int($key), [0, 1], true))
			{
				$errors[] = [$error];
			}
		}

		return $errors;
	}

	/**
	 * "When in doubt, delete nothing" (rc1): does this version NOT understand a stored forum row?
	 * True for an unknown mode, scope or rule value, and for a scope/rule other than the default
	 * stored in a row whose schema marker does not cover that setting yet (update incomplete,
	 * database restored, downgrade and back). Such a forum is skipped by cron, dry run, preview
	 * and topic notice; never a fallback to a broader rule. Only the keys present are checked.
	 *
	 * @param array	$forum	Forum row (uflagmey_pp_* columns as read from the database)
	 * @param int	$schema	schema::version()
	 * @return bool
	 */
	public static function doubt(array $forum, $schema)
	{
		$known = [
			'uflagmey_pp_mode'	=> [[query_builder::MODE_OFF, query_builder::MODE_DRYRUN, query_builder::MODE_ACTIVE], 0],
			'uflagmey_pp_scope'	=> [[query_builder::SCOPE_FORUM, query_builder::SCOPE_MARKED], schema::TOPIC_SCOPE],
			'uflagmey_pp_rule'	=> [[query_builder::RULE_AGE, query_builder::RULE_COUNT], schema::KEEP_COUNT],
		];

		foreach ($known as $key => list($values, $since))
		{
			if (!array_key_exists($key, $forum) || $forum[$key] === null)
			{
				continue;
			}

			$value = (int) $forum[$key];
			if (!in_array($value, $values, true) || ((int) $schema < $since && $value !== $values[0]))
			{
				return true;
			}
		}

		return false;
	}
}
