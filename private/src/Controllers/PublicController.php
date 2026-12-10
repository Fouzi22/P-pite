<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Db;
use Pepite\I18n;

final class PublicController extends Controller
{
    private function categories(): array
    {
        $col = 'name_' . I18n::lang();
        return Db::all("SELECT slug, icon, {$col} AS name FROM categories WHERE is_active = 1 ORDER BY sort_order, id");
    }

    public function home(): void
    {
        $this->view('public/home', ['categories' => $this->categories()], ['title' => t('home.meta_title'), 'active' => 'home']);
    }

    public function catalogue(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $this->view('public/catalogue', ['q' => mb_substr($q, 0, 100), 'categories' => $this->categories()], ['title' => t('catalogue.title'), 'active' => 'catalogue']);
    }

    public function sponsored(): void
    {
        $this->view('public/page', ['page' => 'sponsored'], ['title' => t('page.sponsored.title')]);
    }

    public function contact(): void
    {
        $this->view('public/page', ['page' => 'contact'], ['title' => t('page.contact.title')]);
    }

    public function legal(): void
    {
        $this->view('public/page', ['page' => 'legal'], ['title' => t('page.legal.title')]);
    }

    public function privacy(): void
    {
        $this->view('public/page', ['page' => 'privacy'], ['title' => t('page.privacy.title')]);
    }
}
