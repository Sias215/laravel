<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function login(): View
    {
        return view('admin.login');
    }

    public function home(): View
    {
        return view('admin.home');
    }

    public function buildings(): View
    {
        return view('admin.buildings');
    }

    public function fees(): View
    {
        return view('admin.fees');
    }

    public function bills(): View
    {
        return view('admin.bills');
    }

    public function payments(): View
    {
        return view('admin.payments');
    }

    public function arrears(): View
    {
        return view('admin.arrears');
    }
}
