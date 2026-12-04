<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ClaimingAppointmentController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('portal.documents.index');
    }

    public function store(Request $request)
    {
        abort(410, 'Claiming appointments have been removed. Use Document Requests.');
    }
}
