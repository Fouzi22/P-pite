// Test de bout en bout du lot 5 et du parcours complet demandé dans le cahier des charges :
// un développeur soumet une application, un modérateur l'approuve, un client la découvre en arabe et ouvre Google Play,
// le développeur commande un Boost que l'administrateur active après vérification du virement.
// Prérequis : lots 1 à 4 testés (admin@pepite.test). Usage : BASE=... DB=... MAIL_DIR=... node tests/e2e-lot5.js [captures]
const { chromium, devices } = require('playwright');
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
const ADMIN_PW = 'phrase de passe sûre 2026';
// Même fuseau que l'application (Africa/Algiers, UTC+1) pour comparer avec NOW().
const sql = (q) => execFileSync('mysql', ['-uroot', '-N', '-B', '--default-character-set=utf8mb4', DB, '-e', "SET time_zone='+01:00'; " + q], { encoding: 'utf8' }).trim();
const mails = () => (fs.existsSync(MAIL_DIR) ? fs.readdirSync(MAIL_DIR).filter((f) => f.endsWith('.eml')).map((f) => fs.readFileSync(path.join(MAIL_DIR, f), 'utf8')) : []);
let failures = 0;
const ok = (c, l) => { console.log((c ? 'OK   ' : 'FAIL ') + l); if (!c) failures++; };

(async () => {
  if (SHOTS) fs.mkdirSync(SHOTS, { recursive: true });
  const browser = await chromium.launch();
  const ctx = (o = {}) => browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce', userAgent: UA, deviceScaleFactor: SHOTS ? 2 : 1, ...o });
  const shot = async (pg, n, full = false) => { if (SHOTS) await pg.screenshot({ path: path.join(SHOTS, n + '.png'), fullPage: full }); };
  const jsErr = [];
  const track = (pg) => { pg.on('pageerror', (e) => jsErr.push(e.message)); pg.on('dialog', (d) => d.accept()); return pg; };
  const stamp = Date.now();
  const TREF = `CCP ${String(stamp).slice(-8)}`; // référence de virement unique par exécution
  const register = async (pg, name, mail, role = 'developer', lang = 'fr') => {
    await pg.goto(`${BASE}/${lang}/inscription?role=${role}`);
    await pg.fill('#display_name', name); await pg.fill('#email', mail);
    await pg.fill('#password', PW); await pg.fill('#password_confirm', PW);
    await pg.check('input[name=terms]'); await pg.click('form.form button[type=submit]'); await pg.waitForLoadState();
  };
  const login = async (pg, mail, pw = PW, lang = 'fr') => {
    await pg.goto(`${BASE}/${lang}/connexion`);
    await pg.fill('#email', mail); await pg.fill('#password', pw); await pg.click('form.form button[type=submit]'); await pg.waitForLoadState();
  };
  const noHScroll = async (pg) => pg.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1);
  const flash = async (pg) => (await pg.locator('.flash').allInnerTexts()).join(' | ');

  sql('DELETE FROM throttle');
  // Nettoyage des campagnes laissées par un passage précédent (places limitées par emplacement)
  sql("UPDATE campaigns SET cancelled_at = NOW(), cancel_reason = 'test' WHERE cancelled_at IS NULL");
  sql("UPDATE boost_orders SET status = 'cancelled' WHERE status = 'awaiting_payment'");

  /* ================= 0. Administration : coordonnées de paiement (fictives) ================= */
  const a = await ctx(); const ap = track(await a.newPage());
  await login(ap, 'admin@pepite.test', ADMIN_PW);
  await ap.goto(BASE + '/fr/admin/parametres');
  await ap.fill('#ccp_holder_last_name', 'EXEMPLE');
  await ap.fill('#ccp_holder_first_name', 'Prénom');
  await ap.fill('#ccp_rib', '007 99999 0000000000 00');
  await ap.fill('#receipt_email', 'recus@pepite.test');
  await ap.fill('#order_expiry_days', '7');
  await ap.click('form[action$="/admin/parametres"] button[type=submit]'); await ap.waitForLoadState();
  ok(sql("SELECT value FROM settings WHERE name='ccp_rib'") === '007 99999 0000000000 00', 'admin : RIB CCP fictif enregistré');

  // Modérateur nommé par l'administrateur
  const mo0 = await ctx(); const mp0 = track(await mo0.newPage());
  await register(mp0, 'Nadia Modération', `mod5${stamp}@pepite.test`, 'client');
  const modId = sql(`SELECT id FROM users WHERE email='mod5${stamp}@pepite.test'`);
  await ap.goto(`${BASE}/fr/admin/utilisateurs/${modId}`);
  await ap.selectOption('#role', 'moderator'); await ap.click('form[action$="/role"] button'); await ap.waitForLoadState();

  /* ================= 1. Le développeur soumet une application ================= */
  const d = await ctx(); const dp = track(await d.newPage());
  await register(dp, 'Studio Sahra', `sahra${stamp}@pepite.test`);
  ok(dp.url().includes('/fr/dev'), 'développeur : arrive dans son espace après inscription');
  const appName = `Darija Facile ${stamp % 100000}`;
  await dp.goto(BASE + '/fr/dev/projets/nouveau');
  await dp.fill('#name', appName);
  await dp.selectOption('#category_id', { label: 'Éducation' });
  await dp.check('input[name="product_langs[]"][value=ar]');
  await dp.check('input[name="product_langs[]"][value=fr]');
  await dp.setInputFiles('input[name=logo]', FX('logo.png'));
  await dp.fill('#tagline_fr', 'Apprendre la darija en cinq minutes par jour, avec des dialogues du quotidien.');
  await dp.fill('#description_fr', 'Darija Facile propose des leçons courtes, des dialogues enregistrés et des révisions espacées pour parler l\'arabe algérien au quotidien.');
  await dp.fill('#android_url', 'https://play.google.com/store/apps/details?id=dz.darijafacile');
  await dp.setInputFiles('input[name="shots[]"]', [FX('shot1.jpg'), FX('shot3.jpg')]);
  await dp.click('.side-acts button[value=submit]'); await dp.waitForLoadState();
  const pid = sql(`SELECT p.id FROM projects p JOIN project_revisions r ON r.id=p.current_revision_id WHERE r.name='${appName}'`);
  const revId = sql(`SELECT current_revision_id FROM projects WHERE id=${pid}`);
  ok(sql(`SELECT status FROM project_revisions WHERE id=${revId}`) === 'pending', 'soumission : la fiche part en modération');

  // Avant approbation : pas de Boost possible
  await dp.goto(BASE + '/fr/dev/boost');
  ok(await dp.locator('.big-empty').isVisible(), 'boost : impossible tant que le projet n\'est pas approuvé (état vide explicite)');
  ok((await dp.request.get(`${BASE}/fr/dev/boost/${pid}/1`)).status() === 404, 'boost : accès direct par URL à un projet non approuvé refusé (404)');

  /* ================= 2. Le modérateur approuve ================= */
  const mo = await ctx(); const mp = track(await mo.newPage());
  await login(mp, `mod5${stamp}@pepite.test`);
  await mp.goto(`${BASE}/fr/moderation/fiches/${revId}`);
  await mp.check('.dec input[name=decision][value=approve]');
  await mp.click('.dec button[type=submit]'); await mp.waitForLoadState();
  ok(sql(`SELECT live_revision_id FROM projects WHERE id=${pid}`) === revId, 'modération : fiche approuvée et en ligne');

  /* ================= 3. Un client la découvre en arabe et ouvre Google Play ================= */
  const c = await ctx(); const cp = track(await c.newPage());
  await register(cp, 'سارة', `sara${stamp}@pepite.test`, 'client', 'ar');
  await cp.goto(`${BASE}/ar/catalogue?q=${encodeURIComponent('Darija Facile')}`);
  ok((await cp.getAttribute('html', 'dir')) === 'rtl', 'client : interface arabe en RTL');
  const card = cp.locator(`a:has-text("${appName}")`).first();
  ok(await card.isVisible(), 'client : retrouve l\'application par la recherche en arabe');
  await card.click(); await cp.waitForLoadState();
  ok(cp.url().includes('/ar/projet/'), 'client : fiche ouverte en arabe');
  ok(await cp.locator('[data-orig], .orig-lang, .lang-note').first().isVisible().catch(() => false) || (await cp.content()).includes('الفرنسية'), 'client : description d\'origine affichée avec sa langue (pas de traduction arabe)');
  const viewsBefore = Number(sql(`SELECT COALESCE(SUM(clicks_android),0) FROM project_stats_daily WHERE project_id=${pid}`));
  // Le réseau de test n'atteint pas Google Play : on vérifie la requête de destination sans la charger.
  let storeUrl = '';
  c.on('request', (r) => { if (r.url().startsWith('https://play.google.com/')) storeUrl = storeUrl || r.url(); });
  await c.route('https://play.google.com/**', (r) => r.abort());
  const playBtn = cp.locator(`a[href*="/sortie/${pid}/android"]`).first();
  ok(await playBtn.isVisible(), 'client : bouton « تنزيل من Google Play » visible');
  await playBtn.click();
  for (let i = 0; i < 30 && !storeUrl; i++) await cp.waitForTimeout(100);
  ok(storeUrl.startsWith('https://play.google.com/store/apps/details?id=dz.darijafacile'), 'client : le clic mène à la page Google Play de l\'application');
  for (const pg of c.pages()) if (pg !== cp) await pg.close();
  await cp.goto(`${BASE}/ar/projet/` + sql(`SELECT slug FROM projects WHERE id=${pid}`));
  ok(Number(sql(`SELECT COALESCE(SUM(clicks_android),0) FROM project_stats_daily WHERE project_id=${pid}`)) === viewsBefore + 1, 'statistiques : un départ vers Google Play compté (pas une installation)');
  await shot(cp, '01-client-ar-fiche');

  /* ================= 4. Le développeur commande un Boost ================= */
  await dp.goto(BASE + '/fr/dev/boost');
  ok(await dp.locator('.pp.on', { hasText: appName }).isVisible(), 'boost : le projet approuvé est sélectionnable');
  const offers = dp.locator('.offer');
  ok(await offers.count() >= 3, 'boost : les offres actives sont proposées');
  const homeOffer = sql("SELECT id FROM boost_offers WHERE placement='home' AND is_active=1 ORDER BY sort_order LIMIT 1");
  const [oPrice, oDays] = sql(`SELECT price_da, duration_days FROM boost_offers WHERE id=${homeOffer}`).split('\t');
  const offerCard = dp.locator('.offer').filter({ has: dp.locator(`a[href$="/dev/boost/${pid}/${homeOffer}"]`) });
  const offerText = await offerCard.innerText();
  ok(offerText.includes('Accueil') && offerText.includes(`${oDays} jours`), 'boost : l\'offre indique clairement où et combien de temps');
  await shot(dp, '02-dev-choix-offre', true);
  await offerCard.locator('a.btn').click(); await dp.waitForLoadState();
  ok(dp.url().endsWith(`/dev/boost/${pid}/${homeOffer}`), 'boost : récapitulatif avant commande');
  await dp.click('form.form button[type=submit]'); await dp.waitForLoadState();
  ok(await dp.locator('.ferr').isVisible(), 'boost : la case « j\'ai compris » est obligatoire');
  await dp.check('input[name=understood]');
  await dp.click('form.form button[type=submit]'); await dp.waitForLoadState();
  const ref = (dp.url().match(/PEP-[A-Z0-9]{4}-[A-Z0-9]{4}/) || [''])[0];
  ok(/^PEP-[A-Z2-9]{4}-[A-Z2-9]{4}$/.test(ref), `boost : commande créée avec une référence unique (${ref})`);
  const row = sql(`SELECT price_da, duration_days, pay_rib, pay_holder, pay_receipt_email, status FROM boost_orders WHERE reference='${ref}'`).split('\t');
  ok(row[0] === oPrice && row[1] === oDays && row[2] === '007 99999 0000000000 00' && row[5] === 'awaiting_payment', 'boost : montant, durée et coordonnées figés dans la commande');
  const page = await dp.content();
  ok(page.includes('007 99999 0000000000 00') && page.includes('recus@pepite.test') && page.includes('EXEMPLE Prénom'), 'paiement : titulaire, RIB CCP et e-mail de réception affichés');
  const mailto = await dp.getAttribute('a[href^="mailto:"]', 'href');
  ok(mailto && mailto.startsWith('mailto:recus@pepite.test?subject=') && decodeURIComponent(mailto).includes(ref), 'paiement : bouton « Envoyer mon reçu par e-mail » avec la référence dans l\'objet');
  ok(await dp.locator(`.copy[data-copy="${ref}"]`).first().isVisible() && await dp.locator('.copy[data-copy="recus@pepite.test"]').isVisible(), 'paiement : référence et adresse copiables pour un webmail');
  ok((await dp.innerText('.pay-steps')).includes('ne veut pas dire que votre reçu est arrivé'), 'paiement : « en attente » n\'est pas présenté comme un reçu reçu');
  await shot(dp, '03-dev-paiement', true);
  // Une seconde commande pour le même emplacement est bloquée
  ok((await dp.request.get(`${BASE}/fr/dev/boost/${pid}/${homeOffer}`).then((r) => r.text())).includes('déjà une campagne ou une commande'), 'boost : pas de double commande pour le même emplacement');

  // Les coordonnées changent ensuite : la commande garde celles communiquées
  await ap.goto(BASE + '/fr/admin/parametres');
  await ap.fill('#ccp_rib', '007 99999 1111111111 11');
  await ap.click('form[action$="/admin/parametres"] button[type=submit]'); await ap.waitForLoadState();
  await dp.reload();
  ok((await dp.content()).includes('007 99999 0000000000 00'), 'historique : la commande conserve le RIB communiqué au moment de l\'achat');

  // Mobile : page de paiement lisible, sans défilement horizontal, en arabe aussi
  const m = await browser.newContext({ ...devices['iPhone 13'], reducedMotion: 'reduce' });
  await m.addCookies(await d.cookies());
  const mpg = track(await m.newPage());
  await mpg.goto(`${BASE}/fr/dev/commandes/${ref}`);
  ok(await noHScroll(mpg), 'mobile : page de paiement sans défilement horizontal');
  await shot(mpg, '04-mobile-paiement', true);
  await mpg.goto(`${BASE}/ar/dev/commandes/${ref}`);
  ok(await noHScroll(mpg) && (await mpg.getAttribute('html', 'dir')) === 'rtl', 'mobile arabe : page de paiement RTL sans débordement');
  const ribDir = await mpg.locator('.cpv bdi[dir=ltr]', { hasText: '007 99999' }).first().getAttribute('dir');
  ok(ribDir === 'ltr', 'arabe : le RIB reste lisible de gauche à droite');
  await shot(mpg, '05-mobile-paiement-ar', true);
  await mpg.goto(`${BASE}/fr/dev/boost`);
  ok(await noHScroll(mpg), 'mobile : choix des offres sans défilement horizontal');

  /* ================= 5. L'administrateur retrouve, vérifie et confirme ================= */
  await ap.goto(BASE + '/fr/admin');
  ok((await ap.innerText('.kpis')).includes('Virements à vérifier'), 'admin : indicateur « virements à vérifier »');
  await ap.fill('#fq', ref.toLowerCase());
  await ap.press('#fq', 'Enter'); await ap.waitForLoadState();
  ok(ap.url().endsWith(`/admin/boost/commandes/${ref}`), 'admin : la recherche par référence ouvre directement la commande');
  ok((await ap.content()).includes('007 99999 0000000000 00'), 'admin : voit les coordonnées communiquées au développeur');
  await ap.click(`form[action$="/${ref}/recu"] button`); await ap.waitForLoadState();
  ok(sql(`SELECT receipt_noted_at IS NOT NULL FROM boost_orders WHERE reference='${ref}'`) === '1', 'admin : réception du reçu notée (distincte de la confirmation)');
  // Confirmation sans la case cochée : refusée
  await ap.fill('#tref', TREF);
  await ap.click(`form[action$="/${ref}/confirmer"] button[type=submit]`); await ap.waitForLoadState();
  ok(sql(`SELECT status FROM boost_orders WHERE reference='${ref}'`) === 'awaiting_payment' && await ap.locator('.ferr').isVisible(), 'admin : confirmation impossible sans attester le crédit effectif');
  await shot(ap, '06-admin-commande', true);
  await ap.fill('#tref', TREF);
  await ap.check(`form[action$="/${ref}/confirmer"] input[name=checked]`);
  await ap.click(`form[action$="/${ref}/confirmer"] button[type=submit]`); await ap.waitForLoadState();
  ok(sql(`SELECT status, transfer_ref FROM boost_orders WHERE reference='${ref}'`) === 'paid\t' + TREF, 'admin : paiement confirmé avec la référence de virement');
  ok(sql(`SELECT COUNT(*) FROM campaigns c JOIN boost_orders o ON o.id=c.order_id WHERE o.reference='${ref}' AND c.starts_at <= NOW() AND c.ends_at > NOW()`) === '1', 'campagne : créée et active immédiatement');
  ok(sql(`SELECT COUNT(*) FROM audit_log WHERE action='payment.confirmed' AND details LIKE '%${ref}%'`) === '1', 'journal : validation du paiement journalisée');
  ok(mails().some((t) => t.includes(ref) && /paiement confirm/i.test(t)), 'e-mail : le développeur est prévenu de la confirmation');

  // Double validation : bloquée (requête rejouée)
  const tok = await ap.locator('input[name=_csrf]').first().getAttribute('value').catch(() => null);
  if (tok) {
    await ap.request.post(`${BASE}/fr/admin/boost/commandes/${ref}/confirmer`, { form: { _csrf: tok, transfer_ref: 'CCP 2026 999999', checked: '1' }, maxRedirects: 0 });
  }
  ok(sql(`SELECT COUNT(*) FROM campaigns c JOIN boost_orders o ON o.id=c.order_id WHERE o.reference='${ref}'`) === '1' && sql(`SELECT transfer_ref FROM boost_orders WHERE reference='${ref}'`) === TREF, 'sécurité : une double validation ne crée ni seconde campagne ni nouvelle référence');

  // Réutilisation de la même référence de virement sur une autre commande : refusée
  const d2 = await ctx(); const dp2 = track(await d2.newPage());
  sql('DELETE FROM throttle'); // le test crée beaucoup de comptes depuis la même adresse
  await register(dp2, 'Studio Wahat', `wahat${stamp}@pepite.test`);
  const demoPid = sql("SELECT p.id FROM projects p WHERE p.live_revision_id IS NOT NULL AND p.is_suspended=0 ORDER BY p.id LIMIT 1");
  sql(`UPDATE projects SET owner_id=(SELECT id FROM users WHERE email='wahat${stamp}@pepite.test') WHERE id=${demoPid}`);
  const catOffer = sql("SELECT id FROM boost_offers WHERE placement='catalogue' AND is_active=1 LIMIT 1");
  await dp2.goto(`${BASE}/fr/dev/boost/${demoPid}/${catOffer}`);
  await dp2.check('input[name=understood]'); await dp2.click('form.form button[type=submit]'); await dp2.waitForLoadState();
  const ref2 = (dp2.url().match(/PEP-[A-Z0-9]{4}-[A-Z0-9]{4}/) || [''])[0];
  ok(ref2 && ref2 !== ref, 'boost : une autre commande reçoit une autre référence');
  await ap.goto(`${BASE}/fr/admin/boost/commandes/${ref2}`);
  await ap.fill('#tref', TREF.toLowerCase().replace(' ', '  '));
  await ap.check(`form[action$="/${ref2}/confirmer"] input[name=checked]`);
  await ap.click(`form[action$="/${ref2}/confirmer"] button[type=submit]`); await ap.waitForLoadState();
  ok(sql(`SELECT status FROM boost_orders WHERE reference='${ref2}'`) === 'awaiting_payment' && (await ap.innerText('.ferr')).includes(ref), 'sécurité : une référence de virement déjà utilisée est refusée (même écrite autrement)');
  // Refus avec motif
  await ap.fill('#rreason', 'Aucun crédit constaté sur le compte à ce jour.');
  await ap.click(`form[action$="/${ref2}/refuser"] button[type=submit]`); await ap.waitForLoadState();
  ok(sql(`SELECT status FROM boost_orders WHERE reference='${ref2}'`) === 'refused', 'admin : commande refusée avec motif');
  ok(mails().some((t) => t.includes(ref2) && t.includes('Aucun cr')), 'e-mail : le motif du refus est envoyé au développeur');
  await dp2.goto(`${BASE}/fr/dev/commandes/${ref2}`);
  ok((await dp2.content()).includes('Aucun crédit constaté'), 'développeur : voit le motif du refus');

  /* ================= 6. Le projet apparaît en Sponsorisé, puis expire ================= */
  const v = await ctx(); const vp = track(await v.newPage());
  await vp.goto(BASE + '/fr/');
  const spon = vp.locator('[data-car=sp]');
  ok(await spon.isVisible() && (await spon.innerText()).includes(appName), 'accueil : le projet apparaît dans le carrousel « Sponsorisé »');
  ok((await spon.locator('.tag.sp').count()) > 0, 'accueil : l\'emplacement est clairement marqué « Sponsorisé »');
  if (SHOTS) await spon.screenshot({ path: path.join(SHOTS, '07-accueil-sponsorise.png') });
  await vp.goto(BASE + '/ar/');
  ok((await vp.locator('[data-car=sp]').innerText()).includes(appName), 'accueil arabe : le projet sponsorisé est visible');
  await dp.goto(BASE + '/fr/dev/commandes');
  ok((await dp.innerText('table')).includes('Payée'), 'développeur : la commande apparaît payée dans son historique');
  await dp.goto(`${BASE}/fr/dev/commandes/${ref}`);
  ok(await dp.locator('.camp-box.live').isVisible(), 'développeur : campagne en cours affichée avec sa période');
  await dp.goto(BASE + '/fr/dev');
  ok((await dp.innerText('main')).includes('Mes campagnes Boost') && (await dp.innerText('main')).includes('en ligne jusqu'), 'développeur : campagne visible sur son tableau de bord');
  await ap.goto(BASE + '/fr/admin/boost/campagnes');
  ok((await ap.innerText('.camp-list')).includes(appName), 'admin : campagne listée parmi les campagnes actives');
  await shot(ap, '08-admin-campagnes', true);

  // Expiration automatique : la campagne se termine, la fiche reste au catalogue
  sql(`UPDATE campaigns c JOIN boost_orders o ON o.id=c.order_id SET c.starts_at = NOW() - INTERVAL ${oDays} DAY - INTERVAL 1 HOUR, c.ends_at = NOW() - INTERVAL 1 HOUR WHERE o.reference='${ref}'`);
  await vp.goto(BASE + '/fr/');
  const sponTxt = await vp.locator('[data-car=sp]').innerText().catch(() => '');
  ok(!sponTxt.includes(appName), 'expiration : le projet quitte l\'emplacement sponsorisé à la fin de la durée');
  await vp.goto(`${BASE}/fr/catalogue?q=${encodeURIComponent(appName)}`);
  ok(await vp.locator(`a:has-text("${appName}")`).first().isVisible(), 'expiration : la fiche reste dans le catalogue');
  await dp.goto(`${BASE}/fr/dev/commandes/${ref}`);
  ok((await dp.innerText('main')).includes('Campagne terminée'), 'développeur : campagne affichée comme terminée');

  /* ================= 7. Droits ================= */
  const st = async (pg, url) => (await pg.request.get(BASE + url, { maxRedirects: 0 })).status();
  ok(await st(mp, '/fr/admin/boost/commandes') === 403 && await st(mp, `/fr/admin/boost/commandes/${ref}`) === 403 && await st(mp, '/fr/admin/boost/offres') === 403, 'droits : le modérateur n\'a accès ni aux paiements ni aux offres');
  ok(await st(dp2, `/fr/dev/commandes/${ref}`) === 404, 'droits : un développeur ne voit pas la commande d\'un autre');
  ok(await st(cp, '/fr/dev/boost') === 403, 'droits : un client ne peut pas commander de Boost');
  ok([302, 303].includes(await st(vp, '/fr/admin/boost/campagnes')), 'droits : visiteur redirigé vers la connexion');

  // Offres : l'admin modifie un prix, les commandes passées gardent le leur
  await ap.goto(`${BASE}/fr/admin/boost/offres?modifier=${homeOffer}`);
  await ap.fill('#opr', String(Number(oPrice) + 1000));
  await ap.click('form[action$="/admin/boost/offres"] button[type=submit]'); await ap.waitForLoadState();
  ok(sql(`SELECT price_da FROM boost_offers WHERE id=${homeOffer}`) === String(Number(oPrice) + 1000) && sql(`SELECT price_da FROM boost_orders WHERE reference='${ref}'`) === oPrice, 'offres : nouveau prix sans effet sur les commandes passées');
  await ap.goto(`${BASE}/fr/admin/boost/offres?modifier=${homeOffer}`);
  await ap.fill('#opr', oPrice);
  await ap.click('form[action$="/admin/boost/offres"] button[type=submit]'); await ap.waitForLoadState();
  await shot(ap, '09-admin-offres', true);

  // Tableau de bord admin : montants confirmés
  await ap.goto(BASE + '/fr/admin');
  ok((await ap.innerText('.kpis-2, .kpis')).includes('Confirmé ce mois-ci'), 'admin : montants confirmés en DA visibles');

  ok(jsErr.length === 0, 'aucune erreur JavaScript' + (jsErr.length ? ' : ' + jsErr.join(' / ') : ''));
  await browser.close();
  console.log(failures ? `${failures} échec(s)` : 'Tous les contrôles du lot 5 passent');
  process.exit(failures ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
