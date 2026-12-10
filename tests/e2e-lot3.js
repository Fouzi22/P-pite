// Test de bout en bout du lot 3 : espace développeur, publication, versions, téléversements, sécurité.
// Prérequis : lots 1 et 2 testés (admin@pepite.test). PRIVATE = dossier private/ de l'installation testée.
// Usage : BASE=... DB=... PRIVATE=... node tests/e2e-lot3.js [dossier-captures]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const DB = process.env.DB || 'pepite';
const PRIVATE = process.env.PRIVATE || path.join(__dirname, '..', 'private');
const PUBLIC = path.join(PRIVATE, '..', 'public');
const SHOTS = process.argv[2] || null;
const FX = (f) => path.join(__dirname, 'fixtures', f);
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const PW = 'phrase de passe dev 2026';
const sql = (q) => execFileSync('mysql', ['-uroot', '-N', '-B', DB, '-e', "SET time_zone='+01:00'; " + q], { encoding: 'utf8' }).trim();
const moderate = (action, slug, note = '') => execFileSync('php', [path.join(__dirname, 'helpers/moderate.php'), PRIVATE, action, slug, note], { encoding: 'utf8' }).trim();
let failures = 0;
const ok = (c, l) => { console.log((c ? 'OK   ' : 'FAIL ') + l); if (!c) failures++; };

(async () => {
  const browser = await chromium.launch();
  const ctx = (o = {}) => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', userAgent: UA, deviceScaleFactor: SHOTS ? 2 : 1, ...o });
  const shot = async (pg, n, full = false) => { if (SHOTS) await pg.screenshot({ path: path.join(SHOTS, n + '.png'), fullPage: full }); };
  const jsErr = [];
  const track = (pg) => { pg.on('pageerror', (e) => jsErr.push(e.message)); pg.on('dialog', (d) => d.accept()); return pg; };
  const stamp = Date.now();
  const register = async (pg, name, mail) => {
    await pg.goto(BASE + '/fr/inscription?role=developer');
    await pg.fill('#display_name', name); await pg.fill('#email', mail);
    await pg.fill('#password', PW); await pg.fill('#password_confirm', PW);
    await pg.check('input[name=terms]'); await pg.click('form.form button[type=submit]');
  };
  const act = async (pg, value) => { await pg.click(`.side-acts button[value=${value}]`); await pg.waitForLoadState(); };

  // 1. Tableau de bord vide
  const d = await ctx(); const dp = track(await d.newPage());
  await register(dp, 'Atelier Sahel', `sahel${stamp}@pepite.test`);
  ok(dp.url().endsWith('/fr/dev') && (await dp.textContent('.big-empty h2')).includes('pas encore de projet'), 'développeur : tableau de bord vide avec appel à créer une fiche');

  // 2. Brouillon minimal puis soumission incomplète
  await dp.click('.sm-head a.btn.p');
  await dp.fill('#name', 'Tadbir');
  await act(dp, 'draft');
  ok(/\/dev\/projets\/\d+\/modifier$/.test(dp.url()) && (await dp.textContent('.flash.success')).includes('Brouillon enregistré'), 'brouillon : enregistré avec le seul nom');
  const pid = dp.url().match(/projets\/(\d+)/)[1];
  const slug = sql(`SELECT slug FROM projects WHERE id=${pid}`);
  ok(/^tadbir(-\d+)?$/.test(slug), 'brouillon : adresse de fiche unique créée (' + slug + ')');
  await act(dp, 'submit');
  const sum = await dp.textContent('.err-sum');
  ok(sum.includes('Logo') && sum.includes('Catégorie') && sum.includes('Liens') && sum.includes('Phrase courte'), 'soumission incomplète : liste claire de ce qui manque');
  ok(sql(`SELECT r.status FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE p.id=${pid}`) === 'draft', 'soumission incomplète : la fiche reste en brouillon');
  await shot(dp, 'formulaire-erreurs', true);

  // 3. Téléversements refusés (contrôles serveur)
  const up = async (file, field = 'logo') => {
    const tok = await dp.inputValue('form.dform input[name=_csrf]');
    const r = await d.request.post(`${BASE}/fr/dev/projets/${pid}/modifier`, { maxRedirects: 0, multipart: { _csrf: tok, name: 'Tadbir', action: 'draft', [field]: { name: path.basename(file), mimeType: 'image/png', buffer: fs.readFileSync(FX(file)) } } });
    await dp.goto(`${BASE}/fr/dev/projets/${pid}/modifier`);
    return r;
  };
  await up('fake.png');
  ok((await dp.textContent('.flashes')).includes('format non accepté'), 'téléversement : faux PNG (script PHP) refusé');
  await up('tiny.png');
  ok((await dp.textContent('.flashes')).includes('trop petite'), 'téléversement : image trop petite refusée');
  await up('big.png', 'cover');
  ok((await dp.textContent('.flashes')).includes('trop lourd'), 'téléversement : fichier trop lourd refusé avec la limite affichée');
  await up('poly.jpg', 'shots[]');
  const polyPath = sql(`SELECT i.path FROM project_images i JOIN projects p ON p.current_revision_id=i.revision_id WHERE p.id=${pid} LIMIT 1`);
  const polyFile = path.join(PUBLIC, 'uploads', polyPath);
  ok(polyPath.endsWith('.jpg') && !fs.readFileSync(polyFile).includes('<?php'), 'téléversement : image piégée ré-encodée, code caché supprimé');
  ok(/^p\/\d+\/[a-f0-9]{24}\.jpg$/.test(polyPath), 'téléversement : nom de fichier aléatoire');

  // 4. Fiche complète
  await dp.selectOption('#category_id', { label: 'Productivité' });
  await dp.fill('#sector', 'Gestion');
  await dp.fill('#keywords', 'budget, entreprise, factures');
  await dp.check('input[name="product_langs[]"][value=ar]');
  await dp.check('input[name="product_langs[]"][value=fr]');
  await dp.setInputFiles('input[name=logo]', FX('logo.png'));
  await dp.fill('#tagline_fr', 'Tenez la trésorerie de votre petite entreprise sans tableur.');
  await dp.fill('#description_fr', 'Tadbir regroupe vos encaissements et vos dépenses, prévoit votre trésorerie sur trois mois et vous alerte avant un découvert.\n\nLes données restent dans votre compte.');
  await dp.fill('#features_fr', 'Prévision sur trois mois\nAlertes avant découvert\nExport pour le comptable');
  await dp.click('.lang-box[data-lang=ar] > summary');
  await dp.fill('#tagline_ar', 'تابع خزينة مؤسستك الصغيرة دون جداول.');
  ok((await dp.getAttribute('#description_ar', 'dir')) === 'rtl', 'formulaire : champs arabes écrits de droite à gauche');
  await dp.fill('#android_url', 'https://exemple.com/pas-google-play');
  await dp.setInputFiles('input[name="shots[]"]', [FX('shot1.jpg'), FX('shot2.png'), FX('shot3.jpg')]);
  await act(dp, 'submit');
  const sum2 = await dp.textContent('.err-sum');
  ok(sum2.includes('Google Play') && sum2.includes('Description'), 'validation : lien Google Play non officiel et traduction arabe incomplète signalés');
  ok((await dp.$$('.shots li')).length === 4 && !!(await dp.$('.upl-logo:not(.empty)')), 'téléversement : logo et captures conservés malgré les erreurs');
  await dp.fill('#android_url', 'https://play.google.com/store/apps/details?id=dz.tadbir.app');
  await dp.fill('#description_ar', 'يجمع «تدبير» مداخيلك ومصاريفك ويتوقع خزينتك لثلاثة أشهر وينبهك قبل أي عجز في الحساب البنكي.');
  await dp.check('.shots li:first-child input[name="remove_img[]"]');
  await act(dp, 'draft');
  ok((await dp.$$('.shots li')).length === 3, 'captures : suppression de l\'image piégée');
  ok(!fs.existsSync(polyFile), 'captures : fichier supprimé du serveur');
  const order0 = await dp.$$eval('.shots img', (is) => is.map((i) => i.src.split('/').pop()));
  await dp.click('.shots li:nth-child(3) button[value^=img_up]');
  const order1 = await dp.$$eval('.shots img', (is) => is.map((i) => i.src.split('/').pop()));
  ok(order1[1] === order0[2] && order1[2] === order0[1], 'captures : réordonnées');
  ok((await dp.$$('.checklist li.ok')).length === 4, 'liste de contrôle : 4 sections complètes');
  await shot(dp, 'formulaire-complet', true);

  // 5. Aperçu
  await act(dp, 'preview');
  ok(dp.url().endsWith('/apercu') && (await dp.textContent('.preview-bar')).includes('pas publiée'), 'aperçu : rendu de la fiche avec bandeau « non publiée »');
  ok(!(await dp.$('.sec-acts')) && (await dp.getAttribute('.outs a', 'href')).startsWith('https://play.google.com'), 'aperçu : sans favori ni signalement, liens directs non comptés');
  ok((await d.request.get(`${BASE}/fr/projet/${slug}`)).status() === 404, 'aperçu : la fiche n\'est pas publique');
  await shot(dp, 'apercu', true);

  // 6. Soumission, verrouillage, retrait
  await dp.click('.preview-bar a');
  await act(dp, 'submit');
  ok(dp.url().endsWith('/fr/dev') && (await dp.textContent('.dprojects')).includes('En attente de validation'), 'soumission : statut « En attente de validation »');
  ok((await dp.textContent('.dp-next')).includes('un modérateur examine'), 'tableau de bord : prochaine action expliquée');
  await dp.goto(`${BASE}/fr/dev/projets/${pid}/modifier`);
  ok(await dp.isDisabled('#name'), 'en attente : formulaire verrouillé');
  const tok = await dp.inputValue('input[name=_csrf]');
  await d.request.post(`${BASE}/fr/dev/projets/${pid}/modifier`, { form: { _csrf: tok, name: 'Piratage', action: 'draft' } });
  ok(sql(`SELECT r.name FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE p.id=${pid}`) === 'Tadbir', 'en attente : modification forcée refusée côté serveur');
  await dp.click('form[action$="/retirer"] button');
  ok(!(await dp.isDisabled('#name')), 'retrait de la soumission : fiche de nouveau modifiable');
  await act(dp, 'submit');

  // 7. Administration voit la fiche en attente
  const a = await ctx(); const ap = track(await a.newPage());
  await ap.goto(BASE + '/fr/connexion');
  await ap.fill('#email', 'admin@pepite.test'); await ap.fill('#password', 'phrase de passe sûre 2026'); await ap.click('form.form button[type=submit]');
  ok((await ap.textContent('.kpis')).includes('Fiches en attente') && sql("SELECT COUNT(*) FROM project_revisions WHERE status='pending'") === '1', 'administration : 1 fiche en attente comptée');

  // 8. Correction demandée
  moderate('changes', slug, 'Merci d\'ajouter une capture de l\'écran des alertes.');
  await dp.goto(BASE + '/fr/dev');
  ok((await dp.textContent('.fix-box')).includes('écran des alertes'), 'correction demandée : message du modérateur en tête du tableau de bord');
  await shot(dp, 'tableau-de-bord-correction');
  await dp.click('.fix-box a');
  ok((await dp.textContent('.mod-note')).includes('écran des alertes'), 'correction demandée : message affiché dans le formulaire');
  await act(dp, 'submit');

  // 9. Validation : la fiche devient publique
  moderate('approve', slug);
  const pub = await d.newPage();
  await pub.goto(`${BASE}/fr/projet/${slug}`);
  ok((await pub.textContent('h1')).includes('Tadbir') && (await pub.$$('#gal .phone')).length === 3, 'validation : fiche publique avec ses captures');
  await pub.goto(`${BASE}/ar/projet/${slug}`);
  ok((await pub.textContent('.fh .lead')).includes('تابع خزينة') && !(await pub.$('.notice')), 'validation : traduction arabe affichée en arabe');
  await pub.goto(`${BASE}/en/projet/${slug}`);
  ok((await pub.textContent('.notice')).includes('French'), 'validation : en anglais, texte original signalé');
  const studioSlug = sql(`SELECT sp.slug FROM studio_profiles sp JOIN projects p ON p.owner_id=sp.user_id WHERE p.id=${pid}`);
  await pub.goto(`${BASE}/fr/studio/${studioSlug}`);
  ok((await pub.textContent('.grid')).includes('Tadbir'), 'page studio créée automatiquement avec le projet');

  // 10. Modification d'une fiche en ligne : la version validée reste en ligne
  await dp.goto(`${BASE}/fr/dev/projets/${pid}/modifier`);
  await dp.fill('#tagline_fr', 'Nouvelle phrase : la trésorerie de votre entreprise, prévue sur trois mois.');
  await dp.check('.shots li:last-child input[name="remove_img[]"]');
  await act(dp, 'draft');
  ok((await dp.textContent('.flash.info')).includes('reste visible'), 'modification : avertissement « la version validée reste en ligne »');
  await pub.goto(`${BASE}/fr/projet/${slug}`);
  ok((await pub.textContent('.fh .lead')).includes('sans tableur') && (await pub.$$('#gal .phone')).length === 3, 'modification en brouillon : le public voit toujours la version validée');
  await act(dp, 'submit');
  await dp.goto(BASE + '/fr/dev');
  ok((await dp.textContent('.dprojects')).includes('Version validée toujours en ligne'), 'tableau de bord : modification en attente, version validée en ligne');
  const liveFiles = sql(`SELECT i.path FROM project_images i JOIN projects p ON p.live_revision_id=i.revision_id WHERE p.id=${pid}`).split('\n');
  moderate('approve', slug);
  await pub.goto(`${BASE}/fr/projet/${slug}`);
  ok((await pub.textContent('.fh .lead')).includes('Nouvelle phrase') && (await pub.$$('#gal .phone')).length === 2, 'validation de la modification : nouvelle version en ligne');
  const kept = liveFiles.filter((f) => fs.existsSync(path.join(PUBLIC, 'uploads', f))).length;
  ok(kept === 2, 'ménage : l\'image retirée est supprimée, les autres sont conservées');
  ok(sql(`SELECT COUNT(*) FROM project_revisions WHERE project_id=${pid} AND status='superseded'`) === '1', 'historique : ancienne version conservée (remplacée)');

  // 11. Statistiques et page studio
  await pub.goto(`${BASE}/fr/projet/${slug}`);
  await d.request.get(`${BASE}/fr/sortie/${pid}/android`, { maxRedirects: 0 });
  await dp.goto(`${BASE}/fr/dev/projets/${pid}/statistiques`);
  ok((await dp.textContent('.kpis')).includes('Départs vers les boutiques'), 'statistiques : départs vers les boutiques distingués des installations');
  await shot(dp, 'statistiques');
  await dp.goto(BASE + '/fr/dev/studio');
  await dp.fill('#bio', 'Atelier algérois de logiciels de gestion.');
  await dp.fill('#website_url', 'http://non-securise.dz');
  await dp.click('main form button[type=submit]');
  ok((await dp.textContent('#website_url-err')).includes('https://'), 'page studio : site non HTTPS refusé');
  await dp.fill('#website_url', 'https://sahel.example');
  await dp.click('main form button[type=submit]');
  await pub.goto(`${BASE}/fr/studio/${studioSlug}`);
  ok((await pub.textContent('.st-bio')).includes('Atelier algérois'), 'page studio : présentation publiée');

  // 12. Cloisonnement entre comptes
  const o = await ctx(); const op = track(await o.newPage());
  await register(op, 'Autre Studio', `autre${stamp}@pepite.test`);
  ok((await op.goto(`${BASE}/fr/dev/projets/${pid}/modifier`)).status() === 404, 'cloisonnement : fiche d\'un autre développeur introuvable (404)');
  const tok2 = await (async () => { await op.goto(BASE + '/fr/dev/projets/nouveau'); return op.inputValue('input[name=_csrf]'); })();
  const forged = await o.request.post(`${BASE}/fr/dev/projets/${pid}/modifier`, { form: { _csrf: tok2, name: 'Volé', action: 'draft' } });
  ok(forged.status() === 404 && !sql(`SELECT name FROM project_revisions WHERE project_id=${pid}`).includes('Volé'), 'cloisonnement : modification de la fiche d\'un autre refusée');
  ok((await o.request.post(`${BASE}/fr/dev/projets/${pid}/supprimer`, { form: { _csrf: tok2 } })).status() === 404, 'cloisonnement : suppression de la fiche d\'un autre refusée');
  const c = await ctx(); const cp = track(await c.newPage());
  await cp.goto(BASE + '/fr/inscription');
  await cp.fill('#display_name', 'Client'); await cp.fill('#email', `cli${stamp}@pepite.test`);
  await cp.fill('#password', PW); await cp.fill('#password_confirm', PW); await cp.check('input[name=terms]');
  await cp.click('form.form button[type=submit]');
  ok((await cp.goto(BASE + '/fr/dev/projets/nouveau')).status() === 403, 'droits : un client ne peut pas publier (403)');

  // 13. Suppression d'un brouillon jamais publié (avec ses fichiers)
  await op.fill('#name', 'Brouillon jetable');
  await op.setInputFiles('input[name=logo]', FX('logo.png'));
  await op.click('.side-acts button[value=draft]'); await op.waitForLoadState();
  const dpid = op.url().match(/projets\/(\d+)/)[1];
  const dfile = path.join(PUBLIC, 'uploads', sql(`SELECT r.logo_path FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE p.id=${dpid}`));
  ok(fs.existsSync(dfile), 'brouillon jetable : logo enregistré');
  await op.click('form[action$="/supprimer"] button');
  await op.waitForLoadState();
  ok(sql(`SELECT COUNT(*) FROM projects WHERE id=${dpid}`) === '0' && !fs.existsSync(dfile), 'suppression : fiche et fichiers supprimés');
  const lp = await d.request.post(`${BASE}/fr/dev/projets/${pid}/supprimer`, { form: { _csrf: await dp.inputValue('input[name=_csrf]') } });
  ok(sql(`SELECT COUNT(*) FROM projects WHERE id=${pid}`) === '1', 'suppression : impossible pour une fiche déjà publiée');

  // 14. Mobile et arabe
  const m = await ctx({ viewport: { width: 390, height: 844 } }); const mp = track(await m.newPage());
  await mp.goto(BASE + '/ar/connexion');
  await mp.fill('#email', `sahel${stamp}@pepite.test`); await mp.fill('#password', PW); await mp.click('form.form button[type=submit]');
  for (const u of ['/ar/dev', `/ar/dev/projets/${pid}/modifier`, '/fr/dev/projets/nouveau', `/ar/dev/projets/${pid}/statistiques`, '/ar/dev/studio']) {
    await mp.goto(BASE + u);
    const ov = await mp.evaluate(() => {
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
  await mp.goto(`${BASE}/ar/dev/projets/${pid}/modifier`);
  ok(await mp.isVisible('.side-acts button[value=submit]'), 'mobile : bouton de soumission toujours accessible');
  await shot(mp, 'formulaire-ar-mobile');
  await mp.goto(BASE + '/ar/dev');
  await shot(mp, 'tableau-de-bord-ar-mobile');

  ok(jsErr.length === 0, 'aucune erreur JavaScript' + (jsErr.length ? ' : ' + jsErr.join(' | ') : ''));
  await browser.close();
  console.log(failures ? `\n${failures} échec(s)` : '\nTous les tests du lot 3 passent.');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
