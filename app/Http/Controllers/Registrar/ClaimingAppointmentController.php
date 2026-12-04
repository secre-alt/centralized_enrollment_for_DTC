<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;

class ClaimingAppointmentController extends Controller
{
    public function index()
    {
        return redirect()->route('registrar.documents.index');
    }

    public function release(Request $request, Appointment $appointment)
    {
        abort(410, 'Claiming appointments have been removed. Release documents through Document Requests.');
    }
}
