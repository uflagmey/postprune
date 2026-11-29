<?php
/**
 *
 * Post Prune. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Uwe Flagmeyer
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'UFLAGMEY_PP_SETTINGS'				=> 'Beitrags-Pruning (einzelne Beiträge)',
	'UFLAGMEY_PP_SETTINGS_EXPLAIN'		=> 'Löscht in diesem Forum einzelne Beiträge samt Dateianhängen automatisch und endgültig, nach der eingestellten Löschregel (nach Alter oder nach Anzahl). Anders als das Themen-Pruning oben arbeitet dies auf Beitragsebene. Beiträge, die auf Freigabe warten, werden nie gelöscht. Soft-gelöschte Beiträge werden mit gelöscht und in Vorschau und Protokoll getrennt genannt.',
	'UFLAGMEY_PP_MODE_EXPLAIN'			=> 'Aus: Es passiert nichts. Trockenlauf: Es wird nur im Administrations-Protokoll vermerkt, wie viele Beiträge gelöscht würden. Aktiv: Beiträge werden endgültig gelöscht.',
	'UFLAGMEY_PP_MODE_OFF'				=> 'Aus',
	'UFLAGMEY_PP_MODE_DRYRUN'			=> 'Trockenlauf',
	'UFLAGMEY_PP_MODE_ACTIVE'			=> 'Aktiv',
	'UFLAGMEY_PP_DAYS'					=> 'Alter der Beiträge',
	'UFLAGMEY_PP_DAYS_AGE'				=> 'Löschen nach',
	'UFLAGMEY_PP_DAYS_AGE_EXPLAIN'		=> 'Beiträge, die älter sind, werden gelöscht.',
	'UFLAGMEY_PP_DAYS_AGE_UNIT'			=> 'Tagen',
	'UFLAGMEY_PP_DAYS_MIN'				=> 'Mindestalter',
	'UFLAGMEY_PP_DAYS_MIN_UNIT'			=> 'Tage',
	'UFLAGMEY_PP_DAYS_MIN_EXPLAIN'		=> 'Ältere Beiträge werden erst gelöscht, wenn sie mindestens so alt sind. Schützt vor dem Verdrängen durch viele neue Antworten.',
	'UFLAGMEY_PP_DAYS_EXPLAIN_NOJS'		=> 'Bei „alte Beiträge löschen“: Beiträge, die älter sind, werden gelöscht. Bei „die neuesten Beiträge behalten“: Mindestalter; ältere Beiträge werden erst gelöscht, wenn sie mindestens so alt sind.',
	'UFLAGMEY_PP_ONLY_VARIANT_1'		=> 'Gilt nur bei „Alle Themen dieses Forums: alte Beiträge löschen“.',
	'UFLAGMEY_PP_ONLY_VARIANT_3'		=> 'Gilt nur bei „Nur markierte Themen: die neuesten Beiträge behalten“.',
	'UFLAGMEY_PP_ONLY_MARKED'			=> 'Gilt nur bei „Nur markierte Themen“.',
	'UFLAGMEY_PP_ENABLE'				=> 'Einschalten',
	'UFLAGMEY_PP_KEEP_FIRST'			=> 'Ersten Beitrag eines Themas behalten',
	'UFLAGMEY_PP_KEEP_FIRST_EXPLAIN'	=> 'Wenn aktiviert, bleibt der erste Beitrag jedes Themas erhalten und damit das Thema selbst. Wenn deaktiviert, verschwindet ein Thema, sobald alle seine Beiträge alt sind.',
	'UFLAGMEY_PP_SKIP_STICKY'			=> 'Wichtige Themen und Bekanntmachungen ausnehmen',
	'UFLAGMEY_PP_SKIP_STICKY_EXPLAIN'	=> 'Wenn aktiviert, werden Beiträge in wichtigen Themen, Bekanntmachungen und globalen Bekanntmachungen nie gelöscht.',
	'UFLAGMEY_PP_COUNT_SYNC'			=> 'Beitragszähler der Benutzer reduzieren',
	'UFLAGMEY_PP_COUNT_SYNC_EXPLAIN'	=> 'Wenn aktiviert, wird der Beitragszähler des Verfassers für jeden gelöschten Beitrag reduziert. Standard ist Nein, wie beim Themen-Pruning von phpBB.',
	'UFLAGMEY_PP_ERR_MODE'				=> 'Beitrags-Pruning: Ungültiger Wert bei „Einschalten“.',
	'UFLAGMEY_PP_ERR_DAYS'				=> 'Beitrags-Pruning: „Löschen nach“ bzw. „Mindestalter“ muss zwischen 1 und %d Tagen liegen.',
	'UFLAGMEY_PP_UPDATE_PENDING'		=> 'Das Update von Post Prune ist noch nicht abgeschlossen. Bitte die Erweiterung einmal deaktivieren und wieder aktivieren (ACP » Anpassen » Erweiterungen verwalten), um das Update abzuschließen. Die Einstellungen bleiben dabei erhalten. Bis dahin arbeitet die Erweiterung wie in der Vorversion.',
	'UFLAGMEY_PP_SCOPE'				=> 'Geltungsbereich',
	'UFLAGMEY_PP_SCOPE_EXPLAIN'		=> 'Ganzes Forum: Alle Themen dieses Forums werden gekürzt. Nur markierte Themen: Nur Themen, die ein Administrator in der Themenansicht über die Moderations-Werkzeuge markiert hat, z. B. ein Sammelthema. Markierte Themen werden dabei auch dann gekürzt, wenn sie wichtig oder Bekanntmachungen sind. „Wichtige Themen und Bekanntmachungen ausnehmen“ gilt nur für „Ganzes Forum“.',
	'UFLAGMEY_PP_SCOPE_FORUM'			=> 'Ganzes Forum',
	'UFLAGMEY_PP_SCOPE_MARKED'			=> 'Nur markierte Themen',
	'UFLAGMEY_PP_MARKED_TOPICS'		=> 'Markierte Themen',
	'UFLAGMEY_PP_MARKED_TOPICS_EXPLAIN'	=> 'Nur diese Themen werden gekürzt, auch wenn sie wichtig oder Bekanntmachungen sind.',
	'UFLAGMEY_PP_MARKED_TOPIC_ID'		=> 'Thema %d (kein Leserecht auf dieses Forum)',
	'UFLAGMEY_PP_MARKED_NONE'			=> 'Keine Themen markiert. Markieren in der Themenansicht über die Moderations-Werkzeuge.',
	'UFLAGMEY_PP_MARKED_INACTIVE'		=> [
		1 => 'In diesem Forum ist %d Thema markiert. Die Markierung wirkt nur bei „Nur markierte Themen“.',
		2 => 'In diesem Forum sind %d Themen markiert. Die Markierungen wirken nur bei „Nur markierte Themen“.',
	],
	'UFLAGMEY_PP_ERR_SCOPE'			=> 'Beitrags-Pruning: Ungültiger Geltungsbereich.',
	'UFLAGMEY_PP_QM_MARK'				=> 'Automatisch kürzen: einschalten',
	'UFLAGMEY_PP_QM_UNMARK'				=> 'Automatisch kürzen: ausschalten',
	'UFLAGMEY_PP_QM_MARK_CONFIRM'		=> 'Willst du das Thema „%s“ zum automatischen Kürzen markieren? Alte Beiträge darin werden dann endgültig gelöscht, sobald im Forum „Nur markierte Themen“ ausgewählt und das Beitrags-Pruning aktiv ist.',
	'UFLAGMEY_PP_QM_UNMARK_CONFIRM'		=> 'Willst du beim Thema „%s“ die Markierung zum automatischen Kürzen entfernen?',
	'UFLAGMEY_PP_QM_MARKED'				=> 'Das Thema ist jetzt zum automatischen Kürzen markiert.',
	'UFLAGMEY_PP_QM_UNMARKED'			=> 'Die Markierung zum automatischen Kürzen wurde entfernt.',
	'UFLAGMEY_PP_QM_ALREADY_MARKED'		=> 'Das Thema ist bereits zum automatischen Kürzen markiert.',
	'UFLAGMEY_PP_QM_NOT_MARKED'			=> 'Das Thema ist nicht zum automatischen Kürzen markiert.',
	'UFLAGMEY_PP_QM_NOT_POSSIBLE'		=> 'Dieses Thema kann nicht zum automatischen Kürzen markiert werden.',
	'UFLAGMEY_PP_NOTICE'				=> [
		1	=> 'Beiträge in diesem Thema, die älter als %d Tag sind, werden automatisch gelöscht.',
		2	=> 'Beiträge in diesem Thema, die älter als %d Tage sind, werden automatisch gelöscht.',
	],
	'UFLAGMEY_PP_NOTICE_KEEP_FIRST'		=> 'Der erste Beitrag bleibt erhalten.',
	'UFLAGMEY_PP_NOTICE_DRYRUN'			=> [
		1	=> 'Trockenlauf aktiv: Beiträge in diesem Thema, die älter als %d Tag sind, würden gelöscht. Nur für Administratoren sichtbar.',
		2	=> 'Trockenlauf aktiv: Beiträge in diesem Thema, die älter als %d Tage sind, würden gelöscht. Nur für Administratoren sichtbar.',
	],
	'UFLAGMEY_PP_NOTICE_KEEP_FIRST_DRYRUN'	=> 'Der erste Beitrag bliebe erhalten.',
	'UFLAGMEY_PP_KEEP_COUNT'			=> 'Behalten',
	'UFLAGMEY_PP_KEEP_COUNT_EXPLAIN'	=> 'So viele der neuesten Beiträge bleiben je Thema stehen.',
	'UFLAGMEY_PP_ERR_RULE'				=> 'Beitrags-Pruning: Ungültige Löschregel.',
	'UFLAGMEY_PP_ERR_RULE_SCOPE'		=> 'Beitrags-Pruning: „Ganzes Forum“ zusammen mit „Nach Anzahl“ ist ungültig. Bitte unter „Was soll gekürzt werden?“ eine Auswahl treffen.',
	'UFLAGMEY_PP_ERR_KEEP_COUNT'		=> 'Beitrags-Pruning: „Behalten“ muss zwischen %1$d und %2$d Beiträgen liegen.',
	'UFLAGMEY_PP_ERR_KEEP_FIRST'		=> 'Beitrags-Pruning: Ungültiger Wert für „Ersten Beitrag eines Themas behalten“.',
	'UFLAGMEY_PP_ERR_SKIP_STICKY'		=> 'Beitrags-Pruning: Ungültiger Wert für „Wichtige Themen und Bekanntmachungen ausnehmen“.',
	'UFLAGMEY_PP_ERR_COUNT_SYNC'		=> 'Beitrags-Pruning: Ungültiger Wert für „Beitragszähler der Benutzer reduzieren“.',
	'UFLAGMEY_PP_NOTICE_COUNT'			=> [
		1	=> 'In diesem Thema bleibt der neueste Beitrag erhalten.',
		2	=> 'In diesem Thema bleiben die neuesten %d Beiträge erhalten.',
	],
	'UFLAGMEY_PP_NOTICE_COUNT_KEEP_FIRST'	=> [
		1	=> 'In diesem Thema bleibt der neueste Beitrag erhalten, sowie der erste Beitrag.',
		2	=> 'In diesem Thema bleiben die neuesten %d Beiträge erhalten, sowie der erste Beitrag.',
	],
	'UFLAGMEY_PP_NOTICE_COUNT_DRYRUN'	=> [
		1	=> 'Trockenlauf aktiv: In diesem Thema bliebe der neueste Beitrag erhalten.',
		2	=> 'Trockenlauf aktiv: In diesem Thema blieben die neuesten %d Beiträge erhalten.',
	],
	'UFLAGMEY_PP_NOTICE_COUNT_KEEP_FIRST_DRYRUN'	=> [
		1	=> 'Trockenlauf aktiv: In diesem Thema bliebe der neueste Beitrag erhalten, sowie der erste Beitrag.',
		2	=> 'Trockenlauf aktiv: In diesem Thema blieben die neuesten %d Beiträge erhalten, sowie der erste Beitrag.',
	],
	'UFLAGMEY_PP_NOTICE_COUNT_AGE'		=> [
		1	=> 'Ältere Beiträge werden gelöscht, sobald sie älter als %d Tag sind.',
		2	=> 'Ältere Beiträge werden gelöscht, sobald sie älter als %d Tage sind.',
	],
	'UFLAGMEY_PP_NOTICE_COUNT_AGE_DRYRUN'	=> [
		1	=> 'Ältere Beiträge würden gelöscht, sobald sie älter als %d Tag sind. Nur für Administratoren sichtbar.',
		2	=> 'Ältere Beiträge würden gelöscht, sobald sie älter als %d Tage sind. Nur für Administratoren sichtbar.',
	],
	'UFLAGMEY_PP_PREVIEW'				=> 'Vorschau',
	'UFLAGMEY_PP_PREVIEW_EXPLAIN'		=> 'Berechnet sofort, was ein Trockenlauf löschen würde, mit den Werten im Formular, auch wenn sie noch nicht gespeichert sind, in jedem Modus, auch bei „Aus“. Es wird nichts gelöscht und nichts protokolliert. Gelöscht wird nur mit gespeicherten Werten durch den Cron. Ohne JavaScript wird mit dem gespeicherten Stand gerechnet.',
	'UFLAGMEY_PP_PREVIEW_BUTTON'		=> 'Vorschau berechnen',
	'UFLAGMEY_PP_PREVIEW_RESULT'		=> [
		0	=> '→ Es würden keine Beiträge gelöscht.',
		1	=> '→ <strong>%2$s Beitrag</strong> würde gelöscht (vom %3$s)',
		2	=> '→ <strong>%2$s Beiträge</strong> würden gelöscht (ältester vom %3$s, jüngster zu löschender vom %4$s)',
	],
	'UFLAGMEY_PP_PREVIEW_UNSAVED'		=> '%s – <strong>mit den Werten im Formular, noch nicht gespeichert</strong><br>Gelöscht wird nur mit gespeicherten Werten. Erst „Absenden“ übernimmt sie.',
	'UFLAGMEY_PP_PREVIEW_RESULT_SOFT'	=> [
		1	=> '→ <strong>%2$s Beitrag</strong> (soft-gelöscht) würde gelöscht (vom %3$s)',
		2	=> '→ <strong>%2$s Beiträge</strong> würden gelöscht, davon %5$s soft-gelöscht (ältester vom %3$s, jüngster zu löschender vom %4$s)',
	],
	'UFLAGMEY_PP_SENTENCE_FORUM'		=> 'Gekürzt werden alle Themen dieses Forums.',
	'UFLAGMEY_PP_SENTENCE_MARKED'		=> [
		0	=> 'Es sind keine Themen markiert.',
		1	=> 'Gekürzt wird das markierte Thema.',
		2	=> 'Gekürzt werden die %d markierten Themen.',
	],
	'UFLAGMEY_PP_SENTENCE_NOTHING'		=> 'Es wird nichts gelöscht.',
	'UFLAGMEY_PP_SENTENCE_AGE'			=> [
		1	=> 'Beiträge, die älter als %d Tag sind, werden gelöscht.',
		2	=> 'Beiträge, die älter als %d Tage sind, werden gelöscht.',
	],
	'UFLAGMEY_PP_SENTENCE_KEEP'			=> [
		1	=> 'Je Thema bleibt der neueste Beitrag.',
		2	=> 'Je Thema bleiben die neuesten %d Beiträge.',
	],
	'UFLAGMEY_PP_SENTENCE_KEEP_AGE'		=> [
		1	=> 'Die übrigen Beiträge werden gelöscht, sobald sie älter als %d Tag sind.',
		2	=> 'Die übrigen Beiträge werden gelöscht, sobald sie älter als %d Tage sind.',
	],
	'UFLAGMEY_PP_SENTENCE_KEEP_FIRST'	=> 'Der erste Beitrag jedes Themas bleibt.',
	'UFLAGMEY_PP_SENTENCE_KEEP_FIRST_EXTRA'	=> 'Der erste Beitrag jedes Themas bleibt zusätzlich stehen.',
	'UFLAGMEY_PP_SENTENCE_KEEP_FIRST_NO'	=> 'Auch der erste Beitrag wird gelöscht, wenn er alt genug ist.',
	'UFLAGMEY_PP_SENTENCE_SKIP_STICKY'	=> 'Wichtige Themen und Bekanntmachungen sind ausgenommen.',
	'UFLAGMEY_PP_SENTENCE_SKIP_STICKY_NO'	=> 'Auch wichtige Themen und Bekanntmachungen werden gekürzt.',
	'UFLAGMEY_PP_PREVIEW_NOT_POST_FORUM'	=> '→ Kein Beitragsforum, das Beitrags-Pruning bearbeitet es nicht.',
	'UFLAGMEY_PP_PREVIEW_DOUBT'			=> '→ Gespeicherte Einstellung unbekannt oder Update unvollständig: Der Cron überspringt dieses Forum und löscht nichts. Einstellungen prüfen und mit „Absenden“ speichern bzw. das Update abschließen.',
	'UFLAGMEY_PP_SAVED_DOUBT'			=> '<strong>Einstellung unbekannt – Forum wird übersprungen</strong>',
	'UFLAGMEY_PP_PREVIEW_FAILED'		=> 'Die Vorschau konnte nicht berechnet werden (Datenbankfehler).',
	'UFLAGMEY_PP_THOUSANDS_SEP'			=> '.',
	'UFLAGMEY_PP_SAVED_MARKED'			=> 'Nur markierte Themen (%d)',
	'UFLAGMEY_PP_SAVED_DAYS'			=> [
		1	=> '%d Tag',
		2	=> '%d Tage',
	],
	'UFLAGMEY_PP_SAVED_KEEP_COUNT'		=> [
		1	=> 'nur den neuesten Beitrag je Thema behalten',
		2	=> 'neueste %d je Thema behalten',
	],
	'UFLAGMEY_PP_SAVED_KEEP_AGE'		=> [
		1	=> 'ältere nach %d Tag löschen',
		2	=> 'ältere nach %d Tagen löschen',
	],
	'UFLAGMEY_PP_SAVED_KEEP_FIRST'		=> 'ersten Beitrag behalten',
	'UFLAGMEY_PP_SAVED_KEEP_FIRST_NO'	=> 'ersten Beitrag nicht behalten',
	'UFLAGMEY_PP_SAVED_SKIP_STICKY'		=> 'ohne wichtige Themen und Bekanntmachungen',
	'UFLAGMEY_PP_SAVED_SKIP_STICKY_NO'	=> 'mit wichtigen Themen und Bekanntmachungen',
	'UFLAGMEY_PP_SAVED_COUNT_SYNC'		=> 'Beitragszähler reduzieren',
	'UFLAGMEY_PP_SAVE_HINT'				=> 'Änderungen werden erst mit „Absenden“ am Ende des Formulars gespeichert.',
	'UFLAGMEY_PP_SAVED_FOR'				=> 'Gespeichert für „%s“',
	'UFLAGMEY_PP_SAVED_EXPLAIN'			=> 'Der aktuell gespeicherte Stand. Weichen die Felder darunter davon ab, sind diese Änderungen noch nicht gespeichert.',
	'UFLAGMEY_PP_VARIANT'				=> 'Was soll gekürzt werden?',
	'UFLAGMEY_PP_VARIANT_EXPLAIN'		=> 'Markiert wird ein Thema in der Themenansicht über die Schnellmoderation.',
	'UFLAGMEY_PP_VARIANT_1'				=> 'Alle Themen dieses Forums: alte Beiträge löschen',
	'UFLAGMEY_PP_VARIANT_2'				=> 'Nur markierte Themen: alte Beiträge löschen',
	'UFLAGMEY_PP_VARIANT_3'				=> 'Nur markierte Themen: die neuesten Beiträge behalten',
	'UFLAGMEY_PP_VARIANT_INVALID'		=> 'Gespeichert ist die ungültige Kombination „Ganzes Forum“ und „Nach Anzahl“. Derzeit wird in diesem Forum nichts gelöscht. Bitte eine Auswahl treffen und mit „Absenden“ speichern.',
	'UFLAGMEY_PP_ERR_VARIANT'			=> 'Beitrags-Pruning: Ungültige Auswahl bei „Was soll gekürzt werden?“.',
]);
