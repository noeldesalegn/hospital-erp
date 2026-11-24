<?php

namespace App\Http\Controllers;

class OperationsController extends Controller
{
    public function index()
    {
        return redirect()->route('attendance.index');
    }
}