<?php

namespace App\Http\Controllers;

class InventoryController extends Controller
{
    public function index()
    {
        return redirect()->route('assets.index');
    }
}