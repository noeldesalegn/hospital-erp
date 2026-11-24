<?php

namespace App\Http\Controllers;

class ProcurementController extends Controller
{
    public function index()
    {
        return view('hrm.index', ['employees' => \App\Models\Employee::with('department')->paginate(10), 'departments' => \App\Models\Department::all()]);
    }

    public function workflowsIndex()
    {
        return redirect()->route('hrm.employees.index');
    }
}