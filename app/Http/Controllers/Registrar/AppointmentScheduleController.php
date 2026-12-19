<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\AuditLog;
use App\Models\OfficeClosure;
use App\Models\Setting;
use App\Services\AppointmentScheduleService;
use App\Services\NotificationService;
use App\Support\TablePagination;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentScheduleController extends Controller
{
    public function index()
    {
        $closures = OfficeClosure::with('creator')->orderByDesc('start_date')->paginate(TablePagination::perPage(15))->withQueryString();
        $closures->getCollection()->transform(function ($closure) {
            $closure->affected_count = Appointment::whereIn('status', ['pending', 'confirmed'])->whereHas('slot', function ($query) use ($closure) {
                $query->whereBetween('date', [$closure->start_date, $closure->end_date]);
                if ($closure->start_time) {
                    $query->where('start_time', '<', $closure->end_time)->where('end_time', '>', $closure->start_time);
                }
            })->count();

            return $closure;
        });

        return view('registrar.appointments.schedule', [
            'schedule' => app(AppointmentScheduleService::class)->schedule(),
            'closures' => $closures,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['required', 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'opens_at' => ['required', 'date_format:H:i'], 'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
            'break_start' => ['nullable', 'date_format:H:i', 'required_with:break_end'],
            'break_end' => ['nullable', 'date_format:H:i', 'required_with:break_start', 'after:break_start'],
            'duration' => ['required', 'integer', 'min:5', 'max:480'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'window' => ['required', 'integer', 'min:1', 'max:90'],
        ]);
        if (! empty($data['break_start']) && ($data['break_start'] < $data['opens_at'] || $data['break_end'] > $data['closes_at'])) {
            return back()->withErrors(['break_start' => 'The break must fall within office hours.'])->withInput();
        }
        $data['weekdays'] = array_values(array_unique($data['weekdays']));
        Setting::set('appointment_schedule', json_encode($data));
        $generated = app(AppointmentScheduleService::class)->generate();
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'appointment.schedule.updated', 'description' => 'Updated Registrar appointment operating schedule.', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return back()->with('status', "Appointment schedule saved. Slot generation completed ({$generated} new slot(s)); students can book future open times. Existing slots and bookings were preserved.");
    }

    public function generate(AppointmentScheduleService $service)
    {
        $count = $service->generate();

        return redirect()->route('registrar.appointments.schedule')->with('status', "Generated {$count} new slot(s). Existing and manual slots were preserved.");
    }

    public function previewClosureImpact(Request $request)
    {
        $data = $request->validate($this->closureDateRules($request));
        $ids = Appointment::whereIn('status', ['pending', 'confirmed'])
            ->whereIn('appointment_slot_id', $this->closureSlots($data)->select('id'))
            ->orderBy('id')->pluck('id')->all();
        $exams = app(\App\Services\EntranceExaminationScheduleService::class)->affectedBookings($data);
        $token = Crypt::encryptString(json_encode([$request->user()->id, $data, $ids, $exams->modelKeys()]));

        return response()->json(['affected_appointments' => count($ids) + $exams->count(), 'affected_examinations' => $exams->count(), 'impact_token' => $token])
            ->header('Cache-Control', 'private, no-store');
    }

    private function closureDateRules(Request $request): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => array_merge(['required', 'date_format:Y-m-d', 'after_or_equal:start_date'], $request->filled('start_time') || $request->filled('end_time') ? ['same:start_date'] : []),
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
        ];
    }

    private function closureSlots(array $data)
    {
        return AppointmentSlot::whereBetween('date', [$data['start_date'], $data['end_date']])
            ->when(! empty($data['start_time']), fn ($query) => $query
                ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time']));
    }

    public function storeClosure(Request $request)
    {
        $data = $request->validate(array_merge($this->closureDateRules($request), [
            'title' => ['required', 'string', 'max:150'], 'type' => ['required', 'in:national_holiday,local_holiday,office_closure,weather,emergency,other'],
            'reason' => ['nullable', 'string', 'max:1000'], 'confirm_impact' => ['required', 'accepted'], 'confirmed' => ['required', 'accepted'],
            'impact_token' => ['required', 'string'],
        ]));
        try {
            $review = json_decode(Crypt::decryptString($data['impact_token']), true);
        } catch (DecryptException $exception) {
            throw ValidationException::withMessages(['impact_token' => 'Check the affected bookings again before saving.']);
        }
        $dates = array_intersect_key($data, $this->closureDateRules($request));
        if (! is_array($review) || ($review[0] ?? null) !== $request->user()->id || ($review[1] ?? null) != $dates) {
            throw ValidationException::withMessages(['impact_token' => 'The closure dates or times changed. Check the affected bookings again.']);
        }
        [$closure, $affected] = DB::transaction(function () use ($data, $review) {
            DB::table('entrance_examination_locks')->where('id', 1)->lockForUpdate()->first();
            $exams = app(\App\Services\EntranceExaminationScheduleService::class)->affectedBookings($data, true);
            if ($exams->modelKeys() !== ($review[3] ?? [])) {
                throw ValidationException::withMessages(['confirm_impact' => 'Affected examination bookings changed. Review the updated count and confirm again.']);
            }
            // Match booking lock order, then read committed bookings after waiting for the slots.
            $slots = $this->closureSlots($data)->orderBy('id')->lockForUpdate()->get();
            $affected = Appointment::with('user')->whereIn('status', ['pending', 'confirmed'])
                ->whereIn('appointment_slot_id', $slots->modelKeys())->orderBy('id')->lockForUpdate()->get();
            if ($affected->modelKeys() !== ($review[2] ?? null)) {
                throw ValidationException::withMessages(['confirm_impact' => 'Affected bookings changed. Review the updated count and confirm again.']);
            }
            $closure = OfficeClosure::create(array_merge(collect($data)->except(['confirm_impact', 'confirmed', 'impact_token'])->all(), ['is_confirmed' => true, 'is_active' => true, 'created_by' => auth()->id(), 'updated_by' => auth()->id()]));
            foreach ($exams as $exam) {
                DB::table('admission_deliveries')->insertOrIgnore(['admission_case_id' => $exam->admission_case_id,
                    'intent_key' => 'closure:'.$closure->id.':'.$exam->id, 'kind' => 'closure_notice',
                    'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            }

            return [$closure, $affected];
        }, 3);
        if ($affected->isNotEmpty()) {
            foreach ($affected as $appointment) {
                NotificationService::sendUserUpdateSafely(
                    $appointment->user,
                    'appointment-office-closure:'.$closure->id.':'.$appointment->id,
                    'Appointment Schedule Notice',
                    'An office closure may affect your appointment. Check your appointment page for follow-up details.',
                    'warning',
                    $appointment->appointment_service_id
                        ? route('portal.advising.index', ['section' => 'appointments'])
                        : route($appointment->user->hasAnyRole(['student', 'alumni']) ? 'portal.appointments.index' : 'portal.dashboard'),
                    'Check appointment'
                );
            }
        }
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'appointment.closure.created', 'description' => "Recorded office closure {$closure->title}; affected appointments: {$affected->count()}.", 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return back()->with('status', 'Office closure recorded. Existing appointments and payment records were preserved.');
    }

    public function deactivate(OfficeClosure $closure)
    {
        DB::transaction(function () use ($closure) {
            DB::table('entrance_examination_locks')->where('id', 1)->lockForUpdate()->first();
            $closure->update(['is_active' => false, 'updated_by' => auth()->id()]);
        }, 3);
        AuditLog::create(['user_id' => auth()->id(), 'action' => 'appointment.closure.deactivated', 'description' => "Deactivated office closure {$closure->title}.", 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent()]);

        return back()->with('status', 'Closure deactivated; existing slots were not reopened or changed.');
    }
}
