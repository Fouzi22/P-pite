<footer class="ft">
  <div class="w">
    <a class="logo" href="<?= href('/') ?>"><?= logo_mark() ?><b style="font-size:20px">Pépite</b></a>
    <a href="<?= href('/sponsorise') ?>"><?= e(t('footer.sponsored')) ?></a>
    <a href="<?= href('/contact') ?>"><?= e(t('footer.contact')) ?></a>
    <a href="<?= href('/mentions-legales') ?>"><?= e(t('footer.legal')) ?></a>
    <a href="<?= href('/confidentialite') ?>"><?= e(t('footer.privacy')) ?></a>
    <span class="sp"></span>
    <span class="ft-copy">© <?= date('Y') ?> Pépite · <?= e(t('footer.free')) ?></span>
  </div>
</footer>
