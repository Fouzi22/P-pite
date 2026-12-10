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
import time
# Date de fabrication : l'extraction cPanel conserve les dates des fichiers ; une date fixe empêcherait
# OPcache et les navigateurs de voir qu'un fichier a changé.
FIXED_TIME = time.localtime()[:6]

def excluded(rel):
    if rel == 'private/config.php':
        return True
    if rel.startswith('private/storage/') or rel.startswith('public/uploads/'):
        return os.path.basename(rel) not in ('.htaccess', '.gitkeep')
    return os.path.basename(rel) in ('.DS_Store',)

def add(z, rel, arcname=None):
    info = zipfile.ZipInfo(arcname or rel, FIXED_TIME)
    info.compress_type = zipfile.ZIP_DEFLATED
    info.external_attr = 0o644 << 16
    with open(os.path.join(ROOT, rel), 'rb') as f:
        z.writestr(info, f.read())

def build_sql():
    """private/sql/pepite.sql = toutes les migrations, dans l'ordre (installation neuve)."""
    mdir = os.path.join(ROOT, 'private/sql/migrations')
    parts = ['-- Pépite : structure complète de la base (générée par tools/build.py, ne pas modifier à la main).\n'
             '-- Installation neuve : importez ce seul fichier dans phpMyAdmin.\n'
             '-- Mise à jour : importez seulement les nouveaux fichiers de private/sql/migrations/.\n']
    for n in sorted(os.listdir(mdir)):
        if n.endswith('.sql'):
            with open(os.path.join(mdir, n), encoding='utf-8') as f:
                parts.append('\n-- ===== ' + n + ' =====\n' + f.read())
    with open(os.path.join(ROOT, 'private/sql/pepite.sql'), 'w', encoding='utf-8') as f:
        f.write(''.join(parts))

def full(name):
    build_sql()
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
        add(z, 'docs/RECETTE.md', 'RECETTE.md')
    with open(os.path.join(ROOT, 'private/sql/pepite.sql'), 'rb') as src, open(os.path.join(DIST, 'pepite.sql'), 'wb') as dst:
        dst.write(src.read())
    print(out, len(files), 'fichiers')

def patch(num, ref):
    build_sql()
    os.makedirs(DIST, exist_ok=True)
    diff = subprocess.run(['git', 'diff', '--name-status', '--no-renames', ref, 'HEAD', '--', 'public', 'private'],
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
        notes = os.path.join(ROOT, 'tools/patch-notes/%s.txt' % num)
        note = (open(notes, encoding='utf-8').read() + '\n\n') if os.path.exists(notes) else ''
        note += 'Fichiers ajoutés ou modifiés (%d) :\n' % len(added) + '\n'.join(sorted(added))
        if deleted:
            note += '\n\nFichiers à supprimer à la main :\n' + '\n'.join(sorted(deleted))
        z.writestr(zipfile.ZipInfo('PATCH-%s.txt' % num, FIXED_TIME), note + '\n')
    print(out, len(added), 'fichiers,', len(deleted), 'suppression(s)')

def demo(name):
    """Pack de démonstration facultatif : images dans public/uploads/demo/ et scripts SQL."""
    os.makedirs(DIST, exist_ok=True)
    src = os.path.join(ROOT, 'demo')
    out = os.path.join(DIST, name + '.zip')
    with zipfile.ZipFile(out, 'w') as z:
        for dirpath, _, names in os.walk(src):
            for n in sorted(names):
                full = os.path.join(dirpath, n)
                rel = os.path.relpath(full, src).replace(os.sep, '/')
                info = zipfile.ZipInfo(rel, FIXED_TIME); info.compress_type = zipfile.ZIP_DEFLATED; info.external_attr = 0o644 << 16
                with open(full, 'rb') as f:
                    z.writestr(info, f.read())
        z.writestr(zipfile.ZipInfo('LISEZMOI-DEMO.txt', FIXED_TIME), open(os.path.join(ROOT, 'tools/patch-notes/demo.txt'), encoding='utf-8').read())
    print(out)

if __name__ == '__main__':
    if len(sys.argv) >= 3 and sys.argv[1] == 'demo':
        demo(sys.argv[2]); sys.exit(0)
    if len(sys.argv) >= 3 and sys.argv[1] == 'full':
        full(sys.argv[2])
    elif len(sys.argv) >= 4 and sys.argv[1] == 'patch':
        patch(sys.argv[2], sys.argv[3])
    else:
        print(__doc__)
        sys.exit(1)
