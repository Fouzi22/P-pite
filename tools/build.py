#!/usr/bin/env python3
"""Fabrique les livrables Pépite.

  python3 tools/build.py full  NOM        → dist/NOM.zip (installation complète) + dist/pepite.sql
  python3 tools/build.py patch NUM REF    → dist/pepite-patch-NUM.zip : fichiers ajoutés ou modifiés
                                            dans public/ et private/ depuis le commit git REF

Les ZIP s'extraient directement dans /home/footba36/pepite/ (public/ et private/ à la racine).
Ne contiennent jamais : private/config.php, le contenu de private/storage/ (sauf les protections).
"""
import os, subprocess, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DIST = os.path.join(ROOT, 'dist')
FIXED_TIME = (2026, 1, 1, 0, 0, 0)

def excluded(rel):
    if rel == 'private/config.php':
        return True
    if rel.startswith('private/storage/'):
        return os.path.basename(rel) not in ('.htaccess', '.gitkeep')
    return os.path.basename(rel) in ('.DS_Store',)

def add(z, rel, arcname=None):
    info = zipfile.ZipInfo(arcname or rel, FIXED_TIME)
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o644 << 16
    with open(os.path.join(ROOT, rel), 'rb') as f:
        z.writestr(info, f.read())

def full(name):
    os.makedirs(DIST, exist_ok=True)
    out = os.path.join(DIST, name + '.zip')
    files = []
    for top in ('public', 'private'):
        for dirpath, _, names in os.walk(os.path.join(ROOT, top)):
            for n in names:
                rel = os.path.relpath(os.path.join(dirpath, n), ROOT).replace(os.sep, '/')
                if not excluded(rel):
                    files.append(rel)
    with zipfile.ZipFile(out, 'w') as z:
        for rel in sorted(files):
            add(z, rel)
        add(z, 'docs/GUIDE-INSTALLATION.md', 'LISEZMOI-INSTALLATION.md')
    with open(os.path.join(ROOT, 'private/sql/pepite.sql'), 'rb') as src, open(os.path.join(DIST, 'pepite.sql'), 'wb') as dst:
        dst.write(src.read())
    print(out, len(files), 'fichiers')

def patch(num, ref):
    os.makedirs(DIST, exist_ok=True)
    diff = subprocess.run(['git', 'diff', '--name-status', '--no-renames', ref, '--', 'public', 'private'],
                          cwd=ROOT, check=True, capture_output=True, text=True).stdout.splitlines()
    added, deleted = [], []
    for line in diff:
        status, rel = line.split('\t', 1)
        if excluded(rel):
            continue
        (deleted if status == 'D' else added).append(rel)
    out = os.path.join(DIST, 'pepite-patch-%s.zip' % num)
    with zipfile.ZipFile(out, 'w') as z:
        for rel in sorted(added):
            add(z, rel)
        note = 'Patch %s : fichiers ajoutés ou modifiés depuis %s\n\n' % (num, ref) + '\n'.join(sorted(added))
        if deleted:
            note += '\n\nFichiers à supprimer à la main :\n' + '\n'.join(sorted(deleted))
        z.writestr(zipfile.ZipInfo('PATCH-%s.txt' % num, FIXED_TIME), note + '\n')
    print(out, len(added), 'fichiers,', len(deleted), 'suppression(s)')

if __name__ == '__main__':
    if len(sys.argv) >= 3 and sys.argv[1] == 'full':
        full(sys.argv[2])
    elif len(sys.argv) >= 4 and sys.argv[1] == 'patch':
        patch(sys.argv[2], sys.argv[3])
    else:
        print(__doc__)
        sys.exit(1)
