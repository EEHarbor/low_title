# Scoped Foundation4.9.0 build

Source inputs are the exact22 processed PHP members of the pinned shipped archive (see provenance.json), with scoped compatibility changes. The established tools/foundation/phar.php buildFromDirectory/setStub packaging is retained locally; shared tools are read-only. The original generated validation script and free-license constant remain unchanged. Raw manifest0755/0644 modes are used because read-only Phar permissions omit write bits. New PHAR timestamps/signature digest are normal; the original SHA-1 algorithm, alias, metadata and compression remain preserved.

Run with the explicit PHP7.4 binary and `-d phar.readonly=0 build/foundation.php`. The builder validates every processed member and raw stored mode before replacing only low_title/low_title.phar. No broad gulp task is used.

The read-only tools4.11 source was compared after the shipped4.9 version/module/namespace/free-license tokens and original generated JavaScript were applied:10 of22 members match. The remaining4.9-specific bytes were retained as the starting point for these fixes. This is not a Foundation upgrade.

The native serialization adapter is shipped as `low_title/serialization.php` and loaded explicitly by the storage callers. Its immutable Fieldpack source, authorship and exact adaptation are recorded in provenance.json. The parser keeps native reference/object/callback semantics and the original PHP7.4 valid-prefix tolerance; only established native invalid-storage diagnostics are handled locally at the exact native callsite. Native malformed-tail callbacks run, signed O/C counts and accepted integer clamp values remain valid. Unexpected diagnostics reach the preceding handler, which is restored in finally.
