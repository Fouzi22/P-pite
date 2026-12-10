// Test de bout en bout du lot 4 : modération (file, examen, décisions, e-mails, signalements, historique, droits).
// Prérequis : lots 1 à 3 testés (admin@pepite.test). Usage : BASE=... DB=... MAIL_DIR=... node tests/e2e-lot4.js [captures]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const DB = process.env.DB || 'pepite';
const MAIL_DIR = process.env.MAIL_DIR || 'private/storage/mail';
const SHOTS = process.argv[2] || null;
const FX = (f) => path.join(__dirname, 'fixtures', f);
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const PW = 'phrase de passe équipe 2026';
const sql = (q) => execFileSync('mysql', ['-uroot', '-N', '-B', DB, '-e', "SET time_zone='+01:00'; " + q], { encoding: 'utf8' }).trim();
const mails = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')).map((f) => fs.readFileSync(path.join(MAIL_DIR, f), 'utf8')) : []);
let failures = 0;
const ok = (c, l) => { console.log((c ? 'OK   ' : 'FAIL ') + l); if (!c) failures++; };

(async () => {
  const browser = await chromium.launch();
  const ctx = (o = {}) => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', userAgent: UA, deviceScaleFactor: SHOTS ? 2 : 1, ...o });
  const shot = async (pg, n, full = false) => { if (SHOTS) await pg.screenshot({ path: path.join(SHOTS, n + '.png'), fullPage: full }); };
  const jsErr = [];
  const track = (pg) => { pg.on('pageerror', (e) => jsErr.push(e.message)); pg.on('dialog', (d) => d.accept()); return pg; };
  const stamp = Date.now();
  const register = async (pg, name, mail, role = 'developer', lang = 'fr') => {
    await pg.goto(`${BASE}/${lang}/inscription?role=${role}`);
    await pg.fill('#display_name', name); await pg.fill('#email', mail);
    await pg.fill('#password', PW); await pg.fill('#password_confirm', PW);
    await pg.check('input[name=terms]'); await pg.click('form.form button[type=submit]');
  };
  const login = async (pg, mail, pw = PW) => {
    await pg.goto(BASE + '/fr/connexion');
    await pg.fill('#email', mail); await pg.fill('#password', pw); await pg.click('form.form button[type=submit]');
  };
  const createListing = async (pg, name, android) => {
    await pg.goto(BASE + '/fr/dev/projets/nouveau');
    await pg.fill('#name', name);
    await pg.selectOption('#category_id', { label: 'Éducation' });
    await pg.check('input[name="product_langs[]"][value=fr]');
    await pg.setInputFiles('input[name=logo]', FX('logo.png'));
    await pg.fill('#tagline_fr', `${name} : réviser le baccalauréat en dix minutes par jour.`);
    await pg.fill('#description_fr', `${name} propose des fiches de révision et des exercices corrigés pour les lycéens, avec un suivi des progrès matière par matière.`);
    await pg.fill('#android_url', android);
    await pg.setInputFiles('input[name="shots[]"]', [FX('shot1.jpg'), FX('shot3.jpg')]);
    await pg.click('.side-acts button[value=submit]'); await pg.waitForLoadState();
    return sql(`SELECT p.slug FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE r.name='${name}' ORDER BY p.id DESC LIMIT 1`);
  };
  const decide = async (pg, decision, note = '', reason = '') => {
    await pg.check(`.dec input[name=decision][value=${decision}]`);
    if (reason) await pg.selectOption('#reason', reason);
    await pg.fill('#note', note);
    await pg.click('.dec button[type=submit]'); await pg.waitForLoadState();
  };

  // Équipe : un modérateur nommé par l'administrateur
  const a = await ctx(); const ap = track(await a.newPage());
  await login(ap, 'admin@pepite.test', 'phrase de passe sûre 2026');
  const mo = await ctx(); const mp = track(await mo.newPage());
  await register(mp, 'Yasmine Modération', `mod${stamp}@pepite.test`, 'client');
  const modId = sql(`SELECT id FROM users WHERE email='mod${stamp}@pepite.test'`);
  await ap.goto(`${BASE}/fr/admin/utilisateurs/${modId}`);
  await ap.selectOption('#role', 'moderator'); await ap.click('form[action$="/role"] button'); await ap.waitForLoadState();
  await mp.click('.acc > summary'); await mp.click('.acc .menu button.mlink');
  await login(mp, `mod${stamp}@pepite.test`);
  ok(mp.url().endsWith('/fr/moderation'), 'modérateur : arrive dans l\'espace de modération');

  // Deux développeurs soumettent
  const d1 = await ctx(); const p1 = track(await d1.newPage());
  await register(p1, 'Studio Ilm', `ilm${stamp}@pepite.test`);
  const s1 = await createListing(p1, 'Bac Facile', 'https://play.google.com/store/apps/details?id=dz.bacfacile');
  const d2 = await ctx(); const p2 = track(await d2.newPage());
  await register(p2, 'Studio Qalam', `qalam${stamp}@pepite.test`, 'developer', 'ar');
  const s2 = await createListing(p2, 'Qalam Plus', 'https://exemple.com/pas-officiel');
  ok(sql(`SELECT COUNT(*) FROM project_revisions WHERE status='pending'`) === '1', 'soumission : la fiche au lien non officiel est bloquée avant la modération');
  await p2.fill('#android_url', 'https://play.google.com/store/apps/details?id=dz.qalam');
  await p2.click('.side-acts button[value=submit]'); await p2.waitForLoadState();

  // 1. File d'attente
  await mp.goto(BASE + '/fr/moderation');
  ok((await mp.textContent('.next-card h2')).includes('Bac Facile'), 'file : la fiche la plus ancienne est proposée en premier');
  ok((await mp.textContent('.next-card')).includes('Nouvelle fiche') && (await mp.$$('table tbody tr')).length === 1, 'file : type de fiche et suite de la file');
  await shot(mp, 'file-attente');

  // 2. Examen
  await mp.click('.next-card a.btn');
  ok((await mp.textContent('.auto-ok')).includes('conformes'), 'examen : contrôles automatiques au vert');
  ok((await mp.textContent('.rv-links')).includes('Format officiel'), 'examen : lien Google Play vérifié');
  ok((await mp.$$('.rv-shots img')).length === 2 && !(await mp.$('.diff')), 'examen : captures affichées, pas de comparaison pour une nouvelle fiche');
  const pv = await mo.newPage(); await pv.goto(mp.url() + '/apercu');
  ok((await pv.textContent('.preview-bar')).includes('pas publiée') && (await pv.getAttribute('.preview-bar a', 'href')).includes('/moderation/fiches/'), 'examen : aperçu public avec retour vers l\'examen');
  await pv.close();
  await shot(mp, 'examen-nouvelle-fiche', true);
  await decide(mp, 'reject', '');
  ok((await mp.textContent('#note-err')).length > 0, 'décision : refus sans motif ni message impossible');
  await decide(mp, 'changes', 'Court');
  ok((await mp.textContent('#note-err')).includes('10 caractères'), 'décision : message trop court refusé');
  await decide(mp, 'approve', 'Belle fiche, merci !');
  ok((await mp.textContent('.flash.success')).includes('approuvée') && (await mp.textContent('h1')).includes('Qalam Plus'), 'approbation : passage direct à la fiche suivante');
  ok((await d1.request.get(`${BASE}/fr/projet/${s1}`)).status() === 200, 'approbation : la fiche est publique');
  const m1 = mails().find((m) => m.includes(`ilm${stamp}@pepite.test`) && m.includes('Bac Facile'));
  ok(!!m1 && m1.includes('est en ligne') && m1.includes('Belle fiche'), 'e-mail : le développeur est prévenu de l\'approbation, avec le message');

  // 3. Deux décisions simultanées sur la même fiche
  const ap2 = track(await a.newPage());
  await ap2.goto(mp.url());
  await decide(mp, 'changes', 'Merci d\'ajouter une capture des exercices corrigés.');
  await decide(ap2, 'approve', '');
  ok((await ap2.textContent('.flash.error')).includes('déjà été traité'), 'concurrence : la seconde décision est refusée');
  ok(sql(`SELECT r.status FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE p.slug='${s2}'`) === 'changes_requested', 'concurrence : une seule décision enregistrée');
  const m2 = mails().find((m) => m.includes(`qalam${stamp}@pepite.test`) && m.includes('Qalam Plus'));
  ok(!!m2 && m2.includes('مطلوب تعديل') && m2.includes('exercices corrigés'), 'e-mail : correction envoyée en arabe (langue du développeur), avec le message');

  // 4. Correction puis refus avec motif
  await p2.goto(BASE + '/ar/dev');
  ok((await p2.textContent('.fix-box')).includes('exercices corrigés'), 'développeur : correction visible en tête du tableau de bord');
  await p2.click('.fix-box a');
  await p2.setInputFiles('input[name="shots[]"]', [FX('shot2.png')]);
  await p2.click('.side-acts button[value=submit]'); await p2.waitForLoadState();
  await mp.goto(BASE + '/fr/moderation/suivante');
  await decide(mp, 'reject', 'Cette application est déjà présentée sous un autre nom.', 'duplicate');
  await p2.goto(BASE + '/fr/dev');
  ok((await p2.textContent('.dprojects')).includes('Refusée') && (await p2.textContent('.dprojects blockquote')).includes('Doublon'), 'refus : motif affiché au développeur');

  // 5. Modification d'une fiche en ligne : comparaison avant / après
  await p1.goto(BASE + '/fr/dev');
  await p1.click('.dp-acts a.btn.k');
  await p1.fill('#tagline_fr', 'Bac Facile : les fiches de révision du baccalauréat, mises à jour chaque semaine.');
  await p1.check('.shots li:last-child input[name="remove_img[]"]');
  await p1.click('.side-acts button[value=submit]'); await p1.waitForLoadState();
  await mp.goto(BASE + '/fr/moderation');
  ok((await mp.textContent('.next-card')).includes('Modification d\'une fiche en ligne'), 'file : modification d\'une fiche en ligne signalée');
  await mp.click('.next-card a.btn');
  const diffTxt = await mp.textContent('.diff');
  ok(diffTxt.includes('mises à jour chaque semaine') && diffTxt.includes('dix minutes') && diffTxt.includes('1 retirée'), 'examen : ce qui change (texte avant / après, capture retirée)');
  await shot(mp, 'examen-modification', true);
  await decide(mp, 'approve');
  const pub = await d1.newPage();
  await pub.goto(`${BASE}/fr/projet/${s1}`);
  ok((await pub.textContent('.fh .lead')).includes('chaque semaine'), 'approbation de la modification : nouvelle version en ligne');

  // 6. Signalements
  const pid1 = sql(`SELECT id FROM projects WHERE slug='${s1}'`);
  const report = async (reason, msg) => {
    await pub.goto(`${BASE}/fr/projet/${s1}`);
    await pub.click('.rep > summary'); await pub.check(`input[name=reason][value=${reason}]`);
    await pub.fill('#rmsg', msg); await pub.click('.rep-panel button[type=submit]');
  };
  await report('broken_link', 'Le lien Google Play renvoie une erreur.');
  await report('misleading', 'Les exercices annoncés sont payants.');
  await report('other', 'Doublon d\'une autre application.');
  await mp.goto(BASE + '/fr/moderation/signalements');
  ok((await mp.$$('.rep-item')).length >= 3, 'signalements : listés pour la modération');
  await shot(mp, 'signalements', true);
  const item = (txt) => mp.locator('.rep-item', { hasText: txt });
  await item('renvoie une erreur').locator('button[value=forward]').click(); await mp.waitForLoadState();
  ok((await mp.textContent('.flash.error')).includes('10 caractères'), 'signalements : transmission sans note refusée');
  await item('renvoie une erreur').locator('textarea').fill('Lien à vérifier, possible fiche abandonnée.');
  await item('renvoie une erreur').locator('button[value=forward]').click(); await mp.waitForLoadState();
  ok(!(await mp.$('.flash.error')), 'signalements : transmis à l\'administrateur');
  ok(!(await mp.$('form[action*="/admin/projets/"]')), 'droits : le modérateur ne voit pas la suspension de projet');
  await item('sont payants').locator('textarea').fill('Merci d\'indiquer clairement les exercices payants dans la description.');
  await item('sont payants').locator('button[value=correction]').click(); await mp.waitForLoadState();
  ok((await d1.request.get(`${BASE}/fr/projet/${s1}`)).status() === 200, 'correction après signalement : la fiche reste en ligne');
  await p1.goto(BASE + '/fr/dev');
  ok((await p1.textContent('.fix-box')).includes('exercices payants'), 'correction après signalement : demandée au développeur');
  await item('Doublon').locator('button[value=dismiss]').click(); await mp.waitForLoadState();
  await mp.goto(BASE + '/fr/moderation/signalements?statut=closed');
  ok((await mp.textContent('main')).includes('Classé sans suite'), 'signalements : classement sans suite tracé');

  // 7. L'administrateur traite le signalement transmis : suspension puis restauration
  await ap.goto(BASE + '/fr/moderation/signalements?statut=forwarded');
  ok((await ap.textContent('.rep-item')).includes('possible fiche abandonnée'), 'admin : signalement transmis reçu avec la note du modérateur');
  await ap.fill('.rep-item input[name=reason]', 'Lien de téléchargement inaccessible.');
  await ap.click('.rep-item form[action$="/suspendre"] button'); await ap.waitForLoadState();
  ok((await d1.request.get(`${BASE}/fr/projet/${s1}`)).status() === 404, 'suspension : la fiche quitte le catalogue');
  ok(mails().some((m) => m.includes(`ilm${stamp}@pepite.test`) && m.includes('inaccessible')), 'suspension : l\'éditeur est prévenu avec le motif');
  await p1.goto(BASE + '/fr/dev');
  ok((await p1.textContent('.dprojects')).includes('Suspendue'), 'suspension : visible dans l\'espace développeur');
  await ap.click('.rep-item form[action$="/restaurer"] button'); await ap.waitForLoadState();
  ok((await d1.request.get(`${BASE}/fr/projet/${s1}`)).status() === 200, 'restauration : la fiche revient');
  await ap.click('.rep-item button[value=resolve]'); await ap.waitForLoadState();
  ok(sql(`SELECT COUNT(*) FROM reports WHERE project_id=${pid1} AND status IN ('open','forwarded')`) === '0', 'signalements : tous traités');

  // 8. Historique et journal
  await mp.goto(BASE + '/fr/moderation/historique');
  const hist = await mp.textContent('table');
  ok(hist.includes('Approuvée') && hist.includes('Correction demandée') && hist.includes('Refusée') && (await mp.$$('table tbody tr')).length === 4, 'historique : les 4 décisions du modérateur');
  await shot(mp, 'historique');
  await ap.goto(BASE + '/fr/moderation/historique');
  ok((await ap.textContent('table')).includes('Yasmine Modération'), 'historique (admin) : toute l\'équipe, avec le nom du modérateur');
  await ap.goto(BASE + '/fr/admin/journal');
  const journal = await ap.textContent('table');
  ok(journal.includes('a approuvé une fiche · Bac Facile') && journal.includes('a suspendu un projet'), 'journal : décisions de modération et suspension tracées');

  // 9. Droits
  for (const u of ['/fr/admin', '/fr/admin/parametres', '/fr/admin/utilisateurs']) ok((await mp.goto(BASE + u)).status() === 403, `droits : modérateur refusé sur ${u}`);
  const tokM = await (async () => { await mp.goto(BASE + '/fr/moderation'); return mp.inputValue('form input[name=_csrf]').catch(() => ''); })();
  const tokM2 = tokM || await (async () => { await mp.goto(BASE + '/fr/compte/profil'); return mp.inputValue('input[name=_csrf]'); })();
  ok((await mo.request.post(`${BASE}/fr/admin/projets/${pid1}/suspendre`, { form: { _csrf: tokM2, reason: 'Test interdit' }, maxRedirects: 0 })).status() === 403, 'droits : suspension de projet refusée au modérateur (403)');
  ok((await p1.goto(BASE + '/fr/moderation')).status() === 403, 'droits : développeur refusé en modération (403)');

  // 10. Mobile et arabe
  const m = await ctx({ viewport: { width: 390, height: 844 } }); const mm = track(await m.newPage());
  await login(mm, `mod${stamp}@pepite.test`);
  const revId = sql(`SELECT live_revision_id FROM projects WHERE slug='${s1}'`);
  for (const u of ['/ar/moderation', `/ar/moderation/fiches/${revId}`, '/ar/moderation/signalements?statut=closed', '/ar/moderation/historique', '/fr/moderation/historique']) {
    await mm.goto(BASE + u);
    const ov = await mm.evaluate(() => {
      let w = document.documentElement.scrollWidth - innerWidth;
      document.querySelectorAll('body *').forEach((el) => {
        const r = el.getBoundingClientRect();
        if (!r.width || (el.closest('details:not([open])') && !el.matches('summary, summary *'))) return;
        let p = el.parentElement, cl = false;
        while (p && p !== document.body) { if (getComputedStyle(p).overflowX !== 'visible') { cl = true; break; } p = p.parentElement; }
        if (!cl) w = Math.max(w, r.right - innerWidth, -r.left);
      });
      return Math.round(w);
    });
    ok(ov <= 1, `mobile ${u} : pas de défilement horizontal (${ov})`);
  }
  await mm.goto(BASE + '/ar/moderation/historique');
  await shot(mm, 'historique-ar-mobile');

  ok(jsErr.length === 0, 'aucune erreur JavaScript' + (jsErr.length ? ' : ' + jsErr.join(' | ') : ''));
  await browser.close();
  console.log(failures ? `\n${failures} échec(s)` : '\nTous les tests du lot 4 passent.');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
