<?php

namespace App\Http\Controllers;

class AppHomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('app_home.index');
    }
}
