// Test de bout en bout du lot 2 : catalogue, filtres, fiche, favoris, signalement, statistiques, sélection.
// Prérequis : lot 1 testé (admin@pepite.test) et pack de démonstration importé.
// Usage : BASE=... ADMIN_PW=... DB=... node tests/e2e-lot2.js [dossier-captures]
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const ADMIN_PW = process.env.ADMIN_PW || 'phrase de passe sûre 2026';
const DB = process.env.DB || 'pepite';
const SHOTS = process.argv[2] || null;
const UA = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';
const sql = (q) => execFileSync('mysql', ['-uroot', '-N', '-B', DB, '-e', "SET time_zone='+01:00'; " + q], { encoding: 'utf8' }).trim();
let failures = 0;
const ok = (c, l) => { console.log((c ? 'OK   ' : 'FAIL ') + l); if (!c) failures++; };
const PW = 'phrase de passe client 2026';

(async () => {
  const browser = await browser0();
  async function browser0() { return chromium.launch(); }
  const ctx = (o = {}) => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', userAgent: UA, deviceScaleFactor: SHOTS ? 2 : 1, ...o });
  const mob = () => ctx({ viewport: { width: 390, height: 844 } });
  const shot = async (pg, n, full = false) => { if (SHOTS) await pg.screenshot({ path: path.join(SHOTS, n + '.png'), fullPage: full }); };
  const jsErr = [];
  const track = (pg) => pg.on('pageerror', (e) => jsErr.push(e.message));
  const names = async (pg) => pg.$$eval('.card h3', (hs) => hs.map((h) => h.textContent.trim()).sort());

  // 1. Accueil
  const v = await ctx(); const pg = await v.newPage(); track(pg);
  await pg.goto(BASE + '/fr/');
  ok((await pg.$$('.track .slide')).length === 3, 'accueil : carrousel « Sélection de la rédaction » avec 3 projets');
  ok((await pg.textContent('.slide .tag')).includes('Sélection de la rédaction'), 'accueil : sélection éditoriale clairement libellée');
  ok((await pg.$$('.tag.sp')).length === 0, 'accueil : aucun faux « Sponsorisé » avant le module Boost');
  ok((await pg.$$('section .grid .card')).length === 8, 'accueil : 8 nouveautés');
  await shot(pg, 'accueil-fr');

  // 2. Catalogue : recherche et filtres combinables
  await pg.goto(BASE + '/fr/catalogue?plateforme[]=ios&prix=free');
  ok(JSON.stringify(await names(pg)) === JSON.stringify(['Lugha', 'Tabib Rdv', 'Wasla']), 'catalogue : iOS + gratuit = Lugha, Tabib Rdv, Wasla');
  await pg.goto(BASE + '/fr/catalogue?plateforme[]=web&plateforme[]=android');
  ok(JSON.stringify(await names(pg)) === JSON.stringify(['Mizania', 'Tabib Rdv', 'Wasla']), 'catalogue : Web ET Android combinés');
  await pg.goto(BASE + '/fr/catalogue?langue[]=kab');
  ok(JSON.stringify(await names(pg)) === JSON.stringify(['Lugha']), 'catalogue : langue du produit Tamazight');
  await pg.goto(BASE + '/fr/catalogue?cat=finance&prix=paid');
  ok((await pg.$$('.card')).length === 0 && (await pg.textContent('.big-empty h2')).includes('Aucun projet ne correspond'), 'catalogue : état vide clair si aucun résultat');
  await pg.goto(BASE + '/fr/catalogue?q=budget');
  ok((await pg.textContent('.card h3')).trim() === 'Mizania', 'recherche : « budget » trouve Mizania');
  await pg.goto(BASE + '/ar/catalogue?q=' + encodeURIComponent('كتب'));
  ok((await names(pg)).includes('Kotob'), 'recherche en arabe : « كتب » trouve Kotob');
  await pg.goto(BASE + '/fr/catalogue?cat=education&prix=free');
  await pg.click('.hd .dd .lb');
  await pg.click('.hd .menu a[lang=ar]');
  ok(pg.url().endsWith('/ar/catalogue?cat=education&prix=free') && JSON.stringify(await names(pg)) === JSON.stringify(['Lugha']), 'langue : filtres conservés en passant à l\'arabe');
  await pg.goto(BASE + '/fr/catalogue');
  await pg.check('input[name="plateforme[]"][value=ios]');
  await pg.waitForURL(/plateforme/);
  ok((await pg.$$('.card')).length === 4, 'catalogue (ordinateur) : filtre appliqué dès le clic');
  await shot(pg, 'catalogue-fr', true);

  // 3. Fiche : actions pertinentes seulement
  await pg.goto(BASE + '/fr/projet/facturo');
  const facturoBtns = await pg.$$eval('.outs a', (as) => as.map((a) => a.textContent.trim()));
  ok(JSON.stringify(facturoBtns) === JSON.stringify(['Visiter le site']) && !(await pg.$('.store-note')), 'fiche Web seule : uniquement « Visiter le site »');
  await pg.goto(BASE + '/fr/projet/atlas-rando');
  ok(JSON.stringify(await pg.$$eval('.outs a', (as) => as.map((a) => a.textContent.trim()))) === JSON.stringify(['Télécharger sur Google Play']), 'fiche Android seule : uniquement Google Play');
  ok(!!(await pg.$('.fvis .lo')) && !(await pg.$('#gal')), 'fiche avec logo seul : mise en scène du logo, pas de galerie vide');
  await pg.goto(BASE + '/ar/projet/facturo');
  ok((await pg.textContent('.notice')).includes('بالفرنسية'), 'fiche arabe : traduction manquante signalée');
  ok((await pg.getAttribute('.desc > div[lang]', 'lang')) === 'fr' && (await pg.getAttribute('.desc > div[lang]', 'dir')) === 'ltr', 'fiche arabe : texte original en français affiché de gauche à droite');
  await shot(pg, 'fiche-facturo-ar', true);

  // 4. Statistiques : vue unique par jour, clic sortant compté puis redirection officielle
  const pid = sql("SELECT id FROM projects WHERE slug='wasla'");
  const stat = (col) => Number(sql(`SELECT COALESCE(SUM(${col}),0) FROM project_stats_daily WHERE project_id=${pid} AND day=CURDATE()`));
  const v0 = stat('views'), a0 = stat('clicks_android');
  await pg.goto(BASE + '/fr/projet/wasla'); await pg.goto(BASE + '/ar/projet/wasla');
  ok(stat('views') === v0 + 1, 'statistiques : une seule vue comptée par visiteur et par jour');
  const out = await v.request.get(BASE + '/fr/sortie/' + pid + '/android', { maxRedirects: 0 });
  ok(out.status() === 302 && out.headers().location.startsWith('https://play.google.com/'), 'sortie : redirection vers Google Play');
  ok(stat('clicks_android') === a0 + 1, 'statistiques : départ vers Google Play compté séparément');
  const bot = await v.request.get(BASE + '/fr/sortie/' + pid + '/android', { maxRedirects: 0, headers: { 'User-Agent': 'Googlebot/2.1' } });
  ok(bot.status() === 302 && stat('clicks_android') === a0 + 1, 'statistiques : robots non comptés');
  ok((await v.request.get(BASE + '/fr/sortie/' + pid + '/web?u=https://evil.example', { maxRedirects: 0 })).headers().location === 'https://wasla.example', 'sortie : aucune redirection ouverte (URL enregistrée uniquement)');

  // 5. Signalement (visiteur)
  await pg.goto(BASE + '/fr/projet/wasla');
  await pg.click('.rep > summary');
  await pg.check('input[name=reason][value=other]');
  await pg.click('.rep-panel button[type=submit]');
  ok((await pg.textContent('#message-err')).length > 0, 'signalement : « Autre » exige une précision');
  await pg.fill('#rmsg', 'Le lien App Store ne fonctionne pas.');
  await pg.click('.rep-panel button[type=submit]');
  ok((await pg.textContent('.flash')).includes('transmis'), 'signalement : envoyé par un visiteur');
  ok(sql(`SELECT COUNT(*) FROM reports WHERE project_id=${pid} AND status='open' AND reason='other'`) !== '0', 'signalement : enregistré pour la modération');

  // 6. Favoris : visiteur → connexion → retour sur la fiche → favori synchronisé
  const POST403 = await v.request.post(BASE + '/fr/favoris/' + pid, { maxRedirects: 0 });
  ok(POST403.status() === 403, 'favoris : action refusée sans compte (403)');
  const c = await ctx(); const cp = await c.newPage(); track(cp);
  await cp.goto(BASE + '/fr/inscription');
  const mail = `fan${Date.now()}@pepite.test`;
  await cp.fill('#display_name', 'Fan de Pépite'); await cp.fill('#email', mail);
  await cp.fill('#password', PW); await cp.fill('#password_confirm', PW);
  await cp.check('input[name=terms]'); await cp.click('form.form button[type=submit]');
  await cp.click('.acc > summary'); await cp.click('.acc .menu button.mlink');
  await cp.goto(BASE + '/fr/projet/kotob');
  await cp.click('.sec-acts a.btn.t');
  ok((await cp.textContent('.flash')).includes('favoris'), 'favoris : le visiteur est invité à se connecter');
  await cp.fill('#email', mail); await cp.fill('#password', PW); await cp.click('form.form button[type=submit]');
  await cp.waitForURL(/\/projet\/kotob$/);
  ok(true, 'favoris : retour automatique sur la fiche après connexion');
  const kid = sql("SELECT id FROM projects WHERE slug='kotob'");
  const f0 = Number(sql(`SELECT COALESCE(SUM(favorites),0) FROM project_stats_daily WHERE project_id=${kid} AND day=CURDATE()`));
  await cp.click('.sec-acts form[data-fav] button');
  await cp.waitForFunction(() => document.querySelector('.sec-acts form[data-fav] button').getAttribute('aria-pressed') === 'true');
  ok(cp.url().endsWith('/projet/kotob'), 'favoris : ajouté sans rechargement de page');
  ok(Number(sql(`SELECT COALESCE(SUM(favorites),0) FROM project_stats_daily WHERE project_id=${kid} AND day=CURDATE()`)) === f0 + 1, 'statistiques : ajout aux favoris compté');
  const other = await mob(); const op = await other.newPage(); track(op);
  await op.goto(BASE + '/fr/connexion');
  await op.fill('#email', mail); await op.fill('#password', PW); await op.click('form.form button[type=submit]');
  ok(JSON.stringify(await names(op)) === JSON.stringify(['Kotob']), 'favoris : retrouvés sur un autre appareil');
  await shot(op, 'favoris-mobile');

  // 7. Page studio
  await pg.goto(BASE + '/fr/studio/studio-nakhla');
  ok((await pg.textContent('h1')).includes('Studio Nakhla') && (await names(pg)).join() === 'Wasla', 'studio : page publique avec ses projets approuvés');

  // 8. Administration : sélection de la rédaction, top projets, suspension d'un éditeur
  const a = await ctx(); const ap = await a.newPage(); track(ap);
  await ap.goto(BASE + '/fr/connexion');
  await ap.fill('#email', 'admin@pepite.test'); await ap.fill('#password', ADMIN_PW); await ap.click('form.form button[type=submit]');
  ok((await ap.textContent('.tops')).includes('Wasla'), 'admin : projets les plus consultés (données réelles)');
  await shot(ap, 'admin-vue-ensemble', true);
  await ap.goto(BASE + '/fr/admin/selections');
  await ap.click('.sel-list li:nth-child(2) form[action$="/monter"] button');
  await pg.goto(BASE + '/fr/');
  ok((await pg.textContent('.slide h2')).trim() === 'Kotob', 'sélection : réordonnée, Kotob devient le projet principal');
  await ap.goto(BASE + '/fr/admin/selections?q=lugha');
  await ap.click('form[method=post][action$="/admin/selections"] button');
  await pg.goto(BASE + '/fr/');
  ok((await pg.$$('.track .slide')).length === 4, 'sélection : ajout de Lugha par recherche');
  await ap.goto(BASE + '/fr/admin/selections');
  await ap.click('.sel-list li:last-child form[action$="/retirer"] button');
  await ap.click('.sel-list li:nth-child(2) form[action$="/monter"] button');
  await shot(ap, 'admin-selections');
  const owner = sql("SELECT owner_id FROM projects WHERE slug='wasla'");
  await ap.goto(BASE + '/fr/admin/utilisateurs/' + owner);
  ap.once('dialog', (d) => d.accept());
  await ap.fill('#reason', 'Test lot 2');
  await ap.click('form[action$="/suspendre"] button');
  await ap.waitForLoadState();
  ok((await v.request.get(BASE + '/fr/projet/wasla')).status() === 404, 'suspension de l\'éditeur : sa fiche quitte le catalogue');
  await ap.click('form[action$="/restaurer"] button');
  await ap.waitForLoadState();
  ok((await v.request.get(BASE + '/fr/projet/wasla')).status() === 200, 'restauration : la fiche revient');

  // 9. Mobile, RTL et absence de défilement horizontal
  const m = await mob(); const mp = await m.newPage(); track(mp);
  for (const u of ['/fr/', '/ar/', '/fr/catalogue', '/ar/catalogue?prix=free', '/fr/projet/wasla', '/ar/projet/kotob', '/ar/projet/facturo', '/fr/studio/studio-nakhla']) {
    await mp.goto(BASE + u);
    const o = await mp.evaluate(() => {
      let worst = document.documentElement.scrollWidth - innerWidth;
      document.querySelectorAll('body *').forEach((el) => {
        const r = el.getBoundingClientRect();
        if (!r.width || (el.closest('details:not([open])') && !el.matches('summary, summary *'))) return;
        let p = el.parentElement, clipped = false;
        while (p && p !== document.body) { if (getComputedStyle(p).overflowX !== 'visible') { clipped = true; break; } p = p.parentElement; }
        if (!clipped) worst = Math.max(worst, r.right - innerWidth, -r.left);
      });
      return Math.round(worst);
    });
    ok(o <= 1, `mobile ${u} : pas de défilement horizontal (${o})`);
  }
  await mp.goto(BASE + '/fr/projet/wasla');
  await shot(mp, 'fiche-wasla-mobile');
  ok(!(await mp.isVisible('[data-cta]')), 'mobile : barre de téléchargement masquée tant que les grands boutons sont visibles');
  await mp.evaluate(() => window.scrollTo(0, 1400)); await mp.waitForTimeout(300);
  ok(await mp.isVisible('[data-cta]'), 'mobile : barre de téléchargement visible en défilant');
  await shot(mp, 'fiche-wasla-mobile-barre');
  await mp.goto(BASE + '/ar/catalogue');
  ok(!(await mp.isVisible('.fpanel')), 'mobile : filtres repliés par défaut');
  await mp.click('.fsheet > summary');
  ok(await mp.isVisible('.fpanel'), 'mobile : filtres ouverts dans un panneau');
  await shot(mp, 'filtres-ar-mobile');
  await mp.click('.fs-head [data-close-details]');
  ok(!(await mp.isVisible('.fpanel')), 'mobile : panneau de filtres facile à fermer');
  await mp.goto(BASE + '/ar/');
  await shot(mp, 'accueil-ar-mobile');

  ok(jsErr.length === 0, 'aucune erreur JavaScript' + (jsErr.length ? ' : ' + jsErr.join(' | ') : ''));
  await browser.close();
  console.log(failures ? `\n${failures} échec(s)` : '\nTous les tests du lot 2 passent.');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
