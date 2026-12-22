"""The vendored event-stream vectors, held to Lunarlight's at the commit they name.

`vectors/VERSION` records the commit of nightworksio/lunarlight the copy under
`vectors/sse/parse/` was taken at. Lunarlight's vectors are the cases the event
stream reader is held to, so a copy that differs from that commit's holds a
reader to cases nobody wrote.

  python3 scripts/vectors_drift.py check
  python3 scripts/vectors_drift.py take <full commit hash>

`check` compares the copy with the commit's, byte for byte and file for file.
`take` replaces the copy with the commit's and records the commit. Each fetches
the commit as the archive of its tree, over HTTPS only; `--archive` reads the
archive already beside the copy, as `lunarlight.tar.gz`, in its place.

Exits 0 when the copies agree or the copy was taken, 1 when they differ,
naming each file that does, and 2 when the commit or the copy cannot be read.
"""

from __future__ import annotations

import argparse
import pathlib
import re
import shutil
import sys
import tarfile
import tempfile
import urllib.request

REVISION = pathlib.Path("vectors/VERSION")
COPY = "vectors/sse/parse"
SERVED = "lunarlight.tar.gz"
ARCHIVE = "https://codeload.github.com/nightworksio/lunarlight/tar.gz/{commit}"
COMMIT = re.compile(r"[0-9a-f]{40}")
TIMEOUT_SECONDS = 60


class Unreadable(Exception):
    """A commit or a copy that cannot be read as vectors."""


class HttpsOnly(urllib.request.HTTPRedirectHandler):
    """Follows a redirect only to another HTTPS address."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        if not newurl.startswith("https://"):
            raise Unreadable(f"the archive redirected away from HTTPS, to {newurl}")
        return super().redirect_request(req, fp, code, msg, headers, newurl)


def commit_of(text: str) -> str:
    """The full commit hash `text` is, or a refusal."""
    commit = text.strip()
    if COMMIT.fullmatch(commit) is None:
        raise Unreadable(f"{commit!r} is not a full commit hash")
    return commit


def fetched(commit: str, into: pathlib.Path) -> pathlib.Path:
    """The archive of the commit's tree, written under `into`."""
    archive = into / SERVED
    opener = urllib.request.build_opener(HttpsOnly)
    try:
        with opener.open(ARCHIVE.format(commit=commit), timeout=TIMEOUT_SECONDS) as answer:
            archive.write_bytes(answer.read())
    except OSError as error:
        raise Unreadable(f"the archive of {commit} could not be fetched: {error}") from error
    return archive


def served(archive: pathlib.Path) -> dict[str, bytes]:
    """Every vector file the archive holds, keyed by its path below the copy."""
    files: dict[str, bytes] = {}
    try:
        with tarfile.open(archive, "r:gz") as tar:
            for member in tar.getmembers():
                _, _, inside = member.name.partition("/")
                if not member.isfile() or not inside.startswith(COPY + "/"):
                    continue
                read = tar.extractfile(member)
                if read is None:
                    raise Unreadable(f"{member.name} could not be read from the archive")
                files[inside.removeprefix(COPY + "/")] = read.read()
    except (OSError, tarfile.TarError) as error:
        raise Unreadable(f"{archive} is not an archive this can read: {error}") from error
    if not files:
        raise Unreadable(f"the archive holds nothing under {COPY}/")
    return files


def vendored(root: pathlib.Path) -> dict[str, bytes]:
    """Every file of the copy, keyed by its path below it."""
    copy = root / COPY
    if not copy.is_dir():
        raise Unreadable(f"there is no {COPY}/ to compare")
    return {path.relative_to(copy).as_posix(): path.read_bytes() for path in copy.rglob("*") if path.is_file()}


def differences(ours: dict[str, bytes], theirs: dict[str, bytes]) -> list[str]:
    """Each file the two copies do not agree on, and how."""
    said = []
    for name in sorted(ours.keys() | theirs.keys()):
        if name not in theirs:
            said.append(f"{COPY}/{name} is not in Lunarlight's")
        elif name not in ours:
            said.append(f"{COPY}/{name} is missing")
        elif ours[name] != theirs[name]:
            said.append(f"{COPY}/{name} differs")
    return said


def take(root: pathlib.Path, commit: str, files: dict[str, bytes]) -> None:
    """The copy replaced with `files`, and `commit` recorded beside it."""
    copy = root / COPY
    shutil.rmtree(copy, ignore_errors=True)
    for name, contents in files.items():
        path = copy / name
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_bytes(contents)
    (root / REVISION).write_text(commit + "\n", encoding="utf-8")


def main(argv: list[str]) -> int:
    asked = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    asked.add_argument("action", choices=["check", "take"])
    asked.add_argument("commit", nargs="?")
    asked.add_argument("--archive", action="store_true")
    args = asked.parse_args(argv)
    root = pathlib.Path.cwd()

    try:
        if args.action == "take":
            commit = commit_of(args.commit or "")
        else:
            try:
                commit = commit_of((root / REVISION).read_text(encoding="utf-8"))
            except OSError as error:
                raise Unreadable(f"{REVISION} could not be read: {error}") from error
        with tempfile.TemporaryDirectory() as scratch:
            archive = root / SERVED if args.archive else fetched(commit, pathlib.Path(scratch))
            theirs = served(archive)
        if args.action == "take":
            take(root, commit, theirs)
            print(f"took {len(theirs)} files of {COPY}/ at {commit}")
            return 0
        said = differences(vendored(root), theirs)
    except Unreadable as error:
        print(f"error: {error}", file=sys.stderr)
        return 2

    if said:
        print(f"the vendored vectors are not Lunarlight's at {commit}:")
        for line in said:
            print(f"  {line}")
        print(f"take them with `python3 scripts/vectors_drift.py take {commit}`")
        return 1
    print(f"the {len(theirs)} files of {COPY}/ are Lunarlight's at {commit}")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
