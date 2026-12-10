<?php
// Paramètres d'URL actuels → permet de retirer un filtre ou de changer de page sans perdre les autres.
$params = array_filter([
    'q' => $f['q'], 'cat' => $f['cat'], 'plateforme' => $f['platform'], 'langue' => $f['lang'],
    'prix' => $f['price'], 'tri' => $f['sort'],
], static fn($v) => $v !== '' && $v !== []);
$without = static function (string $key, ?string $value = null) use ($params): array {
    $p = $params;
    if ($value !== null && is_array($p[$key] ?? null)) {
        $p[$key] = array_values(array_diff($p[$key], [$value]));
        if (!$p[$key]) {
            unset($p[$key]);
        }
    } else {
        unset($p[$key]);
    }
    return $p;
};
$catName = '';
foreach ($categories as $c) {
    if ($c['slug'] === $f['cat']) {
        $catName = $c['name'];
    }
}
$chips = [];
if ($f['q'] !== '') { $chips[] = ['« ' . $f['q'] . ' »', $without('q')]; }
if ($catName !== '') { $chips[] = [$catName, $without('cat')]; }
foreach ($f['platform'] as $pl) { $chips[] = [platform_label($pl), $without('plateforme', $pl)]; }
foreach ($f['lang'] as $l) { $chips[] = [product_lang_label($l), $without('langue', $l)]; }
if ($f['price'] !== '') { $chips[] = [t($f['price'] === 'free' ? 'price.free' : 'price.paid'), $without('prix')]; }
$nActive = count($chips) - ($f['q'] !== '' ? 1 : 0);
?>
<div class="w page-w">
  <div class="sm-head" style="margin-top:28px">
    <div><h1><?= e($catName !== '' ? $catName : t('catalogue.title')) ?></h1><p><?= e(tp('n.results', $total)) ?></p></div>
  </div>

  <div class="cat-layout">
    <details class="fsheet" open data-fsheet>
      <summary class="btn s"><?= icon('filter') ?><span><?= e(t('catalogue.filters')) ?></span><?php if ($nActive): ?><span class="count"><?= $nActive ?></span><?php endif; ?></summary>
      <div class="fs-bg" data-close-details></div>
      <form class="fpanel" method="get" action="<?= href('/catalogue') ?>" data-autosubmit>
        <div class="fs-head"><b><?= e(t('catalogue.filters')) ?></b><button class="ib" type="button" data-close-details aria-label="<?= e(t('common.close')) ?>"><?= icon('close') ?></button></div>
        <div class="field">
          <label for="fq"><?= e(t('search.label')) ?></label>
          <input class="inp" id="fq" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="<?= e(t('search.placeholder')) ?>" maxlength="100">
        </div>
        <fieldset class="fgroup">
          <legend><?= e(t('catalogue.f.category')) ?></legend>
          <label class="opt-r"><input type="radio" name="cat" value=""<?= $f['cat'] === '' ? ' checked' : '' ?>><span><?= e(t('catalogue.all')) ?></span></label>
          <?php foreach ($categories as $c): ?>
          <label class="opt-r"><input type="radio" name="cat" value="<?= e($c['slug']) ?>"<?= $f['cat'] === $c['slug'] ? ' checked' : '' ?>><span><?= e($c['name']) ?></span><small><?= (int) $c['count'] ?></small></label>
          <?php endforeach; ?>
        </fieldset>
        <fieldset class="fgroup">
          <legend><?= e(t('catalogue.f.platform')) ?></legend>
          <?php foreach (Pepite\Catalog::PLATFORMS as $pl): ?>
          <label class="opt-r"><input type="checkbox" name="plateforme[]" value="<?= e($pl) ?>"<?= in_array($pl, $f['platform'], true) ? ' checked' : '' ?>><?= icon($pl) ?><span><?= e(platform_label($pl)) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php if ($langs): ?>
        <fieldset class="fgroup">
          <legend><?= e(t('catalogue.f.lang')) ?></legend>
          <?php foreach ($langs as $l): ?>
          <label class="opt-r"><input type="checkbox" name="langue[]" value="<?= e($l) ?>"<?= in_array($l, $f['lang'], true) ? ' checked' : '' ?>><span><?= e(product_lang_label($l)) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php endif; ?>
        <fieldset class="fgroup">
          <legend><?= e(t('catalogue.f.price')) ?></legend>
          <label class="opt-r"><input type="radio" name="prix" value=""<?= $f['price'] === '' ? ' checked' : '' ?>><span><?= e(t('catalogue.all')) ?></span></label>
          <label class="opt-r"><input type="radio" name="prix" value="free"<?= $f['price'] === 'free' ? ' checked' : '' ?>><span><?= e(t('price.free')) ?></span></label>
          <label class="opt-r"><input type="radio" name="prix" value="paid"<?= $f['price'] === 'paid' ? ' checked' : '' ?>><span><?= e(t('price.paid')) ?></span></label>
        </fieldset>
        <div class="field">
          <label for="tri"><?= e(t('catalogue.f.sort')) ?></label>
          <select class="inp" id="tri" name="tri">
            <option value=""><?= e(t($f['q'] !== '' ? 'catalogue.sort.relevance' : 'catalogue.sort.recent')) ?></option>
            <?php if ($f['q'] !== ''): ?><option value="recent"<?= $f['sort'] === 'recent' ? ' selected' : '' ?>><?= e(t('catalogue.sort.recent')) ?></option><?php endif; ?>
            <option value="popular"<?= $f['sort'] === 'popular' ? ' selected' : '' ?>><?= e(t('catalogue.sort.popular')) ?></option>
          </select>
        </div>
        <div class="fs-acts">
          <button class="btn p" type="submit"><?= e(t('catalogue.apply')) ?></button>
          <a class="btn t" href="<?= href('/catalogue') ?>"><?= e(t('catalogue.reset')) ?></a>
        </div>
      </form>
    </details>

    <div>
      <?php if ($chips): ?>
      <div class="achips" aria-label="<?= e(t('catalogue.active')) ?>">
        <?php foreach ($chips as [$label, $q]): ?>
        <a href="<?= href('/catalogue', $q) ?>" aria-label="<?= e(t('catalogue.remove', ['f' => $label])) ?>"><?= e($label) ?><?= icon('close') ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($sponsored): ?>
      <section class="spon-strip" aria-label="<?= e(t('home.sponsored')) ?>">
        <p class="spon-h"><span class="tag sp"><?= e(t('home.sponsored')) ?></span> <a href="<?= href('/sponsorise') ?>"><?= e(t('footer.sponsored')) ?></a></p>
        <div class="grid g3 cat-grid">
          <?php foreach ($sponsored as $p): ?><?= Pepite\View::partial('partials/card', ['p' => $p, 'favIds' => $favIds, 'spon' => true]) ?><?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
      <?php if ($items): ?>
      <div class="grid g3 cat-grid">
        <?php foreach ($items as $p): ?><?= Pepite\View::partial('partials/card', ['p' => $p, 'favIds' => $favIds]) ?><?php endforeach; ?>
      </div>
      <?php if ($pages > 1): ?>
      <div class="pager">
        <?php if ($page > 1): ?><a class="btn s sm" href="<?= href('/catalogue', $params + ['page' => $page - 1]) ?>"><span class="fl">←</span> <?= e(t('common.prev')) ?></a><?php else: ?><span></span><?php endif; ?>
        <span><?= e(t('common.page_of', ['a' => $page, 'b' => $pages])) ?></span>
        <?php if ($page < $pages): ?><a class="btn s sm" href="<?= href('/catalogue', $params + ['page' => $page + 1]) ?>"><?= e(t('common.next')) ?> <span class="fl">→</span></a><?php else: ?><span></span><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php else: ?>
      <div class="big-empty">
        <span class="ill"><?= icon('compass') ?></span>
        <h2><?= e($params ? t('catalogue.none.title') : t('catalogue.empty.title')) ?></h2>
        <p><?= e($params ? t('catalogue.none.text') : t('catalogue.empty.text')) ?></p>
        <?php if ($params): ?><a class="btn s" href="<?= href('/catalogue') ?>"><?= e(t('catalogue.reset')) ?></a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
