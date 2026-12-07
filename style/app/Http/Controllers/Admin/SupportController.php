<?php

namespace App\Http\Controllers\Admin;

use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        return view('support.index');
    }
}