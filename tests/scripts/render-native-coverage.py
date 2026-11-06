#!/usr/bin/env python3
"""Render each native request/version graph without combining coverage contexts."""
import json
import pathlib
import sys

root = pathlib.Path(__file__).resolve().parents[2]
reports = pathlib.Path(sys.argv[1])
inventory = json.loads((root / 'tests/source-inventory.json').read_text())
targets = {'autoload-' + case: [('@autoload', '{closure}')] for case in ['unrelated', 'sibling-namespace', 'missing-archive', 'missing-class', 'native', 'opcache', 'no-opcache-api', 'restricted-opcache-api']}
lines = ['# Native coverage contexts', '', f"Production baseline: `{inventory['baseline']}`. These independent native contexts exercise the loose add-on autoloader under strict E_ALL diagnostics. Shared Foundation member/stub behavior is outside the current test scope. Contexts remain separate and are not added to parent coverage.", '', '| Context | REQ / EE | PHP / Xdebug | Process exit | Method | Lines hit / executable | Blocks hit / total | Exits hit / total | Uncovered lines |', '|---|---|---|---:|---|---:|---:|---:|---|']
for context, methods in targets.items():
    raw = json.loads((reports / f'{context}.raw.json').read_text())
    summary = json.loads((reports / f'{context}.branches.json').read_text())
    exit_code = int((reports / f'{context}.exit').read_text())
    for member, name in methods:
        relative = None
        origin = 'low_title/low_title.phar#stub'
        physical = root / 'low_title/low_title.phar'
        if member == '@autoload':
            origin = 'low_title/autoload.php'
            physical = root / origin
        if member not in ['@stub', '@autoload']:
            relative = 'index.php' if member == '@index' else 'FluxCapacitor/' + member + '.php'
            origin = 'low_title/low_title.phar/' + relative
        graphs = [item for item in summary['methods'] if item['file'] == origin and (item['function'] == name or item['function'].endswith('->' + name) or name == '{closure}' and '{closure:' in item['function'])]
        graph = graphs[0] if len(graphs) == 1 else None
        source_line = None if graph is None else graph['start_line']
        if member == 'Bridge/EE' and name == '__construct':
            source_line = raw.get('context', {}).get('bridge_constructor', {}).get('start_line')
        declarations = [item for item in inventory['files'][origin]['functions'] if item['name'] == name and (source_line is None or item['line'] <= source_line <= item['end_line'])]
        method = declarations[0] if len(declarations) == 1 else None
        if graph is not None and graph.get('attribution_matches') is False:
            graph = None
        source = raw['files'].get(str(physical))
        if relative is not None:
            source = next((item for path, item in raw['files'].items() if path.endswith('/' + relative)), None)
        covered = None if source is None or method is None else {int(line): count for line, count in source['lines'].items() if method['line'] <= int(line) <= method['end_line'] and count >= -1}
        if name == '{main}' and source is not None:
            functions = inventory['files'][origin]['functions']
            covered = {int(line): count for line, count in source['lines'].items() if count >= -1 and not any(item['line'] <= int(line) <= item['end_line'] for item in functions)}
            if graph is not None and not graph['blocks_hit']:
                graph = None
        line_counts = 'unknown' if covered is None else f"{sum(count > 0 for count in covered.values())}/{len(covered)}"
        blocks = 'unknown' if graph is None else f"{graph['blocks_hit']}/{graph['blocks']}"
        exits = 'unknown' if graph is None else f"{graph['exits_hit']}/{graph['exits']}"
        missing = 'unknown' if covered is None else ', '.join(str(line) for line, count in covered.items() if count <= 0) or 'none'
        request = raw['context']['request']
        version = raw['context']['ee_version']
        lines.append(f"| `{context}` | {request} / {version} | {raw['runtime']} / {raw['xdebug']} | {exit_code} | `{member}::{name}` | {line_counts} | {blocks} | {exits} | {missing} |")
lines += ['', 'Each retained add-on loader context keeps its raw graph, stdout/stderr and actual exit status. Source diagnostics remain visible; no native graph is merged with another context or used to certify complete source coverage.', '']
pathlib.Path(sys.argv[2]).write_text('\n'.join(lines))
