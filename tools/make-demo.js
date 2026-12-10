// Génère le pack de démonstration (facultatif) à partir des projets fictifs du prototype :
//   demo/public/uploads/demo/<projet>/logo.png, shot-N.jpg
//   demo/private/sql/demo/demo-installer.sql, demo-retirer.sql
// Usage : node tools/make-demo.js
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = path.dirname(__dirname);
const OUT = path.join(ROOT, 'demo');
const SRC = path.join(ROOT, 'prototype/index.html');
const html = fs.readFileSync(SRC, 'utf8');
const start = html.indexOf('const P={');
const end = html.indexOf('for(const id in P)P[id].id=id;');
const P = new Function(html.slice(start, end) + 'return P;')();

const CAT = { mobility: 'mobilite', health: 'sante', education: 'education', finance: 'finance', commerce: 'commerce', travel: 'voyage', productivity: 'productivite' };
const AGE = { atlas: 1, facturo: 2, kotob: 4, mizania: 6, lugha: 9, souk: 15, tabib: 20, wasla: 25 };
const BIO = {
  'Studio Nakhla': 'Petit studio d\'Alger qui conçoit des applications de mobilité pour les trajets entre villes.',
  'Warraq Studio': 'استوديو صغير يصنع تطبيقات للقراءة باللغة العربية.',
  'Raqm Studio': 'Studio indépendant spécialisé dans les outils de finances personnelles.',
  'Hikma Labs': 'Équipe de développeurs et de médecins qui simplifie la prise de rendez-vous.',
  'Alif Studio': 'Applications d\'apprentissage des langues pensées pour l\'Algérie.',
  'Terroirs Numériques': 'Boutique en ligne au service des petits producteurs.',
  'Tassili Apps': 'Applications de plein air et de randonnée.',
  'Bureau Numérique': 'Logiciels de gestion pour les petites entreprises.',
};
const slugify = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const q = (s) => (s === null || s === undefined ? 'NULL' : "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'");
const rnd = (seed) => { let x = seed % 2147483647; return () => (x = (x * 16807) % 2147483647) / 2147483647; };

(async () => {
  fs.rmSync(OUT, { recursive: true, force: true });
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 3, reducedMotion: 'reduce' });
  const images = {};
  for (const id of Object.keys(P)) {
    const dir = path.join(OUT, 'public/uploads/demo', id);
    fs.mkdirSync(dir, { recursive: true });
    await page.goto('file://' + SRC + '#fr-fiche-' + id);
    await page.waitForTimeout(600);
    await page.locator('.fid .lg').screenshot({ path: path.join(dir, 'logo.png'), omitBackground: true });
    images[id] = [];
    const shots = page.locator(P[id].web ? '.gal .brw svg' : '.gal .phone svg');
    const n = P[id].logoOnly ? 0 : await shots.count();
    for (let i = 0; i < n; i++) {
      const el = shots.nth(i);
      const box = await el.boundingBox();
      const file = `shot-${i + 1}.jpg`;
      await el.screenshot({ path: path.join(dir, file), type: 'jpeg', quality: 86 });
      images[id].push({ file, w: Math.round(box.width * 3), h: Math.round(box.height * 3) });
    }
  }
  await browser.close();

  const studios = {};
  const lines = [
    '-- Pépite : données de DÉMONSTRATION (projets et studios fictifs).',
    '-- Facultatif : sert à tester le catalogue avant que de vrais projets soient publiés.',
    '-- Prérequis : avoir extrait pepite-demo.zip dans /home/footba36/pepite/ (images dans public/uploads/demo/).',
    '-- Pour tout retirer : importez demo-retirer.sql, puis supprimez le dossier public/uploads/demo/.',
    'SET NAMES utf8mb4;',
    '',
    fs.readFileSync(path.join(__dirname, 'demo-retirer.body.sql'), 'utf8').trim(),
    '',
  ];
  let n = 0;
  for (const [id, p] of Object.entries(P)) {
    n++;
    if (!studios[p.studio]) {
      const s = slugify(p.studio);
      studios[p.studio] = '@u_' + s.replace(/-/g, '_');
      const bio = BIO[p.studio] || '';
      lines.push(`INSERT INTO users (email, password_hash, display_name, role, status, preferred_lang, created_at) VALUES (${q('demo+' + s + '@pepite.invalid')}, ${q('!demo-' + crypto.randomBytes(8).toString('hex'))}, ${q(p.studio)}, 'developer', 'active', 'fr', NOW() - INTERVAL 60 DAY);`);
      lines.push(`SET ${studios[p.studio]} = LAST_INSERT_ID();`);
      lines.push(`INSERT INTO studio_profiles (user_id, slug, bio, bio_lang, is_demo) VALUES (${studios[p.studio]}, ${q(s)}, ${q(bio)}, ${/[؀-ۿ]/.test(bio) ? "'ar'" : "'fr'"}, 1);`);
    }
    const orig = Object.keys(p.desc)[0];
    const days = AGE[id] || n;
    const urls = {
      web: p.plats.includes('web') ? `https://${p.url}` : null,
      android: p.plats.includes('android') ? `https://play.google.com/store/apps/details?id=dz.${id}.demo` : null,
      ios: p.plats.includes('ios') ? `https://apps.apple.com/app/${id}/id100000000${n}` : null,
    };
    lines.push('', `-- ${p.name}`);
    lines.push(`INSERT INTO projects (owner_id, slug, accent_color, approved_at, live_at, is_demo) VALUES (${studios[p.studio]}, ${q(slugify(p.name))}, ${q(p.color)}, NOW() - INTERVAL ${days} DAY, NOW() - INTERVAL ${days} DAY, 1);`);
    lines.push('SET @p = LAST_INSERT_ID();');
    lines.push(`INSERT INTO project_revisions (project_id, status, name, category_id, sector, keywords, is_free, original_lang, product_langs, website_url, android_url, ios_url, logo_path, created_by, submitted_at, decided_at) VALUES (@p, 'approved', ${q(p.name)}, (SELECT id FROM categories WHERE slug = ${q(CAT[p.cat])}), ${q(p.sector[{ fr: 0, ar: 1, en: 2 }[orig]])}, ${q(p.kw.join(', '))}, ${p.free ? 1 : 0}, ${q(orig)}, ${q(p.plangs.join(','))}, ${q(urls.web)}, ${q(urls.android)}, ${q(urls.ios)}, ${q('demo/' + id + '/logo.png')}, ${studios[p.studio]}, NOW() - INTERVAL ${days + 1} DAY, NOW() - INTERVAL ${days} DAY);`);
    lines.push('SET @r = LAST_INSERT_ID();');
    lines.push('UPDATE projects SET live_revision_id = @r, current_revision_id = @r WHERE id = @p;');
    for (const lang of Object.keys(p.desc)) {
      const tagline = (p.pitch[lang] || p.pitch[orig] || '').slice(0, 160);
      const feats = (p.feat[lang] || []).join('\n');
      lines.push(`INSERT INTO project_revision_texts (revision_id, lang, tagline, description, features) VALUES (@r, ${q(lang)}, ${q(tagline)}, ${q(p.desc[lang].join('\n\n'))}, ${q(feats)});`);
    }
    images[id].forEach((im, i) => {
      lines.push(`INSERT INTO project_images (revision_id, path, width, height, sort_order) VALUES (@r, ${q('demo/' + id + '/' + im.file)}, ${im.w}, ${im.h}, ${i + 1});`);
    });
    if (['wasla', 'kotob', 'mizania'].includes(id)) {
      lines.push(`INSERT INTO editorial_picks (project_id, sort_order) VALUES (@p, ${['wasla', 'kotob', 'mizania'].indexOf(id) * 10 + 10});`);
    }
    // 30 jours de statistiques fictives, compteurs séparés
    const r = rnd(n * 7919);
    const base = { wasla: 160, tabib: 130, kotob: 105, mizania: 80, lugha: 66, souk: 40, facturo: 30, atlas: 12 }[id] || 20;
    const rows = [];
    for (let d = 0; d < Math.min(30, days); d++) {
      const v = Math.round(base * (0.6 + r() * 0.8));
      const click = (share) => Math.round(v * share * (0.5 + r()));
      rows.push(`(@p, CURDATE() - INTERVAL ${d} DAY, ${v}, ${Math.round(v * 0.04 * r())}, ${urls.web ? click(0.05) : 0}, ${urls.android ? click(0.12) : 0}, ${urls.ios ? click(0.08) : 0})`);
    }
    if (rows.length) lines.push('INSERT INTO project_stats_daily (project_id, day, views, favorites, clicks_web, clicks_android, clicks_ios) VALUES\n  ' + rows.join(',\n  ') + ';');
  }
  const sqlDir = path.join(OUT, 'private/sql/demo');
  fs.mkdirSync(sqlDir, { recursive: true });
  fs.writeFileSync(path.join(sqlDir, 'demo-installer.sql'), lines.join('\n') + '\n');
  fs.writeFileSync(path.join(sqlDir, 'demo-retirer.sql'),
    '-- Pépite : retire toutes les données de démonstration (projets, studios, statistiques, sélections).\n'
    + '-- Supprimez ensuite le dossier public/uploads/demo/ dans le Gestionnaire de fichiers.\nSET NAMES utf8mb4;\n'
    + fs.readFileSync(path.join(__dirname, 'demo-retirer.body.sql'), 'utf8'));
  console.log('Pack de démonstration :', Object.keys(P).length, 'projets,', Object.values(images).flat().length, 'captures');
})().catch((e) => { console.error(e); process.exit(1); });
