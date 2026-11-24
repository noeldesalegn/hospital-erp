<?php

namespace App\Http\Controllers;

class FinanceController extends Controller
{
    public function index()
    {
        return redirect()->route('payroll.index');
    }
}