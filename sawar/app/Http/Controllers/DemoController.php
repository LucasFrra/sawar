<?php

namespace App\Http\Controllers;

class DemoController extends Controller
{
    public function index()
    {
        return view('pages.demo');
    }
}