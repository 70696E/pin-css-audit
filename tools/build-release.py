"""Build a Git-aware, cPanel/Linux-friendly WordPress plugin ZIP."""

from __future__ import annotations

import argparse
import hashlib
import re
import shutil
import stat
import subprocess
import time
import zipfile
from pathlib import Path


REPOSITORY = Path(__file__).resolve().parents[1]
PLUGIN_DIRECTORY = REPOSITORY / "pin-css-audit"
PLUGIN_MAIN_FILE = PLUGIN_DIRECTORY / "pin-css-audit.php"
ARCHIVE_ROOT = "pin-css-audit"
EXCLUDED_PREFIXES = ("pin-css-audit/tests/",)


def zip_datetime(path: Path) -> tuple[int, int, int, int, int, int]:
    modified = time.localtime(path.stat().st_mtime)
    return (
        max(1980, modified.tm_year),
        modified.tm_mon,
        modified.tm_mday,
        modified.tm_hour,
        modified.tm_min,
        modified.tm_sec,
    )


def directory_info(archive_name: str, source: Path) -> zipfile.ZipInfo:
    info = zipfile.ZipInfo(archive_name.rstrip("/") + "/", zip_datetime(source))
    info.create_system = 3
    info.external_attr = (stat.S_IFDIR | 0o755) << 16 | 0x10
    info.compress_type = zipfile.ZIP_STORED
    return info


def file_info(archive_name: str, source: Path) -> zipfile.ZipInfo:
    info = zipfile.ZipInfo(archive_name, zip_datetime(source))
    info.create_system = 3
    info.external_attr = (stat.S_IFREG | 0o644) << 16
    info.compress_type = zipfile.ZIP_DEFLATED
    return info


def plugin_version() -> str:
    contents = PLUGIN_MAIN_FILE.read_text(encoding="utf-8")
    match = re.search(r"^\s*\*\s*Version:\s*([^\s]+)", contents, re.MULTILINE)
    if not match:
        raise RuntimeError("Plugin Version header not found.")
    return match.group(1)


def tracked_repository_paths() -> list[str]:
    result = subprocess.run(
        ["git", "-C", str(REPOSITORY), "ls-files", "-z", "--", "pin-css-audit", "LICENSE"],
        check=True,
        capture_output=True,
    )
    return [item.decode("utf-8") for item in result.stdout.split(b"\0") if item]


def filesystem_paths() -> list[str]:
    paths = [
        path.relative_to(REPOSITORY).as_posix()
        for path in PLUGIN_DIRECTORY.rglob("*")
        if path.is_file()
    ]
    license_path = REPOSITORY / "LICENSE"
    if license_path.is_file():
        paths.append("LICENSE")
    return paths


def release_files(allow_untracked: bool) -> list[tuple[Path, str]]:
    repository_paths = filesystem_paths() if allow_untracked else tracked_repository_paths()
    if not repository_paths:
        raise RuntimeError(
            "No tracked plugin files found. Commit the source first, or use --allow-untracked explicitly."
        )

    files: list[tuple[Path, str]] = []
    for repository_path in sorted(repository_paths):
        normalized = repository_path.replace("\\", "/")
        if normalized.startswith(EXCLUDED_PREFIXES):
            continue

        source = REPOSITORY / normalized
        if not source.is_file():
            continue

        if normalized == "LICENSE":
            archive_name = f"{ARCHIVE_ROOT}/LICENSE"
        elif normalized.startswith("pin-css-audit/"):
            archive_name = f"{ARCHIVE_ROOT}/{normalized.removeprefix('pin-css-audit/')}"
        else:
            continue
        files.append((source, archive_name))

    if not files:
        raise RuntimeError("The release manifest is empty.")
    return files


def run_syntax_checks(files: list[tuple[Path, str]]) -> None:
    php = shutil.which("php")
    node = shutil.which("node")

    if php:
        for source, archive_name in files:
            if archive_name.endswith(".php"):
                subprocess.run([php, "-n", "-l", str(source)], check=True, capture_output=True)
    else:
        print("Warning: PHP not found; PHP syntax checks skipped.")

    if node:
        for source, archive_name in files:
            if archive_name.endswith(".js"):
                subprocess.run([node, "--check", str(source)], check=True, capture_output=True)
    else:
        print("Warning: Node.js not found; JavaScript syntax checks skipped.")


def required_directories(files: list[tuple[Path, str]]) -> dict[str, Path]:
    directories: dict[str, Path] = {f"{ARCHIVE_ROOT}/": PLUGIN_DIRECTORY}
    for source, archive_name in files:
        relative_parent = Path(archive_name).parent
        while relative_parent.as_posix() not in (".", ARCHIVE_ROOT):
            name = relative_parent.as_posix().rstrip("/") + "/"
            source_directory = source.parent
            depth = len(Path(archive_name).parent.parts) - len(relative_parent.parts)
            for _ in range(depth):
                source_directory = source_directory.parent
            directories[name] = source_directory
            relative_parent = relative_parent.parent
    return directories


def build(files: list[tuple[Path, str]], output: Path) -> None:
    output.parent.mkdir(parents=True, exist_ok=True)
    directories = required_directories(files)

    with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for archive_name, source in sorted(directories.items()):
            archive.writestr(directory_info(archive_name, source), b"")
        for source, archive_name in files:
            archive.writestr(file_info(archive_name, source), source.read_bytes())

    verify(files, output)


def verify(files: list[tuple[Path, str]], output: Path) -> None:
    expected_files = {archive_name for _, archive_name in files}
    with zipfile.ZipFile(output, "r") as archive:
        entries = {info.filename: info for info in archive.infolist()}
        missing = expected_files.difference(entries)
        if missing:
            raise RuntimeError(f"Missing release files: {sorted(missing)}")

        for name, info in entries.items():
            mode = info.external_attr >> 16
            if name.endswith("/"):
                if not stat.S_ISDIR(mode) or stat.S_IMODE(mode) != 0o755:
                    raise RuntimeError(f"Invalid directory metadata for {name}: {oct(mode)}")
            elif not stat.S_ISREG(mode) or stat.S_IMODE(mode) != 0o644:
                raise RuntimeError(f"Invalid file metadata for {name}: {oct(mode)}")


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument(
        "--allow-untracked",
        action="store_true",
        help="Build from the working tree before the first commit. Normal releases use tracked files only.",
    )
    parser.add_argument("--skip-checks", action="store_true")
    parser.add_argument("--output", type=Path)
    args = parser.parse_args()

    version = plugin_version()
    output = args.output or REPOSITORY / "dist" / f"pin-css-audit-{version}.zip"
    if not output.is_absolute():
        output = REPOSITORY / output

    files = release_files(args.allow_untracked)
    if not args.skip_checks:
        run_syntax_checks(files)
    build(files, output)

    digest = hashlib.sha256(output.read_bytes()).hexdigest().upper()
    print(f"Built and verified: {output.resolve()}")
    print(f"SHA256: {digest}")


if __name__ == "__main__":
    main()

