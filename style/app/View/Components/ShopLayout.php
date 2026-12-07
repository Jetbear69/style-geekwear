<?php

namespace App\View\Components;

use Illuminate\View\Component;

class ShopLayout extends Component
{
    public $title;

    public function __construct($title = 'Style Geek Wear')
    {
        $this->title = $title;
    }

    public function render()
    {
        return view('layouts.shop');
    }
}