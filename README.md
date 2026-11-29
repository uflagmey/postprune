# Post Prune (uflagmey/postprune)

[Deutsch](#deutsch) · [English](#english)

---

## Deutsch

phpBB-3.3-Extension: löscht in ausgewählten Foren **einzelne Beiträge** automatisch und **endgültig**, inklusive ihrer Dateianhänge. Gelöscht wird **nach Alter** (älter als eine einstellbare Anzahl Tage) oder, in markierten Sammelthemen, **nach Anzahl** (je Thema bleiben die neuesten X Beiträge; ältere werden gelöscht, sobald sie älter als die eingestellte Anzahl Tage sind).

Das eingebaute Themen-Pruning von phpBB löscht ganze Themen nach Inaktivität. Diese Extension arbeitet auf Beitragsebene und lässt sich mit dem Themen-Pruning kombinieren.

> **Release Candidate (1.0.0-rc2):** Erst auf einem Testboard oder mit Backup + Trockenlauf einsetzen.

> **⚠ Achtung: Die Löschung ist hart und unwiderruflich.**
> Gelöschte Beiträge landen nicht im Papierkorb (kein Soft-Delete). Beiträge, Dateianhänge (auch die Dateien in `files/`), Suchindex-Einträge, Meldungen und Benachrichtigungen sind danach weg. Ohne Backup gibt es keinen Weg zurück.

### Voraussetzungen

- phpBB 3.3.3 oder neuer (3.3.x); PHP 7.2 oder neuer
- Keine Composer-Abhängigkeiten, kein Eingriff in den phpBB-Kern

### Getestet mit

- phpBB 3.3.17 und 3.3.19
- Datenbanken: MySQL/MariaDB, PostgreSQL, SQLite. MS SQL Server und Oracle sind nicht getestet.
- PHP 8.3, 8.4 und 8.5, jeweils mit phpBB 3.3.17 und 3.3.19: getestet, keine Meldungen der Extension im PHP-Fehlerlog. phpBB 3.3 selbst unterstützt offiziell PHP bis 8.3; unter 8.4/8.5 schreibt der phpBB-Kern Deprecation-Hinweise ins PHP-Fehlerlog (nicht die Extension).
- PHP 7.2 bis 8.2: nur statisch geprüft (PHPCompatibility), nicht in Laufzeit-Tests.

### Installation

> **Download:** [Release v1.0.0-rc2](https://github.com/uflagmey/postprune/releases/tag/v1.0.0-rc2) → Datei `postprune-1.0.0-rc2.zip` (alle Versionen: [Releases](https://github.com/uflagmey/postprune/releases)).
> **Nicht** über „Code → Download ZIP“ installieren: Das ist der Quellcode mit falscher Ordnerstruktur (`postprune-main/`) und kein Installationspaket.

1. Das Release-ZIP entpacken und den Ordner `uflagmey/postprune/` nach `ext/` hochladen, so dass `ext/uflagmey/postprune/ext.php` existiert.
2. Im ACP unter **Anpassen → Erweiterungen verwalten** „Post Prune“ aktivieren.
3. Damit ist noch nichts eingeschaltet: Alle Foren stehen auf **Aus**.

Deinstallation: Erweiterung deaktivieren und anschließend **Arbeitsdaten löschen**. Dabei werden die Spalten (auch die Themen-Markierungen) und Konfigurationswerte der Extension vollständig entfernt.

### Update von einer früheren Version

Gilt für ein Update von 1.0.0-beta1 bis 1.0.0-rc1. Ab 1.0.0-beta3 ist phpBB 3.3.3 oder neuer nötig (1.0.0-beta1 lief noch ab 3.3.0); ein älteres Board zuerst aktualisieren.

1. **Backup** von Datenbank und `files/`.
2. Die neuen Dateien hochladen und den Ordner `ext/uflagmey/postprune/` dabei überschreiben.
3. ACP → **Anpassen → Erweiterungen verwalten**: „Post Prune“ **deaktivieren** und gleich wieder **aktivieren**. **Nicht** „Arbeitsdaten löschen“ wählen: Das entfernt alle Einstellungen der Extension.

Die Einstellungen der Foren bleiben dabei erhalten. Neue Einstellungen starten so, dass sich nichts ändert: „Alle Themen dieses Forums: alte Beiträge löschen“.

**Update von 1.0.0-rc1 auf 1.0.0-rc2:** rc2 baut nur das Formular im ACP um. Die gespeicherten Einstellungen und markierten Themen bleiben unverändert, **es ist nichts neu einzustellen**, und es wird genau dasselbe gelöscht wie mit rc1. Die neue Auswahl „Was soll gekürzt werden?“ wird aus den gespeicherten Werten vorbelegt. Die Datenbank ändert sich nicht. Schritt 3 wie gewohnt ausführen; er leert dabei auch den Cache, damit das neue Formular erscheint.

**⚠ Geändertes Verhalten ab 1.0.0-rc1** (nur bei einem Update von einer Beta-Version):
- **„Nach Anzahl“ hat jetzt ein Mindestalter** (Feld „Mindestalter“, bis rc1 „Alter der Beiträge“). Foren, die die neuesten Beiträge behalten, löschen nur noch Beiträge, die außerhalb der neuesten X liegen **und** älter als das Mindestalter sind. Bei bestehenden Foren steht dort meist noch der Standard **30 Tage**, der vor rc1 bei „Nach Anzahl“ wirkungslos war. Wer weniger Mindestalter will, setzt den Wert herab (z. B. 1 Tag); **⚠ je kleiner der Wert, desto schwächer der Schutz**: Bei 1 Tag kann ein Ansturm neuer Antworten schon am nächsten Tag alle älteren Beiträge eines Sammelthemas verdrängen. Es wird also höchstens weniger gelöscht als vorher, nie mehr.
- **Grenze des Schutzes:** Das Mindestalter schützt nur Beiträge, die jünger als N Tage sind. Ältere Beiträge können durch einen Ansturm neuer Antworten weiterhin verdrängt werden.
- **Beiträge, die auf Freigabe warten, werden nie mehr gelöscht** (vorher wurden auch ungeprüfte Beiträge gelöscht). Soft-gelöschte Beiträge werden weiter gelöscht, aber in Vorschau und Protokoll getrennt genannt.
- **Startbeitrag:** Geschützt wird immer der früheste Beitrag des Themas, auch wenn er soft-gelöscht oder ungeprüft ist (siehe Stolperstein 7).

**⚠ Kein Downgrade auf eine Version vor 1.0.0-beta5.** Ältere Versionen kennen die Löschregel „Nach Anzahl“ nicht und würden solche Foren nach Alter kürzen. Vor jedem Downgrade alle Foren auf **Aus** stellen.
**⚠ Auch ein Downgrade auf 1.0.0-beta5 nimmt die Schutzregeln von rc1 wieder weg:** „Nach Anzahl“ hat dann kein Mindestalter mehr, Beiträge, die auf Freigabe warten, werden wieder gelöscht, und „Ersten Beitrag behalten“ schützt wieder den in phpBB eingetragenen Startbeitrag statt des frühesten Beitrags. Vor einem solchen Downgrade die Foren deshalb ebenfalls auf **Aus** stellen. Zwischen rc1 und rc2 ändert sich an der Datenbank nichts.

Wird Schritt 3 ausgelassen (oder nur der Cache geleert), geht nichts kaputt: Die Extension arbeitet weiter wie die Vorversion, nur die neuen Funktionen erscheinen nicht. Sobald der Cache geleert wurde, steht im Forum-Formular im ACP ein Hinweis, falls die Erweiterung einmal deaktiviert und wieder aktiviert werden muss.

Nach dem Zurückspielen eines Datenbank-Backups immer den Cache leeren (ACP → Allgemein → „Cache leeren“), siehe Stolperstein 10.

### Erste Schritte / Häufige Stolpersteine

1. **Einstellungen finden:** ACP → **Foren** (*Foren verwalten*). Steht das Forum in einer Kategorie, zuerst auf den **Namen der Kategorie** klicken. Dann beim eigentlichen Forum auf das **grüne Zahnrad** („Ändern“) klicken und nach unten scrollen bis zum Block **„Beitrags-Pruning (einzelne Beiträge)“**, direkt unter „Einstellungen zum automatischen Löschen“.
2. **⚠ Nicht verwechseln** mit ACP → Foren → **„Automatisches Löschen inaktiver Themen“**. Das ist das phpBB-eigene, manuelle Löschen von Themen: Es löscht beim Absenden **sofort ganze Themen**, ohne Trockenlauf. Mit dieser Extension hat es nichts zu tun.
3. **Der Cron läuft nur durch Seitenaufrufe im Forum**, nicht durch Seitenaufrufe im ACP. Pro Seitenaufruf erledigt phpBB höchstens **eine** fällige Aufgabe, ausgewählt per Zufall unter allen fälligen Aufgaben. War gerade keine Aufgabe fällig, prüft phpBB bis zu 60 Sekunden lang nicht erneut. Also nach dem Einschalten ein paar Forenseiten aufrufen (im Browser, als normaler Besucher) und dann im **Administrations-Protokoll** nachsehen (ACP → Wartung). Umgekehrt gilt: Ist der Task fällig (z. B. weil der letzte Lauf länger als einen Tag her ist), löscht bereits der nächste Seitenaufruf im Forum nach dem Umschalten auf „Aktiv“. Die Zahl deshalb vorher mit „Vorschau berechnen“ prüfen. Die Einträge des Crons stehen im Protokoll als „Anonymous“ ohne IP: Der Cron schreibt als System, nicht als der Besucher, dessen Seitenaufruf ihn angestoßen hat.
4. **Kein Eintrag im Protokoll?** Prüfen:
   - Ist das Forum ein normales Beitragsforum (keine Kategorie, kein Link)? Wird ein Forum zur Kategorie oder zum Link, stellt das Speichern seinen Betrieb auf **Aus**; nach der Rückumwandlung muss er bewusst wieder eingeschaltet werden.
   - Steht im **Fehler-Protokoll** (ACP → Wartung) „Post Prune: Löschregel unbekannt bzw. Update unvollständig – Forum übersprungen“? Dann versteht diese Version die gespeicherten Einstellungen des Forums nicht (z. B. nach einem unvollständigen Update oder einem zurückgespielten Backup). Post Prune löscht dort dann **nichts**, statt auf eine breitere Regel auszuweichen. Abhilfe: Update abschließen (Erweiterung deaktivieren und wieder aktivieren) bzw. die Einstellungen des Forums prüfen und speichern. Die Zeile „Gespeichert für …“ und die Vorschau zeigen den Zustand ebenfalls an.
   - Steht unter *Allgemein → Server-Konfiguration → Server und Domain* „Wiederkehrende Aufgaben über Cron-Job des Betriebssystems ausführen“ auf **Deaktiviert**? Ist es aktiviert, startet phpBB keine Aufgaben über Seitenaufrufe, dann braucht es einen System-Cronjob (siehe Stolperstein 12).
   - Der Trockenlauf schreibt pro abgeschlossenem Zyklus **immer** einen Eintrag, auch wenn kein Beitrag alt genug ist („… würde kein Beitrag gelöscht“). Fehlt dieser Eintrag, ist der Cron noch nicht gelaufen. (In 1.0.0-beta1 gab es bei 0 Kandidaten noch keinen Eintrag.)
5. **Markierungen wirken nur mit „Nur markierte Themen“.** Bei „Alle Themen dieses Forums“ werden die Markierungen ignoriert; das Formular weist darauf hin.
6. **Verschieben entfernt die Markierung.** Wird ein markiertes Thema in ein anderes Forum verschoben, verliert es seine Markierung, mit Eintrag im Administrations-Protokoll (bei mehreren Themen auf einmal ein Sammeleintrag). Das gilt auch, wenn ein Forum gelöscht oder umgewandelt und sein Inhalt dabei verschoben wird. Im Zielforum muss das Thema bei Bedarf neu markiert werden.
7. **Zusammenführen in ein markiertes Thema:** Die übernommenen Beiträge gehören danach zum markierten Thema und werden künftig mitgekürzt. Sie behalten ihr ursprüngliches Datum: Sind sie schon alt genug, werden sie beim nächsten Lauf gelöscht. Mit „Ersten Beitrag behalten“ ist danach der **früheste** Beitrag des Themas geschützt; sind die übernommenen Beiträge älter als der bisherige Startbeitrag, ist das einer von ihnen, und der bisherige Startbeitrag wird wie eine Antwort behandelt.
8. **⚠ Verschieben und Zusammenführen löschen mittelbar.** Ein Moderator mit dem Recht zum Verschieben oder Zusammenführen, aber **ohne** Löschrecht, kann so Beiträge dem Löschen zuführen: ein altes Thema in ein Forum mit Beitrags-Pruning verschieben oder alte Beiträge in ein markiertes Thema zusammenführen. Beim nächsten Lauf sind sie weg. (phpBBs eigenes Themen-Pruning verhält sich beim Verschieben genauso.) In Foren mit Beitrags-Pruning die Rechte zum Verschieben und Zusammenführen deshalb nur vertrauenswürdigen Moderatoren geben.
9. **Menüeintrag „Automatisch kürzen“ fehlt?** Er erscheint nur für Administratoren mit dem Recht *Kann Foren verwalten* (`a_forum`) und nur, wenn das Update abgeschlossen ist (siehe „Update von einer früheren Version“).
10. **Datenbank-Backup zurückgespielt?** Nach dem Zurückspielen eines Datenbank-Backups **immer den Cache leeren** (ACP → Allgemein → „Cache leeren“), und zwar bevor die Erweiterung deaktiviert und wieder aktiviert wird. Sonst arbeitet phpBB noch mit den zwischengespeicherten Werten aus der Zeit vor dem Zurückspielen: Stammt das Backup aus der Zeit vor dem Update, gilt bis zum Cache-Leeren: Die Seiten des Boards und die übrigen geplanten Aufgaben von phpBB laufen normal weiter, Post Prune löscht aber nichts und schreibt einmal pro Zyklus „Post Prune: Datenbankschema passt nicht zum Cache – bitte Cache leeren“ ins Fehler-Protokoll (ACP → Wartung). Das Markieren von Themen kann mit einem Fehler 403 enden. Nach dem Cache-Leeren löscht Post Prune ab dem nächsten Zyklus wieder (Standard: einen Tag nach dem Eintrag im Fehler-Protokoll). Andere Datenbankfehler (z. B. eine Zeitüberschreitung) stehen dort als „Post Prune: Datenbankfehler – Lauf beendet, nächster Versuch im nächsten Zyklus“ mit der Meldung der Datenbank; auch dann wird der Lauf sauber beendet. Tritt der Fehler beim Löschen selbst auf, steht dort „Post Prune: Datenbankfehler beim Löschen“ mit dem Forum und der Zahl der Kandidaten dieses Laufs. **Ein Teil davon kann dann bereits gelöscht sein:** phpBB löscht die Beiträge in einem Schritt und gleicht Themen und Foren erst danach ab. In diesem Fall die Zähler des Forums abgleichen (ACP → Foren verwalten → „Synchronisieren“). Abhilfe, falls es schon passiert ist: Cache leeren, Erweiterung deaktivieren und wieder aktivieren (**nicht** „Arbeitsdaten löschen“). Einstellungen und Markierungen bleiben dabei erhalten.
11. **Gespeichert wird erst mit „Absenden“** ganz unten im Forum-Formular. Die Zeile **„Gespeichert für „<Forum>“: …“** oben im Block zeigt immer den Stand aus der Datenbank. Ungültige Eingaben (z. B. „7.9“ oder „12abc“ in einem Zahlenfeld) werden nicht still umgedeutet, sondern ergeben eine Fehlermeldung; gespeichert wird dann nichts.
12. **⚠ System-Cron nur mit Cronjob für alle Aufgaben.** Die Option „Wiederkehrende Aufgaben über Cron-Job des Betriebssystems ausführen“ (ACP → Allgemein → Server-Konfiguration → Server und Domain) **nicht** einschalten, solange auf dem Server kein Cronjob läuft, der **alle** Aufgaben (`php bin/phpbbcli.php cron:run`, **ohne** Task-Namen) alle paar Minuten ausführt. Ist die Option an, startet phpBB **keine** Aufgabe mehr über Seitenaufrufe. Ein Cronjob nur für Post Prune (`cron:run uflagmey.postprune.cron.task.prune`) legt dann den Rest des Boards lahm: E-Mail-Versand, Benachrichtigungen, Aufräumarbeiten usw. laufen nicht mehr.

### Einstellungen pro Forum

ACP → **Foren** → beim Forum auf **„Ändern“** (grünes Zahnrad) klicken, Block **„Beitrags-Pruning (einzelne Beiträge)“** direkt unter den Pruning-Einstellungen. Mit JavaScript erscheint der Block nur bei normalen Foren. Ohne JavaScript zeigt phpBB im Formular die Einstellungen aller Forumstypen, der Block ist dann auch bei Kategorien und Links zu sehen; dort wirkt er nicht: Beim Speichern einer Kategorie oder eines Links wird der Betrieb auf **Aus** gestellt, und der Cron ignoriert Kategorien und Link-Foren auch dann, wenn dort Werte gespeichert sind.

Oben im Block steht die Zeile **„Gespeichert für „<Forum>“: …“** mit dem Stand aus der Datenbank, z. B. „Trockenlauf · Nur markierte Themen (1) · 30 Tage · ersten Beitrag behalten“. Darunter folgen drei Schritte: **1. Was soll gekürzt werden?**, **2. Vorschau** und **3. Betrieb**. Mit JavaScript zeigt der Block nur die Felder, die zur Auswahl in Schritt 1 gehören; ausgeblendete Felder behalten ihren Wert. Ohne JavaScript sind alle Felder sichtbar, jeweils mit dem Hinweis, wann sie gelten; das Tage-Feld heißt dann „Alter der Beiträge“ und erklärt beide Bedeutungen („Löschen nach“ und „Mindestalter“).

**1. Was soll gekürzt werden?**

| Auswahl | Was gelöscht wird | Felder |
|---|---|---|
| **Alle Themen dieses Forums: alte Beiträge löschen** (Standard) | In allen Themen des Forums die Beiträge, die älter als „Löschen nach“ sind. | Löschen nach, Ersten Beitrag behalten, Wichtige Themen und Bekanntmachungen ausnehmen, Beitragszähler |
| **Nur markierte Themen: alte Beiträge löschen** | Nur in markierten Themen (siehe „Nur bestimmte Themen kürzen“) die Beiträge, die älter als „Löschen nach“ sind. | Löschen nach, Markierte Themen, Ersten Beitrag behalten, Beitragszähler |
| **Nur markierte Themen: die neuesten Beiträge behalten** | In markierten Themen bleiben je Thema die neuesten „Behalten“ freigegebenen Beiträge; die übrigen werden gelöscht, sobald sie älter als das „Mindestalter“ sind. | Behalten, Mindestalter, Markierte Themen, Ersten Beitrag behalten, Beitragszähler |

| Feld | Standard | Bedeutung |
|---|---|---|
| Löschen nach | 30 Tage | Beiträge, die älter als so viele Tage sind, werden gelöscht (1–65535). |
| Behalten | 100 Beiträge | So viele der neuesten freigegebenen Beiträge bleiben je Thema (1–65535). Mit „Ersten Beitrag behalten“ bleibt der Startbeitrag **zusätzlich** stehen, er zählt nicht mit. |
| Mindestalter | 30 Tage | Die übrigen Beiträge werden erst gelöscht, wenn sie älter als so viele Tage sind (1–65535). Viele neue Antworten auf einmal löschen so nichts, was jünger ist; ältere Beiträge können sie weiterhin verdrängen. „Löschen nach“ und „Mindestalter“ sind derselbe gespeicherte Wert. |
| Markierte Themen | – | Liste der markierten Themen des Forums. Nur diese Themen werden gekürzt, auch wenn sie wichtig oder Bekanntmachungen sind. |
| Ersten Beitrag eines Themas behalten | Ja | Ja: Der Startbeitrag bleibt und damit das Thema. Als Startbeitrag gilt immer der **früheste** Beitrag des Themas (nach Zeit, bei gleicher Zeit nach Beitrags-ID), auch wenn er soft-gelöscht oder ungeprüft ist. Nein: Ein Thema verschwindet, sobald alle seine Beiträge alt sind. Ist bei „Ja“ auch der Startbeitrag alt, bleibt er stehen, bis ggf. das Themen-Pruning von phpBB greift. |
| Wichtige Themen und Bekanntmachungen ausnehmen | Ja | Nur bei „Alle Themen dieses Forums“: Beiträge in wichtigen Themen, Bekanntmachungen und globalen Bekanntmachungen werden nie gelöscht, auch nicht in markierten Themen (die Markierung wird dort ignoriert). |
| Beitragszähler der Benutzer reduzieren | Nein | Nein (wie beim Themen-Pruning von phpBB): Der Beitragszähler des Verfassers bleibt. Ja: Er sinkt für jeden gelöschten (freigegebenen) Beitrag. |

Ein ungültiger Wert in einem Feld, das zur gewählten Auswahl nicht gehört (also ausgeblendet ist), wird beim Speichern verworfen: Es bleibt der gespeicherte Wert, bei einem neuen Forum der Standard. In einem Feld, das gilt, ergibt er eine Fehlermeldung.

**3. Betrieb**

| Betrieb | Bedeutung |
|---|---|
| **Aus** (Standard) | Es passiert nichts. |
| **Trockenlauf** | Läuft täglich mit und protokolliert, wie viele Beiträge gelöscht würden. Es wird nichts gelöscht. |
| **Aktiv** | Löscht täglich und endgültig. |

**Beiträge, die auf Freigabe warten** (ungeprüft oder nach dem Bearbeiten erneut zur Freigabe), werden **nie** gelöscht und zählen beim Behalten der neuesten Beiträge nicht mit. **Soft-gelöschte** Beiträge werden gelöscht: nach Alter wie alle anderen; beim Behalten der neuesten Beiträge zählen sie nicht zu den behaltenen, werden aber gelöscht, wenn sie älter als der älteste behaltene Beitrag und älter als das Mindestalter sind. Vorschau und Protokoll nennen ihre Zahl getrennt („…, davon 3 soft-gelöscht“). Die Board-Statistik (Anzahl Beiträge und Themen) wird in allen Fällen korrigiert.

### Nur bestimmte Themen kürzen (Sammelthemen)

Oft soll nicht ein ganzes Forum gekürzt werden, sondern nur ein **Sammelthema** darin. Beispiel: Im Forum „Plauderecke“ gibt es das Thema „Witze-Sammlung“, in dem täglich Bilder gepostet werden und `files/` füllen, daneben andere Themen wie „Vorstellungsrunde“, die bleiben sollen. Ziel: In der Witze-Sammlung werden Antworten gelöscht, die älter als 30 Tage sind. Alle anderen Themen bleiben unangetastet.

1. **Backup** von Datenbank und `files/`.
2. **Thema markieren:** Das Thema „Witze-Sammlung“ öffnen. Unten im Menü **Schnellmoderation** „**Automatisch kürzen: einschalten**“ wählen und bestätigen. Der Eintrag ist nur für Administratoren mit dem Recht *Kann Foren verwalten* sichtbar. Die Markierung wird im Administrations-Protokoll vermerkt.
3. **Forum einstellen:** ACP → Foren → beim Forum „Plauderecke“ auf „Ändern“ klicken, Block „Beitrags-Pruning“:
   - Unter „1. Was soll gekürzt werden?“: **Nur markierte Themen: alte Beiträge löschen**. Die Liste „Markierte Themen“ zeigt jetzt die Witze-Sammlung.
   - Löschen nach: **30** Tagen.
   - Ersten Beitrag eines Themas behalten: **Ja**. Das Thema bleibt bestehen, nur alte Antworten verschwinden.
   - 3. Betrieb: **Trockenlauf**, dann „Absenden“.
4. **Trockenlauf prüfen:** Nach dem nächsten Cron-Lauf steht im Administrations-Protokoll z. B. „Trockenlauf: Beitrags-Pruning – 120 Beiträge in 1 markierten Thema im Forum „Plauderecke“ würden gelöscht“. Administratoren sehen im Thema den Hinweis „Trockenlauf aktiv: …“. Gelöscht wird noch nichts.
5. **Aktiv schalten**, wenn die Zahl plausibel ist. Ab dann sehen alle Besucher in der Witze-Sammlung den Hinweis „Beiträge in diesem Thema, die älter als 30 Tage sind, werden automatisch gelöscht. Der erste Beitrag bleibt erhalten.“ Die anderen Themen des Forums zeigen keinen Hinweis und werden nicht gekürzt.

Markierung entfernen: an derselben Stelle „Automatisch kürzen: ausschalten“. Ist bei „Nur markierte Themen“ kein Thema markiert, wird nichts gelöscht; die Vorschau sagt „Es sind keine Themen markiert. Es wird nichts gelöscht.“, und das Protokoll vermerkt einmal pro Zyklus „keine markierten Themen“.

#### Sammelthema: nur die neuesten 100 Beiträge behalten

Statt nach Alter lässt sich ein Sammelthema auch auf eine feste Länge begrenzen. Beispiel: In der Witze-Sammlung sollen die **neuesten 100 Beiträge** stehen bleiben, dazu der Startbeitrag; ältere Beiträge werden gelöscht, sobald sie älter als **30 Tage** sind.

1. **Backup**, Thema markieren wie oben (Schritte 1 und 2).
2. **Forum einstellen:** unter „1. Was soll gekürzt werden?“ **Nur markierte Themen: die neuesten Beiträge behalten**, Behalten **100** Beiträge, Mindestalter **30** Tage (wer ältere Beiträge schneller loswerden will, setzt es herab, z. B. auf 1 – **⚠ dann schützt es nur noch einen Tag lang:** Wer X kurze Antworten schreibt, verdrängt schon am nächsten Tag alle älteren Beiträge des Themas), Ersten Beitrag eines Themas behalten **Ja**, 3. Betrieb **Trockenlauf**.
3. **Sofort prüfen, schon vor dem Speichern:** „Vorschau berechnen“ zeigt z. B. „Gekürzt wird das markierte Thema. Je Thema bleiben die neuesten 100 Beiträge. Die übrigen Beiträge werden gelöscht, sobald sie älter als 30 Tage sind. Der erste Beitrag jedes Themas bleibt zusätzlich stehen.“, darunter „→ 340 Beiträge würden gelöscht (ältester vom …, jüngster zu löschender vom …) – mit den Werten im Formular, noch nicht gespeichert“ und zum Schluss „Im Trockenlauf schreibt der nächste Lauf nur ins Protokoll, gelöscht wird nichts.“ Andere Werte (z. B. 50 oder 7 Tage) lassen sich so direkt vergleichen. Dann „Absenden“. Die Zeile oben im Block zeigt danach „Gespeichert für „Plauderecke“: Trockenlauf · Nur markierte Themen (1) · neueste 100 je Thema behalten, ältere nach 30 Tagen löschen · ersten Beitrag behalten“. Nach dem nächsten Cron-Lauf steht dieselbe Zahl im Administrations-Protokoll („… (neueste 100 je Thema behalten, ältere nach 30 Tag(en) löschen)“).
4. **Betrieb „Aktiv“.** Besucher sehen im Thema „In diesem Thema bleiben die neuesten 100 Beiträge erhalten, sowie der erste Beitrag. Ältere Beiträge werden gelöscht, sobald sie älter als 30 Tage sind.“

Gezählt werden nur **freigegebene** Beiträge (ohne Startbeitrag). Ein Thema mit **weniger als 100** freigegebenen Beiträgen verliert nichts, auch keine soft-gelöschten. Ab **genau 100** gilt die Grenze: Die freigegebenen bleiben alle, soft-gelöschte Beiträge, die älter als der älteste davon und älter als 30 Tage sind, werden gelöscht; Beiträge, die auf Freigabe warten, bleiben immer. Neue Beiträge verschieben die Grenze: Nach 5 neuen Antworten werden beim nächsten Lauf die 5 ältesten gelöscht, **sofern sie älter als 30 Tage sind**. Ein Benutzer, der viele kurze Antworten schreibt, kann so nichts löschen lassen, was jünger als das Mindestalter ist. Ältere Beiträge kann er auf diese Weise weiterhin verdrängen. Ein großer Rückstand wird in Portionen abgebaut (höchstens 200 Beiträge pro Lauf, siehe unten).

### Vorschau / manuell auslösen

**Schaltfläche „Vorschau berechnen“** im Block (Schritt 2): Sie rechnet sofort mit den **Werten im Formular**, auch wenn sie noch nicht gespeichert sind, in jedem Betrieb, auch bei „Aus“, also schon vor dem Einschalten. Das Ergebnis hat drei Teile:

1. **Die Regel in Sätzen**, z. B. „Gekürzt werden alle Themen dieses Forums. Beiträge, die älter als 30 Tage sind, werden gelöscht. Der erste Beitrag jedes Themas bleibt. Wichtige Themen und Bekanntmachungen sind ausgenommen.“
2. **Die Zahl**, z. B. „→ 3.541 Beiträge würden gelöscht (ältester vom 02.03.2019 14:05, jüngster zu löschender vom 15.08.2026 09:12)“.
3. **Was der gewählte Betrieb damit tut:** „Das Beitrags-Pruning ist ausgeschaltet, es wird nichts gelöscht.“, „Im Trockenlauf schreibt der nächste Lauf nur ins Protokoll, gelöscht wird nichts.“ oder bei „Aktiv“ z. B. „Im Betrieb „Aktiv“ werden diese Beiträge endgültig gelöscht, beginnend mit dem nächsten Lauf.“ (pro Lauf höchstens 200 Beiträge, siehe unten).

- Es wird **nichts gelöscht** und nichts protokolliert; der Cron-Zeitplan bleibt unberührt.
- Gezählt wird mit derselben Regel wie Cron, Trockenlauf und Hinweis im Thema, ohne Limit pro Lauf. Die Zahl entspricht dem Eintrag „Trockenlauf …“ im Protokoll beim nächsten Cron-Lauf, sofern sich bis dahin nichts ändert.
- **Werte ausprobieren:** Weichen die Felder vom gespeicherten Stand ab (Zeile „Gespeichert für …“), steht hinter der Zahl **„– mit den Werten im Formular, noch nicht gespeichert“** und darunter „Gelöscht wird nur mit gespeicherten Werten. Erst ‚Absenden‘ übernimmt sie.“ Das gilt auch, wenn nur der Betrieb abweicht; die Zahl ändert er nicht, ebenso wenig wie „Beitragszähler reduzieren“. Die markierten Themen kommen immer aus der Datenbank.
- **Werte geändert:** Ändert sich nach dem Berechnen ein Feld, das in die Vorschau eingeht, verschwindet das Ergebnis und es erscheint „Werte geändert. Bitte die Vorschau neu berechnen.“ Neu gerechnet wird erst mit einem Klick.
- **Keine Themen markiert** (bei „Nur markierte Themen“): Die Vorschau sagt nur „Es sind keine Themen markiert. Es wird nichts gelöscht.“ und den Satz zum Betrieb.
- **Ungültige Werte** (z. B. leeres Feld, Behalten 0) ergeben keine Zahl, sondern dieselbe Fehlermeldung wie beim Speichern.
- **Ohne JavaScript** lädt die Schaltfläche die Seite neu und rechnet mit dem **gespeicherten** Stand; das sagt dann auch der Erklärtext der Vorschau. Ungespeicherte Änderungen im Formular gehen dabei verloren.
- Nur für Administratoren mit *Kann Foren verwalten* (`a_forum`), und erst wenn das Update abgeschlossen ist.

**Für Fortgeschrittene:**

- `php bin/phpbbcli.php cron:run uflagmey.postprune.cron.task.prune` startet den Task sofort und **ignoriert das Tagesintervall**. Trockenlauf-Foren bekommen dabei einen weiteren Protokolleintrag, Aktiv-Foren löschen **wirklich**.
- Web-Cron-URL `https://<board>/app.php/cron/uflagmey.postprune.cron.task.prune` (bei URL-Rewriting ohne `app.php`): Läuft nur, wenn der Task fällig ist, **hält sich also an das Intervall**. Zum Erzwingen ungeeignet.

### Empfohlenes Vorgehen

1. **Erst ein Backup** von Datenbank und `files/`.
2. **Dann Trockenlauf**: Werte im Formular mit „Vorschau berechnen“ ausprobieren, bis die Zahl passt, unter „3. Betrieb“ **Trockenlauf** wählen, einmal „Absenden“ und abwarten. Im **Administrations-Protokoll** steht danach „Trockenlauf: Beitrags-Pruning – N Beiträge im Forum „…“ würden gelöscht“. Es wird nichts gelöscht.
3. **Dann Aktiv**, wenn die Zahl plausibel ist. Ist der Task fällig (z. B. weil der letzte Lauf länger als einen Tag her ist), löscht bereits der nächste Seitenaufruf im Forum nach dem Umschalten auf „Aktiv“; die Zahl also vorher mit „Vorschau berechnen“ prüfen. Jede Löschung wird im Administrations-Protokoll vermerkt („Beitrags-Pruning – N Beiträge im Forum „…“ gelöscht“).

### Wann läuft das Pruning?

- Der Cron-Task `uflagmey.postprune.cron.task.prune` läuft standardmäßig einmal täglich (`uflagmey_pp_gc`, 86400 Sekunden).
- Pro Lauf werden über alle Foren höchstens **200 Beiträge** gelöscht (`uflagmey_pp_batch`), damit es auf Shared Hosting keine Timeouts gibt. Ist mehr zu tun, läuft der Task bei den nächsten Seitenaufrufen weiter, bis der Rückstand abgearbeitet ist. Trockenlauf-Foren zählen dabei nicht mit und werden einmal pro Zyklus protokolliert, auch mit 0 Kandidaten.
- Beim Behalten der neuesten Beiträge arbeitet der Lauf die markierten Themen **nacheinander** ab und merkt sich, bei welchem Thema er aufgehört hat (`uflagmey_pp_cursor`); der nächste Lauf macht dort weiter, nach dem letzten Thema beginnt der nächste Zyklus wieder vorn. Nach einem Datenbankfehler beginnt der nächste Zyklus ebenfalls wieder vorn. So bleibt auch ein Forum mit Tausenden markierten Themen schnell.
- **Der phpBB-Cron hängt an Seitenaufrufen.** Ohne Besucher läuft nichts.
- **⚠ System-Cron:** Die Option „Wiederkehrende Aufgaben über Cron-Job des Betriebssystems ausführen“ nur einschalten, wenn ein Server-Cronjob **alle** Aufgaben ausführt, also `php bin/phpbbcli.php cron:run` **ohne** Task-Namen alle paar Minuten (z. B. alle 5). Ein Cronjob nur für Post Prune legt den Rest des Boards lahm (E-Mail-Versand, Benachrichtigungen usw.), siehe Stolperstein 12.
- Sofort auslösen und Web-Cron: siehe „Vorschau / manuell auslösen“.

### Technik

Gelöscht wird ausschließlich über die phpBB-Kernfunktion `delete_posts()` (`includes/functions_admin.php`). Sie entfernt Anhänge samt Dateien, Suchindex, Meldungen und Benachrichtigungen und synchronisiert Themen und Foren. Die Extension enthält keine eigenen DELETE-Statements.

Ob ein Thema dem Pruning unterliegt, entscheidet eine einzige Regel (`query_builder::topic_where()`). Cron, Trockenlauf, Vorschau und der Hinweis im Thema nutzen sie gemeinsam, deshalb zeigt der Hinweis genau die Themen, die der Cron kürzt, und die Vorschau dieselbe Zahl wie der Trockenlauf. Die Prüfung der Einstellungen (Bereiche, erlaubte Werte, „Nach Anzahl“ nur mit markierten Themen) steht ebenfalls nur an einer Stelle (`prune\settings::errors()`) und gilt für Speichern und Vorschau. Gespeichert wird weiter in den Spalten für Geltungsbereich und Löschregel; die Auswahl „Was soll gekürzt werden?“ ist nur eine andere Eingabe dafür (`prune\settings::VARIANTS`). Das JavaScript des Formulars blendet nur ein und aus und prüft nichts.

Die Löschregel „Nach Anzahl“ kommt ohne Window-Funktionen aus: Je Thema wird der X-te neueste freigegebene Beitrag als Grenze gelesen, gelöscht wird alles davor (nach Zeit, bei gleicher Zeit nach Beitrags-ID), das zugleich älter als das Mindestalter ist. Der Cron fragt dabei Thema für Thema ab, Trockenlauf und Vorschau zählen in kleinen Gruppen von Themen.

Im Zweifel wird nichts gelöscht: Versteht die Extension einen gespeicherten Wert nicht (unbekannter Modus, Geltungsbereich oder Löschregel, oder ein Wert, den das installierte Datenbankschema noch nicht kennt), überspringt sie das Forum und vermerkt das im Fehler-Protokoll (`prune\settings::doubt()`), statt auf eine breitere Regel auszuweichen.

---

## English

phpBB 3.3 extension: automatically and **permanently** deletes **individual posts** in selected forums, including their attachments. Posts are deleted **by age** (older than a configurable number of days) or, in marked collection topics, **by number** (each topic keeps its newest X posts; older ones are deleted once they are older than the configured number of days).

phpBB's built-in topic pruning removes whole topics after inactivity. This extension works on single posts and can be combined with topic pruning.

> **Release Candidate (1.0.0-rc2):** Use it on a test board first, or with a backup + dry run.

> **⚠ Warning: deletion is hard and irreversible.**
> Deleted posts are not soft-deleted. Posts, attachments (including the files in `files/`), search index entries, reports and notifications are gone. Without a backup there is no way back.

### Requirements

- phpBB 3.3.3 or newer (3.3.x); PHP 7.2 or newer
- No Composer dependencies, no core changes

### Tested with

- phpBB 3.3.17 and 3.3.19
- Databases: MySQL/MariaDB, PostgreSQL, SQLite. MS SQL Server and Oracle are not tested.
- PHP 8.3, 8.4 and 8.5, each with phpBB 3.3.17 and 3.3.19: tested, no messages from the extension in the PHP error log. phpBB 3.3 itself officially supports PHP up to 8.3; on 8.4/8.5 the phpBB core writes deprecation notices to the PHP error log (not the extension).
- PHP 7.2 to 8.2: checked statically only (PHPCompatibility), not in runtime tests.

### Installation

> **Download:** [Release v1.0.0-rc2](https://github.com/uflagmey/postprune/releases/tag/v1.0.0-rc2) → file `postprune-1.0.0-rc2.zip` (all versions: [Releases](https://github.com/uflagmey/postprune/releases)).
> Do **not** install from “Code → Download ZIP”: that is the source code with the wrong folder layout (`postprune-main/`), not an installation package.

1. Unpack the release ZIP and upload the folder `uflagmey/postprune/` to `ext/`, so that `ext/uflagmey/postprune/ext.php` exists.
2. In the ACP go to **Customise → Manage extensions** and enable “Post Prune”.
3. Nothing is switched on yet: every forum starts in mode **Off**.

Uninstall: disable the extension, then **Delete data**. This removes the extension's columns (including the topic marks) and config values completely.

### Updating from an earlier version

Applies to updating from 1.0.0-beta1 up to 1.0.0-rc1. From 1.0.0-beta3 on, phpBB 3.3.3 or newer is required (1.0.0-beta1 still ran on 3.3.0 and later); update an older board first.

1. **Backup** of database and `files/`.
2. Upload the new files, overwriting the folder `ext/uflagmey/postprune/`.
3. ACP → **Customise → Manage extensions**: **disable** “Post Prune” and **enable** it again right away. Do **not** choose “Delete data”: that removes all of the extension's settings.

Your forum settings are kept. New settings start so that nothing changes: “All topics of this forum: delete old posts”.

**Updating from 1.0.0-rc1 to 1.0.0-rc2:** rc2 only rebuilds the form in the ACP. Stored settings and marked topics stay unchanged, **there is nothing to set up again**, and exactly the same posts are deleted as with rc1. The new choice “What should be pruned?” is preselected from the stored values. The database does not change. Do step 3 as usual; it also purges the cache so that the new form appears.

**⚠ Changed behaviour from 1.0.0-rc1 on** (only when updating from a beta version):
- **“By number” now has a minimum age** (field “Minimum age”, “Post age” up to rc1). Forums that keep the newest posts only delete posts that are outside the newest X **and** older than the minimum age. Existing forums mostly still have the default **30 days** there, which had no effect under “By number” before rc1. If you want a lower minimum age, lower the value (e.g. 1 day); **⚠ the lower the value, the weaker the protection**: with 1 day a flood of new replies can push out all older posts of a collection topic as early as the next day. So at most fewer posts are deleted than before, never more.
- **Limit of the protection:** the minimum age only protects posts younger than N days. Older posts can still be pushed out by a flood of new replies.
- **Posts waiting for approval are never deleted any more** (unapproved posts used to be deleted as well). Soft-deleted posts are still deleted, but named separately in the preview and the log.
- **First post:** the earliest post of the topic is always the one protected, even if it is soft-deleted or unapproved (see pitfall 7).

**⚠ No downgrade to a version before 1.0.0-beta5.** Older versions do not know the deletion rule “By number” and would prune such forums by age. Set every forum to **Off** before any downgrade.
**⚠ A downgrade to 1.0.0-beta5 also removes the protections of rc1:** “By number” then has no minimum age any more, posts waiting for approval are deleted again, and “Keep first post” again protects the first post phpBB has on record instead of the earliest post. Set the forums to **Off** before such a downgrade as well. Between rc1 and rc2 nothing changes in the database.

If step 3 is skipped (or only the cache is purged), nothing breaks: the extension keeps working like the previous version, only the new features do not appear. Once the cache has been purged, the forum form in the ACP shows a notice if the extension has to be disabled and enabled once.

After restoring a database backup always purge the cache (ACP → General → “Purge the cache”), see pitfall 10.

### Getting started / common pitfalls

1. **Finding the settings:** ACP → **Forums** (*Manage forums*). If the forum sits inside a category, first click the **category name**. Then click the **green cog** (“Edit”) of the actual forum and scroll down to the block **“Post pruning (individual posts)”**, right below “Forum prune settings”.
2. **⚠ Do not confuse** this with ACP → Forums → **“Prune forums”**. That is phpBB's own manual topic pruning: on submit it **immediately deletes whole topics**, without a dry run. It has nothing to do with this extension.
3. **The cron only runs on page requests in the forum**, not on page requests in the ACP. Each page request runs at most **one** due task, picked at random among all due tasks. If no task was due, phpBB does not check again for up to 60 seconds. So after switching it on, open a few forum pages (in a browser, as a normal visitor) and then look at the **admin log** (ACP → Maintenance). The other way round: if the task is due (e.g. because the last run was more than a day ago), the very next page request in the forum after switching to “Active” deletes. So check the number with “Calculate preview” first. The cron's log entries show “Anonymous” without an IP: the cron writes as the system, not as the visitor whose page request started it.
4. **No log entry?** Check:
   - Is the forum a normal forum (not a category, not a link)? When a forum becomes a category or a link, saving sets its mode to **Off**; after turning it back into a forum, switch it on again deliberately.
   - Does the **error log** (ACP → Maintenance) say “Post Prune: deletion rule unknown or update incomplete – forum skipped”? Then this version does not understand the forum's stored settings (e.g. after an incomplete update or a restored backup). Post Prune then deletes **nothing** there instead of falling back to a broader rule. Remedy: complete the update (disable and enable the extension) or check and save the forum settings. The “Saved for …” line and the preview show this state too.
   - Is “Run periodic tasks from operating system cron” under *General → Server configuration → Server settings* set to **Disabled**? If it is enabled, phpBB does not start tasks on page requests, so you need a system cron job (see pitfall 12).
   - The dry run **always** writes one entry per completed cycle, even if no post is old enough (“No posts … would be deleted”). If that entry is missing, the cron has not run yet. (In 1.0.0-beta1 there was no entry with 0 candidates.)
5. **Marks only take effect with “Marked topics only”.** With “All topics of this forum” the marks are ignored; the form points this out.
6. **Moving removes the mark.** A marked topic moved to another forum loses its mark, with an admin log entry (one summary entry for several topics at once). This also applies when a forum is deleted or converted and its content is moved. Mark the topic again in the target forum if needed.
7. **Merging into a marked topic:** the merged posts then belong to the marked topic and are pruned from then on. They keep their original date: if they are already old enough, they are deleted on the next run. With “Keep first post” the **earliest** post of the topic is protected afterwards; if the merged posts are older than the former first post, it is one of them, and the former first post is treated like a reply.
8. **⚠ Moving and merging delete indirectly.** A moderator with the permission to move or merge, but **without** permission to delete, can feed posts to the deletion this way: move an old topic into a forum with post pruning, or merge old posts into a marked topic. They are gone on the next run. (phpBB's own topic pruning behaves the same way on moves.) In forums with post pruning, give the move and merge permissions to trusted moderators only.
9. **Menu entry “Prune automatically” missing?** It is only shown to administrators with the permission *Can manage forums* (`a_forum`), and only once the update is complete (see “Updating from an earlier version”).
10. **Restored a database backup?** After restoring a database backup **always purge the cache** (ACP → General → “Purge the cache”), before disabling and enabling the extension. Otherwise phpBB keeps working with the cached values from before the restore: if the backup is from before the update, the following applies until the cache is purged: the board's pages and phpBB's other scheduled tasks keep working normally, but Post Prune deletes nothing and writes “Post Prune: database schema does not match the cache – please purge the cache” to the error log (ACP → Maintenance) once per cycle. Marking topics can end with an error 403. After the cache is purged, Post Prune deletes again from the next cycle on (default: one day after the error log entry). Other database errors (e.g. a timeout) appear there as “Post Prune: database error – run ended, next attempt in the next cycle” with the database's message; the run is still ended cleanly. If the error happens while deleting, the entry reads “Post Prune: database error while deleting” with the forum and the number of candidates of this run. **Part of them may already be deleted then:** phpBB deletes the posts in one step and only afterwards updates topics and forums. In that case resynchronise the forum's counters (ACP → Manage forums → “Resynchronise”). Remedy if it has already happened: purge the cache, disable and enable the extension (**not** “Delete data”). Settings and marks are kept.
11. **Nothing is saved until “Submit”** at the very end of the forum form. The line **“Saved for “<forum>”: …”** at the top of the block always shows the state in the database. Invalid input (e.g. “7.9” or “12abc” in a number field) is not silently reinterpreted but gives an error message; nothing is saved then.
12. **⚠ System cron only with a cron job for all tasks.** Do **not** enable “Run periodic tasks from operating system cron” (ACP → General → Server configuration → Server settings) unless a cron job on the server runs **all** tasks (`php bin/phpbbcli.php cron:run`, **without** a task name) every few minutes. With that option on, phpBB no longer starts **any** task on page requests. A cron job for Post Prune only (`cron:run uflagmey.postprune.cron.task.prune`) then brings the rest of the board to a halt: e-mails, notifications, clean-up tasks etc. stop running.

### Settings per forum

ACP → **Forums** → click **“Edit”** (green cog) at the forum, block **“Post pruning (individual posts)”** right below the prune settings. With JavaScript the block is shown for normal forums only. Without JavaScript phpBB shows the settings of every forum type in the form, so the block is visible for categories and links too; it has no effect there: saving a category or a link sets its mode to **Off**, and the cron ignores categories and link forums even if values are stored there.

At the top of the block is the line **“Saved for “<forum>”: …”** with the state in the database, e.g. “Dry run · Marked topics only (1) · 30 days · keep first post”. Three steps follow: **1. What should be pruned?**, **2. Preview** and **3. Mode**. With JavaScript the block only shows the fields that belong to the choice in step 1; hidden fields keep their value. Without JavaScript every field is shown, each with a note saying when it applies; the days field is then called “Post age” and explains both meanings (“Delete after” and “Minimum age”).

**1. What should be pruned?**

| Choice | What is deleted | Fields |
|---|---|---|
| **All topics of this forum: delete old posts** (default) | In all topics of the forum the posts older than “Delete after”. | Delete after, keep first post, skip stickies and announcements, post counts |
| **Marked topics only: delete old posts** | Only in marked topics (see “Pruning only certain topics”) the posts older than “Delete after”. | Delete after, marked topics, keep first post, post counts |
| **Marked topics only: keep the newest posts** | In marked topics each topic keeps its newest “Keep” approved posts; the remaining posts are deleted once they are older than the “Minimum age”. | Keep, minimum age, marked topics, keep first post, post counts |

| Field | Default | Meaning |
|---|---|---|
| Delete after | 30 days | Posts older than this many days are deleted (1–65535). |
| Keep | 100 posts | This many of the newest approved posts stay per topic (1–65535). With “Keep first post” the first post stays **in addition**, it does not count. |
| Minimum age | 30 days | The remaining posts are only deleted once they are older than this many days (1–65535). Many new replies at once therefore delete nothing younger; older posts can still be pushed out by them. “Delete after” and “Minimum age” are the same stored value. |
| Marked topics | – | The forum's marked topics. Only these topics are pruned, even if they are stickies or announcements. |
| Keep first post of each topic | Yes | Yes: the first post and therefore the topic stays. The first post is always the **earliest** post of the topic (by time, with equal times by post ID), even if it is soft-deleted or unapproved. No: a topic disappears once all of its posts are old. With “Yes” an old first post stays until phpBB's topic pruning (if enabled) removes the topic. |
| Skip stickies and announcements | Yes | With “All topics of this forum” only: posts in stickies, announcements and global announcements are never deleted, not in marked topics either (the mark is ignored there). |
| Reduce user post counts | No | No (like phpBB's topic pruning): the author's post count stays. Yes: it is reduced for every deleted (approved) post. |

An invalid value in a field that does not belong to the chosen option (so it is hidden) is dropped on saving: the stored value stays, for a new forum the default. In a field that applies it gives an error message.

**3. Mode**

| Mode | Meaning |
|---|---|
| **Off** (default) | Nothing happens. |
| **Dry run** | Runs daily and logs how many posts would be deleted. Nothing is deleted. |
| **Active** | Deletes daily and permanently. |

**Posts waiting for approval** (unapproved, or waiting again after an edit) are **never** deleted and do not count when keeping the newest posts. **Soft-deleted** posts are deleted: by age like all others; when keeping the newest posts they do not count towards the posts kept, but they are deleted when they are older than the oldest post kept and older than the minimum age. The preview and the log name their number separately (“…, 3 of them soft-deleted”). The board statistics (number of posts and topics) are corrected in every case.

### Pruning only certain topics (collection topics)

Often not a whole forum should be pruned, but only one **collection topic** in it. Example: the forum “Chit-chat” contains the topic “Joke collection”, where images are posted every day and fill `files/`, next to other topics such as “Introductions” that should stay. Goal: replies in the Joke collection older than 30 days are deleted, all other topics stay untouched.

1. **Backup** of database and `files/`.
2. **Mark the topic:** open the topic “Joke collection”. In the **Quick-mod tools** menu at the bottom choose “**Prune automatically: switch on**” and confirm. The entry is only visible to administrators with the permission *Can manage forums*. The mark is recorded in the admin log.
3. **Set up the forum:** ACP → Forums → click “Edit” at the forum “Chit-chat”, block “Post pruning”:
   - Under “1. What should be pruned?”: **Marked topics only: delete old posts**. The list “Marked topics” now shows the Joke collection.
   - Delete after: **30** days.
   - Keep first post of each topic: **Yes**. The topic stays, only old replies go.
   - 3. Mode: **Dry run**, then “Submit”.
4. **Check the dry run:** after the next cron run the admin log shows e.g. “Dry run: post pruning – 120 posts in 1 marked topic in forum “Chit-chat” would be deleted”. Administrators see the notice “Dry run active: …” in the topic. Nothing is deleted yet.
5. **Switch to Active** once the number looks right. From then on all visitors see the notice “Posts in this topic older than 30 days are deleted automatically. The first post is kept.” in the Joke collection. The other topics of the forum show no notice and are not pruned.

Removing the mark: same place, “Prune automatically: switch off”. If no topic is marked with “Marked topics only”, nothing is deleted; the preview says “No topics are marked. Nothing is deleted.”, and the log says “no marked topics” once per cycle.

#### Collection topic: keep only the newest 100 posts

Instead of by age, a collection topic can also be kept at a fixed length. Example: the Joke collection should keep its **newest 100 posts** plus the first post; older posts are deleted once they are older than **30 days**.

1. **Backup**, mark the topic as above (steps 1 and 2).
2. **Set up the forum:** under “1. What should be pruned?” **Marked topics only: keep the newest posts**, Keep **100** posts, Minimum age **30** days (to get rid of older posts faster, lower it, e.g. to 1 – **⚠ it then protects for one day only:** whoever writes X short replies pushes out all older posts of the topic as early as the next day), keep first post of each topic **Yes**, 3. Mode **Dry run**.
3. **Check right away, even before saving:** “Calculate preview” shows e.g. “The marked topic is pruned. In each topic the newest 100 posts stay. The remaining posts are deleted once they are older than 30 days. The first post of each topic stays in addition.”, below it “→ 340 posts would be deleted (oldest: …, newest to be deleted: …) – with the values in the form, not saved yet” and at the end “In dry run mode the next run only writes to the log, nothing is deleted.” Other values (e.g. 50 or 7 days) can be compared directly this way. Then “Submit”. The line at the top of the block then shows “Saved for “Chit-chat”: Dry run · Marked topics only (1) · keep the newest 100 per topic, delete older ones after 30 days · keep first post”. After the next cron run the admin log shows the same number (“… (keeping the newest 100 per topic, deleting older ones after 30 day(s))”).
4. **Mode “Active”.** Visitors see “The newest 100 posts in this topic are kept, as well as the first post. Older posts are deleted once they are older than 30 days.” in the topic.

Only **approved** posts count (not the first post). A topic with **fewer than 100** approved posts loses nothing, not even soft-deleted posts. From **exactly 100** on the limit applies: all approved posts stay, soft-deleted posts older than the oldest of them and older than 30 days are deleted; posts waiting for approval always stay. New posts move the limit: after 5 new replies the 5 oldest go on the next run, **provided they are older than 30 days**. A member who writes many short replies therefore cannot get anything deleted that is younger than the minimum age. Older posts can still be pushed out this way. A large backlog is worked off in portions (at most 200 posts per run, see below).

### Preview / running it by hand

**Button “Calculate preview”** in the block (step 2): it calculates right away with the **values in the form**, even if they are not saved yet, in every mode, also “Off”, so before switching anything on. The result has three parts:

1. **The rule in sentences**, e.g. “All topics of this forum are pruned. Posts older than 30 days are deleted. The first post of each topic stays. Stickies and announcements are excluded.”
2. **The number**, e.g. “→ 3,541 posts would be deleted (oldest: Sat Mar 02, 2019 2:05 pm, newest to be deleted: Sat Aug 15, 2026 9:12 am)”.
3. **What the chosen mode does with it:** “Post pruning is switched off, nothing is deleted.”, “In dry run mode the next run only writes to the log, nothing is deleted.” or with “Active” e.g. “In active mode these posts are permanently deleted, starting with the next run.” (at most 200 posts per run, see below).

- **Nothing is deleted** and nothing is logged; the cron schedule is not touched.
- It counts with the same rule as the cron, the dry run and the topic notice, without the per-run limit. The number matches the “Dry run …” entry in the log on the next cron run, as long as nothing changes in between.
- **Trying out values:** if the fields differ from the saved state (line “Saved for …”), the number is followed by **“– with the values in the form, not saved yet”** and “Only saved values are used for deleting. “Submit” saves them.” This also applies if only the mode differs; the mode does not change the number, nor does “Reduce user post counts”. Marked topics always come from the database.
- **Values changed:** if a field that goes into the preview changes after calculating, the result disappears and “Values changed. Please calculate the preview again.” appears. Nothing is recalculated without a click.
- **No topics marked** (with “Marked topics only”): the preview only says “No topics are marked. Nothing is deleted.” and the sentence on the mode.
- **Invalid values** (e.g. an empty field, keep 0) give no number but the same error message as saving.
- **Without JavaScript** the button reloads the page and uses the **saved** settings; the help text of the preview says so then. Unsaved changes in the form are lost.
- Only for administrators with *Can manage forums* (`a_forum`), and only once the update is complete.

**Advanced:**

- `php bin/phpbbcli.php cron:run uflagmey.postprune.cron.task.prune` starts the task immediately and **ignores the daily interval**. Dry-run forums get another log entry, active forums **really** delete.
- Web cron URL `https://<board>/app.php/cron/uflagmey.postprune.cron.task.prune` (without `app.php` with URL rewriting): only runs when the task is due, so it **keeps to the interval**. Not suitable for forcing a run.

### Recommended procedure

1. **Backup first**: database and `files/`.
2. **Then dry run**: try out values in the form with “Calculate preview” until the number looks right, choose **Dry run** under “3. Mode”, click “Submit” once and wait. The **admin log** then shows “Dry run: post pruning – N posts in forum “…” would be deleted”. Nothing is deleted.
3. **Then Active**, once the number looks right. If the task is due (e.g. because the last run was more than a day ago), the very next page request in the forum after switching to “Active” deletes; so check the number with “Calculate preview” first. Every deletion is recorded in the admin log (“Post pruning – N posts deleted in forum “…””).

### When does pruning run?

- The cron task `uflagmey.postprune.cron.task.prune` runs once a day by default (`uflagmey_pp_gc`, 86400 seconds).
- Each run deletes at most **200 posts** across all forums (`uflagmey_pp_batch`) to avoid timeouts on shared hosting. If there is more to do, the task continues on the next page requests until the backlog is gone. Dry-run forums do not count towards that limit and are logged once per cycle, even with 0 candidates.
- When keeping the newest posts, a run works through the marked topics **one after the other** and remembers where it stopped (`uflagmey_pp_cursor`); the next run continues there, after the last topic the next cycle starts at the beginning again. After a database error the next cycle starts at the beginning as well. This keeps even a forum with thousands of marked topics fast.
- **phpBB's cron is triggered by page requests.** No visitors, no run.
- **⚠ System cron:** only enable “Run periodic tasks from operating system cron” if a server cron job runs **all** tasks, i.e. `php bin/phpbbcli.php cron:run` **without** a task name every few minutes (e.g. every 5). A cron job for Post Prune only brings the rest of the board to a halt (e-mails, notifications etc.), see pitfall 12.
- Running it right away and web cron: see “Preview / running it by hand”.

### Technical notes

Deletion goes exclusively through the phpBB core function `delete_posts()` (`includes/functions_admin.php`). It removes attachments including their files, search index entries, reports and notifications and resyncs topics and forums. The extension contains no DELETE statements of its own.

Whether a topic is subject to pruning is decided by one single rule (`query_builder::topic_where()`). The cron, the dry run, the preview and the topic notice share it, so the notice shows exactly the topics the cron prunes, and the preview the same number as the dry run. The checks of the settings (ranges, allowed values, “By number” only with marked topics) are in one place too (`prune\settings::errors()`) and apply to saving and to the preview. The settings are still stored in the columns for scope and deletion rule; the choice “What should be pruned?” is only another input for them (`prune\settings::VARIANTS`). The form's JavaScript only shows and hides, it checks nothing.

The deletion rule “By number” needs no window functions: per topic the X-th newest approved post is read as the limit, everything before it that is also older than the minimum age is deleted (by time, with equal times by post ID). The cron queries topic by topic, the dry run and the preview count in small groups of topics.

When in doubt, nothing is deleted: if the extension does not understand a stored value (unknown mode, scope or deletion rule, or a value the installed database schema does not know yet), it skips the forum and records this in the error log (`prune\settings::doubt()`) instead of falling back to a broader rule.

---

License: [GPL-2.0-only](license.txt) · © 2026 Uwe Flagmeyer
