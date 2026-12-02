<?php

namespace App\Http\Controllers;

use App\Services\HomepageContentLoader;
use Illuminate\Contracts\View\View;

class SitePageController extends Controller
{
    public function about(HomepageContentLoader $contentLoader): View
    {
        $content = $contentLoader->load();

        return view('pages.about', [
            'about' => $content['about'],
            'experience' => $content['experience'],
        ]);
    }

    public function contact(HomepageContentLoader $contentLoader): View
    {
        $content = $contentLoader->load();

        return view('pages.contact', [
            'contact' => $content['contact'],
        ]);
    }

    public function gallery(HomepageContentLoader $contentLoader): View
    {
        $content = $contentLoader->load();

        return view('pages.gallery', [
            'gallery' => $content['gallery'],
        ]);
    }
}
