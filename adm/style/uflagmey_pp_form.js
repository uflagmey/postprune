/**
 * Post Prune (rc2): ACP > Forums > Edit forum, "What should be pruned?".
 * Only shows and hides parts of the block; every rule is checked on the server.
 * A part with data-uflagmey-pp-variants belongs to the variants listed there. Hidden fields keep their value
 * and are still sent. Without JavaScript, or with no variant chosen, every field is shown with a short note
 * (.uflagmey-pp-nojs) saying when it applies; .uflagmey-pp-jsonly parts are then hidden.
 */
(function($) {
	'use strict';

	function toggle($el, show) {
		$el.prop('hidden', !show).toggle(show);
	}

	function apply($block) {
		var variant = $block.find('input[name="uflagmey_pp_variant"]:checked').val() || '';

		toggle($block.find('.uflagmey-pp-nojs'), !variant);
		$block.find('[data-uflagmey-pp-variants]').each(function() {
			var $el = $(this),
				variants = String($el.attr('data-uflagmey-pp-variants')).split(' ');

			toggle($el, variant ? $.inArray(variant, variants) !== -1 : !$el.hasClass('uflagmey-pp-jsonly'));
		});
	}

	$(function() {
		var $block = $('#uflagmey_pp_settings');

		$block.on('change', 'input[name="uflagmey_pp_variant"]', function() {
			apply($block);
		});
		apply($block);
	});
})(jQuery);
