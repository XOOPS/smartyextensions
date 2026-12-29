# Changelog

All notable changes to `xoops/smartyextensions` are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

---

## [Unreleased]

## [2.2.0] — 2026-12-29

### Added

- `member` gives the name of a member: `<{$tool.ownerId|member}>`, or with a link to the profile: `<{$tool.ownerId|member:'link'}>`.
- `day` and `day_time` show a timestamp as the site writes dates, in the time zone of the visitor: `<{$tool.dueAt|day}>`. Without a date they stay empty. Outside of XOOPS, without a formatter, they use the time zone of PHP.

## [2.1.0] — 2026-12-28

### Changed

- Allow XMF 2.0 (`^1.4 || ^2.0`). XOOPS 2.7 and 2.8 stay on XMF 1.

## [2.0.0] — 2026-12-16

The stable release uses the same code and dependencies as RC3.

### Changes since RC1

- Support Helpers `^1.2 || ^2.0`. XOOPS 2.7 can stay on Helpers 1.2.1.
- Clear a previous `xo_avatar` assignment when no image is available.
- Return `null` for a configuration lookup that exceeds 4,096 array entries across all branches.
- Read file size, MIME type and base64 content from the same open file that passed validation.

The Smarty requirement remains `^4.6.1 || ^5.9.1`. RC3 passed consumer checks with Helpers 1.2.1 and 2.0.0-RC1 on both Smarty 4.6.1 and 5.9.1.

## [2.0.0 RC3] — 2026-12-15

### Fixed

- Clear the assigned template variable when `xo_avatar` has no image.
- Limit a single configuration lookup to 4,096 array entries across all branches. An oversized setting resolves to null.
- Use the checked open file for size, MIME type and base64 reads. Keep template asset directories under trusted control, particularly on filesystems without reliable file identifiers.

## [2.0.0 RC2] — 2026-12-15

### Changed

- Allow `xoops/helpers` ^2.0 alongside ^1.2. Existing 1.x installations can keep their current major version.

---

## [2.0.0 RC1] — 2026-12-12

### Added

- **`AbstractExtension`** — four protected helpers for extensions: `booleanParam()` reads a
  template flag (`true`, `1`, `yes`, `on` and `false`, `0`, `no`, `off`, `''`, case-insensitive,
  anything else gives the default), `appendQuery()` sets query parameters on a URL in place,
  `isValidTokenName()` accepts 1 to 64 letters, digits and underscores, and `isDebugAudience()`
  tells whether the viewer may see debug output (see `xo_debug`).
- **`DataExtension`** — the constructor takes the session keys that `get_session_data` may read:
  `new DataExtension(['user_preference'])`.
- **`array_to_csv`** — `spreadsheet_safe=true` puts `'` before a cell that a spreadsheet would
  read as a formula (one that starts with `=`, `+`, `-` or `@`, also after spaces, or with a tab
  or line break). A negative integer or decimal such as `-5` or `-1.5` stays as it is; other
  text that starts with `-`, such as `-.5` or `-1e3`, gets the `'`.
- **`base64_encode_file`** — `maxBytes` sets the largest file it encodes, 2 MiB by default. A
  larger file gives an empty result and an `E_USER_WARNING`.
- **`form_open`** — also prints `accept-charset`, `novalidate`, `aria-*` and `data-*`
  attributes. It prints its optional attributes in the order the template gives them; before,
  in a fixed order.
- **`form_input`** — `assign` (a non-empty string) stores the markup in that template variable
  and prints nothing.
- **`FormatExtension`** — the constructor takes an optional date formatter,
  `callable(int $timestamp, string $format): string`. `format_date` and `relative_time` pass a
  numeric timestamp through it, so dates follow the host's calendar; XOOPS 2.7.5 passes
  `formatTimestamp()`. `relative_time` measures the time between the two dates as the
  formatter writes them, without applying PHP's local daylight saving rules, when both parse, and takes past or
  future from the timestamps themselves, so the hour that a change from daylight saving time
  repeats does not turn the past into the future.
- **`render_alert`** — `closeLabel` sets the close button's accessible label (`Close` by
  default).
- **`render_pagination`** — `ariaLabel`, `prevLabel` and `nextLabel` set the accessible labels,
  `prevText` and `nextText` the visible link text (`&laquo;` and `&raquo;` when it is empty or
  no string), nonblank `firstLabel` and `lastLabel` strings add links to the
  first and last page, and `band` shows the pages in fixed groups of that size (up to 100).
- **`render_breadcrumbs`** — `linkLast=true` links the current page too; `escapedLabels=true`
  takes labels that are already HTML-escaped without escaping them twice. It keeps the entities
  that HTML 4.01 defines (`&amp;`, `&hellip;`); others, such as `&apos;`, are escaped again.
- **`social_share`** — `platforms` chooses and orders the links (a list or a comma-separated
  string), `labels` sets their text, and `x` and `whatsapp` are new platforms. Without
  `platforms`, it shows the five platforms it showed before; `x` and `whatsapp` only when named.
- **`parse_url`** — takes a PHP `PHP_URL_*` component constant as an optional second argument
  and returns that component: `null` when the URL has no such component, an integer for
  `PHP_URL_PORT`, and `false` for a URL that PHP cannot parse. With one argument it returns the
  array or `false`, as before.
- **`generate_csrf_token`, `validate_csrf_token`** — `name` issues and checks the token of that
  name (`XOOPS_TOKEN` by default). An invalid name (not 1 to 64 letters, digits and underscores)
  gives an empty result and fails the check without calling XOOPS.
- **`highlight_plain_text`** — modifier that wraps each term (a string or a list, longest first)
  in `<span class="…">` in plain text, escaping the text and the class. Uses
  `Xmf\Highlighter::applyPlainText()`: it takes up to 32 different terms, and where two matches
  overlap, the one that starts first wins, and at the same place the longer term.
- **`xoTrans`** — `attr=true` escapes the whole result for a quoted attribute, translation and
  placeholders together.

### Changed

- **Requirements** — the package requires `xoops/helpers` ^1.2 and `xoops/xmf` ^1.4, and
  `smarty/smarty` ^4.6.1 or ^5.9.1 (it was ^4.5 or ^5.0). The Smarty releases now left out have
  known security advisories: CVE-2024-35226, CVE-2026-62992, CVE-2026-62993, CVE-2026-62996,
  CVE-2026-82531, GHSA-x8f6-7h7x-vqq8, GHSA-966m-5mq6-5q48 and GHSA-p927-2m49-9p39.
- **`flush_css`, `flush_js`, `xoToken`** — a file name, media value or token with invalid UTF-8
  is printed with U+FFFD in place of the bad bytes. Before, the value came out empty. A `media`
  value such as a number or an array is printed as `all`; before, `flush_css` stopped with a
  `TypeError`.
- **`get_session_data`** — reads only the keys that the `DataExtension` constructor approved.
  Any other key prints nothing and assigns `null`, so with the default constructor every key
  does. **Breaking** for a template that read a session value: approve its key in the PHP code
  that registers the extension.
- **`base64_encode_file`, `get_file_size`, `get_mime_type`** — read only a regular file below
  `XOOPS_ROOT_PATH` (the document root where it is not defined) whose real path below that root
  has no folder or file name that starts with a dot, and not in the `xoops_data`, `xoops_lib` or
  `vendor` folder at that root. `base64_encode_file` encodes only a file whose name ends in an
  image, PDF, CSS, JavaScript or font extension (`gif`, `jpg`, `jpeg`, `png`, `webp`, `avif`,
  `svg`, `ico`, `bmp`, `pdf`, `css`, `js`, `woff`, `woff2`); it does not check the content.
  Before, `get_file_size` and `get_mime_type` read any local file, and `base64_encode_file` any
  file below the root. With `assign`, a file that `base64_encode_file` does not encode now sets
  the variable to `''`; before, a rejected path left it as it was.
- **`array_to_csv`** — a backslash is written as data: `a\"b` becomes `"a\""b"`, as RFC 4180
  reads it. A `separator` that is not one byte gives an empty result (it threw a
  `ValueError`), as does an `array` that is not iterable.
- **`pretty_print_json`** — escapes quotes as `&quot;`, so the result is also safe in an
  attribute. Before, quotes were left as they were.
- **`generate_xml_sitemap`, `generate_meta_tags`, `embed_pdf`, `get_referrer`,
  `array_to_csv`** — invalid UTF-8 is printed as U+FFFD. Before, the value came out empty.
  `embed_pdf` takes its default size for a `width` or `height` that is no string or integer;
  `get_referrer` gives nothing for a referrer that is no string.
- **`array_filter`** — skips a row that is neither an array nor `ArrayAccess`.
- **`form_open`, `form_input`** — a boolean attribute (`disabled`, `checked`, `readonly`,
  `required`, `multiple`, `autofocus`, `formnovalidate`, `novalidate`, `hidden`, `inert`,
  `ismap`) is printed as its bare name when its value is true (as `booleanParam()` reads it, or
  the attribute's own name) and left out otherwise. `form_open` prints only `novalidate` of
  these; it leaves out the others, such as `disabled`. Before, `form_input` printed
  `disabled="false"` as written, which a browser reads as disabled. An attribute whose value is
  an array or object is left out, and a boolean `aria-*` value is printed as `true` or `false`.
- **`form_open`, `form_input`, `create_button`, `display_error`** — `form_open`'s `action` and
  `method`, `form_input`'s `type` and `name`, and `create_button`'s `label`, `type`, `class`
  and `icon` take their default when the value is no string (`form_open` uses `post` for such
  a `method`); `display_error` prints nothing for such a message. Other text attributes, and
  `form_input`'s `value`, print a number as text, so `5` gives `value="5"`.
- **`render_form_errors`** — prints nothing when `errors` is not iterable, and no field label
  for an integer key, so a plain list of messages shows the messages alone. A field's error is
  a message or a list of messages: an object prints its `__toString()` text, never its
  properties, and an entry that is no scalar and has no such text (`null`, a list inside the
  list, another object) is left out. Before, such an entry printed an empty item or `Array`,
  or stopped the template.
- **`form_open`, `form_input`, `create_button`, `render_form_errors`, `display_error`** — invalid
  UTF-8 is printed as U+FFFD. Before, the value came out empty.
- **`format_date`, `relative_time`** — without a formatter, `format_date` shows a numeric
  timestamp in PHP's default time zone (`date.timezone`), and `relative_time` counts days,
  months and years in that zone, so 23 hours across the change to daylight saving time can read
  `1 day ago`. Before, both used UTC.
- **`number_format`** — the default precision is 0 (it was 2), and a value that is not numeric,
  such as `12abc`, is formatted as 0 (it gave 12). **Breaking** for a template that relied on
  two decimals: write `number_format:2`.
- **`render_qr_code`** — honors a false-like `externalFallback` value (`false`, `0`, `no`,
  `off`); only a true value lets it link the external QR service.
- **`social_share`** — encodes the URL and title with `rawurlencode()`, so a space becomes `%20`
  (it was `+`). A `url`, `title` or `platform` that is no string gives an empty result.
- **`render_alert`** — prints nothing for a message that is no string, and uses `info` for a
  type that is no string.
- **`generate_url`, `generate_canonical_url`, `url_segment`, `social_share`, `render_alert`,
  `render_qr_code`, `render_breadcrumbs`, `render_pagination`** — invalid UTF-8 in an escaped
  value is printed as U+FFFD. Before, the value came out empty.
- **`xo_permission`** — needs at least one of `logged_in`, `group` and `require`, and shows its
  content only when all given conditions pass. **Breaking**: a block without a condition, with
  an unknown parameter, or with `module_id` or `item_id` but no `require` now hides its content;
  before, it was shown. `logged_in` is read as a boolean, and a false value hides the content.
  An empty `group` or `require` hides the content (before, it was ignored), and `group` must be
  a positive group id. A guest is checked as the anonymous group (`XOOPS_GROUP_ANONYMOUS`), so
  a guest can pass `group` and `require`; before, both hid the content from guests. An
  administrator of the module or a member of the webmasters group passes `require`, as before.
  `item_id=0` given explicitly needs the grant on item 0 itself (before, a grant on any item
  passed); leaving `item_id` out still accepts a grant on any item. An invalid `module_id` or
  `item_id` hides the content.
- **`sanitize_url`** — keeps the URL's characters (a space, a non-ASCII letter) instead of
  deleting those outside the URL character set, and gives nothing for a URL with a control
  character or invalid UTF-8.
- **`obfuscate_text`** — writes one numeric entity per UTF-8 character (`&#26481;` for 東),
  where it wrote one per byte; invalid bytes become `&#65533;`.
- **`sanitize_string`, `sanitize_string_for_xml`** — invalid UTF-8 is printed as U+FFFD.
  Before, the result was empty.
- **`nl2p`** — escapes the text of each paragraph. **Breaking** for a template that passed HTML
  through it: the markup is now shown as text.
- **`excerpt`** — a length of 0 or less gives an empty result, and a length no longer than the
  ending gives that much of the ending. Before, such lengths cut the text from its end. Text
  that fits in the length is returned whole, also when the length is shorter than the ending.
- **`xoTrans`** — `escape="all"` now means the same as `attr=true`. Before, it escaped only the
  placeholder values, as any value other than a false one did. `escape` is read as
  `booleanParam()` reads a flag, so a false spelling with spaces around it, such as `" no "`,
  now leaves the values escaped; before, it turned escaping off. `attr` is a reserved name: an
  `attr` attribute no longer fills an inline `{attr}` placeholder; pass that value in `params`.
- **`xo_get_config`** — gives nothing for a setting whose name marks it as secret: a name that
  contains `pass`, `pwd`, `salt`, `secret`, `private_key`, `api_key`, `token`, `two_factor`,
  `2fa` or `otp` (in any case, and with `_`, `-` or nothing between the words, as in `apikey`),
  or is `adminmail`, `smtpuser` or `ldap_manager_dn`. A secret stored under another name is not
  recognized. Such keys are removed from an array value down to 64 levels; an array nested
  deeper becomes `null`, as does a value that is no scalar or array.
- **`xo_module_url`** — gives nothing for an invalid module name (1 to 50 letters, digits, `_`
  and `-`, starting with a letter or digit, and no device name such as `con` or `nul`), or for
  a `path` whose part before `?` or `#`, taken as written after its leading slashes, holds
  anything but ASCII letters, digits, `.`, `_`, `~`, `-` and `/`, or has a `.` or `..` segment
  or an empty segment other than one trailing slash. **Breaking**: a template that passed a
  path with a space, a percent sign or a non-ASCII character now gets nothing; such values
  belong in `params`. A query or fragment in `path` is not decoded and gives nothing only with
  a literal control character or a backslash, so `?t=%09` stays. Before, any path was appended
  as given. With `params`, a key there replaces the same key of the path's query in place, or
  removes it when its value gives no pair (as `null` does). Exact bracket keys such as `a[x]` take precedence over the parent key `a`. Other pairs stay as
  written, spaces included, and an empty field between two `&` is dropped. The pairs written
  from `params` encode a space as `%20`; before, `params` were added as a second query, with `+`
  for a space.
- **`xo_render_menu`** — shows the menu only to an administrator of that module, and only links
  that are safe; a relative link is resolved against the module's folder. **Breaking**: before,
  anyone saw it.
- **`xo_avatar`** — uses Gravatar only with `gravatar=true`. **Breaking**: before, an email
  address without a stored avatar gave a Gravatar image. `size` is kept between 1 and 512, and
  a `class` that is no string becomes `avatar`. An email of only spaces gives no Gravatar
  image; before, it gave the image for an empty address.
- **`xo_debug`** — shows the dump only when `debug_mode` is 1, 2 or 3 and the viewer belongs to
  the audience of XOOPS's debug level: everyone (0), members (1) or administrators (2, the
  default). Before, any debug mode showed it to everyone. Needs `XoopsLogger::debugLevel()`,
  which XOOPS 2.7.5 adds: with an older core and debug mode on, a template with `xo_debug`
  stops with an error. A `label` that is no string is shown as `debug`; before, it stopped the
  template with a `TypeError`.
- **`xo_module_url`, `xo_render_menu`, `xo_avatar`, `xo_debug`** — invalid UTF-8 is printed as
  U+FFFD; in `xo_module_url` only a query or fragment of `path` can hold it. Before, the value
  came out empty.

### Fixed

- `xo_module_url` rejects non-string paths and replaces or removes exact bracketed query keys without duplicating them.
- `generate_csrf_token` clears assigned markup if the name is invalid or the security service is unavailable. Debug helpers stay silent when the logger is unavailable.
- `relative_time` no longer applies the server's daylight saving transitions to host-formatted clock readings.
- `form_input` renders unsupported values as empty strings. Form attributes preserve `hidden="until-found"` and accept case-insensitive boolean attribute names as values.
- Blank share labels use platform names. Pagination omits first and last links with blank or invalid labels.
- **`render_alert`** — honors a false-like `dismissible` value (`false`, `0`, `no`, `off`), as a
  template attribute passes it.
- **`xo_render_menu`** — loads the module's `admin` and `modinfo` language files before it reads
  the menu, so on a front-end page a menu that uses their constants, as the system module's does,
  no longer stops the page; a menu that still fails gives an empty menu.

---

## [2.0.0 Beta3] — 2026-11-21

### Security

- **`translate`** — the modifier reads only language constants (`_UPPER_CASE` names such as
  `_MI_NEWS_TITLE`). Before, it returned the value of any defined constant, so a value from the
  database that was passed through it (a block or menu title) could name `XOOPS_DB_PASS` or a
  class constant and print it. Another name now gives the `default` argument, or the name itself.
  **Breaking** for a template that used the modifier with a constant of another name
  (`AM_MYMODULE_TITLE`, `_MI_mymodule_title`): write `<{$smarty.const.AM_MYMODULE_TITLE}>` there.

---

## [2.0.0 Beta2] — 2026-11-21

### Added

- **`TranslationExtension`** — the `xoTrans` function (aliases `trans`, `xoT`) and the `xoTrans`
  modifier, for the XMF 1.5 translation engine (`Xmf\I18n\Translation`). Without the engine a key
  that is a language constant (`_MI_X`) is resolved from the constant; no other constant can be
  read through it. The translated string is printed as it is; placeholder values and `default`
  are HTML-escaped unless `escape=false`, and a key that does not resolve is always escaped.
  XMF is not a requirement of this package. First shipped inside
  XOOPS 2.8.0 Alpha1 as an unpublished 1.4.0. Differences from that copy: the Smarty 4 path
  registers the functions non-cacheable, like every other extension since 2.0.0 Beta1;
  placeholder values in nested arrays are escaped at every depth; a value whose string
  conversion fails is dropped instead of passed on unescaped; placeholders are not applied to a
  key that does not resolve, so `default` and the debug-mode `core.i18n.missing` event still
  apply; that event also fires on sites without XMF; the constant fallback fills all
  placeholders in one pass, so a `{token}` inside a value is not replaced again; a collision
  notice that an error handler turns into an exception no longer stops Smarty 4 registration;
  `default` and an unresolved key are escaped, where that copy printed them as they are; a
  translation that is the same text as its key is no longer taken for a missing one; the
  modifier reads the catalog of the current module when no module is named, and reports a
  missing key in debug mode, as the tag does.
  - `tests/Unit/Extension/TranslationExtensionTest.php` — 60 tests.
  - `docs/TUTORIAL.md` — "Translation tags".

---

## [2.0.0 Beta1] — 2026-11-02

Major version: several plugins now escape their own output, so templates that
add `|escape` after them double-encode. See the **Breaking** notes below.
Consumers pinned to `^1.x` (XOOPS core: `^1.3`) must raise their constraint to
opt in.

### Security

- **Smarty 4 output caching** — functions and block handlers are now registered
  non-cacheable, matching `Smarty5Adapter`. A cached page no longer replays
  `xo_permission` content or a `form_open` CSRF token to the next visitor.
  Clear compiled templates and the output cache after upgrading. A tag that reads a
  user-dependent `assign` result (`<{if $loggedIn}>`) is still cached; wrap the
  function and its consumers in `<{nocache}>`.
- **URL scheme checks** — `embed_pdf`, `form_open` (`action`), `form_input` (`src`,
  `formaction`), `render_breadcrumbs` and `render_pagination` now reject
  `javascript:`, `data:` and other executable schemes, sharing one check with
  `sanitize_url` and the asset queue.
- **`generate_url`** now applies the same check to its `route`: a `javascript:`,
  `data:` or other executable route (also entity-encoded, `javascript&#58;`), or an
  array route, yields an empty string on both direct output and `assign`. Since the
  assigned URL may be printed unescaped, a route that only gains a scheme after entity
  decoding (`foo&#58;bar`) is rejected as well.
- **`sanitize_url`** now returns its result HTML-escaped, so quotes and nested
  entities (`javascript&amp;#58;`) can no longer break out of or re-enable the `href`.
  **Breaking:** remove any `|escape` after `|sanitize_url`, or `&` in query strings
  is double-encoded.
- **`form_open`** only injects the CSRF token when the action is relative or matches
  the `XOOPS_URL` origin (scheme, host and port).
- **`form_input`** drops attribute names that are not plain names and `on*` handlers,
  and drops a `formaction` that leaves the site (it would redirect a token-carrying form).
  Relative actions stay as written; the tutorial documents the injected `<base href>`
  risk and the page-level `Content-Security-Policy: base-uri 'self'` mitigation.
- **`linkify`** now takes plain text, as the README describes: it HTML-escapes the input
  (without double-escaping existing entities) and then links `http(s)://` URLs.
  **Breaking:** HTML passed in is now displayed as text instead of being rendered.
  Previously URLs inside existing attributes were rewritten, which could turn sanitized
  HTML into executable markup; doing that safely needs a full HTML5 parser.
- **`highlight_text`** keeps the custom class literal (no `$1` expansion) and limits it
  to `[A-Za-z0-9_ -]{1,64}`, falling back to `highlight`.
- **`format_phone_number`** (unrecognised input) and **`pretty_print_json`** now return
  HTML-escaped text. **Breaking:** remove any `|escape` after them, or the output is
  double-encoded; `pretty_print_json` output is for element text, not attributes.
- **`format_date`, `relative_time`, `format_currency`, `number_format`, `mask_email`**
  and direct-output **`datetime_diff`** now return HTML-escaped text for element
  content or quoted attributes, including the unparsed input that `format_date`
  and `relative_time` pass through and an unknown currency code echoed by ICU.
  Invalid UTF-8 in their output is now replaced with U+FFFD; it was previously
  passed through unchanged. `datetime_diff` `assign` stays raw. Under
  `$escape_html`, print them with `nofilter`.
  **Breaking:** remove any `|escape` after them, and pass a literal `£` / no-break
  space instead of `&pound;` / `&nbsp;` as currency symbol or number separator.
- **`xo_get_config`** and **`get_session_data`** now HTML-escape their direct output,
  and print nothing for an array value instead of `Array`. Invalid UTF-8 in that
  output is replaced with U+FFFD. `assign` stays raw.
  **Breaking:** remove any `|escape` after their direct output, or it is
  double-encoded; keep escaping a raw `assign`ed value when you print it.
- **`mask_email`** masks by character, not byte, so multibyte local parts are no
  longer cut mid-character.
- **`base64_encode_file`, `get_file_size`, `get_mime_type`** reject stream wrappers,
  UNC and `//host` paths before touching the filesystem.

### Changed

- `render_pagination` lists every page only up to 100 pages, then switches to a window
  of 2; a caller `window` is capped at 20.
- `number_format` clamps `decimals` to 0–20.

## [1.3.0] — 2026-07-22

First stable release of the 1.3 line. Existing plugin behaviour is unchanged since
1.3.0 Beta2; the Beta2 contract carries forward as-is.

### Added

- **`TokenExtension`** — new extension providing the `xoToken` function, which renders
  `<meta name="xoops-token" content="…">` for the theme `<head>`. It lets fragment/AJAX
  handlers read the XOOPS request token and attach it as the `X-XOOPS-TOKEN` header on
  mutating requests. Emits an empty string when no `XoopsSecurity` instance is supplied,
  so a theme rendering outside a XOOPS request degrades quietly. Retry forms continue to
  use `form_open`'s injected hidden input — `xoToken` covers the AJAX header path only.

## [1.3.0 Beta2] — 2026-06-16

### Added

- **`render_breadcrumbs`** (S2) — also accepts the XOOPS-native list of records
  `[ ['link' => url, 'title' => label], … ]` (as produced by `$xoBreadCrumb`; `url`/`label`
  keys are accepted as aliases), in addition to the original `url => label` map. The last crumb,
  and any crumb with an empty link, renders as the non-linked active page.
- **`translate`** (S4) — optional default argument: `<{"_MI_X"|translate:'Latest news'}>` returns
  the default when the constant is undefined, letting it replace the `<{$smarty.const.X|default:'…'}>`
  idiom (which otherwise leaks the literal constant name).

### Changed

- **`format_date` / `relative_time`** (S3) — only numeric Unix timestamps and ISO-8601-style strings
  (`YYYY-MM-DD[ T]HH:MM[:SS]`) are parsed and reformatted; any other string is treated as an
  already-formatted display value (e.g. XOOPS `formatTimestamp` output) and returned **unchanged**
  rather than re-parsed and corrupted.

### Infrastructure

- **`phpstan-baseline.neon`** — deduplicated: the prefer-lowest/prefer-stable matrix baseline was a raw
  concatenation of both legs (every common error stored twice, ~317 entries); it is now a block-deduplicated
  union (163 entries, roughly half the size). No source or behaviour change.

## [1.3.0 Beta1] — 2026-06-16

### Added

- **`render_pagination`** — data-driven input mode: accepts `XoopsPageNav`'s native `total`, `limit`, and
  `start` (offset) values and computes the page count and current page itself, with a `{start}` URL
  placeholder for offset-based links. The existing `totalPages` / `currentPage` + `{page}` mode is retained
  for backward compatibility. Standard XOOPS list pages (which paginate through `XoopsPageNav`) can now adopt
  the plugin without restructuring their controllers.
- **`render_pagination`** — opt-in `window` parameter: when greater than `0`, renders the first and last
  pages plus the current page ± `window` neighbours with ellipses instead of every page link (default `0`
  preserves the show-all behaviour), making the plugin a practical replacement for `XoopsPageNav` on large
  result sets. A single-page gap is rendered as the page number rather than an ellipsis (`1 2 3`, not `1 … 3`).
- **`RenderPaginationTest`** / **`RenderQrCodeTest`** — cover the data-driven mode, `{start}` offset links, the
  backward-compatible page mode, single-page suppression (incl. clearing an `assign`ed variable), assign mode,
  href escaping, the windowed ellipsis behaviour, and local-vs-external QR output with size clamping.

### Changed

- **`render_qr_code`** — now generates the QR code locally via `chillerlan/php-qrcode` (v5/v6 API: inline
  SVG data-URI, no external request, no GD requirement). **The external service is no longer used by default**:
  a failed/absent local generator now yields no image rather than silently sending the QR payload to a third
  party. Pass `externalFallback=true` to opt back into the external API. The `size` is clamped to 32–1024 px.
  The library is loaded from the host project's autoloader, or once from the plugin's own bundled `vendor/`
  when the host does not autoload it.
- **`render_pagination`** — clears the `assign`ed template variable on a single-page early return, so stale
  pagination from a previous loop iteration is not left behind.
- **`composer.json`** — `chillerlan/php-qrcode` (`^5.0 || ^6.0`) promoted to `require`. **Behaviour change:**
  consumers using only the non-QR plugins now also pull this dependency; it makes local QR the default.

### Fixed

- **`SecurityExtensionTest`**: Correct stale `sanitizeFilename` assertion — `image<>|?.jpg` now correctly expects `image.jpg` (dot preserved by allowlist) not `imagejpg`. Test renamed to `sanitizeFilenameRemovesSpecialCharsButPreservesDot` with inline pipeline walkthrough.

### Documentation

- **`AbstractExtension`**: Add class-level PHPDoc defining three output-safety contracts — the raw-in-assign default, the HTML-generating exception, and the block handler `$content` contract — giving the three subclass exception notes a canonical definition to reference.
- **`FormExtension`**: `validateForm` gains `@return ''` literal-type PHPDoc and an in-code comment at the no-assign return site. `createButton`, `renderFormErrors`, and `displayError` each gain an explicit "exception to the raw-in-assign contract" note with `nofilter` usage examples.
- **`TUTORIAL.md`**: Add **Recipe: Form Validation Pattern** — canonical end-to-end POST form with CSRF, mandatory `assign` on `validate_form`, `$_POST` raw-value safety note, GET-vs-POST CSRF contrast, and a multibyte character table explaining why `mb_strlen` matters for non-Latin input. TOC updated with nested link to the recipe.

### Infrastructure

- **`phpstan.neon`**: Fix `scanDirectories` path (`stubs/` → `tests/stubs/`); remove stale XMF `ignoreErrors` rule for `SerializableTrait.php`.
- **`phpstan-baseline.neon`**: Create missing file (absence caused `composer analyse` to abort before scanning any source).
- **`Makefile`**: Add `install`, `test`, `analyse`, `lint`, `fix`, `baseline`, and `ci` targets. `baseline` help text documents the first-checkout workflow.
- **`scripts/setup.ps1`**: PowerShell equivalent of `make install` for Windows developers without Git Bash or WSL.
- **`scripts/ci.ps1`**: PowerShell equivalent of `make ci`; PHPCS is advisory-only (matching `ci.yml`), PHPStan and PHPUnit are hard gates; accepts `-SkipInstall` flag.
- **`scripts/baseline.ps1`**: PowerShell equivalent of `make baseline` with documented when-to-use and when-not-to-use guidance.
- **`.github/CONTRIBUTING.md`**: Full rewrite with concrete setup steps for Unix (`make install && make ci`) and Windows (`.\scripts\setup.ps1 && .\scripts\ci.ps1`), first-run baseline workflow, and updated PR checklist referencing `tests/Unit/` and PHPUnit attribute syntax.

---

## [1.2.0] — 2026-04-02

### Bug Fixes

- **`FormExtension`**: Replace `strlen()` with `mb_strlen($value, 'UTF-8')` in `min_length` and `max_length` validation rules. Multibyte characters (CJK, Arabic, emoji) now count as single characters rather than multiple bytes.
- **`SecurityExtension`**: `sanitizeFilename()` now calls `basename()` before the character allowlist, blocking directory traversal (`../../etc/passwd` → `passwd`). Leading dots are stripped afterward (`'.htaccess'` → `'htaccess'`).
- **`NavigationExtension`**: `generateUrl()` was erroneously storing an HTML-escaped URL in the template variable when `assign` was set. Fixed to store the raw URL; HTML escaping is now applied only to direct output.
- **`XoopsCoreExtension`**: `xoModuleUrl()` had the same assign/escape inversion as `generateUrl()`. Fixed to store raw URL in assign and escape only on direct output.
- **`DataExtension`**: `getReferrer()` was storing an HTML-escaped referrer in the template variable when `assign` was set. Fixed to store the raw value.

### Added

- **`AssetExtension`** — deferred CSS/JS asset queuing with deduplication, last-write-wins attribute merging, and strict URL scheme validation (`javascript:`, `data:`, and their HTML entity-encoded variants are blocked).
- **`RayDebugExtension`** — zero-dependency Spatie Ray integration. All functions and the modifier silently no-op when Ray is unavailable.
- **`XoopsCoreExtension`** — XOOPS globals wrapped as Smarty functions: `xo_get_config`, `xo_get_current_user`, `xo_get_module_info`, `xo_get_notifications`, `xo_module_url`, `xo_render_block`, `xo_render_menu`, `xo_avatar`, `xo_debug`. Plus the `translate` modifier for XOOPS language constants.
- **`FormExtension`** — complete form toolkit: `form_open` (with automatic XOOPS CSRF injection for POST), `form_close`, `form_input`, `create_button`, `render_form_errors`, `validate_form`, `validate_email`, `display_error`.

### Infrastructure

- **`phpunit.xml.dist`**: Fix incorrect bootstrap path (`vendor/autoload.php` → `tests/bootstrap.php`) and non-existent test directory (`./tests/unit` → `./tests/Unit`).
- **`composer.json`**: Restore truncated file; add `autoload-dev` PSR-4 mapping for `Xoops\\SmartyExtensions\\Test\\`; add `scripts` (test, analyse, lint, fix).
- **`.gitattributes`**: Remove `/docs export-ignore` so `TUTORIAL.md` ships in Composer dist packages.
- **Tests restructured** into `tests/Unit/` hierarchy following industry standards (`tests/Unit/Extension/`, `tests/Unit/Adapter/`). Old flat layout removed.
- **`tests/stubs/XoopsStubs.php`**: Expanded with `XoopsUser::getVar()`, `XoopsModule`, and `xoops_getHandler()` for `XoopsCoreExtensionTest`.
- **New test classes added**:
  - `tests/Unit/Extension/FormExtensionTest.php` — 26 tests covering all 8 functions including multibyte validation.
  - `tests/Unit/Extension/XoopsCoreExtensionTest.php` — 22 tests covering all 9 functions and the `translate` modifier.
  - `tests/Unit/Extension/DataExtensionTest.php` — updated to verify raw-URL assign contract in `getReferrer`.
  - `tests/Unit/Extension/NavigationExtensionTest.php` — updated to assert raw URL in assign for `generateUrl`.
  - `tests/Unit/Extension/SecurityExtensionTest.php` — updated to reflect `basename()`-based sanitizeFilename behavior.
  - `tests/Unit/Extension/TextExtensionTest.php` — added multibyte `excerpt` test.
- **`README.md`**: Full rewrite from single-line stub to comprehensive reference documentation.

---

## [1.1.0] — 2026-01-15

### Added

- Initial public release of the extension package.
- `AbstractExtension` base class with `register()`, `getModifiers()`, `getFunctions()`, `getBlockHandlers()`.
- `ExtensionRegistry` with Smarty 4/5 auto-detection.
- `Smarty5Adapter` wrapping `AbstractExtension` for Smarty 5's `addExtension()` API.
- `TextExtension`: `excerpt`, `truncate_words`, `nl2p`, `highlight_text`, `reading_time`, `pluralize`, `extract_hashtags`.
- `FormatExtension`: `format_date`, `relative_time`, `format_currency`, `number_format`, `bytes_format`, `format_phone_number`, `gravatar`, `datetime_diff`, `get_current_year`.
- `NavigationExtension`: `generate_url`, `generate_canonical_url`, `url_segment`, `social_share`, `render_breadcrumbs`, `render_pagination`, `render_qr_code`, `render_alert`, `parse_url`, `strip_protocol`, `slugify`, `youtube_id`, `linkify`.
- `SecurityExtension`: `sanitize_string`, `sanitize_url`, `sanitize_filename`, `sanitize_string_for_xml`, `mask_email`, `obfuscate_text`, `hash_string`, `generate_csrf_token`, `validate_csrf_token`, `has_user_permission`, `is_user_logged_in`, `user_has_role`, `xo_permission` block.
- `DataExtension`: `array_filter`, `array_sort`, `pretty_print_json`, `get_file_size`, `get_mime_type`, `is_image`, `strip_html_comments`, `array_to_csv`, `base64_encode_file`, `embed_pdf`, `generate_xml_sitemap`, `generate_meta_tags`, `get_referrer`, `get_session_data`.
- Initial test suite and `TemplateStub` / `SmartyExtensionBase` stubs.

---

[2.2.0]: https://github.com/XOOPS/smartyextensions/compare/v2.1.0...v2.2.0
[2.1.0]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-RC3...v2.0.0
[2.0.0 RC3]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-RC2...v2.0.0-RC3
[2.0.0 RC2]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-RC1...v2.0.0-RC2
[2.0.0 RC1]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-Beta3...v2.0.0-RC1
[2.0.0 Beta3]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-Beta2...v2.0.0-Beta3
[2.0.0 Beta2]: https://github.com/XOOPS/smartyextensions/compare/v2.0.0-Beta1...v2.0.0-Beta2
[2.0.0 Beta1]: https://github.com/XOOPS/smartyextensions/compare/v1.3.0...v2.0.0-Beta1
[1.2.0]: https://github.com/mambax7/smartyextensions/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/mambax7/smartyextensions/releases/tag/v1.1.0
