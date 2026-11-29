/**
 * Post Prune: "Calculate preview" in ACP > Forums > Edit forum.
 * With JavaScript the button sends the values currently in the block's fields
 * (POST, AJAX); the server checks them with the same rules as saving and counts
 * with them. The forum form with its unsaved changes stays as it is.
 * Without JavaScript the link reloads the page and the saved settings are used
 * (the note .uflagmey-pp-preview-nojs says so; hidden here).
 * rc2 (U-07): the mode goes into the preview too (what happens with it, not the
 * number). Once a field that goes into the preview changes, a shown result is
 * hidden and replaced by "Values changed. Please calculate the preview again.";
 * nothing is calculated without a click.
 */
(function($) {
	'use strict';

	// Field names only; every rule is checked on the server. rc2: the choice uflagmey_pp_variant stands for
	// scope and rule (the form has no scope/rule fields any more; with no choice made, nothing is sent for them).
	var fields = ['uflagmey_pp_variant', 'uflagmey_pp_days', 'uflagmey_pp_keep_count', 'uflagmey_pp_keep_first', 'uflagmey_pp_skip_sticky',
		'uflagmey_pp_mode'];

	function toggle($el, show) {
		$el.prop('hidden', !show).css('display', show ? 'block' : 'none');
	}

	function show(html) {
		toggle($('#uflagmey_pp_preview_result').html(html), true);
		toggle($('#uflagmey_pp_preview_stale'), false);
	}

	function stale() {
		var $result = $('#uflagmey_pp_preview_result');

		if (!$result.prop('hidden')) {
			toggle($result.empty(), false);
			toggle($('#uflagmey_pp_preview_stale'), true);
		}
	}

	$(function() {
		$('.uflagmey-pp-preview-nojs').prop('hidden', true).hide();
		$('#uflagmey_pp_preview_button').closest('form').on('change input', $.map(fields, function(name) {
			return '[name="' + name + '"]';
		}).join(', '), stale);

		$('#uflagmey_pp_preview_button').on('click', function(e) {
			var $form = $(this).closest('form'),
				data = {uflagmey_pp_preview: 1, uflagmey_pp_form: 1};

			e.preventDefault();
			$.each(fields, function(i, name) {
				var $field = $form.find('[name="' + name + '"]');
				if ($field.is(':radio')) {
					$field = $field.filter(':checked');
				}
				if ($field.length) {
					data[name] = $field.val();
				}
			});

			var $indicator = phpbb.loadingIndicator();
			$.ajax({url: this.href, type: 'POST', data: data, dataType: 'json'})
				.done(function(res) {
					show(res && res.success ? res.UFLAGMEY_PP_PREVIEW : (res && res.MESSAGE_TEXT) || '');
				})
				.fail(function(xhr) {
					var res = xhr.responseJSON;
					show((res && res.MESSAGE_TEXT) || (xhr.status + ' ' + xhr.statusText));
				})
				.always(function() {
					if ($indicator) {
						$indicator.fadeOut(phpbb.alertTime);
					}
				});
		});
	});
})(jQuery);
