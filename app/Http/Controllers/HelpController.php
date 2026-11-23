<?php

namespace App\Http\Controllers;

use App\Support\HelpArticles;

class HelpController extends Controller
{
    public function index()
    {
        return view('help.index', ['categories' => HelpArticles::CATEGORIES]);
    }

    public function show(string $article)
    {
        $found = HelpArticles::find($article);

        abort_unless($found, 404);

        return view('help.show', [
            'article' => $found,
            'categories' => HelpArticles::CATEGORIES,
        ]);
    }
}
