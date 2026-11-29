<?php
/**
 *
 * Post Prune. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Uwe Flagmeyer
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace uflagmey\postprune\tests\prune;

use uflagmey\postprune\prune\settings;

/**
 * The rules of the per-forum settings (beta5): one function for saving and preview.
 */
class settings_test extends \PHPUnit\Framework\TestCase
{
	protected function valid()
	{
		return [
			'uflagmey_pp_mode'			=> 2,
			'uflagmey_pp_scope'			=> 1,
			'uflagmey_pp_rule'			=> 1,
			'uflagmey_pp_days'			=> 30,
			'uflagmey_pp_keep_count'	=> 100,
			'uflagmey_pp_keep_first'	=> 1,
			'uflagmey_pp_skip_sticky'	=> 0,
			'uflagmey_pp_count_sync'	=> 1,
		];
	}

	protected function keys(array $settings)
	{
		return array_map(function ($error) {
			return $error[0];
		}, settings::errors($settings));
	}

	public function test_valid_settings_and_bounds()
	{
		$this->assertSame([], settings::errors($this->valid()));
		$this->assertSame([], settings::errors(['uflagmey_pp_days' => 1, 'uflagmey_pp_keep_count' => 65535]));
		$this->assertSame([], settings::errors(['uflagmey_pp_days' => 65535, 'uflagmey_pp_keep_count' => 1]));
		$this->assertSame([], settings::errors([]), 'only keys present are checked');
	}

	public function test_each_rule()
	{
		$cases = [
			['uflagmey_pp_mode', 3, 'UFLAGMEY_PP_ERR_MODE'],
			['uflagmey_pp_mode', -1, 'UFLAGMEY_PP_ERR_MODE'],
			['uflagmey_pp_scope', 2, 'UFLAGMEY_PP_ERR_SCOPE'],
			['uflagmey_pp_rule', 5, 'UFLAGMEY_PP_ERR_RULE'],
			['uflagmey_pp_days', 0, 'UFLAGMEY_PP_ERR_DAYS'],
			['uflagmey_pp_days', 65536, 'UFLAGMEY_PP_ERR_DAYS'],
			['uflagmey_pp_keep_count', 0, 'UFLAGMEY_PP_ERR_KEEP_COUNT'],
			['uflagmey_pp_keep_count', 65536, 'UFLAGMEY_PP_ERR_KEEP_COUNT'],
			['uflagmey_pp_keep_first', 7, 'UFLAGMEY_PP_ERR_KEEP_FIRST'],
			['uflagmey_pp_skip_sticky', 2, 'UFLAGMEY_PP_ERR_SKIP_STICKY'],
			['uflagmey_pp_count_sync', -1, 'UFLAGMEY_PP_ERR_COUNT_SYNC'],
		];
		foreach ($cases as list($key, $value, $error))
		{
			$this->assertSame([$error], $this->keys([$key => $value] + ($key === 'uflagmey_pp_scope' ? ['uflagmey_pp_rule' => 0] : []) + $this->valid()), "$key = $value");
		}
	}

	public function test_rule_count_needs_marked_topics()
	{
		$this->assertSame(['UFLAGMEY_PP_ERR_RULE_SCOPE'], $this->keys(['uflagmey_pp_scope' => 0] + $this->valid()));
		$this->assertSame(['UFLAGMEY_PP_ERR_RULE_SCOPE'], $this->keys(['uflagmey_pp_rule' => 1]), 'no scope: whole forum');
		$this->assertSame([], $this->keys(['uflagmey_pp_scope' => 0, 'uflagmey_pp_rule' => 0] + $this->valid()));
	}

	public function test_arguments_for_the_messages()
	{
		$this->assertSame([['UFLAGMEY_PP_ERR_DAYS', 65535], ['UFLAGMEY_PP_ERR_KEEP_COUNT', 1, 65535]],
			settings::errors(['uflagmey_pp_days' => 0, 'uflagmey_pp_keep_count' => 0]));
	}

	/**
	 * rc2 (U-01): the three variants of the form and their scope/rule, both ways.
	 */
	public function test_variants_both_ways()
	{
		$table = [1 => [0, 0], 2 => [1, 0], 3 => [1, 1]];
		foreach ($table as $variant => list($scope, $rule))
		{
			$this->assertSame(['uflagmey_pp_scope' => $scope, 'uflagmey_pp_rule' => $rule], settings::variant_settings($variant), "variant $variant");
			$this->assertSame($variant, settings::variant(['uflagmey_pp_scope' => $scope, 'uflagmey_pp_rule' => $rule]), "scope $scope, rule $rule");
			$this->assertSame($variant, settings::variant(['uflagmey_pp_scope' => (string) $scope, 'uflagmey_pp_rule' => (string) $rule]), 'database strings');
			$this->assertSame([], settings::errors(settings::variant_settings($variant)), "variant $variant is a valid pair");
		}
		foreach ([0, 4, 7, -1, settings::INVALID] as $variant)
		{
			$this->assertNull(settings::variant_settings($variant), "variant $variant");
		}
		$this->assertSame(0, settings::variant(['uflagmey_pp_scope' => 0, 'uflagmey_pp_rule' => 1]), 'whole forum + count is no variant');
		$this->assertSame(0, settings::variant(['uflagmey_pp_scope' => 2, 'uflagmey_pp_rule' => 0]), 'unknown scope');
		$this->assertSame(1, settings::variant([]), 'defaults');
	}

	public function test_unknown_variant_is_one_error_without_scope_rule_follow_ups()
	{
		$this->assertSame(['UFLAGMEY_PP_ERR_VARIANT'], $this->keys(['uflagmey_pp_variant' => settings::INVALID] + $this->valid()));
		$this->assertSame(['UFLAGMEY_PP_ERR_VARIANT'], $this->keys(['uflagmey_pp_variant' => 4, 'uflagmey_pp_scope' => 0, 'uflagmey_pp_rule' => 1]),
			'stored "whole forum + count" gives no follow-up error');
		$this->assertSame(['UFLAGMEY_PP_ERR_VARIANT', 'UFLAGMEY_PP_ERR_DAYS'], $this->keys(['uflagmey_pp_variant' => 0, 'uflagmey_pp_days' => 0]),
			'other fields are still checked');
		$this->assertSame([], $this->keys(['uflagmey_pp_variant' => 3] + $this->valid()), 'a known variant passed in is no error');
	}

	public function test_variant_lists_for_the_form()
	{
		$this->assertSame([3], settings::applies_to('uflagmey_pp_keep_count'));
		$this->assertSame([1], settings::applies_to('uflagmey_pp_skip_sticky'));
		$this->assertSame([1, 2, 3], settings::applies_to('uflagmey_pp_days'));
		$this->assertSame([1], settings::variants_with('uflagmey_pp_scope', 0));
		$this->assertSame([2, 3], settings::variants_with('uflagmey_pp_scope', 1));
		$this->assertSame([1, 2], settings::variants_with('uflagmey_pp_rule', 0));
		$this->assertSame([3], settings::variants_with('uflagmey_pp_rule', 1));
	}

	public function test_applies()
	{
		$this->assertTrue(settings::applies('uflagmey_pp_keep_count', 3));
		$this->assertFalse(settings::applies('uflagmey_pp_keep_count', 1));
		$this->assertFalse(settings::applies('uflagmey_pp_keep_count', 2));
		$this->assertTrue(settings::applies('uflagmey_pp_skip_sticky', 1));
		$this->assertFalse(settings::applies('uflagmey_pp_skip_sticky', 2));
		$this->assertFalse(settings::applies('uflagmey_pp_skip_sticky', 3));
		foreach ([1, 2, 3] as $variant)
		{
			foreach (['uflagmey_pp_days', 'uflagmey_pp_keep_first', 'uflagmey_pp_count_sync', 'uflagmey_pp_mode'] as $key)
			{
				$this->assertTrue(settings::applies($key, $variant), "$key, variant $variant");
			}
		}
	}
}
