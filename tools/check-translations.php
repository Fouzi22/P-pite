<?php
// Vérifie que fr, ar et en ont les mêmes clés et que chaque clé utilisée dans le code existe.
// Usage : php tools/check-translations.php
$root = dirname(__DIR__) . '/private';
$langs = [];
foreach (['fr', 'ar', 'en'] as $l) {
    $langs[$l] = require "$root/lang/$l.php";
}
$fail = 0;
foreach ($langs as $l => $s) {
    foreach (array_diff(array_keys($langs['fr']), array_keys($s)) as $k) { echo "[$l] manquante : $k\n"; $fail++; }
    foreach (array_diff(array_keys($s), array_keys($langs['fr'])) as $k) { echo "[$l] en trop : $k\n"; $fail++; }
}
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $f) {
    if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), '/lang/')) continue;
    preg_match_all("/\\b(?:t|tp)\\('([a-z0-9_.]+)'/", file_get_contents($f->getPathname()), $m);
    foreach ($m[1] as $k) {
        if (str_ends_with($k, '.')) continue; // clé dynamique
        if (!isset($langs['fr'][$k])) { echo "[code] clé inconnue : $k (" . basename($f->getPathname()) . ")\n"; $fail++; }
    }
}
$dynamic = [];
foreach (['menu.' => ['favorites','profile','dashboard','projects','stats','boost','orders','queue','reports','history','overview','categories','selections','offers','campaigns','users','translations','settings','log'],
          'role.' => ['client','developer','moderator','admin'], 'space.' => ['client','developer','moderator','admin'], 'status.' => ['active','suspended']] as $p => $list) {
    foreach ($list as $x) $dynamic[] = $p . $x;
}
foreach ([400,403,404,405,410,419,422,429,500] as $c) { $dynamic[] = "error.$c.title"; $dynamic[] = "error.$c.text"; }
foreach (['user.registered','install.first_admin','user.role_changed','user.suspended','user.restored','user.password_reset','user.password_changed','user.email_changed','settings.updated'] as $a) $dynamic[] = "audit.$a";
foreach (['sponsored','contact','legal','privacy'] as $p) { $dynamic[] = "page.$p.title"; $dynamic[] = "page.$p.body"; }
foreach (['site_name','contact_email','receipt_email','ccp_holder_last_name','ccp_holder_first_name','ccp_rib','order_expiry_days'] as $s) $dynamic[] = "settings.$s";
foreach (['val.required','val.email','val.min','val.max','val.password_min','val.same','val.choice','val.accepted','auth.error.invalid','auth.error.suspended','auth.error.throttled','auth.error.email_taken','admin.error.last_admin','admin.error.self','admin.settings.error.rib','admin.settings.error.expiry','install.error.key','profile.error.current_password'] as $k) $dynamic[] = $k;
foreach (['report.reason.broken_link','report.reason.misleading','report.reason.inappropriate','report.reason.other','project.fav.on','project.fav.off','project.fav.added','project.fav.removed','out.web','out.android','out.ios','out.short.web','out.short.android','out.short.ios','lang.fr','lang.ar','lang.en','lang.in.fr','lang.in.ar','lang.in.en','audit.selection.added','audit.selection.removed','catalogue.sort.relevance'] as $k) $dynamic[] = $k;
// Lot 5 — Boost
foreach (['awaiting_payment','paid','refused','cancelled','expired'] as $st) $dynamic[] = "boost.status.$st";
foreach (['home','catalogue','category'] as $pl) { $dynamic[] = "boost.place.$pl"; $dynamic[] = "boost.place_desc.$pl"; }
foreach (['refused','cancelled','expired'] as $st) $dynamic[] = "boost.order.text.$st";
foreach (['offer_off','already','full','no_payment','transfer_format','not_checked','transfer_used','already_done','reason','price','duration','slots'] as $k) $dynamic[] = "boost.err.$k";
foreach (['confirmed','refused'] as $ev) { $dynamic[] = "mail.boost.$ev.subject"; $dynamic[] = "mail.boost.$ev.body"; }
foreach (['boost.ordered','boost.cancelled','boost.offer_saved','payment.receipt_noted','payment.confirmed','payment.refused','campaign.stopped'] as $a) $dynamic[] = "audit.$a";
foreach (['boost.camp.until','boost.camp.ended_on','boost.camp.live_title','boost.camp.done_title','boost.pay.receipt_seen','boost.pay.receipt_not_seen','admin.orders.receipt_yes','admin.orders.receipt_no','admin.orders.not_found','admin.orders.none','admin.offers.on','admin.offers.off','admin.offers.edit','admin.offers.new','admin.camp.none_active','admin.camp.none_ended'] as $k) $dynamic[] = $k;
// Lot 6 — administration
foreach (['live','pending','changes_requested','draft','rejected','suspended'] as $st) $dynamic[] = "admin.projects.st.$st";
foreach (['admin.cat.edit','admin.cat.new','admin.cat.err.slug','admin.cat.err.slug_taken','admin.tr.k_missing_s','admin.tr.k_missing_none','admin.tr.err.vars','admin.tr.saved','admin.tr.unchanged','audit.category.saved','audit.category.deleted','audit.translation.updated'] as $k) $dynamic[] = $k;
foreach (['ar','fr','en','kab','es','de','it','tr','zh'] as $l) $dynamic[] = "plang.$l";
foreach (['draft','pending','changes_requested','approved','rejected','suspended'] as $st) { $dynamic[] = "dev.status.$st"; $dynamic[] = "dev.next.text.$st"; }
foreach (['dev.next.complete','dev.next.rework','dev.next.fix','dev.err.logo','dev.err.product_langs','dev.err.description','dev.err.translation_incomplete','dev.err.link.web','dev.err.link.android','dev.err.link.ios','dev.err.links','dev.err.pending_locked','dev.err.suspended','dev.flash.submitted','dev.flash.submitted_edit','dev.act.submit','dev.act.submit_edit','dev.form.mod_note.changes_requested','dev.form.mod_note.rejected','dev.img.logo','dev.img.cover','dev.img.shot','dev.upload.choose','dev.upload.replace','upload.too_big','upload.failed','upload.type','upload.too_large_px','upload.too_small','upload.logo_square','dev.stats.empty','dev.stats.not_live','menu.new_project','menu.studio','dev.field.website_url','dev.field.android_url','dev.field.ios_url','dev.field.links','dev.field.name','dev.field.category_id','dev.field.logo','dev.field.product_langs','dev.field.tagline','dev.field.description','audit.project.created','audit.project.submitted','audit.project.withdrawn','audit.project.deleted'] as $k) $dynamic[] = $k;
foreach (['links','visuals','description','content','duplicate','other'] as $r) $dynamic[] = "mod.reason.$r";
foreach (['approve','changes','reject'] as $d) { array_push($dynamic, "mod.done.$d", "mod.dec.$d", "mod.dec.{$d}_hint", "mod.hist.moderation.$d", "audit.moderation.$d"); }
foreach (['approve','changes','reject','suspend','restore'] as $d) { array_push($dynamic, "mail.mod.$d.subject", "mail.mod.$d.body"); }
foreach (['dismiss','correction','forward','resolve'] as $a) { array_push($dynamic, "mod.report.done.$a", "mod.rep.act.$a", "mod.hist.report.$a", "audit.report.$a"); }
foreach (['open','forwarded','closed'] as $t) { array_push($dynamic, "mod.rep.tab.$t", "mod.rep.empty.$t"); }
foreach (['dismissed','resolved','forwarded','open'] as $t) $dynamic[] = "mod.rep.status.$t";
foreach (['visuals','texts','links','content'] as $c) $dynamic[] = "mod.check.$c";
foreach (['name','sector','keywords','website_url','android_url','ios_url','original_lang','product_langs','category_id','is_free','color','logo','cover','shots','links'] as $f) $dynamic[] = "mod.diff.$f";
foreach (['decision','note','reason','not_found','already'] as $e) $dynamic[] = "mod.err.$e";
foreach (['mod.type.new','mod.type.edit','mod.link.format_ok','mod.link.format_ko','mod.preview.back','mod.rep.help','mod.rep.help_admin','mod.hist.sub_mine','mod.hist.sub_all','mod.hist.project.submitted','mod.hist.project.suspended','mod.hist.project.restored','audit.project.suspended','audit.project.restored'] as $k) $dynamic[] = $k;
foreach ($dynamic as $k) if (!isset($langs['fr'][$k])) { echo "[dyn] clé inconnue : $k\n"; $fail++; }
echo $fail ? "$fail problème(s)\n" : "Traductions complètes : " . count($langs['fr']) . " clés × 3 langues\n";
exit($fail ? 1 : 0);
