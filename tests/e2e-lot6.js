// Test de bout en bout du lot 6 : administration des projets, catégories, modérateurs et traductions.
// Prérequis : lots 1 à 5 testés (admin@pepite.test, pack de démonstration). Usage : BASE=... DB=... node tests/e2e-lot6.js [captures]
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const DB = process.env.DB || 'pepite';
const SHOTS = process.argv[2] || null;
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const PW = 'phrase de passe équipe 2026';
const ADMIN_PW = 'phrase de passe sûre 2026';
// Même fuseau que l'application (Africa/Algiers, UTC+1).
const sql = (q) => execFileSync('mysql', ['-uroot', '-N', '-B', '--default-character-set=utf8mb4', DB, '-e', "SET time_zone='+01:00'; " + q], { encoding: 'utf8' }).trim();
let failures = 0;
const ok = (c, l) => { console.log((c ? 'OK   ' : 'FAIL ') + l); if (!c) failures++; };

(async () => {
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  sql('DELETE FROM throttle');
  const browser = await chromium.launch();
  const ctx = (o = {}) => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', userAgent: UA, deviceScaleFactor: SHOTS ? 2 : 1, ...o });
  const shot = async (pg, n, full = true) => { if (SHOTS) await pg.screenshot({ path: path.join(SHOTS, n + '.png'), fullPage: full }); };
  const jsErr = [];
  const track = (pg) => { pg.on('pageerror', (e) => jsErr.push(e.message)); pg.on('dialog', (d) => d.accept()); return pg; };
  const stamp = Date.now();
  const login = async (pg, mail, pw = PW, lang = 'fr') => {
    await pg.goto(`${BASE}/${lang}/connexion`);
    await pg.fill('#email', mail); await pg.fill('#password', pw); await pg.click('form.form button[type=submit]'); await pg.waitForLoadState();
  };
  const register = async (pg, name, mail, role) => {
    await pg.goto(`${BASE}/fr/inscription?role=${role}`);
    await pg.fill('#display_name', name); await pg.fill('#email', mail);
    await pg.fill('#password', PW); await pg.fill('#password_confirm', PW);
    await pg.check('input[name=terms]'); await pg.click('form.form button[type=submit]'); await pg.waitForLoadState();
  };
  const noHScroll = async (pg) => pg.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1);
  const flashTxt = async (pg) => (await pg.locator('.flash').allInnerTexts()).join(' | ');

  const a = await ctx(); const ap = track(await a.newPage());
  await login(ap, 'admin@pepite.test', ADMIN_PW);

  /* ---------- Vue d'ensemble : menu complet, base à jour ---------- */
  await ap.goto(BASE + '/fr/admin');
  const nav = await ap.innerText('.side');
  ok(!nav.includes('Bientôt'), 'menu admin : plus aucun module « Bientôt »');
  ok(['Projets', 'Catégories', 'Traductions', 'Modérateurs'].every((x) => nav.includes(x)), 'menu admin : projets, catégories, traductions et modérateurs accessibles');
  ok(!(await ap.content()).includes('Base de données à mettre à jour'), 'vue d\'ensemble : aucune migration manquante signalée');
  sql("DELETE FROM schema_migrations WHERE version LIKE '006%'");
  await ap.reload();
  ok((await ap.innerText('.flash.error')).includes('006_lot6_traductions.sql'), 'vue d\'ensemble : une migration oubliée est signalée avec le nom du fichier à importer');
  sql("INSERT IGNORE INTO schema_migrations (version) VALUES ('006_lot6_traductions')");

  /* ---------- Projets ---------- */
  await ap.goto(BASE + '/fr/admin/projets');
  const total = Number(sql('SELECT COUNT(*) FROM projects'));
  ok((await ap.innerText('.stabs')).includes(String(total)), `projets : tous les statuts comptés (${total} fiches)`);
  await shot(ap, '01-admin-projets');
  await ap.click('.stabs a:has-text("En attente")'); await ap.waitForLoadState();
  const pendingN = Number(sql("SELECT COUNT(*) FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE r.status='pending' AND p.is_suspended=0"));
  ok(await ap.locator('table.stack tbody tr').count() === Math.min(pendingN, 30), 'projets : filtre « En attente »');
  const [pid, pname] = sql("SELECT p.id, r.name FROM projects p JOIN project_revisions r ON r.id=p.live_revision_id WHERE p.is_suspended=0 AND p.is_demo=1 ORDER BY p.id LIMIT 1").split('\t');
  await ap.goto(`${BASE}/fr/admin/projets?statut=live&q=${encodeURIComponent(pname)}`);
  const row = ap.locator('table.stack tbody tr', { hasText: pname }).first();
  ok(await row.isVisible(), 'projets : recherche par nom');
  ok(await row.locator(`a[href$="/moderation/fiches/${sql(`SELECT current_revision_id FROM projects WHERE id=${pid}`)}"]`).isVisible(), 'projets : accès à l\'examen de la fiche');
  await row.locator('details summary').click();
  await row.locator('input[name=reason]').fill('Contenu à vérifier après plusieurs signalements.');
  await row.locator('details button[type=submit]').click(); await ap.waitForLoadState();
  ok(sql(`SELECT is_suspended FROM projects WHERE id=${pid}`) === '1', 'projets : suspension depuis la liste, avec motif');
  ok(ap.url().includes('/admin/projets') && ap.url().includes('statut=live'), 'projets : retour à la liste filtrée après l\'action');
  await ap.goto(`${BASE}/fr/admin/projets?statut=suspended`);
  await ap.locator('table.stack tbody tr', { hasText: pname }).locator('form[action$="/restaurer"] button').click(); await ap.waitForLoadState();
  ok(sql(`SELECT is_suspended FROM projects WHERE id=${pid}`) === '0', 'projets : restauration');
  ok(sql(`SELECT COUNT(*) FROM audit_log WHERE action IN ('project.suspended','project.restored') AND target_id=${pid}`) >= '2', 'journal : suspension et restauration journalisées');

  /* ---------- Catégories ---------- */
  const catsBefore = Number(sql('SELECT COUNT(*) FROM categories'));
  await ap.goto(BASE + '/fr/admin/categories');
  await shot(ap, '02-admin-categories');
  await ap.fill('#cnfr', 'Agriculture'); await ap.fill('#cnar', 'الفلاحة'); await ap.fill('#cnen', 'Farming');
  await ap.check('.icon-pick input[value=mountain]', { force: true });
  await ap.click('#categorie button[type=submit]'); await ap.waitForLoadState();
  const cat = sql("SELECT id, slug, icon, is_active FROM categories WHERE name_fr='Agriculture'").split('\t');
  ok(cat[1] === 'agriculture' && cat[2] === 'mountain' && cat[3] === '1', 'catégories : création avec adresse déduite du nom et icône choisie');
  await ap.fill('#cnfr', 'Agriculture bis'); await ap.fill('#cnar', 'فلاحة'); await ap.fill('#cnen', 'Farming bis'); await ap.fill('#cslug', 'agriculture');
  await ap.click('#categorie button[type=submit]'); await ap.waitForLoadState();
  ok((await ap.innerText('.ferr')).includes('déjà utilisée'), 'catégories : adresse en double refusée');
  const v = await ctx(); const vp = track(await v.newPage());
  await vp.goto(BASE + '/ar/catalogue');
  ok((await vp.content()).includes('الفلاحة'), 'catégories : la nouvelle catégorie apparaît côté public, en arabe');
  ok((await vp.request.get(BASE + '/fr/categorie/agriculture')).status() === 200, 'catégories : page publique de la catégorie');
  // Ordre : la remonter d'un cran
  await ap.goto(BASE + '/fr/admin/categories');
  await ap.click(`form[action$="/admin/categories/${cat[0]}/monter"] button`); await ap.waitForLoadState();
  const order = sql('SELECT id FROM categories ORDER BY sort_order, id').split('\n');
  ok(order.indexOf(cat[0]) === order.length - 2, 'catégories : changement d\'ordre');
  // Masquer
  await ap.goto(`${BASE}/fr/admin/categories?modifier=${cat[0]}`);
  await ap.uncheck('#categorie input[name=is_active]');
  await ap.click('#categorie button[type=submit]'); await ap.waitForLoadState();
  await vp.goto(BASE + '/ar/catalogue');
  ok(!(await vp.content()).includes('الفلاحة'), 'catégories : une catégorie masquée disparaît des menus publics');
  const d = await ctx(); const dp = track(await d.newPage());
  await register(dp, 'Studio Ardh', `ardh${stamp}@pepite.test`, 'developer');
  await dp.goto(BASE + '/fr/dev/projets/nouveau');
  ok(!(await dp.locator('#category_id').innerHTML()).includes('Agriculture'), 'catégories : une catégorie masquée n\'est plus proposée aux développeurs');
  // Suppression : possible si inutilisée, impossible si utilisée
  await ap.goto(BASE + '/fr/admin/categories');
  const usedCat = sql('SELECT category_id FROM project_revisions WHERE category_id IS NOT NULL LIMIT 1');
  ok(await ap.locator(`form[action$="/admin/categories/${usedCat}/supprimer"]`).count() === 0, 'catégories : pas de bouton de suppression pour une catégorie utilisée');
  const tok = await ap.locator('input[name=_csrf]').first().getAttribute('value');
  await ap.request.post(`${BASE}/fr/admin/categories/${usedCat}/supprimer`, { form: { _csrf: tok } });
  ok(sql(`SELECT COUNT(*) FROM categories WHERE id=${usedCat}`) === '1', 'catégories : une catégorie utilisée ne peut pas être supprimée (même par requête directe)');
  await ap.click(`form[action$="/admin/categories/${cat[0]}/supprimer"] button`); await ap.waitForLoadState();
  ok(Number(sql('SELECT COUNT(*) FROM categories')) === catsBefore, 'catégories : suppression d\'une catégorie inutilisée');
  ok(sql("SELECT COUNT(*) FROM audit_log WHERE action IN ('category.saved','category.deleted') AND created_at > NOW() - INTERVAL 10 MINUTE") >= '3', 'journal : changements de catégories journalisés');

  /* ---------- Modérateurs ---------- */
  await ap.goto(BASE + '/fr/admin/moderateurs');
  const modName = sql("SELECT u.display_name FROM users u JOIN audit_log a ON a.actor_id=u.id WHERE u.role='moderator' AND a.action LIKE 'moderation.%' GROUP BY u.id ORDER BY COUNT(*) DESC LIMIT 1");
  const modRow = ap.locator('table.stack tbody tr', { hasText: modName }).first();
  const nDec = sql(`SELECT COUNT(*) FROM audit_log a JOIN users u ON u.id=a.actor_id WHERE u.display_name='${modName.replace(/'/g, "''")}' AND a.action LIKE 'moderation.%'`);
  ok(await modRow.isVisible() && (await modRow.innerText()).includes(nDec), `modérateurs : volume de décisions affiché (${modName} : ${nDec})`);
  await shot(ap, '03-admin-moderateurs');

  /* ---------- Traductions ---------- */
  await ap.goto(BASE + '/fr/admin/traductions');
  ok((await ap.innerText('.kpis')).includes('tout est traduit'), 'traductions : aucune traduction manquante signalée');
  await shot(ap, '04-admin-traductions');
  await ap.fill('#tq', 'Ils se mettent en avant'); await ap.press('#tq', 'Enter'); await ap.waitForLoadState();
  ok((await ap.innerText('.tr-list')).includes('boost.home.title'), 'traductions : recherche par texte');
  // Sous-titre de l'accueil : toujours affiché
  await ap.goto(BASE + '/fr/admin/traductions/modifier?cle=home.sub');
  const origSub = await ap.inputValue('#tvfr');
  await ap.fill('#tvfr', 'Des produits utiles, présentés simplement.');
  await ap.fill('#tvar', 'منتجات مفيدة، معروضة ببساطة.');
  await ap.click('form.form button[type=submit]'); await ap.waitForLoadState();
  ok(sql("SELECT COUNT(*) FROM translation_overrides WHERE tkey='home.sub'") === '2', 'traductions : modification enregistrée en base (FR et AR)');
  await vp.goto(BASE + '/fr/');
  ok((await vp.content()).includes('Des produits utiles, présentés simplement.'), 'traductions : le nouveau texte s\'affiche aussitôt sur le site');
  await vp.goto(BASE + '/ar/');
  ok((await vp.content()).includes('منتجات مفيدة، معروضة ببساطة.'), 'traductions : texte arabe modifié affiché en arabe');
  // Pages de contenu (mentions légales) modifiables
  await ap.goto(BASE + '/fr/admin/traductions/modifier?cle=page.legal.body');
  const legal = `Éditeur : ${stamp}\n\n## Hébergement\n\nHébergeur mutualisé.`;
  await ap.fill('#tvfr', legal);
  await ap.click('form.form button[type=submit]'); await ap.waitForLoadState();
  await vp.goto(BASE + '/fr/mentions-legales');
  const lg = await vp.content();
  ok(lg.includes(`Éditeur : ${stamp}`) && (await vp.locator('.prose h2', { hasText: 'Hébergement' }).count()) === 1, 'traductions : les mentions légales se rédigent depuis l\'administration');
  // Variables obligatoires
  await ap.goto(BASE + '/fr/admin/traductions/modifier?cle=admin.kpi.transfers_s');
  await ap.fill('#tvfr', 'avec reçu');
  await ap.click('form.form button[type=submit]'); await ap.waitForLoadState();
  ok((await ap.innerText('.ferr')).includes('{n}') && sql("SELECT COUNT(*) FROM translation_overrides WHERE tkey='admin.kpi.transfers_s'") === '0', 'traductions : un texte qui perd une variable {n} est refusé');
  // Balises : affichées comme du texte, jamais interprétées
  await ap.goto(BASE + '/fr/admin/traductions/modifier?cle=home.sub');
  await ap.fill('#tven', '<img src=x onerror=alert(1)> Useful products');
  await ap.click('form.form button[type=submit]'); await ap.waitForLoadState();
  await vp.goto(BASE + '/en/');
  ok((await vp.content()).includes('&lt;img src=x onerror=alert(1)&gt; Useful products') && await vp.locator('img[src=x]').count() === 0, 'sécurité : un texte modifié contenant du HTML est échappé à l\'affichage');
  // Formes plurielles non modifiables ici
  await ap.goto(`${BASE}/fr/admin/traductions?q=${encodeURIComponent('boost.n.days')}`);
  ok((await ap.innerText('.tr-list')).includes('forme plurielle') && await ap.locator('.tr-list a.btn').count() === 0, 'traductions : formes plurielles signalées, non modifiables ici');
  // Filtre « modifiés » et retour à l'origine
  await ap.goto(BASE + '/fr/admin/traductions?filtre=modifies');
  ok(await ap.locator('.tr-list > li').count() === Number(sql('SELECT COUNT(DISTINCT tkey) FROM translation_overrides')), 'traductions : filtre des textes modifiés');
  await ap.goto(BASE + '/fr/admin/traductions/modifier?cle=home.sub');
  ok((await ap.innerText('form.form')).includes(origSub), 'traductions : le texte d\'origine reste visible');
  await shot(ap, '05-admin-traduction');
  await ap.check('input[name=reset_fr]'); await ap.check('input[name=reset_ar]'); await ap.check('input[name=reset_en]');
  await ap.click('form.form button[type=submit]'); await ap.waitForLoadState();
  ok(sql("SELECT COUNT(*) FROM translation_overrides WHERE tkey='home.sub'") === '0', 'traductions : retour au texte d\'origine');
  await vp.goto(BASE + '/fr/');
  ok((await vp.content()).includes(origSub), 'traductions : le site affiche de nouveau le texte d\'origine');
  ok((await ap.innerText('.feed')).includes('a modifié'), 'traductions : historique des modifications');
  ok(Number(sql("SELECT COUNT(*) FROM audit_log WHERE action='translation.updated' AND created_at > NOW() - INTERVAL 10 MINUTE")) >= 3, 'journal : modifications de textes journalisées');
  sql("DELETE FROM translation_overrides WHERE tkey IN ('page.legal.body')");

  /* ---------- Droits ---------- */
  const st = async (pg, url) => (await pg.request.get(BASE + url, { maxRedirects: 0 })).status();
  const modMail = sql("SELECT email FROM users WHERE role='moderator' AND status='active' ORDER BY id DESC LIMIT 1");
  const m = await ctx(); const mp = track(await m.newPage());
  await login(mp, modMail);
  const pages = ['/fr/admin/projets', '/fr/admin/categories', '/fr/admin/moderateurs', '/fr/admin/traductions', '/fr/admin/traductions/modifier?cle=home.sub'];
  ok((await Promise.all(pages.map((u) => st(mp, u)))).every((s) => s === 403), 'droits : le modérateur n\'accède à aucune page d\'administration du lot 6');
  ok((await Promise.all(pages.map((u) => st(dp, u)))).every((s) => s === 403), 'droits : le développeur non plus');
  ok([302, 303].includes(await st(vp, '/fr/admin/traductions')), 'droits : visiteur redirigé vers la connexion');
  const mtok = await mp.locator('input[name=_csrf]').first().getAttribute('value').catch(() => null);
  const r = await mp.request.post(BASE + '/fr/admin/traductions/modifier', { form: { _csrf: mtok || '', cle: 'home.sub', value_fr: 'piraté' }, maxRedirects: 0 });
  ok(r.status() === 403 && sql("SELECT COUNT(*) FROM translation_overrides WHERE tkey='home.sub'") === '0', 'droits : modification de texte refusée à un modérateur (POST direct)');
  const r2 = await ap.request.post(BASE + '/fr/admin/categories', { form: { name_fr: 'Sans jeton', name_ar: 'بدون', name_en: 'No token', icon: 'grid' }, maxRedirects: 0 });
  ok(r2.status() === 403 && sql("SELECT COUNT(*) FROM categories WHERE name_fr='Sans jeton'") === '0', 'sécurité : formulaire sans jeton CSRF refusé');

  /* ---------- Mobile ---------- */
  const mob = await browser.newContext({ ...devices['iPhone 13'], reducedMotion: 'reduce' });
  await mob.addCookies(await a.cookies());
  const mo = track(await mob.newPage());
  for (const u of ['/fr/admin/projets', '/fr/admin/categories', '/ar/admin/traductions', '/ar/admin/moderateurs']) {
    await mo.goto(BASE + u);
    ok(await noHScroll(mo), `mobile : ${u} sans défilement horizontal`);
  }
  await shot(mo, '06-mobile-moderateurs-ar');

  ok(jsErr.length === 0, 'aucune erreur JavaScript' + (jsErr.length ? ' : ' + jsErr.join(' / ') : ''));
  await browser.close();
  console.log(failures ? `${failures} échec(s)` : 'Tous les contrôles du lot 6 passent');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
