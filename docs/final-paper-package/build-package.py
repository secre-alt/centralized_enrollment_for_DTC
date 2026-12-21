"""Package recorded capstone evidence; never execute application or database code."""

import csv
import hashlib
import io
import json
from pathlib import Path, PurePosixPath
import subprocess
import zipfile


ROOT = Path(__file__).resolve().parents[2]
GUIDES = Path(__file__).resolve().parent
PREFIX = "capstone-evidence/"
OUTPUT = ROOT / "DTC_EMS_Final_Capstone_Evidence.zip"


def sha(data):
    return hashlib.sha256(data).hexdigest()


def csv_bytes(rows):
    stream = io.StringIO(newline="")
    writer = csv.writer(stream)
    writer.writerows(rows)
    return stream.getvalue().encode("utf-8")


def build():
    entries = {}

    def add(name, data):
        path = PurePosixPath(name)
        if path.is_absolute() or ".." in path.parts or "\\" in name:
            raise ValueError(f"Unsafe archive path: {name}")
        key = PREFIX + name
        if key in entries:
            raise ValueError(f"Duplicate archive path: {key}")
        entries[key] = data

    historical = ROOT / "docs/capstone-evidence"
    historical_count = 0
    for path in sorted(historical.rglob("*")):
        if path.is_file():
            add("01-historical-evidence/" + path.relative_to(historical).as_posix(), path.read_bytes())
            historical_count += 1
    with (historical / "artifact-sha256.csv").open(encoding="utf-8-sig", newline="") as stream:
        for row in csv.DictReader(stream):
            data = entries[PREFIX + "01-historical-evidence/" + row["Path"]]
            if sha(data) != row["SHA256"]:
                raise ValueError(f"Historical artifact hash mismatch: {row['Path']}")

    latest = ROOT / "docs/final-freeze-2026-12-20/DTC_EMS_Final_Freeze_Evidence.zip"
    source_bytes = latest.read_bytes()
    expected = Path(str(latest) + ".sha256").read_text().split()[0]
    if sha(source_bytes) != expected:
        raise ValueError("Latest evidence ZIP hash mismatch")
    allowed = {".md", ".json", ".csv", ".png", ".xml", ".txt", ".log", ".tap", ".exit", ".mmd", ".patch", ".elapsed-ms", ".observed-exit"}
    current_count = 0
    with zipfile.ZipFile(io.BytesIO(source_bytes)) as source:
        if source.testzip() is not None:
            raise ValueError("Latest evidence ZIP failed CRC verification")
        for line in source.read("SHA256SUMS.txt").decode("utf-8-sig").splitlines():
            digest, name = line.split("  ", 1)
            if sha(source.read(name)) != digest:
                raise ValueError(f"Latest source artifact hash mismatch: {name}")
        for item in source.infolist():
            name = item.filename
            if item.is_dir() or PurePosixPath(name).suffix not in allowed or "__pycache__" in PurePosixPath(name).parts:
                continue
            target = "SOURCE-SHA256SUMS.txt" if name == "SHA256SUMS.txt" else name
            add("02-current-verification/" + target, source.read(name))
            current_count += 1

    materials = [
        "flowcharts-portrait/DTC_EMS_Flowcharts_Portrait.docx",
        "flowcharts-portrait/DTC_EMS_Flowcharts_Portrait.pdf",
        "flowcharts-portrait/DTC_EMS_Flowcharts_Portrait.drawio",
        "flowcharts-portrait/verification.json",
        "wireframe-review/DTC_Wireframes_3.15_reviewed.docx",
        "wireframe-review/DTC_Wireframes_3.15_reviewed.pdf",
        "wireframe-review/review-notes.md",
    ]
    for name in materials:
        data = (ROOT / "deliverables" / name).read_bytes()
        if name.endswith(".docx"):
            with zipfile.ZipFile(io.BytesIO(data)) as document:
                if document.testzip() is not None or "word/document.xml" not in document.namelist():
                    raise ValueError(f"Invalid Word package: {name}")
        if name.endswith(".pdf") and not (data.startswith(b"%PDF-") and b"%%EOF" in data[-1024:]):
            raise ValueError(f"Invalid PDF markers: {name}")
        add("03-paper-materials/" + name, data)

    for name in ("README.md", "CHAPTER-4-UPDATE.md", "SUBMISSION-CHECKLIST.md"):
        add(name, (GUIDES / name).read_bytes())
    provenance = {
        "updated_manila_date": "2026-12-21",
        "packaging_commit_not_a_tested_candidate": subprocess.check_output(["git", "rev-parse", "HEAD"], cwd=ROOT, text=True).strip(),
        "latest_evidence_source": latest.relative_to(ROOT).as_posix(),
        "latest_evidence_source_sha256": expected,
        "historical_files": historical_count,
        "current_verification_files": current_count,
        "paper_material_files": len(materials),
        "application_tests_rerun": False,
        "manuscript_edited": False,
        "local_freeze_verdict_from_recorded_report": "NO-GO",
        "rebuild_command": "python docs/final-paper-package/build-package.py",
    }
    add("PACKAGE-PROVENANCE.json", (json.dumps(provenance, indent=2) + "\n").encode())
    rows = [("Path", "Bytes", "SHA256", "Evidence group")]
    for name, data in sorted(entries.items()):
        relative = name.removeprefix(PREFIX)
        group = relative.split("/")[0] if "/" in relative else "Package guidance"
        rows.append((relative, len(data), sha(data), group))
    add("FILE-INVENTORY.csv", csv_bytes(rows))
    manifest = "".join(f"{sha(data)}  {name.removeprefix(PREFIX)}\n" for name, data in sorted(entries.items()))
    add("SHA256SUMS.txt", manifest.encode())

    temporary = OUTPUT.with_suffix(".building.zip")
    with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=6) as target:
        for name, data in sorted(entries.items()):
            target.writestr(name, data)
    with zipfile.ZipFile(temporary) as verified:
        if verified.testzip() is not None or set(verified.namelist()) != set(entries):
            raise ValueError("Output ZIP failed integrity/inventory verification")
        for line in verified.read(PREFIX + "SHA256SUMS.txt").decode().splitlines():
            digest, name = line.split("  ", 1)
            if sha(verified.read(PREFIX + name)) != digest:
                raise ValueError(f"Output artifact hash mismatch: {name}")
        if len(entries) != len(verified.namelist()):
            raise ValueError("Duplicate output ZIP members")
    temporary.replace(OUTPUT)
    digest = sha(OUTPUT.read_bytes())
    Path(str(OUTPUT) + ".sha256").write_text(f"{digest}  {OUTPUT.name}\n", encoding="utf-8")
    print(json.dumps({"archive": OUTPUT.name, "files": len(entries), "bytes": OUTPUT.stat().st_size, "sha256": digest, "checks": "source hashes, ZIP CRC, output hashes, unique safe paths, Word/PDF structure passed"}, indent=2))


if __name__ == "__main__":
    build()
