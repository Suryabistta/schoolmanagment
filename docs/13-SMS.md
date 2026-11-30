# SMS

SMS to Nepali mobiles through the school's gateway (Sparrow SMS or Aakash SMS): broadcasts composed in the admin panel, morning absence alerts and fee due reminders. Every message gets a row in `sms_logs`. Broadcasts are reviewed before sending (recipients after removing repeated numbers, SMS parts and credits) and are sent by the queue worker, never inside a web request.

## Module
`messaging` in `config/modules.php`, shown as "SMS" in the console. Routes are in `routes/admin/messaging.php` behind `module:messaging`. Parent–teacher messages in the app are a separate module, `chat`.

| Route | Ability | Who |
|---|---|---|
| `compose`, `preview` (review), `send` | `send-sms` | School admins; teachers who are the class teacher of at least one section. `preview` and `send` together: 20 requests a minute per person (`throttle:20,1,sms-broadcast`, its own counter) |
| Overview, delivery log, gateway settings | `manage-settings` | School admins |

The `send-sms` gate is defined in `AppServiceProvider` and uses `App\Services\Sms\SmsRecipients::classTeacherSectionIds()`: sections whose class teacher is the user's linked staff record (staff who have left do not count; subject teachers do not count).

## Roles
| | School admin | Class teacher | Other teacher, accountant, editor |
|---|---|---|---|
| All guardians, a whole class, chosen sections, all staff, custom numbers | ✓ | | |
| Guardians of their own sections | ✓ | ✓ | |
| Delivery log, overview, gateway settings | ✓ | | |

A class teacher's composer shows only their own sections. The server refuses any other section ("You can only message the guardians of sections where you are the class teacher.") and any other group. After sending, a class teacher returns to the composer with a status message (the delivery log lists every broadcast of the school, so it stays with admins). Class teachers count against the school's daily SMS limit and also have a daily limit of their own (below), so one class teacher cannot use up the school's.

## Composing a broadcast
Messaging → Compose SMS.
1. **Recipients.** School admins choose one of: all parents/guardians, a whole class (every section), selected sections (any number, grouped by class), all staff with a phone, or custom numbers (comma or new-line separated). Guardian groups reach each active student's primary guardian (or first guardian when none is marked primary) in the current academic year. Class and section ids are checked against the current school.
2. **Message.** Up to 500 characters, with Closure / PTM / Holiday templates. A live counter under the box shows the characters used, the limit and how many SMS parts each recipient gets (see "SMS parts" below).
3. **Review recipients and credits** (`POST /admin/messaging/preview`). Nothing is sent. The review page states the number of distinct numbers that will get the message (after removing repeated numbers, e.g. a guardian of three siblings or the same number typed as `+977 984-1234567`), how many repeated and invalid numbers are dropped, the SMS parts per message, the total credits (numbers × parts), the message itself and the broadcast SMS left today. The send button reads "Send to N numbers (C credits)"; it is disabled when the daily limit would be passed or no gateway is set up. There is no browser `confirm()` dialog. "Back and edit" returns to the composer with everything filled in.
4. **Send** (`POST /admin/messaging/send`). The server works the recipients and credits out again. If they differ from what the review page stated (a student was added meanwhile, say), nothing is sent and the composer says "The recipients changed after you reviewed them… Review the message again before sending." Otherwise the broadcast is queued (below) and audited as `sms.broadcast_queued` with the batch id, target, class/section ids, number queued, SMS parts and credits.

Line breaks are normalised to one character (`\n`) on the server before counting, so the browser's count and the server's agree.

## SMS parts (credits)
`App\Services\Sms\SmsSegments`, used for the review page, the credits in the audit log and the live counter (the composer gets the same character tables from this class).

| Encoding | When | One SMS | Each part of a longer message |
|---|---|---|---|
| GSM-7 | every character is in the GSM 03.38 alphabet (plain English text) | 160 | 153 |
| Unicode (UCS-2) | any other character, including all Nepali (Devanagari) text | 70 | 67 |

In GSM-7, characters from the extension table (`^ { } \ [ ~ ] | €`) take two places. In Unicode, emoji take two places. One non-GSM character (a Nepali letter, "ā", a curly quote) switches the whole message to Unicode, which more than halves what fits in one SMS. The automatic fee reminder therefore writes "Rs." rather than "रु".

Gateways bill per part, so credits = distinct numbers × parts. A rare edge case is not modelled: GSM gateways never split a two-place character across parts, which can make a message at the very edge of a part boundary one part longer than counted.

## Queueing, repeats and the daily limit
(`App\Services\Sms\SmsService::queueBroadcast()`, from the pre-pilot hardening.)
- One SMS per distinct mobile number; invalid numbers (landlines, short numbers) are logged as failed with "Not a valid Nepali mobile number." and not sent.
- Rows are saved as `queued` under one `batch_id`, and `App\Jobs\SendQueuedSms` (tenant-aware, 100 per job, time-budgeted) sends them from the queue worker. Statuses: queued → sending → sent | failed; skipped = no gateway configured.
- One broadcast at a time per school (cache lock), so two senders cannot pass the limit together.
- **Daily limit**: `services.sms.daily_broadcast_limit` (`SMS_DAILY_BROADCAST_LIMIT`, default 5,000) broadcast **messages** per school per day, counting queued, sending and sent broadcast rows since midnight. Automatic alerts (absence, fee reminders) do not count. A broadcast that would pass it is refused whole ("This broadcast needs N SMS, but only M of today's L broadcast SMS are left…"). The limit counts messages, not credits.
- **Class teacher's own daily limit**: `services.sms.daily_sender_limit` (`SMS_DAILY_SENDER_LIMIT`, default 300) broadcast messages per class teacher per day, counted the same way from `sms_logs.sent_by` (who queued each broadcast row). School admins have only the school's limit. A broadcast that would pass it is refused whole ("This broadcast needs N SMS, but you have only M of your L broadcast SMS left today…"). A class teacher's composer and review page show their own allowance (the smaller of theirs and the school's).
- Admins follow each message's status in the delivery log (`/admin/messaging/logs?batch=…`).

## Gateway settings
Messaging → Gateway settings (school admins): Sparrow (token, sender identity) or Aakash (auth token), or the mock gateway. Tokens are encrypted at rest, sent over HTTPS and never shown again; leaving a token blank keeps the saved one. Changes are audited as `sms.settings_updated` with the names of the changed settings only. In production the mock gateway counts as "not configured", so nothing pretends to send. Outside production it records messages in the log without sending them (test mode banner).

Absence alerts (`sms_absence_enabled`) and fee due reminders (`sms_fee_due_enabled`) are switched on here; both are off by default.

## Tests
- `tests/Unit/SmsSegmentsTest.php`: GSM-7 and Unicode part boundaries, extension characters, emoji.
- `tests/Feature/Messaging/SmsComposerTest.php`: the review step (counts after removing repeats, credits, nothing queued), line-break counting, refusing a changed recipient list, credits in the audit log, whole-class and multi-section targets, cross-school sections, class teachers (own sections only, other groups refused, the school's and their own daily limit, no delivery log), the per-person rate limit on review and send, admins without a per-person limit, and the `send-sms` gate matrix.
- `tests/Feature/Messaging/SmsBroadcastTest.php`, `SendQueuedSmsTest.php`, `MessagingTest.php`, `SmsGatewaySettingsTest.php`: queueing, repeats, invalid numbers, the daily limit, the queue job, gateway settings.

## Not built yet
- A sidebar link to the composer for class teachers (the "SMS & Alerts" entry in `config/navigation.php` is shown to school admins only). Until it is added, class teachers open `/admin/messaging/compose` directly.
- Per-school settings for the class teacher's limit (it is one platform-wide value).
- Storing the SMS parts on each `sms_logs` row (credits are in the audit log entry of each broadcast).
