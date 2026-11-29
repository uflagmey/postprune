<?php
/**
 *
 * Post Prune. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Uwe Flagmeyer
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace uflagmey\postprune\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use uflagmey\postprune\prune\pruner;
use uflagmey\postprune\prune\query_builder;
use uflagmey\postprune\prune\schema;
use uflagmey\postprune\prune\settings;

/**
 * Adds the per-forum post prune settings to ACP > Forums > Edit forum.
 */
class listener implements EventSubscriberInterface
{
	/** @var int Upper bound of the USINT column uflagmey_pp_days (rules: prune\settings) */
	const DAYS_MAX = settings::DAYS_MAX;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\config\config|null */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface|null */
	protected $db;

	/** @var query_builder|null */
	protected $query_builder;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var \phpbb\auth\auth|null */
	protected $auth;

	/** @var \phpbb\user|null */
	protected $user;

	/** @var pruner|null */
	protected $pruner;

	/** @var string */
	protected $adm_path;

	/** @var string Preview result for the form (request without JavaScript) */
	protected $preview = '';

	/** @var bool The forum form posted an unknown variant (rc2; set by request_data(), read by validate_data()) */
	protected $invalid_variant = false;

	/**
	 * New arguments are optional and appended: after an upload over an active
	 * older version, phpBB may still run the old container with the old arguments.
	 *
	 * @param \phpbb\language\language					$language
	 * @param \phpbb\request\request_interface			$request
	 * @param \phpbb\config\config|null					$config
	 * @param \phpbb\db\driver\driver_interface|null		$db
	 * @param query_builder|null						$query_builder
	 * @param string									$root_path
	 * @param string									$php_ext
	 * @param \phpbb\auth\auth|null						$auth
	 * @param \phpbb\user|null							$user
	 * @param pruner|null								$pruner
	 * @param string									$adm_path	phpBB's admin directory relative to $root_path
	 */
	public function __construct(\phpbb\language\language $language, \phpbb\request\request_interface $request, ?\phpbb\config\config $config = null, ?\phpbb\db\driver\driver_interface $db = null, ?query_builder $query_builder = null, $root_path = '', $php_ext = 'php', ?\phpbb\auth\auth $auth = null, ?\phpbb\user $user = null, ?pruner $pruner = null, $adm_path = 'adm/')
	{
		$this->language = $language;
		$this->request = $request;
		$this->config = $config;
		$this->db = $db;
		$this->query_builder = $query_builder;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->auth = $auth;
		$this->user = $user;
		$this->pruner = $pruner;
		$this->adm_path = $adm_path;
	}

	/**
	 * Forum scope and topic marks are usable (schema marker set, current container).
	 *
	 * @return bool
	 */
	protected function topic_scope()
	{
		return schema::topic_scope($this->config) && $this->db !== null && $this->query_builder !== null;
	}

	/**
	 * Deletion rule and keep count are usable (schema marker 3, current container).
	 *
	 * @return bool
	 */
	protected function keep_count()
	{
		return $this->topic_scope() && schema::keep_count($this->config);
	}

	/**
	 * The ACP preview is usable: complete update (schema marker 3) and a
	 * container that has all its services.
	 *
	 * @return bool
	 */
	protected function preview_available()
	{
		return $this->keep_count() && $this->auth !== null && $this->user !== null && $this->pruner !== null;
	}

	public static function getSubscribedEvents()
	{
		return [
			'core.acp_manage_forums_request_data'		=> 'request_data',
			'core.acp_manage_forums_initialise_data'	=> 'initialise_data',
			'core.acp_manage_forums_validate_data'		=> 'validate_data',
			'core.acp_manage_forums_display_form'		=> 'display_form',
		];
	}

	/**
	 * Default values of the beta2 per-forum settings (settings::DEFAULTS).
	 *
	 * @return array
	 */
	public static function defaults()
	{
		return array_intersect_key(settings::DEFAULTS, array_flip(['uflagmey_pp_mode', 'uflagmey_pp_days', 'uflagmey_pp_keep_first', 'uflagmey_pp_skip_sticky', 'uflagmey_pp_count_sync']));
	}

	/**
	 * Per-forum settings in use: the beta2 set, plus the scope (beta3) and the
	 * deletion rule with its keep count (beta5) once the respective update is complete.
	 *
	 * @return array
	 */
	protected function settings()
	{
		return self::defaults()
			+ ($this->topic_scope() ? array_intersect_key(settings::DEFAULTS, array_flip(['uflagmey_pp_scope'])) : [])
			+ ($this->keep_count() ? array_intersect_key(settings::DEFAULTS, array_flip(['uflagmey_pp_rule', 'uflagmey_pp_keep_count'])) : []);
	}

	/**
	 * Read the submitted settings into the forum data that core will save.
	 * Only fields that are actually in the POST count. A setting missing from
	 * the POST (form rendered without our fields, another tool posting the
	 * form) keeps the forum's stored value on edit, both when saving and when
	 * core redisplays the form after a validation error; a new forum gets the
	 * default.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function request_data($event)
	{
		$forum_data = $event['forum_data'];
		$edit = ($event['action'] === 'edit' && !empty($forum_data['forum_id']));

		$posted = $this->posted_settings($this->settings(), $edit ? (int) $forum_data['forum_id'] : 0);

		// rc2: an unknown variant is no column; it is remembered for validate_data() and never reaches core's UPDATE
		$this->invalid_variant = array_key_exists('uflagmey_pp_variant', $posted);
		unset($posted['uflagmey_pp_variant']);

		$forum_data = array_merge($forum_data, $posted);

		// rc1: a forum that becomes a category or a link is switched Off, so that turning it back
		// into a post forum does not silently start deleting again with the old settings.
		if (isset($forum_data['forum_type']) && (int) $forum_data['forum_type'] !== FORUM_POST && array_key_exists('uflagmey_pp_mode', $forum_data))
		{
			$forum_data['uflagmey_pp_mode'] = query_builder::MODE_OFF;
		}

		$event['forum_data'] = $forum_data;
	}

	/**
	 * Settings from the POST, read the same way for saving the forum form and
	 * for the preview with the values in the form: strictly as a plain number
	 * (settings::posted_int(); an array, "7.9", "12abc" or an empty field gives
	 * settings::INVALID, which the rules then reject). A setting missing
	 * from the POST keeps the stored value of an existing forum ($forum_id),
	 * a new forum ($forum_id 0) gets the default.
	 *
	 * @param array	$settings	key => default
	 * @param int	$forum_id	Existing forum, 0 for a new one
	 * @return array	key => int; an existing forum's key is left out if nothing is stored
	 *					(unknown forum or outdated container: core does not touch the column)
	 */
	protected function posted_settings(array $settings, $forum_id)
	{
		$data = [];
		$stored = null;

		// rc2: the variant of the form (settings::VARIANTS) stands for scope and rule and wins over posted
		// scope/rule. Without it in the POST, scope and rule are read as in rc1.
		$variant = $pair = null;
		if ($this->keep_count() && isset($settings['uflagmey_pp_scope']) && $this->request->is_set_post('uflagmey_pp_variant'))
		{
			$variant = settings::posted_int($this->request->variable('uflagmey_pp_variant', ''));
			$pair = settings::variant_settings($variant);
		}

		foreach ($settings as $key => $default)
		{
			if ($variant !== null && array_key_exists($key, settings::VARIANTS[1]))
			{
				if ($pair !== null)
				{
					$data[$key] = $pair[$key];
					continue;
				}
				// unknown variant: scope and rule keep the stored value (default for a new forum), never the POST
			}
			else if ($this->request->is_set_post($key))
			{
				$value = settings::posted_int($this->request->variable($key, ''));

				// rc2: a field that does not apply to the chosen variant is hidden in the form and has no effect.
				// An invalid value there must not block saving with an error the admin cannot see: it is dropped
				// and the stored value (default for a new forum) stays. A valid value is taken as posted.
				if ($variant === null || $pair === null || settings::applies($key, $variant) || !settings::errors([$key => $value]))
				{
					$data[$key] = $value;
					continue;
				}
			}

			if (!$forum_id)
			{
				$data[$key] = $default;
			}
			else
			{
				if ($stored === null)
				{
					$stored = $this->stored_settings($forum_id);
				}

				if (isset($stored[$key]))
				{
					$data[$key] = (int) $stored[$key];
				}
			}
		}

		if ($variant !== null && $pair === null)
		{
			$data['uflagmey_pp_variant'] = settings::INVALID;
		}

		return $data;
	}

	/**
	 * Stored per-forum settings of one forum.
	 *
	 * @param int $forum_id
	 * @return array Empty if the forum does not exist or the container is outdated (no db / query builder)
	 */
	protected function stored_settings($forum_id)
	{
		if ($this->db === null || $this->query_builder === null)
		{
			return [];
		}

		$sql = $this->db->sql_build_query('SELECT', $this->query_builder->forum_settings_query($forum_id, $this->topic_scope(), $this->keep_count()));
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: [];
	}

	/**
	 * A new forum starts with the defaults. A preview request (button in the
	 * block with link hash, never the forum form: core only saves with "update"
	 * in the POST) is answered here: with JavaScript a POST with the values in
	 * the form, answered as JSON; without JavaScript the GET link, stored
	 * settings, result shown in the form.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function initialise_data($event)
	{
		if ($event['update'])
		{
			return;
		}

		if ($event['action'] === 'edit' && ($this->request->is_set('uflagmey_pp_preview', \phpbb\request\request_interface::GET)
			|| $this->request->is_set_post('uflagmey_pp_preview')))
		{
			$this->preview_request((int) $event['forum_id']);
		}

		$event['forum_data'] = array_merge($this->settings(), $event['forum_data']);
	}

	/**
	 * @param \phpbb\event\data $event
	 */
	public function validate_data($event)
	{
		$forum_data = $event['forum_data'];

		if (!array_key_exists('uflagmey_pp_mode', $forum_data))
		{
			return;
		}

		$settings = array_intersect_key($forum_data, $this->settings());
		if ($this->invalid_variant)
		{
			$settings['uflagmey_pp_variant'] = settings::INVALID;
		}

		$event['errors'] = array_merge($event['errors'], $this->setting_errors($settings));
	}

	/**
	 * Translated errors of the settings (rules: prune\settings::errors()).
	 *
	 * @param array $settings
	 * @return array
	 */
	protected function setting_errors(array $settings)
	{
		$this->language->add_lang('common', 'uflagmey/postprune');

		return array_map(function ($error) {
			return call_user_func_array([$this->language, 'lang'], $error);
		}, settings::errors($settings));
	}

	/**
	 * @param \phpbb\event\data $event
	 */
	public function display_form($event)
	{
		$this->language->add_lang('common', 'uflagmey/postprune');

		$data = array_merge($this->settings(), $event['forum_data']);

		$template_data = [
			'UFLAGMEY_PP_MODE'			=> (int) $data['uflagmey_pp_mode'],
			'UFLAGMEY_PP_DAYS'			=> (int) $data['uflagmey_pp_days'],
			'UFLAGMEY_PP_DAYS_MAX'		=> self::DAYS_MAX,
			'S_UFLAGMEY_PP_KEEP_FIRST'	=> (bool) $data['uflagmey_pp_keep_first'],
			'S_UFLAGMEY_PP_SKIP_STICKY'	=> (bool) $data['uflagmey_pp_skip_sticky'],
			'S_UFLAGMEY_PP_COUNT_SYNC'	=> (bool) $data['uflagmey_pp_count_sync'],
			'S_UFLAGMEY_PP_UPDATE_PENDING'	=> !$this->keep_count(),
			'S_UFLAGMEY_PP_TOPIC_SCOPE'		=> $this->topic_scope(),
		];

		if ($this->topic_scope())
		{
			$marked = ($event['action'] === 'edit' && $event['forum_id']) ? $this->marked_topics((int) $event['forum_id']) : [];
			$template_data = array_merge($template_data, [
				'UFLAGMEY_PP_SCOPE'			=> (int) $data['uflagmey_pp_scope'],
				'UFLAGMEY_PP_MARKED'		=> $marked,
				// rc2 (schema 3): the hint is rendered whenever topics are marked; it is hidden unless the scope is
				// "whole forum", and JavaScript shows it for the variants with that scope
				'UFLAGMEY_PP_MARKED_INACTIVE'	=> (count($marked) && ($this->keep_count() || (int) $data['uflagmey_pp_scope'] !== query_builder::SCOPE_MARKED))
					? $this->language->lang('UFLAGMEY_PP_MARKED_INACTIVE', count($marked)) : '',
				'S_UFLAGMEY_PP_MARKED_INACTIVE_HIDDEN'	=> (int) $data['uflagmey_pp_scope'] === query_builder::SCOPE_MARKED,
			]);
		}

		if ($this->keep_count() && $event['action'] === 'edit' && $event['forum_id'])
		{
			$saved = $this->saved_line((int) $event['forum_id']);
			if ($saved)
			{
				$template_data['UFLAGMEY_PP_SAVED_FOR'] = $this->language->lang('UFLAGMEY_PP_SAVED_FOR', $saved['forum_name']);
				$template_data['UFLAGMEY_PP_SAVED'] = $saved['summary'];
			}
		}

		if ($this->preview_available() && $event['action'] === 'edit' && $event['forum_id'])
		{
			$template_data = array_merge($template_data, [
				'U_UFLAGMEY_PP_PREVIEW'			=> $this->preview_url((int) $event['forum_id']),
				'UFLAGMEY_PP_PREVIEW_RESULT'	=> $this->preview,
			]);
		}

		if ($this->keep_count())
		{
			// rc2: the warning is about the stored state ("whole forum" + "count" stored: nothing is deleted now),
			// not about values redisplayed after a validation error
			$stored = ($event['action'] === 'edit' && $event['forum_id']) ? $this->stored_settings((int) $event['forum_id']) : [];

			$template_data = array_merge($template_data, [
				'S_UFLAGMEY_PP_KEEP_COUNT'		=> true,
				'UFLAGMEY_PP_VARIANT'			=> settings::variant($data),
				'S_UFLAGMEY_PP_VARIANT_INVALID'	=> $stored && settings::variant($stored) === 0,
				'UFLAGMEY_PP_VARIANTS'			=> array_keys(settings::VARIANTS),
				// rc2: which variants each part of the form belongs to (data-uflagmey-pp-variants, JavaScript only shows/hides)
				'UFLAGMEY_PP_FOR_FORUM'			=> implode(' ', settings::variants_with('uflagmey_pp_scope', query_builder::SCOPE_FORUM)),
				'UFLAGMEY_PP_FOR_MARKED'		=> implode(' ', settings::variants_with('uflagmey_pp_scope', query_builder::SCOPE_MARKED)),
				'UFLAGMEY_PP_FOR_AGE'			=> implode(' ', settings::variants_with('uflagmey_pp_rule', query_builder::RULE_AGE)),
				'UFLAGMEY_PP_FOR_COUNT'			=> implode(' ', settings::variants_with('uflagmey_pp_rule', query_builder::RULE_COUNT)),
				'UFLAGMEY_PP_FOR_KEEP_COUNT'	=> implode(' ', settings::applies_to('uflagmey_pp_keep_count')),
				'UFLAGMEY_PP_FOR_SKIP_STICKY'	=> implode(' ', settings::applies_to('uflagmey_pp_skip_sticky')),
				'UFLAGMEY_PP_KEEP_COUNT'		=> (int) $data['uflagmey_pp_keep_count'],
				'UFLAGMEY_PP_KEEP_COUNT_MIN'	=> query_builder::KEEP_COUNT_MIN,
				'UFLAGMEY_PP_KEEP_COUNT_MAX'	=> query_builder::KEEP_COUNT_MAX,
			]);
		}

		$event['template_data'] = array_merge($event['template_data'], $template_data);
	}

	/**
	 * @param int $forum_id
	 * @return string
	 */
	protected function preview_hash_name($forum_id)
	{
		return 'uflagmey_pp_preview.' . (int) $forum_id;
	}

	/**
	 * Link of the preview button: its own GET action of acp_forums with a link hash.
	 *
	 * @param int $forum_id
	 * @return string
	 */
	protected function preview_url($forum_id)
	{
		return append_sid($this->root_path . $this->adm_path . 'index.' . $this->php_ext, [
			'i'						=> 'acp_forums',
			'mode'					=> 'manage',
			'action'				=> 'edit',
			'f'						=> (int) $forum_id,
			'uflagmey_pp_preview'	=> 1,
			'hash'					=> generate_link_hash($this->preview_hash_name($forum_id)),
		]);
	}

	/**
	 * Answers a preview request. Only for a_forum (acp_forums checks that already)
	 * with a valid link hash for this forum; anything else is rejected.
	 *
	 * @param int $forum_id
	 */
	protected function preview_request($forum_id)
	{
		$this->language->add_lang('common', 'uflagmey/postprune');

		// Values from the form only by POST; a GET carrying them is rejected.
		$form = $this->request->is_set_post('uflagmey_pp_form');
		$valid = $this->preview_available()
			&& $this->auth->acl_get('a_forum')
			&& !$this->request->is_set('uflagmey_pp_form', \phpbb\request\request_interface::GET)
			&& check_link_hash($this->request->variable('hash', ''), $this->preview_hash_name($forum_id));

		if ($this->request->is_ajax())
		{
			$json = new \phpbb\json_response();
			$json->send($valid ? [
				'success'				=> true,
				'UFLAGMEY_PP_PREVIEW'	=> $form ? $this->form_preview_text($forum_id) : $this->preview_text($forum_id),
			] : [
				'success'		=> false,
				'MESSAGE_TITLE'	=> $this->language->lang('ERROR'),
				'MESSAGE_TEXT'	=> $this->language->lang('FORM_INVALID'),
			]);
		}

		if (!$valid)
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link(append_sid($this->root_path . $this->adm_path . 'index.' . $this->php_ext, 'i=acp_forums&amp;mode=manage&amp;action=edit&amp;f=' . (int) $forum_id)), E_USER_WARNING);
		}

		$this->preview = $form ? $this->form_preview_text($forum_id) : $this->preview_text($forum_id);
	}

	/**
	 * Preview with the values in the form (POST): the stored settings overlaid
	 * with the posted ones (settings::PREVIEW_KEYS), checked by the same rules
	 * as saving. Invalid values: the errors saving would show, no count.
	 * Values that differ from the stored ones are marked "not saved yet".
	 *
	 * @param int $forum_id
	 * @return string
	 */
	protected function form_preview_text($forum_id)
	{
		$keys = array_intersect_key($this->settings(), array_flip(settings::PREVIEW_KEYS));
		$values = $this->posted_settings($keys, $forum_id);
		// rc2 (U-07 C): the mode in the form says what happens with the result; it never goes into the count
		$mode = $this->posted_settings(array_intersect_key($this->settings(), ['uflagmey_pp_mode' => 0]), $forum_id);

		$errors = $this->setting_errors($values + $mode);
		if ($errors)
		{
			return $this->preview_errors($errors);
		}

		$stored = $this->stored_settings($forum_id);
		$unsaved = false;
		foreach ($values + $mode as $key => $value)
		{
			$unsaved = $unsaved || !isset($stored[$key]) || (int) $stored[$key] !== (int) $value;
		}

		return $this->preview_text($forum_id, $values, $unsaved, isset($mode['uflagmey_pp_mode']) ? (int) $mode['uflagmey_pp_mode'] : null);
	}

	/**
	 * Result of the preview: first the rule counted with in plain sentences (rc2 U-04,
	 * see sentences()), then on a new line "→ n posts would be deleted (oldest: <date>,
	 * newest to be deleted: <date>)", dates in the board/user date format with time.
	 * No topic marked (scope "marked topics only"): only "No topics are marked. Nothing
	 * is deleted." without the count line.
	 *
	 * @param int		$forum_id
	 * @param array	$form		Values from the form, already checked (see form_preview_text()); empty: stored settings
	 * @param bool		$unsaved	The form values differ from the stored ones
	 * @param int|null	$mode		Mode from the form; null: the stored mode
	 * @return string
	 */
	protected function preview_text($forum_id, array $form = [], $unsaved = false, $mode = null)
	{
		$result = $this->pruner->preview($forum_id, time(), $form);
		if (!$result)
		{
			return $this->language->lang($result === null ? 'NO_FORUM' : 'UFLAGMEY_PP_PREVIEW_FAILED');
		}

		if (!$result['post_forum'])
		{
			return $this->language->lang('UFLAGMEY_PP_PREVIEW_NOT_POST_FORUM');
		}

		if ($result['doubt'])
		{
			return $this->language->lang('UFLAGMEY_PP_PREVIEW_DOUBT');
		}

		// Stored "whole forum + count" (no variant of the form, the cron deletes nothing): the message saving
		// shows, no number and no sentence (rc2, Uwe 29.11.2026); with the form values it is caught above
		$errors = $this->setting_errors(array_intersect_key($result['forum'], array_flip(['uflagmey_pp_scope', 'uflagmey_pp_rule'])));
		if ($errors)
		{
			return $this->preview_errors($errors);
		}

		$sentences = $this->sentences($result['forum'], $result['topics']);
		$mode_sentence = '<br>' . $this->mode_sentence(($mode === null) ? (int) $result['forum']['uflagmey_pp_mode'] : $mode, $result['topics'] === 0 ? 0 : (int) $result['num']);
		if ($result['topics'] === 0)
		{
			$text = $sentences;
			return ($unsaved ? $this->language->lang('UFLAGMEY_PP_PREVIEW_UNSAVED', $text) : $text) . $mode_sentence;
		}

		$sep = $this->language->lang('UFLAGMEY_PP_THOUSANDS_SEP');

		$text = $this->language->lang($result['softdeleted'] ? 'UFLAGMEY_PP_PREVIEW_RESULT_SOFT' : 'UFLAGMEY_PP_PREVIEW_RESULT', $result['num'],
			number_format($result['num'], 0, '', $sep),
			$result['num'] ? $this->user->format_date($result['oldest'], false, true) : '',
			$result['num'] ? $this->user->format_date($result['newest'], false, true) : '',
			number_format($result['softdeleted'], 0, '', $sep));
		if ($unsaved)
		{
			$text = $this->language->lang('UFLAGMEY_PP_PREVIEW_UNSAVED', $text);
		}

		return (($sentences === '') ? $text : $sentences . '<br>' . $text) . $mode_sentence;
	}

	/**
	 * What the mode does with the result (rc2 U-07 C), the last line of the preview: off, dry run (only
	 * logged) or active (deleted, at most a batch per run, so "starting with the next run" for several).
	 *
	 * @param int	$mode
	 * @param int	$num	Posts the preview counted (0 also for "no topic marked")
	 * @return string
	 */
	protected function mode_sentence($mode, $num)
	{
		if ($mode === query_builder::MODE_ACTIVE)
		{
			return $this->language->lang('UFLAGMEY_PP_SENTENCE_MODE_ACTIVE', $num);
		}

		return $this->language->lang($mode === query_builder::MODE_DRYRUN ? 'UFLAGMEY_PP_SENTENCE_MODE_DRYRUN' : 'UFLAGMEY_PP_SENTENCE_MODE_OFF');
	}

	/**
	 * Error messages instead of a preview result (as saving shows them).
	 *
	 * @param string[] $errors
	 * @return string
	 */
	protected function preview_errors(array $errors)
	{
		return '<span class="error" id="uflagmey_pp_preview_error">' . implode('<br>', $errors) . '</span>';
	}

	/**
	 * The rule counted with in plain words (rc2 U-04): a row of complete sentences,
	 * each one language key with at most one number, built from the same values the
	 * count used. Variant 1: forum, age, first post, stickies; variant 2: marked
	 * topics, age, first post; variant 3: marked topics, keep, minimum age, first
	 * post. No topic marked: "No topics are marked. Nothing is deleted." only.
	 * "Whole forum + count" (no variant) never gets here (preview_text() shows the error).
	 *
	 * @param array		$forum	Settings row (stored, or overlaid with the form)
	 * @param int|null	$topics	Number of marked topics, null for scope "whole forum"
	 * @return string
	 */
	protected function sentences(array $forum, $topics)
	{
		$variant = settings::variant($forum);
		if (!$variant)
		{
			return '';
		}

		if ($variant !== 1 && !$topics)
		{
			$keys = [['UFLAGMEY_PP_SENTENCE_MARKED', 0], ['UFLAGMEY_PP_SENTENCE_NOTHING']];
		}
		else
		{
			$days = $this->query_builder->days($forum);
			$no_first = empty($forum['uflagmey_pp_keep_first']);
			$keys = [($variant === 1) ? ['UFLAGMEY_PP_SENTENCE_FORUM'] : ['UFLAGMEY_PP_SENTENCE_MARKED', (int) $topics]];
			if ($variant === 3)
			{
				$keys[] = ['UFLAGMEY_PP_SENTENCE_KEEP', $this->query_builder->keep_count($forum)];
				$keys[] = ['UFLAGMEY_PP_SENTENCE_KEEP_AGE', $days];
				$keys[] = [$no_first ? 'UFLAGMEY_PP_SENTENCE_KEEP_FIRST_NO' : 'UFLAGMEY_PP_SENTENCE_KEEP_FIRST_EXTRA'];
			}
			else
			{
				$keys[] = ['UFLAGMEY_PP_SENTENCE_AGE', $days];
				$keys[] = [$no_first ? 'UFLAGMEY_PP_SENTENCE_KEEP_FIRST_NO' : 'UFLAGMEY_PP_SENTENCE_KEEP_FIRST'];
			}
			if ($variant === 1)
			{
				$keys[] = [empty($forum['uflagmey_pp_skip_sticky']) ? 'UFLAGMEY_PP_SENTENCE_SKIP_STICKY_NO' : 'UFLAGMEY_PP_SENTENCE_SKIP_STICKY'];
			}
		}

		$language = $this->language;
		return implode(' ', array_map(function ($key) use ($language) {
			return call_user_func_array([$language, 'lang'], $key);
		}, $keys));
	}

	/**
	 * Rule "count" in words, both conditions: "keep the newest 100 per topic, delete older ones after 30 days".
	 *
	 * @param array $forum	Settings row (stored, or overlaid with the form)
	 * @return string
	 */
	protected function count_rule_text(array $forum)
	{
		return $this->language->lang('UFLAGMEY_PP_SAVED_KEEP_COUNT', $this->query_builder->keep_count($forum))
			. ', ' . $this->language->lang('UFLAGMEY_PP_SAVED_KEEP_AGE', $this->query_builder->days($forum));
	}

	/**
	 * The always visible "Saved: …" line of the block: the forum's settings as
	 * stored in the database, so a form that differs from them stands out
	 * (e.g. redisplayed after a validation error). Reads the forum row and the
	 * number of marked topics, no post counting.
	 *
	 * @param int $forum_id
	 * @return array|null	['forum_name' => string, 'summary' => string]; null if the forum does not exist
	 */
	protected function saved_line($forum_id)
	{
		$sql = $this->db->sql_build_query('SELECT', $this->query_builder->forum_query($forum_id, true, true));
		$result = $this->db->sql_query($sql);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$forum)
		{
			return null;
		}

		$topics = null;
		if ($this->query_builder->scope($forum) === query_builder::SCOPE_MARKED)
		{
			$result = $this->db->sql_query($this->db->sql_build_query('SELECT', $this->query_builder->marked_count_query($forum)));
			$topics = (int) $this->db->sql_fetchfield('num_topics');
			$this->db->sql_freeresult($result);
		}

		return ['forum_name' => $forum['forum_name'], 'summary' => $this->saved_summary($forum, $topics)];
	}

	/**
	 * Stored settings in words: "Dry run · Marked topics only (3) · 90 days · Keep first post".
	 *
	 * @param array		$forum	Row from query_builder::forum_query()
	 * @param int|null	$topics	Number of marked topics, null for scope "whole forum"
	 * @return string
	 */
	protected function saved_summary(array $forum, $topics)
	{
		$modes = [query_builder::MODE_OFF => 'UFLAGMEY_PP_MODE_OFF', query_builder::MODE_DRYRUN => 'UFLAGMEY_PP_MODE_DRYRUN', query_builder::MODE_ACTIVE => 'UFLAGMEY_PP_MODE_ACTIVE'];
		$mode = (int) $forum['uflagmey_pp_mode'];
		$parts = [$this->language->lang(isset($modes[$mode]) ? $modes[$mode] : 'UFLAGMEY_PP_MODE_OFF')];

		$marked = ($this->query_builder->scope($forum) === query_builder::SCOPE_MARKED);
		$parts[] = $marked ? $this->language->lang('UFLAGMEY_PP_SAVED_MARKED', (int) $topics) : $this->language->lang('UFLAGMEY_PP_SCOPE_FORUM');

		if ($this->query_builder->rule($forum) === query_builder::RULE_COUNT)
		{
			$parts[] = $this->count_rule_text($forum);
		}
		else
		{
			$parts[] = $this->language->lang('UFLAGMEY_PP_SAVED_DAYS', $this->query_builder->days($forum));
		}

		$parts[] = $this->language->lang(empty($forum['uflagmey_pp_keep_first']) ? 'UFLAGMEY_PP_SAVED_KEEP_FIRST_NO' : 'UFLAGMEY_PP_SAVED_KEEP_FIRST');
		if (!$marked)
		{
			$parts[] = $this->language->lang(empty($forum['uflagmey_pp_skip_sticky']) ? 'UFLAGMEY_PP_SAVED_SKIP_STICKY_NO' : 'UFLAGMEY_PP_SAVED_SKIP_STICKY');
		}
		if (!empty($forum['uflagmey_pp_count_sync']))
		{
			$parts[] = $this->language->lang('UFLAGMEY_PP_SAVED_COUNT_SYNC');
		}
		if (settings::doubt($forum, schema::version($this->config)))
		{
			$parts[] = $this->language->lang('UFLAGMEY_PP_SAVED_DOUBT');
		}

		return implode(' · ', $parts);
	}

	/**
	 * Marked topics of the forum for the ACP list. Without f_read on the forum (rc1) only the
	 * topic IDs are shown, no titles and no links.
	 *
	 * @param int $forum_id
	 * @return array [['ID' => int, 'TITLE' => string, 'U_VIEW' => string, 'S_HIDDEN' => bool], ...]
	 */
	protected function marked_topics($forum_id)
	{
		$readable = $this->auth !== null && $this->auth->acl_get('f_read', $forum_id);
		$sql = $this->db->sql_build_query('SELECT', $this->query_builder->marked_topics_query($forum_id));
		$result = $this->db->sql_query($sql);
		$topics = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$topics[] = [
				'ID'		=> (int) $row['topic_id'],
				'TITLE'		=> $readable ? $row['topic_title'] : '',
				'U_VIEW'	=> $readable ? append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 't=' . (int) $row['topic_id']) : '',
				'S_HIDDEN'	=> !$readable,
			];
		}
		$this->db->sql_freeresult($result);

		return $topics;
	}
}
