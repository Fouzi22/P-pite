// Test de bout en bout du lot 1 : installation, comptes, rôles, sécurité, langues.
// Usage : BASE=http://127.0.0.1:8080 INSTALL_KEY=... MAIL_DIR=private/storage/mail node tests/e2e-lot1.js [dossier-captures]
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE || 'http://127.0.0.1:8080';
const KEY = process.env.INSTALL_KEY;
const MAIL_DIR = process.env.MAIL_DIR || 'private/storage/mail';
const SHOTS = process.argv[2] || null;
const SCALE = SHOTS ? 2 : 1;
const PW = 'phrase de passe sûre 2026';
let failures = 0;
const ok = (cond, label) => { console.log((cond ? 'OK   ' : 'FAIL ') + label); if (!cond) failures++; };

(async () => {
  const browser = await chromium.launch();
  const ctx = () => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', deviceScaleFactor: SCALE });
  const shot = async (page, name, full = true) => { if (SHOTS) await page.screenshot({ path: path.join(SHOTS, name + '.png'), fullPage: full }); };
  const errorsOf = (page) => { const e = []; page.on('pageerror', (x) => e.push(x.message)); return e; };

  // 1. Installation du premier administrateur
  const a = await ctx(); const admin = await a.newPage(); const jsErr = errorsOf(admin);
  await admin.goto(BASE + '/fr/installation');
  await admin.fill('#install_key', 'mauvaise-cle-de-test');
  await admin.fill('#display_name', 'Nadia Admin');
  await admin.fill('#email', 'admin@pepite.test');
  await admin.fill('#password', PW); await admin.fill('#password_confirm', PW);
  await admin.click('form.form button[type=submit]');
  ok((await admin.textContent('body')).includes("Clé d'installation incorrecte"), 'installation : mauvaise clé refusée');
  await admin.fill('#install_key', KEY);
  await admin.fill('#password', PW); await admin.fill('#password_confirm', PW);
  await admin.click('form.form button[type=submit]');
  await admin.waitForURL(/\/fr\/admin$/);
  ok((await admin.textContent('h1')).includes("Vue d'ensemble"), 'installation : admin créé et redirigé vers /fr/admin');
  const r404 = await admin.goto(BASE + '/fr/installation');
  ok(r404.status() === 404, 'installation : page fermée après création (404)');

  // 2. Inscription développeur (FR)
  const d = await ctx(); const dev = await d.newPage();
  await dev.goto(BASE + '/fr/inscription?role=developer');
  ok(await dev.isChecked('input[value=developer]'), 'inscription : rôle Développeur présélectionné via ?role=developer');
  await dev.fill('#display_name', 'Studio Nakhla'); await dev.fill('#email', 'dev@pepite.test');
  await dev.fill('#password', PW); await dev.fill('#password_confirm', PW);
  await dev.check('input[name=terms]'); await dev.click('form.form button[type=submit]');
  await dev.waitForURL(/\/fr\/dev$/);
  ok((await dev.textContent('h1')).includes('Studio Nakhla'), 'développeur : arrive sur /fr/dev');
  ok((await dev.goto(BASE + '/fr/admin')).status() === 403, 'développeur : /fr/admin refusé (403)');
  ok((await dev.goto(BASE + '/fr/moderation')).status() === 403, 'développeur : /fr/moderation refusé (403)');

  // 3. Tentative d'inscription avec un rôle de gestion forgé
  const forged = await d.request.post(BASE + '/fr/inscription', { form: { role: 'admin' }, maxRedirects: 0 });
  ok(forged.status() === 403 && (await forged.text()).includes('Session expirée'), 'inscription : rôle forgé sans jeton CSRF rejeté (403)');

  // 4. Inscription client en arabe, RTL
  const c = await browser.newContext({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce', deviceScaleFactor: SCALE }); const cli = await c.newPage(); const cliErr = errorsOf(cli);
  await cli.goto(BASE + '/ar/inscription');
  ok((await cli.getAttribute('html', 'dir')) === 'rtl', 'arabe : dir="rtl" sur la page');
  await shot(cli, 'inscription-ar-mobile', false);
  await cli.fill('#display_name', 'سارة'); await cli.fill('#email', 'client@pepite.test');
  await cli.fill('#password', PW); await cli.fill('#password_confirm', PW);
  await cli.check('input[name=terms]'); await cli.click('form.form button[type=submit]');
  await cli.waitForURL(/\/ar\/compte$/);
  ok((await cli.textContent('h1')).includes('مفضلتي'), 'client : arrive sur /ar/compte en arabe');
  ok((await cli.goto(BASE + '/ar/dev')).status() === 403, 'client : /ar/dev refusé (403)');
  const ov = await cli.evaluate(() => document.documentElement.scrollWidth - innerWidth);
  ok(ov <= 0, 'client mobile : pas de défilement horizontal (' + ov + ')');

  // 5. Changement de langue : même page, même recherche
  await cli.goto(BASE + '/fr/catalogue?q=budget&cat=finance');
  await cli.click('.mnav > summary');
  await cli.click('.mnav-panel .langs a[lang=en]');
  ok(cli.url().endsWith('/en/catalogue?q=budget&cat=finance'), 'langue : page et filtres conservés (' + cli.url().replace(BASE, '') + ')');

  // 6. CSRF
  const noCsrf = await a.request.post(BASE + '/fr/admin/parametres', { form: { site_name: 'Piratage' }, maxRedirects: 0 });
  ok(noCsrf.status() === 403 && (await noCsrf.text()).includes('Session expirée'), 'CSRF : POST admin sans jeton refusé (403, « Session expirée »)');

  // 7. Gestion des rôles par l'admin
  await admin.goto(BASE + '/fr/admin/utilisateurs');
  ok((await admin.textContent('.sm-head p')).includes('3 comptes'), 'admin : 3 comptes listés');
  await admin.fill('#uq', 'dev@'); await admin.click('.filters button');
  await admin.click('a.u');
  admin.once('dialog', (dl) => dl.accept());
  await admin.selectOption('#role', 'moderator');
  await admin.click('form[action$="/role"] button');
  await admin.waitForLoadState();
  ok((await admin.textContent('.flash')).includes('Modérateur'), 'admin : développeur promu modérateur');
  await dev.goto(BASE + '/fr/moderation');
  ok((await dev.textContent('h1')).includes('File de modération'), 'modérateur : accès immédiat à /fr/moderation');
  ok((await dev.goto(BASE + '/fr/admin/utilisateurs')).status() === 403, 'modérateur : gestion des rôles refusée (403)');

  // 8. Auto-protection de l'admin
  await admin.goto(BASE + '/fr/admin/utilisateurs?q=admin@');
  await admin.click('a.u');
  const selfUrl = admin.url();
  ok(await admin.isDisabled('#role'), 'admin : ne peut pas modifier son propre rôle (champ désactivé)');
  const tok = await admin.inputValue('form[action$="/role"] input[name=_csrf]');
  await admin.request.post(selfUrl + '/role', { form: { _csrf: tok, role: 'client' } });
  await admin.goto(selfUrl);
  ok((await admin.textContent('.sm-head')).includes('Administrateur'), 'admin : requête forgée pour se rétrograder sans effet');

  // 9. Suspension : déconnexion immédiate puis restauration
  await admin.goto(BASE + '/fr/admin/utilisateurs?q=client@');
  await admin.click('a.u');
  const clientUrl = admin.url();
  admin.once('dialog', (dl) => dl.accept());
  await admin.fill('#reason', 'Test de suspension');
  await admin.click('form[action$="/suspendre"] button');
  await admin.waitForLoadState();
  await cli.goto(BASE + '/ar/compte');
  ok(cli.url().includes('/ar/connexion'), 'suspension : le client suspendu est déconnecté immédiatement');
  await cli.fill('#email', 'client@pepite.test'); await cli.fill('#password', PW); await cli.click('form.form button[type=submit]');
  ok((await cli.textContent('.flash')).includes('معلّق'), 'suspension : connexion refusée avec message en arabe');
  await admin.goto(clientUrl);
  await admin.click('form[action$="/restaurer"] button');
  await admin.waitForLoadState();
  ok((await admin.textContent('.flash')).includes('restauré'), 'restauration : compte restauré');

  // 10. Mot de passe oublié par e-mail
  const before = new Set(fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR) : []);
  await cli.goto(BASE + '/fr/mot-de-passe-oublie');
  await cli.fill('#email', 'client@pepite.test'); await cli.click('form.form button[type=submit]');
  ok((await cli.textContent('.flash')).includes('Si un compte correspond'), 'oubli : message neutre affiché');
  const mail = fs.readdirSync(MAIL_DIR).find((f) => f.endsWith('.eml') && !before.has(f));
  const link = mail && (fs.readFileSync(path.join(MAIL_DIR, mail), 'utf8').match(/https?:\/\/\S+\/reinitialiser\/[a-f0-9]{64}/) || [])[0];
  ok(!!link, 'oubli : e-mail envoyé avec un lien de réinitialisation (langue du compte : arabe)');
  const NEW = 'nouvelle phrase de passe 2027';
  await cli.goto(link.replace(/^.*?(?=\/(fr|ar|en)\/reinitialiser\/)/, BASE));
  await cli.fill('#password', NEW); await cli.fill('#password_confirm', NEW); await cli.click('form.form button[type=submit]');
  await cli.fill('#email', 'client@pepite.test'); await cli.fill('#password', NEW); await cli.click('form.form button[type=submit]');
  ok(/\/compte$/.test(cli.url()), 'oubli : connexion avec le nouveau mot de passe');
  ok((await cli.goto(link.replace(/^.*?(?=\/(fr|ar|en)\/reinitialiser\/)/, BASE))).status() === 200 && (await cli.textContent('.lead')).length > 0, 'oubli : lien déjà utilisé affiché comme invalide');

  // 11. Limitation des tentatives de connexion
  const t = await ctx(); const tp = await t.newPage();
  for (let i = 0; i < 6; i++) {
    await tp.goto(BASE + '/fr/connexion');
    await tp.fill('#email', 'admin@pepite.test'); await tp.fill('#password', 'faux mot de passe ' + i); await tp.click('form.form button[type=submit]');
  }
  ok((await tp.textContent('.flash')).includes('Trop de tentatives'), 'connexion : blocage après 5 échecs');

  // 12. Paramètres de paiement
  await admin.goto(BASE + '/fr/admin/parametres');
  await admin.fill('#ccp_rib', '123'); await admin.click('main form[method=post] button[type=submit]');
  ok((await admin.textContent('#ccp_rib-err')).includes('20 chiffres'), 'paramètres : RIB invalide refusé');
  await admin.fill('#ccp_holder_last_name', 'Exemple'); await admin.fill('#ccp_holder_first_name', 'Prénom');
  await admin.fill('#ccp_rib', '007 99999 0000000000 00'); await admin.fill('#receipt_email', 'recus@pepite.test');
  await admin.fill('#contact_email', 'contact+' + Date.now() + '@pepite.test');
  await admin.click('main form[method=post] button[type=submit]');
  ok((await admin.textContent('.flash')).includes('Paramètres enregistrés'), 'paramètres : coordonnées CCP enregistrées');
  await shot(admin, 'admin-parametres-fr');
  await admin.goto(BASE + '/fr/admin/journal');
  const log = await admin.textContent('table');
  ok(log.includes('a changé le rôle') && log.includes('a suspendu') && log.includes('a modifié les paramètres'), 'journal : rôle, suspension et paramètres tracés');
  await shot(admin, 'admin-journal-fr');
  await admin.goto(BASE + '/fr/admin');
  await shot(admin, 'admin-vue-ensemble-fr');
  await admin.goto(BASE + '/ar/admin/utilisateurs');
  await shot(admin, 'admin-utilisateurs-ar');

  // 13. Pages publiques et mobile
  const m = await browser.newContext({ viewport: { width: 390, height: 844 }, reducedMotion: 'reduce', deviceScaleFactor: SCALE }); const mp = await m.newPage(); const mErr = errorsOf(mp);
  for (const u of ['/fr/', '/ar/', '/en/', '/ar/connexion', '/fr/catalogue', '/ar/sponsorise']) {
    await mp.goto(BASE + u);
    const o = await mp.evaluate(() => {
      let worst = document.documentElement.scrollWidth - innerWidth;
      document.querySelectorAll('body *').forEach((el) => {
        const r = el.getBoundingClientRect();
        if (!r.width || el.closest('details:not([open])') && !el.matches('summary, summary *')) return;
        let p = el.parentElement, clipped = false;
        while (p && p !== document.body) { if (getComputedStyle(p).overflowX !== 'visible') { clipped = true; break; } p = p.parentElement; }
        if (!clipped) worst = Math.max(worst, r.right - innerWidth, -r.left);
      });
      return Math.round(worst);
    });
    ok(o <= 1, 'mobile ' + u + ' : pas de défilement horizontal (' + o + ')');
  }
  await mp.goto(BASE + '/ar/'); await shot(mp, 'accueil-ar-mobile', false);
  await mp.click('.mnav > summary'); await mp.waitForTimeout(150); await shot(mp, 'menu-ar-mobile', false);
  const desk = await (await ctx()).newPage();
  await desk.goto(BASE + '/fr/'); await shot(desk, 'accueil-fr', false);
  await desk.click('.mn details summary'); await shot(desk, 'menu-categories-fr', false);

  ok(jsErr.length + cliErr.length + mErr.length === 0, 'aucune erreur JavaScript');
  await browser.close();
  console.log(failures ? `\n${failures} échec(s)` : '\nTous les tests du lot 1 passent.');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(2); });
