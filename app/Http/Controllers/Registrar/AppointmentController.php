<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\AppointmentSlot;
use App\Models\DocumentRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\AppointmentScheduleService;
use App\Support\PrivateFilePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class AppointmentController extends Controller
{
    // ── Slot Management ───────────────────────────────────────────────────

    public function slots(Request $request)
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:upcoming,past,all'],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:preview_cleanup'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:preview_cleanup', 'after_or_equal:from'],
            'preview_cleanup' => ['nullable', 'in:1'],
        ]);
        $period = $filters['period'] ?? 'upcoming';
        $query = AppointmentSlot::query()
            ->when($period === 'upcoming', fn ($slots) => $slots->notStarted())
            ->when($period === 'past', fn ($slots) => $slots->past())
            ->when($filters['from'] ?? null, fn ($slots, $from) => $slots->where('date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($slots, $to) => $slots->where('date', '<=', $to));
        $cleanup = null;
        if ($request->boolean('preview_cleanup')) {
            $reviewed = (clone $query)->past()->withHistoryProtection()->orderBy('id')->get();
            $eligible = $reviewed->filter(fn ($slot) => ! $slot->history_count && ! $slot->lifecycle_history_id)->count();
            $cleanup = ['eligible' => $eligible, 'protected' => $reviewed->count() - $eligible,
                'token' => Crypt::encryptString(json_encode([$request->user()->id, $filters['from'], $filters['to'], $reviewed->modelKeys()]))];
        }
        $slots = $query->withCount(['appointments as appointments_count' => fn ($bookings) => $bookings->occupyingCapacity()])
            ->withHistoryProtection()
            ->orderBy('date')
            ->orderBy('start_time')
            ->paginate(\App\Support\TablePagination::perPage(10))->withQueryString();
        $appointmentSchedule = app(AppointmentScheduleService::class)->schedule();
        return view('registrar.appointments.slots', compact('slots', 'period', 'filters', 'cleanup', 'appointmentSchedule'));
    }

    public function storeSlot(Request $request)
    {
        $validated = $request->validate([
            'date'         => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'   => ['required', 'date_format:H:i'],
            'end_time'     => ['required', 'date_format:H:i', 'after:start_time'],
            'max_bookings' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        if ($validated['date'] === today()->toDateString() && $validated['start_time'] <= now()->format('H:i')) {
            return back()->withErrors(['start_time' => 'The slot must start in the future.'])->withInput();
        }
        if (app(\App\Services\AppointmentScheduleService::class)->isClosed($validated['date'], $validated['start_time'], $validated['end_time'])) {
            return back()->withErrors(['date' => 'The Registrar’s Office is closed during this time.'])->withInput();
        }

        app(AppointmentScheduleService::class)->withSlotChanges(function () use ($validated) {
            if ($this->slotConflicts($validated['date'], $validated['start_time'], $validated['end_time'])) {
                throw ValidationException::withMessages(['start_time' => 'This time overlaps an existing slot.']);
            }
            AppointmentSlot::create($validated);
        });

        return redirect()->route('registrar.appointments.slots')
            ->with('success', 'Appointment slot added.');
    }

    public function updateSlot(Request $request, AppointmentSlot $slot)
    {
        $request->merge(['edit_slot_id' => $slot->id]);
        $validated = $request->validate([
            'date'         => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'   => ['required', 'date_format:H:i'],
            'end_time'     => ['required', 'date_format:H:i', 'after:start_time'],
            'max_bookings' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        if ($validated['date'] === today()->toDateString() && $validated['start_time'] <= now()->format('H:i')) {
            return back()->withErrors(['start_time' => 'The slot must start in the future.'])->withInput();
        }
        if (app(\App\Services\AppointmentScheduleService::class)->isClosed($validated['date'], $validated['start_time'], $validated['end_time'])) {
            return back()->withErrors(['date' => 'The Registrar’s Office is closed during this time.'])->withInput();
        }

        app(AppointmentScheduleService::class)->withSlotChanges(function () use ($slot, $validated) {
            $lockedSlot = AppointmentSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            $this->assertSlotNotStarted($lockedSlot);
            if ($this->slotConflicts($validated['date'], $validated['start_time'], $validated['end_time'], $slot->id)) {
                throw ValidationException::withMessages(['start_time' => 'This time overlaps an existing slot.']);
            }
            $history = Appointment::where('appointment_slot_id', $lockedSlot->id)->orderBy('id')->lockForUpdate()->get();
            $booked = $history->whereIn('status', Appointment::CAPACITY_STATUSES)->count();
            if ($booked > $validated['max_bookings']) {
                throw ValidationException::withMessages(['max_bookings' => 'Capacity cannot be lower than reserved or consumed seats.']);
            }
            $scheduleChanged = $validated['date'] !== $lockedSlot->date || $validated['start_time'] !== substr($lockedSlot->start_time, 0, 5) || $validated['end_time'] !== substr($lockedSlot->end_time, 0, 5);
            if ($scheduleChanged && ($history->isNotEmpty() || $lockedSlot->hasLifecycleHistory())) {
                throw ValidationException::withMessages(['date' => 'This slot has appointment history. Its date and times cannot change. Create a replacement slot instead.']);
            }
            $lockedSlot->update(array_merge($validated, ['source' => 'manual']));
        });

        return redirect()->route('registrar.appointments.slots')
            ->with('success', 'Appointment slot updated.');
    }

    public function deleteSlot(AppointmentSlot $slot)
    {
        $deleted = DB::transaction(function () use ($slot) {
            $lockedSlot = AppointmentSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            if (Appointment::where('appointment_slot_id', $lockedSlot->id)->lockForUpdate()->exists() || $lockedSlot->hasLifecycleHistory()) {
                return false;
            }
            $lockedSlot->delete();
            return true;
        }, 3);
        if (! $deleted) {
            return back()->withErrors(['slot' => 'This slot has appointment history and cannot be deleted. Its records must be retained.']);
        }

        return redirect()->route('registrar.appointments.slots')
            ->with('success', 'Slot removed.');
    }

    public function setSlotStatus(Request $request, AppointmentSlot $slot)
    {
        $data = $request->validate(['status' => ['required', 'in:open,closed']]);
        DB::transaction(function () use ($slot, $data, $request) {
            $lockedSlot = AppointmentSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
            $this->assertSlotNotStarted($lockedSlot);
            if ($data['status'] === 'open' && app(AppointmentScheduleService::class)->isClosed($lockedSlot->date, $lockedSlot->start_time, $lockedSlot->end_time, true)) {
                throw ValidationException::withMessages(['slot' => 'An active office closure prevents reopening this slot.']);
            }
            $lockedSlot->update(['status' => $data['status']]);
            \App\Models\AuditLog::create(['user_id' => Auth::id(), 'action' => 'appointment.slot.status_changed', 'description' => "Changed appointment slot #{$lockedSlot->id} status to {$data['status']}.", 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
        }, 3);
        return back()->with('success', 'Slot status updated. Existing appointment and payment history was preserved.');
    }

    public function cleanupSlots(Request $request)
    {
        $data = $request->validate(['review_token' => ['required', 'string'], 'confirmed' => ['required', 'accepted']]);
        try {
            $review = json_decode(Crypt::decryptString($data['review_token']), true);
        } catch (DecryptException $exception) {
            throw ValidationException::withMessages(['review_token' => 'Preview the cleanup again before confirming.']);
        }
        if (! is_array($review) || count($review) !== 4 || $review[0] !== $request->user()->id || ! is_array($review[3])) {
            throw ValidationException::withMessages(['review_token' => 'Preview the cleanup again before confirming.']);
        }
        [$deleted, $protected] = DB::transaction(function () use ($review, $request) {
            $slots = AppointmentSlot::whereIn('id', $review[3])->whereBetween('date', [$review[1], $review[2]])
                ->past()->orderBy('id')->lockForUpdate()->get();
            $deletedIds = [];
            $protected = 0;
            foreach ($slots as $slot) {
                if ($slot->appointments()->lockForUpdate()->exists() || $slot->hasLifecycleHistory()) {
                    $protected++;
                    continue;
                }
                $slot->delete();
                $deletedIds[] = $slot->id;
            }
            \App\Models\AuditLog::create(['user_id' => $request->user()->id, 'action' => 'appointment.slots.cleaned',
                'description' => "Unused past slot cleanup {$review[1]} to {$review[2]}; deleted IDs: ".json_encode($deletedIds)."; protected: {$protected}.",
                'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
            return [count($deletedIds), $protected];
        }, 3);
        return redirect()->route('registrar.appointments.slots', ['period' => 'past', 'from' => $review[1], 'to' => $review[2]])
            ->with('success', "Deleted {$deleted} unused past slot(s). Preserved {$protected} slot(s) with appointment history. Slots changed or removed since preview were skipped.");
    }

    private function assertSlotNotStarted(AppointmentSlot $slot): void
    {
        if ($slot->hasStarted()) {
            throw ValidationException::withMessages(['slot' => 'This slot has already started. Its schedule, capacity and availability are read-only.']);
        }
    }

    private function slotConflicts(string $date, string $start, string $end, ?int $except = null): bool
    {
        return AppointmentSlot::whereDate('date', $date)->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->where('start_time', '<', $end)->where('end_time', '>', $start)->lockForUpdate()->exists();
    }

    // ── Appointment Requests ──────────────────────────────────────────────

    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'service_id' => ['nullable', 'integer', 'exists:appointment_services,id'],
            'schedule' => ['nullable', 'in:upcoming,past'],
            'sort' => ['nullable', 'in:soonest,latest,newest'],
            'search' => ['nullable', 'string', 'max:200'],
        ]);
        $sort = $filters['sort'] ?? 'soonest';
        $manilaNow = now('Asia/Manila');
        $status = $request->get('status', 'pending');
        $kind = $request->get('kind', 'consultation');
        if (! in_array($kind, ['consultation', 'historical'], true)) $kind = 'consultation';
        $allowed = ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'rejected', 'no_show', 'all'];
        if (! in_array($status, $allowed)) $status = 'pending';

        $query = Appointment::query()
            ->when($kind === 'consultation', fn ($appointments) => $appointments->whereNotNull('appointment_service_id'),
                fn ($appointments) => $appointments->whereNull('appointment_service_id'))
            ->when($kind === 'consultation' && !empty($filters['service_id']), fn ($appointments) => $appointments->where('appointment_service_id', $filters['service_id']))
            ->when($filters['from'] ?? null, fn ($appointments, $from) => $appointments->whereHas('slot', fn ($slots) => $slots->whereDate('date', '>=', $from)))
            ->when($filters['to'] ?? null, fn ($appointments, $to) => $appointments->whereHas('slot', fn ($slots) => $slots->whereDate('date', '<=', $to)))
            ->when($filters['schedule'] ?? null, function ($appointments, $schedule) use ($manilaNow) {
                $appointments->whereHas('slot', function ($slots) use ($schedule, $manilaNow) {
                    $past = $schedule === 'past';
                    $slots->where(function ($dates) use ($past, $manilaNow) {
                        $dates->where('date', $past ? '<' : '>', $manilaNow->toDateString())
                            ->orWhere(function ($today) use ($past, $manilaNow) {
                                $today->where('date', $manilaNow->toDateString())
                                    ->where('end_time', $past ? '<=' : '>', $manilaNow->format('H:i:s'));
                            });
                    });
                });
            });

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($matches) use ($search) {
                $matches->whereHas('user', function ($user) use ($search) {
                    $user->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%');
                })->orWhere('document_type', 'like', '%' . $search . '%')
                    ->orWhere('purpose', 'like', '%' . $search . '%')
                    ->orWhere('reference_number', 'like', '%' . $search . '%')
                    ->orWhereHas('service', fn ($service) => $service->where('name', 'like', '%' . $search . '%'));
            });
        }

        $counts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();
        $counts['all'] = array_sum($counts);
        $report = $kind === 'consultation'
            ? (clone $query)->selectRaw('appointment_service_id, status, count(*) as total')
                ->groupBy('appointment_service_id', 'status')->with('service')->get()
            : collect();
        $services = $kind === 'consultation' ? \App\Models\AppointmentService::orderBy('name')->get() : collect();

        if ($status !== 'all') $query->where('appointments.status', $status);
        if ($sort === 'newest') {
            $query->orderByDesc('appointments.created_at')->orderByDesc('appointments.id');
        } else {
            $direction = $sort === 'latest' ? 'desc' : 'asc';
            $query->leftJoin('appointment_slots as sort_slots', 'sort_slots.id', '=', 'appointments.appointment_slot_id')
                ->select('appointments.*')->orderByRaw('sort_slots.date IS NULL')
                ->orderBy('sort_slots.date', $direction)->orderBy('sort_slots.start_time', $direction)->orderBy('appointments.id');
        }
        $appointments = $query->with(['user', 'slot', 'latestPayment', 'documentRequests', 'service'])
            ->paginate(\App\Support\TablePagination::perPage(15))->withQueryString();

        // Only the labeled legacy workspace exposes historical appointment payment records.
        $pendingPayments = AppointmentPayment::with(['appointment.user', 'appointment.slot', 'appointment.documentRequests'])
            ->where('status', 'pending')
            ->where('payment_method', 'gcash')
            ->where('is_document_bundle', false)
            ->whereHas('appointment', fn ($query) => $query->whereNull('appointment_service_id')->where('status', '!=', 'cancelled'))
            ->when($kind !== 'historical', fn ($payments) => $payments->whereRaw('1 = 0'))
            ->latest()
            ->get();

        return view('registrar.appointments.index', compact(
            'appointments', 'pendingPayments', 'status', 'counts', 'kind', 'report', 'services', 'sort'
        ));
    }

    public function confirm(Appointment $appointment)
    {
        abort_unless($appointment->appointment_service_id, 410, 'Historical document appointments are read-only. Use Document Requests for processing and release.');
        $result = app(\App\Services\AppointmentLifecycle::class)->run(request(), 'appointment.confirmed', $appointment, [], [], function () use ($appointment) {
            $slotId = $appointment->appointment_slot_id;
            $slot = AppointmentSlot::whereKey($slotId)->lockForUpdate()->firstOrFail();
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->visit_type === 'claiming', 422, 'Claiming confirmation is not available through the legacy submission workflow.');

            if ($locked->appointment_service_id) {
                $slot = AppointmentSlot::whereKey($locked->appointment_slot_id)->firstOrFail();
                $service = \App\Models\AppointmentService::whereKey($locked->appointment_service_id)->lockForUpdate()->firstOrFail();
                $owner = User::findOrFail($locked->user_id);
                if (! $service->is_active || collect($service->eligible_roles)->intersect($owner->roles()->lockForUpdate()->pluck('name'))->isEmpty()) {
                    throw ValidationException::withMessages(['appointment_service_id' => 'This appointment service is no longer available to the requester.']);
                }
                $active = $slot->appointments()->occupyingCapacity()->orderBy('id')->lockForUpdate()->get()->count();
                if ($locked->status !== 'pending' || $active > $slot->max_bookings || $slot->date < today()->toDateString()
                    || ($slot->date === today()->toDateString() && $slot->start_time <= now()->format('H:i:s'))
                    || ($slot->status ?? 'open') !== 'open' || app(AppointmentScheduleService::class)->isClosed($slot->date, $slot->start_time, $slot->end_time, true)) {
                    return 'slot_unavailable';
                }
                $locked->update(['status' => 'confirmed', 'confirmed_by' => Auth::id(), 'confirmed_at' => now()]);
                return 'confirmed';
            }

            if ((int) $locked->appointment_slot_id !== (int) $slot->id) {
                return 'slot_unavailable';
            }

            if ($locked->status === 'confirmed') {
                return 'already_confirmed';
            }
            if ($locked->status !== 'pending') {
                return 'invalid_status';
            }

            $linkedRequests = DocumentRequest::where('appointment_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            $linkedRequest = $linkedRequests->first();
            if ($linkedRequests->isEmpty()) {
                // Safely connect a legacy standalone booking only when there is
                // exactly one eligible document request it could belong to.
                $documentTypes = match ($locked->document_type) {
                    'transcript' => ['tor'],
                    'tor' => ['tor', 'true_copy'],
                    default => [$locked->document_type],
                };
                $eligibleRequests = DocumentRequest::where('user_id', $locked->user_id)
                    ->whereIn('document_type', $documentTypes)
                    ->where('status', 'ready')
                    ->where(fn ($q) => $q->where(fn ($paid) => $paid->where('is_paid', true)->where('payment_status', 'verified'))->orWhere(fn ($free) => $free->where('fee', 0)->where('is_paid', false)->where('payment_status', '!=', 'verified')))
                    ->whereNull('appointment_id')
                    ->whereNull('pending_claim_appointment_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($eligibleRequests->count() === 1) {
                    $linkedRequest = $eligibleRequests->first();
                    $linkedRequest->update(['appointment_id' => $locked->id]);
                    $linkedRequests = collect([$linkedRequest]);
                }
            }
            $studentBooking = $linkedRequests->isNotEmpty()
                && ($locked->visit_type === 'submission' || User::whereKey($locked->user_id)->first()?->hasRole(['student', 'new_applicant']));
            $requestsCanBeConfirmed = $linkedRequests->every(function ($item) use ($studentBooking) {
                $requestInProgress = $studentBooking && in_array($item->status, ['submitted', 'processing'], true);
                $requestReadyAndPaid = $item->status === 'ready'
                    && $item->paymentSatisfied();
                return $requestInProgress || $requestReadyAndPaid;
            });
            if ($linkedRequests->isNotEmpty() && ! $requestsCanBeConfirmed) {
                return 'request_not_ready';
            }

            $schedule = app(AppointmentScheduleService::class);
            $isPast = $slot->date < today()->toDateString()
                || ($slot->date === today()->toDateString() && $slot->start_time <= now()->format('H:i:s'));
            $activeBookings = $slot->appointments()->occupyingCapacity()->orderBy('id')->lockForUpdate()->get()->count();
            if (($slot->status ?? 'open') !== 'open' || $isPast || $schedule->isClosed($slot->date, $slot->start_time, $slot->end_time, true)
                || $activeBookings > $slot->max_bookings) {
                return 'slot_unavailable';
            }

            if (! $linkedRequest) {
                $requestType = match ($locked->document_type) {
                    'transcript' => 'tor',
                    'tor' => 'true_copy',
                    default => $locked->document_type,
                };
                $baseFee = app(\App\Services\DocumentRequestPricing::class)->quote([['document_type' => $requestType, 'copies' => 1]])['total'];

                $linkedRequest = DocumentRequest::create([
                    'user_id' => $locked->user_id,
                    'appointment_id' => $locked->id,
                    'document_type' => $requestType,
                    'copies' => 1,
                    'purpose' => $locked->purpose,
                    'status' => 'submitted',
                    'fee' => $baseFee,
                    'payment_method' => 'walk_in',
                    'payment_status' => 'unpaid',
                ]);
                app(\App\Services\DocumentRequestPricing::class)->auditNoPayment($linkedRequest, request());
            }

            $locked->update(['status' => 'confirmed']);
            return 'confirmed';
        }, ['appointment_id' => $appointment->id]);

        if (request()->attributes->get('lifecycle_replayed')) return redirect()->route('registrar.appointments.index')->with('success', 'Appointment confirmed.');

        if ($result !== 'confirmed') {
            $message = [
                'already_confirmed' => 'This appointment is already confirmed.',
                'invalid_status' => 'Only a pending appointment can be confirmed.',
                'request_not_ready' => 'This appointment can be confirmed while the document request is being processed, or when a ready request has verified payment.',
                'slot_unavailable' => 'This appointment slot is closed, in the past, or no longer within capacity. Please arrange another slot.',
            ][$result];
            return back()->with('error', $message);
        }

        $appointment->refresh()->load(['slot', 'user']);
        if ($appointment->appointment_service_id) {
            $date = \Carbon\Carbon::parse($appointment->slot->date)->format('M d, Y');
            $time = \Carbon\Carbon::parse($appointment->slot->start_time)->format('h:i A');
            $notified = NotificationService::sendUserUpdateSafely($appointment->user, 'appointment-confirmed:'.$appointment->id,
                'Appointment confirmed', 'Your '.$appointment->service?->name.' is confirmed for '.$date.' at '.$time.'. Reference: '.$appointment->reference_number.'. '.$appointment->service?->instructions,
                'success', route('portal.advising.index', ['section' => 'appointments']), 'View appointment');
            return redirect()->route('registrar.appointments.index')->with('success', 'Appointment confirmed.'.($notified ? ' The user was notified.' : ' Notification delivery failed.'));
        }
        $confirmedRequests = DocumentRequest::where('appointment_id', $appointment->id)->get();
        $linkedRequest = $confirmedRequests->first();
        $documentSummary = $confirmedRequests->map(fn ($item) => $item->document_label . ' × ' . $item->copies)->implode(', ');
        $pickupDate = \Carbon\Carbon::parse($appointment->slot->date)->format('M d, Y');
        $pickupTime = \Carbon\Carbon::parse($appointment->slot->start_time)->format('h:i A');
        if ($linkedRequest && in_array($linkedRequest->status, ['submitted', 'processing'], true)) {
            $notificationMessage = 'Your requests for ' . $documentSummary . ' and appointment on ' . $pickupDate . ' at ' . $pickupTime . ' are confirmed. The Registrar will process your document requests. Bring a valid ID when you visit.';
            $applicantDestination = route('portal.appointments.index');
        } elseif ($linkedRequest) {
            $pickupInstructions = $confirmedRequests->every(fn ($item) => $item->paymentNotRequired())
                ? 'Bring a valid ID. No Payment Required.' : 'Bring a valid ID and your payment receipt.';
            $notificationMessage = 'Your pickup appointment for ' . $documentSummary . ' is confirmed for ' . $pickupDate . ' at ' . $pickupTime . '. '.$pickupInstructions.' After pickup, the Registrar will mark each request as released.';
            $applicantDestination = $appointment->user->hasRole('alumni')
                ? route('portal.documents.index')
                : route('portal.appointments.index');
        } else {
            $notificationMessage = 'Your appointment for ' . ucfirst($appointment->document_type) . ' has been confirmed on ' . $pickupDate . ' at ' . $pickupTime . '. Bring a valid ID.';
            $applicantDestination = route('portal.appointments.index');
        }

        if (!$appointment->user->hasAnyRole(['student', 'alumni'])) $applicantDestination = route('portal.dashboard');
        $notified = NotificationService::sendUserUpdateSafely(
            $appointment->user,
            'appointment-confirmed:'.$appointment->id,
            'Appointment Confirmed',
            $notificationMessage,
            'success',
            $applicantDestination,
            'View appointment'
        );

        $destination = $linkedRequest
            ? route('registrar.documents.index')
            : route('registrar.appointments.index');
        $nextStep = $linkedRequest && $linkedRequest->status === 'ready'
            ? ' The linked document request is ready for pickup and remains available in Document Requests to mark as released after handover.'
            : ($linkedRequest ? ' The linked document request is in Document Requests for processing and status updates.' : '');

        return redirect($destination)
            ->with('success', 'Appointment confirmed.' . $nextStep . ($notified ? ' The applicant was notified.' : ' The applicant notification could not be delivered; the failure was logged.'));
    }

    public function reject(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);
        $updated = $this->transitionConsultation($request, $appointment, 'appointment.rejected', ['pending'], [
            'status' => 'rejected', 'rejection_reason' => $data['rejection_reason'],
        ], $data);
        $this->notifyConsultation($updated, 'Appointment request rejected', 'Your appointment request was rejected. Reason: '.$data['rejection_reason'], 'danger');

        return back()->with('success', 'Appointment request rejected.');
    }

    public function checkIn(Request $request, Appointment $appointment)
    {
        $updated = $this->transitionConsultation($request, $appointment, 'appointment.checked_in', ['confirmed'], [
            'status' => 'checked_in', 'checked_in_at' => now(), 'checked_in_by' => Auth::id(),
        ], ['appointment_id' => $appointment->id], function (Appointment $locked) {
            $slot = AppointmentSlot::whereKey($locked->appointment_slot_id)->firstOrFail();
            abort_if($slot->date !== today()->toDateString(), 422, 'Check-in is available on the scheduled appointment date.');
        });
        $this->notifyConsultation($updated, 'Appointment check-in recorded', 'The Registrar recorded your arrival for '.$updated->service?->name.'.', 'info');

        return back()->with('success', 'Appointment check-in recorded.');
    }

    public function complete(Request $request, Appointment $appointment)
    {
        $updated = $this->transitionConsultation($request, $appointment, 'appointment.completed', ['checked_in'], [
            'status' => 'completed', 'completed_at' => now(), 'completed_by' => Auth::id(),
        ], ['appointment_id' => $appointment->id]);
        $this->notifyConsultation($updated, 'Appointment completed', 'Your '.$updated->service?->name.' appointment has been marked complete.', 'success');

        return back()->with('success', 'Appointment completed.');
    }

    public function markNoShow(Request $request, Appointment $appointment)
    {
        $updated = $this->transitionConsultation($request, $appointment, 'appointment.no_show', ['confirmed'], [
            'status' => 'no_show',
        ], ['appointment_id' => $appointment->id], function (Appointment $locked) {
            $slot = AppointmentSlot::whereKey($locked->appointment_slot_id)->firstOrFail();
            abort_if(\Carbon\Carbon::parse($slot->date.' '.$slot->end_time)->isFuture(), 422, 'An appointment cannot be marked no-show before its scheduled end.');
        });
        $this->notifyConsultation($updated, 'Appointment marked no-show', 'Your appointment was marked no-show after its scheduled time.', 'warning');

        return back()->with('success', 'Appointment marked no-show.');
    }

    public function saveStaffRemarks(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['staff_remarks' => ['nullable', 'string', 'max:4000']]);
        $this->transitionConsultation($request, $appointment, 'appointment.remarks_updated',
            ['pending', 'confirmed', 'checked_in', 'completed'], ['staff_remarks' => $data['staff_remarks']], $data);

        return back()->with('success', 'Staff-only remarks saved.');
    }

    private function transitionConsultation(Request $request, Appointment $appointment, string $action, array $allowedStatuses,
        array $updates, array $payload, ?callable $guard = null): Appointment
    {
        return app(\App\Services\AppointmentLifecycle::class)->run($request, $action, $appointment, [], [],
            function () use ($appointment, $allowedStatuses, $updates, $guard) {
                $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->appointment_service_id, 404);
                abort_unless(in_array($locked->status, $allowedStatuses, true), 422, 'This appointment state cannot be changed by that action.');
                if ($guard) $guard($locked);
                $locked->update($updates);

                return $locked;
            }, $payload);
    }

    private function notifyConsultation(Appointment $appointment, string $title, string $message, string $type): void
    {
        $appointment->loadMissing(['user', 'service']);
        NotificationService::sendUserUpdateSafely($appointment->user, 'appointment-state:'.$appointment->id.':'.$appointment->lifecycle_version,
            $title, $message, $type, route('portal.advising.index', ['section' => 'appointments']), 'View appointment');
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->appointment_service_id, 410, 'Historical document appointments are read-only. Use Document Requests for processing and release.');
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ]);
        $result = app(\App\Services\AppointmentCancellationService::class)
            ->cancel($appointment, Auth::user(), $request, $validated['remarks']);

        return match ($result['result']) {
            'already_cancelled' => back()->with('error', 'This appointment has already been cancelled.'),
            'invalid_status' => back()->with('error', 'Only pending or confirmed appointments can be cancelled.'),
            'verified_legacy_payment' => back()->with('error', 'This appointment has a verified payment. Resolve it with the Cashier before cancellation.'),
            default => redirect()->route('registrar.appointments.index')->with('success', 'Appointment cancelled. The linked document request and payment were handled according to their current status.'),
        };
    }

    // ── GCash Payment Verification ────────────────────────────────────────

    public function verifyPayment(AppointmentPayment $payment)
    {
        abort_if($payment->appointment?->appointment_service_id, 422, 'Consultation appointments do not have payments.');
        DB::transaction(function () use ($payment) {
            $appointment = Appointment::whereKey($payment->appointment_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = AppointmentPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            abort_if($lockedPayment->is_document_bundle, 422, 'Bundled payments must be verified by the Cashier.');
            abort_if($lockedPayment->status !== 'pending' || $lockedPayment->payment_method !== 'gcash', 422, 'Payment is not pending.');
            abort_if($appointment->status === 'cancelled', 422, 'Payment cannot be verified for a cancelled appointment.');
            abort_if(
                AppointmentPayment::where('appointment_id', $appointment->id)
                    ->where('status', 'verified')
                    ->where('id', '!=', $lockedPayment->id)
                    ->exists(),
                422,
                'A verified payment already exists for this appointment.'
            );

            $lockedPayment->update([
                'status'      => 'verified',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);
        });

        $payment = $payment->fresh();

        $notified = NotificationService::sendUserUpdateSafely(
            $payment->appointment->user,
            'appointment-payment-verified:'.$payment->id,
            'GCash Payment Verified',
            'Your GCash payment for your ' .
            ucfirst($payment->appointment->document_type) .
            ' appointment has been verified.',
            'success',
            route('portal.payments.appointment', $payment->appointment),
            'View appointment'
        );

        return redirect()->route('registrar.appointments.index')
            ->with('success', 'GCash payment verified.' . ($notified ? ' The applicant was notified.' : ' The applicant notification could not be delivered; the failure was logged.'));
    }

    public function rejectPayment(Request $request, AppointmentPayment $payment)
    {
        abort_if($payment->appointment?->appointment_service_id, 422, 'Consultation appointments do not have payments.');
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($payment, $validated) {
            Appointment::whereKey($payment->appointment_id)->lockForUpdate()->firstOrFail();
            $lockedPayment = AppointmentPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_if($lockedPayment->is_document_bundle, 422, 'Bundled payments must be reviewed by the Cashier.');
            abort_if($lockedPayment->status !== 'pending' || $lockedPayment->payment_method !== 'gcash', 422, 'Payment is not pending.');

            $lockedPayment->update([
                'status'           => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'verified_by'      => Auth::id(),
                'verified_at'      => now(),
            ]);
        });

        $payment = $payment->fresh();

        $notified = NotificationService::sendUserUpdateSafely(
            $payment->appointment->user,
            'appointment-payment-rejected:'.$payment->id,
            'GCash Payment Rejected',
            'Your GCash payment was rejected. Reason: ' . $validated['rejection_reason'] .
            '. Please resubmit with the correct details.',
            'danger',
            route('portal.payments.appointment', $payment->appointment),
            'Review payment details'
        );

        return redirect()->route('registrar.appointments.index')
            ->with('success', 'Payment rejected.' . ($notified ? ' The applicant was notified.' : ' The applicant notification could not be delivered; the failure was logged.'));
    }

    public function viewProof(Request $request, AppointmentPayment $payment)
    {
        if (! $payment->proof_of_payment || ! Storage::disk('local')->exists($payment->proof_of_payment)) {
            abort(404, 'Proof not found.');
        }

        return PrivateFilePreview::respond(
            $request,
            Storage::disk('local')->path($payment->proof_of_payment),
            'Payment proof',
            route('registrar.appointments.index'),
            basename($payment->proof_of_payment)
        );
    }
}
