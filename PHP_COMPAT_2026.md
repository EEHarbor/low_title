# PHP compatibility fixes

The candidate starts at `origin/unit-tests-2026` commit `8b3544c737f62209fef2221e00ad391045fbe876`; develop was `e3e13533ab0e67d13cdd16bedc0e377fa13910f0`. The primary checkout is preserved. Foundation remains the shipped4.9.0 release. This work has not been approved for publication.

The exact original690-case suite was run completely on PHP7.4,8.0,8.1,8.2,8.3,8.4 and8.5 before source edits, using explicit binaries and startup settings `error_reporting=-1`, `display_errors=stderr`, `display_startup_errors=1`. All versions exposed real source defects; the original artifacts/hashes and full diagnostics remain in the external campaign evidence. Final validation retains every original case and adds34 focused cases.

## Changes

Native constructors now declare the public fields they already assign. The base controller also declares the pagination data it writes; the actual base-class probe protects the path hidden by the old test subclass. Static plugin metadata uses an actual Foundation instance and returns the documented metadata array. Legacy extension wrappers retain caller arguments, optional extension/navigation includes check their files, fieldtype loading preserves path priority and limits installer replacement to its terminal component, and pagination obtains an actual module URL when no caller route exists. Loader namespace matching includes the trailing separator. OPcache permission validation reads the configuration flag through ini_get, avoiding the restricted administrative configuration API.

The title tag handles missing page URI maps and normalizes null output before formatting. Cache reads retain false-like payloads, process logical keys before memory lookup and decode disk bytes before warming memory. Zero tuple components remain meaningful while ordinary joined/scalar aliases are preserved. Existing cache return channels are retained; unavailable paths return their existing false/developer-log result. No raw-key fallback can cross another entry's processed identity. Old delimiter aliases remain unchanged; this does not redesign the public key format.

Persistent and fieldtype dictionary callers share one native serialization adapter in `low_title/serialization.php`. The exact immutable Fieldpack source and authorship are recorded in build provenance. Decoder fixture tests were retargeted after my independent review, using the Fieldpack fixtures and Low Alphabet all-byte check; no reviewee source was edited. A length-aware lexical pass normalizes legacy S strings without interpreting opaque ordinary/custom payload bytes. Native unserialize remains authoritative, preserving references, objects, callbacks and PHP7.4's complete-prefix tolerance. The local handler recognizes only exact native malformed-storage/extra-data message shapes, keeps reporting at-1, forwards unrelated diagnostics and always restores the prior handler in finally. Malformed data returns false; dictionary callers retain their array/empty-array contract. The valid-prefix tolerance is verified against actual original cache/global/EE2–6 callers, rather than changing old stored-data behavior.

Modern mapped navigation keeps literal titles separate from sidebar objects, supports the existing root alias and zero title, and preserves the Low Title breadcrumb and inactive heading behavior. Loaded-null EE services are replaced through has/remove/set. EE2 deletion clears the persistent entry when available and retains its historical request cleanup and null result, including zero keys.

License schema state survives a cached verification. Native MySQL Non_unique0 is accepted as a unique index whether returned as integer or string. Failed payload encryption returns false before converting a missing ciphertext, while an existing footer pixel still returns true. Successful pixel structure, the shipped generated license JavaScript and the free-license constant remain unchanged.

The extraction stub checks declared member size, removes nested/hidden stale files without following links, restores the caller directory and preserves codec priority. It rejects linked/occupied/unwritable shared containers before resolving a child root, replaces an owned root symlink without deleting its target, and checks canonical HTTP path containment with a directory separator. Six actual archive cases protect root/container links, a broken container link, occupied/read-only containers and an HTTP sibling. Normal extraction and existing native/source-loading contexts remain exercised.

## Validation

All final configured suites use the same sealed executable inputs and actual rebuilt distributed archive:

| PHP | Tests | Assertions | Errors/failures/warnings/risky/skips/incomplete | Stderr |
| --- | ---: | ---: | --- | --- |
|7.4.33|724|3419|0|empty|
|8.0.30|724|3527|0|empty|
|8.1.33|724|3527|0|empty|
|8.2.30|724|3527|0|empty|
|8.3.28|724|3527|0|empty|
|8.4.15|724|3527|0|empty|
|8.5.0|724|3527|0|empty|

The assertion difference is the existing PHP8 compile-time diagnostic control, which is unavailable on7.4; no testcase is skipped. Per-runtime campaign leases are acquired outside test deadlines. Startup receipts verify the exact binary and flags in299 contexts on7.4 and323 per newer version. Each runtime includes a healthy checked runner plus expected-failing owned main/provider/native/parser-callback/missing-class controls; catching a suppressed diagnostic cannot make validation pass. The pre-fix six main/provider/native controls were incorrectly green and are retained as before/after evidence. A durable receipt is recorded before throwing and forces nonzero checked completion. No source diagnostic exclusions or new production @ operators are introduced.

Three genuine fixture corrections are documented: static-info now queues the fieldtype query actually required by metadata lookup and asserts its returned array; pagination's CP/URL fixture now honors factory arguments as the existing bridge fixture and EE core do; integer Non_unique0 is correctly expected to represent a unique index. Intentional startup/native negative controls now assert a durable receipt/nonzero status instead of assuming PHP7.4 replaces an explicit exit23 with shutdown exit70. These do not bless source warnings.

Additional native probes compare2000 binary/legacy/prefix values on7.4/8.5 with identical digests, check actual original caller prefix behavior, and verify all22 raw member modes/compression/metadata. The archive tests check source bytes, alias, SHA-1 signature algorithm, stub LEN/CRLF and original JavaScript/free flag. Build timestamps are naturally new. A standalone iterative build once rejected a normalized stub newline; that attempt and its failing archive parity check remain superseded by the restored CRLF build and final matrix.

The direct PR-style self review found and corrected native base-controller pagination data missed by the test subclass; its before/after probe is retained. No actionable issue remains. Independent review is required before publication. No installed EE/SQL/browser/live licensing integration, other-user permissions, filesystem races, deployment or renewed coverage certification is claimed. Historical tests-only coverage/status files remain unchanged.

## Reproduce

Use an explicit PHP7.4 binary with `-d phar.readonly=0 build/foundation.php`, then run `tests/scripts/inventory.php` to refresh source inventory after an intentional archive rebuild. The scoped established build recipe and all source provenance are in `build/foundation/README.md`. To replay the exact checked suite, set `LOW_TITLE_PHP_BIN` to a pinned PHP7.4–8.5 binary and run `bash tests/.phpunit/run-phpunit.sh -c phpunit.xml --no-coverage --do-not-cache-result --log-junit <fresh-path>`.

Campaign evidence: `/private/tmp/php-compat-2026-01a16ed8/low_title/`, with strict-initial/results.json, final-v2/results.json, original-storage-results-v2.json, serialization-native-results.json, raw-packaging.json, case-retention.json and the exact review packet. Logs and generated tools are not committed.
