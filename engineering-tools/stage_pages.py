"""Stage a reviewed, committed snapshot for static hosting; never copy .git or local secrets."""
from pathlib import Path
import argparse, subprocess
ROOT = Path(__file__).resolve().parents[1]

def stage(root, output):
    root, output = root.resolve(), output.resolve()
    if output.is_relative_to(root) or output.exists():
        raise ValueError('Output must be a new directory outside the repository')
    # Use tracked paths only; read bytes from HEAD, not working copy.
    raw = subprocess.check_output(['git', 'ls-tree', '-r', '-z', 'HEAD'], cwd=root)
    count = 0
    for entry in raw.split(b'\0'):
        if not entry:
            continue
        meta, name = entry.split(b'\t', 1)
        mode, kind, oid = meta.decode('ascii').split()
        rel = Path(name.decode('utf-8'))
        if kind != 'blob' or mode == '120000' or rel.is_absolute() or '..' in rel.parts:
            raise ValueError(f'Unsupported tracked entry: {rel}')
        if any(part in {'.git', '.github', '.agents', '.cursor', 'private-data', 'secrets', '.venv', '__pycache__'} or part.startswith('.env') for part in rel.parts):
            continue
        if rel.parts[0] == 'src' and rel != Path('src/README.md'):
            continue
        dest = output / rel
        dest.parent.mkdir(parents=True, exist_ok=True)
        dest.write_bytes(subprocess.check_output(['git', 'cat-file', 'blob', oid], cwd=root))
        count += 1
    (output / '.nojekyll').touch()
    if not (output / 'index.html').is_file():
        raise ValueError('Missing portal index')
    return count

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--output', type=Path, required=True)
    args = parser.parse_args()
    print(f'Staged {stage(ROOT, args.output)} committed files; review before publishing.')

if __name__ == '__main__':
    main()
