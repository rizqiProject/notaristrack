<?php

namespace App\Http\Controllers;

class InfoPublikController extends Controller
{
    public function tentang()
    {
        return view('publik.tentang', ['tim' => config('tim.anggota', [])]);
    }

    public function faq()
    {
        return view('publik.faq', ['faqs' => config('faq.daftar', [])]);
    }
}
