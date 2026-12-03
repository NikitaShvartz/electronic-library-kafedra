"""List maximum Lizard cyclomatic complexity for each application PHP file."""

from pathlib import Path
import re

import lizard


ROOT = Path(__file__).resolve().parents[1]
ENTRY_SCRIPTS = {"public/index.php", "src/create-book.php", "src/migrate.php"}

for directory in ("public", "src"):
    for path in sorted((ROOT / directory).rglob("*.php")):
        relative = path.relative_to(ROOT).as_posix()
        source = path.read_text(encoding="utf-8")
        if relative in ENTRY_SCRIPTS:
            imports = list(re.finditer(r"^use [^\n]+;\s*$", source, re.MULTILINE))
            boundary = imports[-1].end() if imports else source.index("declare(strict_types=1);") + len(
                "declare(strict_types=1);"
            )
            source = source[:boundary] + "\nfunction measureTopLevel() {\n" + source[boundary:] + "\n}\n"

        analysis = lizard.analyze_file.analyze_source_code(relative, source)
        maximum = max((function.cyclomatic_complexity for function in analysis.function_list), default=0)
        print(f"{relative}\t{maximum}")
