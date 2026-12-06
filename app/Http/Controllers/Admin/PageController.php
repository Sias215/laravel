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

    public function buildingCreate(): View
    {
        return view('admin.buildings-create');
    }

    public function houses(): View
    {
        return view('admin.houses');
    }

    public function houseCreate(): View
    {
        return view('admin.houses-create');
    }

    public function vehicles(): View
    {
        return view('admin.vehicles');
    }

    public function vehicleCreate(): View
    {
        return view('admin.vehicles-create');
    }

    public function storefronts(): View
    {
        return view('admin.storefronts');
    }

    public function storefrontCreate(): View
    {
        return view('admin.storefronts-create');
    }

    public function fees(): View
    {
        return view('admin.fees');
    }

    public function feeCreate(): View
    {
        return view('admin.fees-create');
    }

    public function paymentOrders(): View
    {
        return view('admin.payment-orders');
    }

    public function payments(): View
    {
        return view('admin.payments');
    }

    public function arrears(): View
    {
        return view('admin.arrears');
    }

    public function accounts(): View
    {
        return view('admin.accounts');
    }

    public function roles(): View
    {
        return view('admin.roles');
    }

    public function operationLogs(): View
    {
        return view('admin.operation-logs');
    }
}
