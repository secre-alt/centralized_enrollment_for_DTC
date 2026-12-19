<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\Program;
use App\Models\Setting;
use App\Models\TimetableDraft;
use App\Models\TimetableResource;
use App\Services\TimetableService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TimetableController extends Controller
{
    private const CSV_COLUMNS = ['subject_id', 'instructor_id', 'room_id', 'pattern', 'minutes', 'facility', 'start', 'end'];

    public function pdf(TimetableDraft $draft)
    {
        $draft->load('program');
        $rows = collect($draft->proposals ?? []);
        $subjects = CourseSubject::whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');
        $resources = TimetableResource::whereIn('id', $rows->pluck('room_id')->merge($rows->pluck('instructor_id')))->get()->keyBy('id');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.programs.timetable-pdf', compact('draft', 'rows', 'subjects', 'resources'))
            ->setPaper('a4', 'landscape')->download('DTC_Timetable_'.$draft->id.'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(TimetableDraft $draft, TimetableService $service)
    {
        $rows = $service->locked(function () use ($draft, $service) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            $saved = collect($draft->proposals ?? [])->keyBy('subject_id');

            return $service->subjects($draft)->map(fn ($subject) => ['subject_id' => $subject->id]
                + ($saved->get($subject->id) ?? $draft->configuration['requirements'][$subject->id] ?? []))->all();
        });

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            fputcsv($output, self::CSV_COLUMNS, escape: '\\');
            foreach ($rows as $row) {
                fputcsv($output, array_map(function ($column) use ($row) {
                    $value = (string) ($row[$column] ?? '');

                    return preg_match('/^[=+@\-\t\r\n]/', $value) ? "'".$value : $value;
                }, self::CSV_COLUMNS), escape: '\\');
            }
            fclose($output);
        }, 'timetable-'.$draft->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function sample(Request $request)
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'year_level' => ['required', 'integer', 'between:1,4'],
        ]);
        $semester = ['1st' => 1, '2nd' => 2, 'Summer' => 3][Setting::get('current_semester', '')] ?? null;
        if (! $semester) {
            throw ValidationException::withMessages(['timetable' => 'Configure the current semester before downloading a timetable template.']);
        }
        $subjects = CourseSubject::where('program_id', $data['program_id'])->where('year_level', $data['year_level'])
            ->where('semester', $semester)->orderBy('id')->get(['id']);
        if ($subjects->isEmpty()) {
            throw ValidationException::withMessages(['timetable' => 'This program and year have no curriculum subjects for the configured semester. Add the curriculum first.']);
        }

        return response()->streamDownload(function () use ($subjects) {
            $output = fopen('php://output', 'w');
            fputcsv($output, self::CSV_COLUMNS, escape: '\\');
            foreach ($subjects as $subject) {
                fputcsv($output, [$subject->id, '', '', '', '', '', '', ''], escape: '\\');
            }
            fclose($output);
        }, 'timetable-sample.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function bulkImportPreview(Request $request, TimetableService $service)
    {
        $data = $request->validate([
            'csv_files' => ['required', 'array', 'min:1', 'max:16'],
            'csv_files.*' => ['required', 'file', 'max:256'],
        ]);
        foreach ($data['csv_files'] as $file) {
            if (strtolower($file->getClientOriginalExtension()) !== 'csv') {
                throw ValidationException::withMessages(['csv_files' => 'Choose timetable sample CSV files only.']);
            }
        }

        $academic = Setting::academicSettings();
        $schoolYear = trim((string) ($academic['current_school_year'] ?? ''));
        $semester = ['1st' => 1, '2nd' => 2, 'Summer' => 3][$academic['current_semester'] ?? ''] ?? null;
        if ($schoolYear === '' || ! $semester) {
            throw ValidationException::withMessages(['csv_files' => 'Configure the current academic term before importing timetables.']);
        }

        $preview = $service->locked(function () use ($data, $service, $schoolYear, $semester, $request) {
            $programs = Program::orderBy('id')->get();
            $entries = [];
            $seen = [];
            foreach ($data['csv_files'] as $file) {
                $filename = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
                if (! preg_match('/^(.+)-year-([1-4])(?:-section-([a-z]+))?-sem([1-3])$/', $filename, $parts)) {
                    throw ValidationException::withMessages(['csv_files' => basename($file->getClientOriginalName()).' must use program-year-N-semN.csv or program-year-N-section-b-semN.csv.']);
                }
                if ((int) $parts[4] !== $semester) {
                    throw ValidationException::withMessages(['csv_files' => basename($file->getClientOriginalName()).' is for a different semester than the configured current term.']);
                }
                $code = strtoupper(preg_replace('/[^a-z0-9]/i', '', $parts[1]));
                $matches = $programs->filter(fn ($program) => strtoupper(preg_replace('/[^a-z0-9]/i', '', $program->code)) === $code);
                if ($matches->count() !== 1) {
                    throw ValidationException::withMessages(['csv_files' => 'Could not identify one program for '.basename($file->getClientOriginalName()).'.']);
                }
                $program = $matches->first();
                $yearLevel = (int) $parts[2];
                $section = strtoupper($parts[3] ?? '');
                $explicitGroup = $section !== '' ? strtoupper($program->code).' '.$yearLevel.$section : null;
                if ($explicitGroup !== null && strlen($explicitGroup) > 30) {
                    throw ValidationException::withMessages(['csv_files' => 'The section name must not exceed 30 characters.']);
                }
                $key = $program->id.'-'.$yearLevel.'-'.($section ?: 'legacy');
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages(['csv_files' => 'Upload only one CSV for each program, year and section.']);
                }
                $seen[$key] = true;

                $matches = TimetableDraft::where('program_id', $program->id)->where('year_level', $yearLevel)
                    ->when($explicitGroup, fn ($query) => $query->where('group_code', $explicitGroup))
                    ->where('school_year', $schoolYear)->where('semester', $semester)->where('is_demo', false)
                    ->whereIn('status', ['draft', 'published'])->get();
                if ($matches->count() > 1) {
                    throw ValidationException::withMessages(['csv_files' => $program->code.' Year '.$yearLevel.' has multiple saved timetables. Resolve the destination before bulk importing.']);
                }
                $existing = $matches->first();
                $groupCode = $existing?->group_code ?? $explicitGroup ?? $this->bulkGroupCode($program, $yearLevel, $schoolYear, $semester);
                if (collect($entries)->contains(fn ($entry) => $entry['group_code'] === $groupCode)) {
                    throw ValidationException::withMessages(['csv_files' => 'Two CSV files target '.$groupCode.'. Upload only one file for this section.']);
                }
                $draft = $existing ?: new TimetableDraft([
                    'program_id' => $program->id, 'year_level' => $yearLevel, 'group_code' => $groupCode,
                    'capacity' => 30, 'is_demo' => false, 'school_year' => $schoolYear, 'semester' => $semester,
                    'configuration' => ['closing_hour' => 17, 'requirements' => []], 'created_by' => $request->user()->id,
                    'status' => 'draft',
                ]);
                $rows = $this->csvRowsFromFile($file);
                try {
                    Validator::make(['rows' => $rows], ['rows' => ['required', 'array', 'max:100']] + $this->rowRules())->validate();
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['csv_files' => basename($file->getClientOriginalName()).': '.collect($exception->errors())->flatten()->implode(' ')]);
                }
                $entries[] = [
                    'filename' => basename($file->getClientOriginalName()), 'program_id' => $program->id,
                    'program_code' => $program->code, 'program_name' => $program->name, 'year_level' => $yearLevel,
                    'group_code' => $groupCode, 'capacity' => $draft->capacity, 'draft_id' => $existing?->id,
                    'status' => $existing?->status ?? 'new draft', 'rows' => $rows,
                ];
            }

            $excludedOfferingIds = ClassSchedule::whereIn('timetable_draft_id', collect($entries)->pluck('draft_id')->filter()->all())
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            $resourceNames = TimetableResource::all()->keyBy(fn ($resource) => (string) $resource->id);
            foreach ($entries as &$entry) {
                $draft = $entry['draft_id'] ? TimetableDraft::findOrFail($entry['draft_id']) : new TimetableDraft([
                    'program_id' => $entry['program_id'], 'year_level' => $entry['year_level'], 'group_code' => $entry['group_code'],
                    'capacity' => $entry['capacity'], 'is_demo' => false, 'school_year' => $schoolYear, 'semester' => $semester,
                    'configuration' => ['closing_hour' => 17, 'requirements' => []], 'status' => 'draft',
                ]);
                $importIssues = collect($entry['rows'])->mapWithKeys(fn ($row) => [$row['subject_id'] => $row['_import_issue'] ?? null])->all();
                try {
                    $reviewed = $service->review($draft, $entry['rows'], $excludedOfferingIds);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(['csv_files' => $entry['filename'].': '.collect($exception->errors())->flatten()->implode(' ')]);
                }
                foreach ($reviewed as &$row) {
                    if (! empty($importIssues[$row['subject_id']])) {
                        $row['issue'] = $importIssues[$row['subject_id']];
                    }
                    $row['room_name'] = $resourceNames->get((string) ($row['room_id'] ?? ''))?->name ?? 'Unassigned';
                    $row['instructor_name'] = $resourceNames->get((string) ($row['instructor_id'] ?? ''))?->name ?? 'Unassigned';
                }
                $entry['rows'] = collect($reviewed)->sortBy('subject_id')->values()->all();
            }
            unset($entry);
            $this->markBulkConflicts($entries, $service);

            return ['school_year' => $schoolYear, 'semester' => $semester, 'actor_id' => $request->user()->id, 'expires_at' => now()->addMinutes(20)->timestamp,
                'entries' => $entries, 'token' => (string) Str::uuid()];
        });

        $request->session()->put('timetable_bulk_import', $preview);

        return redirect()->route('admin.timetables.index', ['bulk' => 1])->with('success', 'Bulk timetable preview ready. Nothing has been saved yet.');
    }

    public function bulkImportApply(Request $request, TimetableService $service)
    {
        $request->validate(['token' => ['required', 'uuid']]);
        $preview = $request->session()->get('timetable_bulk_import');
        if (! is_array($preview) || ($preview['expires_at'] ?? 0) < now()->timestamp
            || (int) ($preview['actor_id'] ?? 0) !== (int) $request->user()->id
            || ! hash_equals((string) ($preview['token'] ?? ''), $request->input('token'))) {
            throw ValidationException::withMessages(['csv_files' => 'The bulk preview expired or changed. Upload the CSV files and preview them again.']);
        }

        $saved = $service->locked(function () use ($preview, $service, $request) {
            $academic = Setting::academicSettings(true);
            $schoolYear = trim((string) ($academic['current_school_year'] ?? ''));
            $semester = ['1st' => 1, '2nd' => 2, 'Summer' => 3][$academic['current_semester'] ?? ''] ?? null;
            if ($schoolYear !== ($preview['school_year'] ?? null) || $semester !== ($preview['semester'] ?? null)) {
                throw ValidationException::withMessages(['csv_files' => 'The configured academic term changed. Preview the CSV files again.']);
            }
            $entries = $preview['entries'];
            $targets = [];
            foreach ($entries as $index => $entry) {
                if (! empty($entry['draft_id'])) {
                    $draft = TimetableDraft::whereKey($entry['draft_id'])->lockForUpdate()->firstOrFail();
                    if ((int) $draft->program_id !== (int) $entry['program_id'] || (int) $draft->year_level !== (int) $entry['year_level']
                        || $draft->group_code !== $entry['group_code']
                        || $draft->school_year !== $schoolYear || (int) $draft->semester !== $semester || $draft->is_demo
                        || ! in_array($draft->status, ['draft', 'published'], true)) {
                        throw ValidationException::withMessages(['csv_files' => 'A saved timetable changed after preview. Preview the bulk import again.']);
                    }
                } else {
                    $exists = TimetableDraft::where('program_id', $entry['program_id'])->where('year_level', $entry['year_level'])
                        ->where('group_code', $entry['group_code'])
                        ->where('school_year', $schoolYear)->where('semester', $semester)->where('is_demo', false)
                        ->whereIn('status', ['draft', 'published'])->exists();
                    if ($exists || TimetableDraft::where('school_year', $schoolYear)->where('semester', $semester)->where('group_code', $entry['group_code'])->exists()
                        || ClassSchedule::where('school_year', $schoolYear)->where('semester', $semester)->where('section_code', $entry['group_code'])->exists()) {
                        throw ValidationException::withMessages(['csv_files' => 'A timetable now uses '.$entry['group_code'].'. Preview the bulk import again.']);
                    }
                    $draft = new TimetableDraft([
                        'program_id' => $entry['program_id'], 'year_level' => $entry['year_level'], 'group_code' => $entry['group_code'],
                        'capacity' => $entry['capacity'], 'is_demo' => false, 'school_year' => $schoolYear, 'semester' => $semester,
                        'configuration' => ['closing_hour' => 17, 'requirements' => []], 'created_by' => $request->user()->id,
                        'status' => 'draft',
                    ]);
                }
                $targets[$index] = $draft;
            }

            $excludedOfferingIds = ClassSchedule::whereIn('timetable_draft_id', collect($targets)->map(fn ($draft) => $draft->id)->filter()->all())
                ->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $reviewedEntries = [];
            foreach ($entries as $index => $entry) {
                $reviewed = $service->review($targets[$index], $entry['rows'], $excludedOfferingIds);
                if (collect($reviewed)->contains(fn ($row) => ! empty($row['issue']))) {
                    throw ValidationException::withMessages(['csv_files' => $entry['filename'].' has a conflict or unresolved resource. Preview again after resolving it.']);
                }
                $reviewedEntries[$index] = $reviewed;
            }
            $this->markBulkConflicts($entries, $service);
            if (collect($entries)->flatMap(fn ($entry) => $entry['rows'])->contains(fn ($row) => ! empty($row['issue']))) {
                throw ValidationException::withMessages(['csv_files' => 'The bulk schedules conflict with each other. Change the CSV assignments and preview again.']);
            }

            foreach ($entries as $index => $entry) {
                $draft = $targets[$index];
                $rows = $reviewedEntries[$index];
                if (! $draft->exists) {
                    $draft->save();
                }
                if ($draft->status === 'published') {
                    $service->amendPublished($draft, $rows, $excludedOfferingIds);
                } else {
                    $configuration = $draft->configuration ?? [];
                    $configuration['requirements'] = collect($rows)->mapWithKeys(fn ($row) => [$row['subject_id'] => collect($row)->only(['instructor_id', 'pattern', 'minutes', 'facility'])->all()])->all();
                    $draft->update(['configuration' => $configuration, 'proposals' => $rows]);
                }
            }

            return ['drafts' => count($entries), 'published' => collect($targets)->filter(fn ($draft) => $draft->status === 'published')->count()];
        });

        $request->session()->forget('timetable_bulk_import');

        return redirect()->route('admin.timetables.index')->with('success', $saved['published'].' published timetable(s) updated; '.($saved['drafts'] - $saved['published']).' draft(s) saved. Enrolled students see updated schedules in their CORs.');
    }

    public function bulkImportCancel(Request $request)
    {
        $request->session()->forget('timetable_bulk_import');

        return redirect()->route('admin.timetables.index')->with('success', 'Bulk import preview cleared. No timetables were changed.');
    }

    public function resource(Request $request, TimetableService $service)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:timetable_resources,id'],
            'kind' => ['required', 'in:room,instructor'],
            'name' => ['required', 'string', 'max:50', 'not_regex:/^\s*TBA\s*$/i'],
            'capacity' => ['required_if:kind,room', 'nullable', 'integer', 'min:1', 'max:1000'],
            'facility' => ['required_if:kind,room', 'nullable', Rule::in(TimetableService::FACILITIES)],
            'active' => ['required', 'boolean'],
            'availability' => ['nullable', 'array:MO,TU,WE,TH,FR,SA,SU'],
            'availability.*' => ['array'],
        ]);
        $service->locked(function () use ($data) {
            $resource = ! empty($data['id']) ? TimetableResource::findOrFail($data['id']) : new TimetableResource;
            if ($resource->exists && $resource->kind !== $data['kind']) {
                throw ValidationException::withMessages(['resource' => 'A room cannot be changed into an instructor.']);
            }
            $configuration = $data['kind'] === 'room'
                ? ['active' => (bool) $data['active'], 'capacity' => $data['capacity'], 'facility' => $data['facility']]
                : ['active' => (bool) $data['active'], 'availability' => $data['availability'] ?? []];
            foreach ($configuration['availability'] ?? [] as $day => $windows) {
                $windows = array_key_exists('start', $windows) || array_key_exists('end', $windows) ? [$windows] : $windows;
                $valid = [];
                foreach ($windows as $window) {
                    if (! is_array($window) || array_diff(array_keys($window), ['start', 'end'])) {
                        throw ValidationException::withMessages(['availability' => 'Invalid availability range.']);
                    }
                    $start = $window['start'] ?? null;
                    $end = $window['end'] ?? null;
                    if (($start === null || $start === '') && ($end === null || $end === '')) continue;
                    if (! is_string($start) || ! is_string($end) || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start) || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end) || $end <= $start) {
                        throw ValidationException::withMessages(['availability' => 'Each range needs a valid start and a later end time.']);
                    }
                    $valid[] = ['start' => $start, 'end' => $end];
                }
                usort($valid, fn ($a, $b) => strcmp($a['start'], $b['start']));
                for ($i = 1; $i < count($valid); $i++) {
                    if ($valid[$i]['start'] < $valid[$i - 1]['end']) throw ValidationException::withMessages(['availability' => 'Availability ranges on the same day cannot overlap.']);
                }
                $configuration['availability'][$day] = $valid;
            }
            $name = trim($data['name']);
            if ($name === '' || TimetableResource::where('kind', $data['kind'])->where('name', $name)->where('id', '!=', $resource->id ?? 0)->exists()) {
                throw ValidationException::withMessages(['name' => 'Use a unique non-empty resource name.']);
            }
            if ($resource->exists) {
                foreach (TimetableDraft::where('status', 'published')->get() as $published) {
                    $key = $resource->kind === 'room' ? 'room_id' : 'instructor_id';
                    if (collect($published->proposals)->contains(fn ($row) => (string) ($row[$key] ?? '') === (string) $resource->id)) {
                        throw ValidationException::withMessages(['resource' => 'This resource is used by a published timetable. Keep its recorded details intact; timetable amendments are not supported yet.']);
                    }
                }
            }
            $resource->fill(['kind' => $data['kind'], 'name' => $name, 'configuration' => $configuration])->save();
        });

        return redirect()->to(route('admin.timetables.manage', ['resource_kind' => $data['kind']]).'#tt-resources')->with('success', 'Timetable resource saved.');
    }

    public function store(Request $request, TimetableService $service)
    {
        $importIssues = [];
        $request->validate(['intent' => ['sometimes', 'in:manual,demo,copy,import'], 'action' => ['sometimes', 'in:preview,create']]);
        $intent = $request->input('intent', 'manual');
        if ($intent === 'demo') {
            $request->validate(['year_level' => ['required', 'integer', 'between:1,4']]);
            $request->merge(['group_code' => 'DEMO YEAR '.$request->input('year_level'), 'capacity' => 30,
                'is_demo' => 1, 'closing_hour' => 17, 'source_id' => null]);
        } elseif ($intent === 'copy') {
            $request->validate(['source_id' => ['required', 'integer', 'exists:timetable_drafts,id']]);
            $source = TimetableDraft::findOrFail($request->input('source_id'));
            $request->merge(['program_id' => $source->program_id, 'year_level' => $source->year_level,
                'is_demo' => (int) $source->is_demo, 'closing_hour' => $source->configuration['closing_hour'] ?? 17,
                'capacity' => $request->filled('capacity') ? $request->input('capacity') : $source->capacity]);
        } elseif ($intent === 'import') {
            $request->merge(['is_demo' => $request->input('is_demo', 0), 'closing_hour' => $request->input('closing_hour', 17), 'source_id' => null]);
            $request->validate(['action' => ['required', 'in:preview,create']]);
            if ($request->input('action') === 'preview') {
                $rows = $this->csvRows($request);
                $importIssues = collect($rows)->mapWithKeys(fn ($row) => [$row['subject_id'] => $row['_import_issue'] ?? null])->all();
                $request->merge(['rows' => $rows]);
            } else {
                $request->validate(['preview_school_year' => ['required', 'string'], 'preview_semester' => ['required', 'integer'],
                    'save_token' => ['required', 'uuid']]);
            }
        }
        $data = $request->validate([
            'program_id' => ['required', 'exists:programs,id'], 'year_level' => ['required', 'integer', 'between:1,4'],
            'group_code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9 ._-]*$/'],
            'capacity' => ['required', 'integer', 'between:1,1000'], 'is_demo' => ['required', 'boolean'],
            'closing_hour' => ['required', 'integer', 'in:17,18,19'],
            'source_id' => ['nullable', 'integer', 'exists:timetable_drafts,id'],
        ]);
        if ($intent === 'import') {
            $data += $request->validate(['rows' => ['required', 'array', 'max:100']] + $this->rowRules());
        }
        $draft = $service->locked(function () use ($data, $request, $service, $intent, $importIssues) {
            if ($intent === 'import' && $request->input('action') === 'create') {
                $existing = TimetableDraft::where('created_by', $request->user()->id)
                    ->where('configuration->save_token', $request->input('save_token'))->first();
                if ($existing) {
                    return $existing;
                }
            }
            if (preg_match('/^(.+?)\s+([1-4])([A-Z]+)$/i', trim($data['group_code']), $label)) {
                $namedProgram = Program::whereRaw('UPPER(code) = ?', [strtoupper($label[1])])->first();
                if ($namedProgram && ((int) $namedProgram->id !== (int) $data['program_id'] || (int) $label[2] !== (int) $data['year_level'])) {
                    throw ValidationException::withMessages(['group_code' => 'The student group program and year must match the selected program and year level.']);
                }
            }
            $academic = Setting::academicSettings(true);
            $schoolYear = trim((string) ($academic['current_school_year'] ?? ''));
            $semester = ['1st' => 1, '2nd' => 2, 'Summer' => 3][$academic['current_semester'] ?? ''] ?? null;
            if ($schoolYear === '' || ! $semester) {
                throw ValidationException::withMessages(['timetable' => 'Configure the current academic term before creating a draft.']);
            }
            if ($intent === 'import' && $request->input('action') === 'create'
                && ($request->input('preview_school_year') !== $schoolYear || $request->integer('preview_semester') !== $semester)) {
                throw ValidationException::withMessages(['timetable' => 'The configured term changed. Preview the CSV again before saving.']);
            }
            $draft = new TimetableDraft([
                'program_id' => $data['program_id'], 'year_level' => $data['year_level'], 'group_code' => strtoupper(trim($data['group_code'])),
                'capacity' => $data['capacity'], 'is_demo' => $data['is_demo'], 'school_year' => $schoolYear, 'semester' => $semester,
                'configuration' => ['closing_hour' => $data['closing_hour'], 'requirements' => []], 'created_by' => $request->user()->id,
                'status' => 'draft',
            ]);
            $subjects = $service->subjects($draft);
            if ($subjects->isEmpty()) {
                throw ValidationException::withMessages(['timetable' => 'This program and year have no curriculum subjects for the configured semester. Add the curriculum first.']);
            }
            if ($intent === 'import' && $request->input('action') === 'preview') {
                $reviewed = $service->review($draft, $data['rows']);
                foreach ($reviewed as &$row) {
                    if (! empty($importIssues[$row['subject_id']])) {
                        $row['issue'] = $importIssues[$row['subject_id']];
                    }
                }
                $draft->proposals = collect($reviewed)->sortBy('subject_id')->values()->all();

                return $draft;
            }
            $draft->save();
            if ($intent === 'import') {
                $config = $draft->configuration;
                $config['save_token'] = $request->input('save_token');
                $config['requirements'] = collect($data['rows'])->mapWithKeys(fn ($row) => [$row['subject_id'] => collect($row)->only(['instructor_id', 'pattern', 'minutes', 'facility'])->all()])->all();
                $draft->update(['configuration' => $config, 'proposals' => $service->review($draft, $data['rows'])]);
            } elseif (! empty($data['source_id'])) {
                $source = TimetableDraft::whereKey($data['source_id'])->lockForUpdate()->firstOrFail();
                if ($source->program_id != $draft->program_id || $source->year_level != $draft->year_level
                    || $source->semester != $draft->semester || $source->is_demo !== $draft->is_demo) {
                    throw ValidationException::withMessages(['source_id' => 'Copy from the same program, year level, semester and demonstration mode.']);
                }
                $saved = collect($source->proposals ?? [])->keyBy('subject_id');
                $rows = $subjects->map(fn ($subject) => ['subject_id' => $subject->id]
                    + ($saved->get($subject->id) ?? $source->configuration['requirements'][$subject->id] ?? [])
                    + array_fill_keys(self::CSV_COLUMNS, null))->all();
                $config = $draft->configuration;
                $config['requirements'] = collect($rows)->mapWithKeys(fn ($row) => [$row['subject_id'] => collect($row)->only(['instructor_id', 'pattern', 'minutes', 'facility'])->all()])->all();
                $draft->update(['configuration' => $config, 'proposals' => $service->review($draft, $rows)]);
            } elseif ($draft->is_demo) {
                $requirements = [];
                foreach ($subjects as $subject) {
                    // Demonstration preset only; never infer live contact hours from units.
                    $requirements[$subject->id] = ['instructor_id' => 'demo-instructor', 'pattern' => 'MWF', 'minutes' => 60, 'facility' => 'classroom'];
                }
                $draft->update(['configuration' => ['closing_hour' => $data['closing_hour'], 'requirements' => $requirements]]);
                $draft->update(['proposals' => $service->generate($draft)]);
            }

            return $draft;
        });

        if (! $draft->exists) {
            return redirect()->to(route('admin.timetables.create', ['program' => $draft->program_id]).'#tt-import-preview')
                ->withInput(array_merge($data, ['intent' => 'import', 'creation_preview' => 1,
                    'save_token' => (string) Str::uuid(),
                    'preview_school_year' => $draft->school_year, 'preview_semester' => $draft->semester, 'rows' => $draft->proposals]));
        }
        if ($intent === 'import' || ! empty($data['source_id'])) {
            return $this->back($draft, 'Draft saved. Review the copied or imported assignments and resolve any flagged subjects before publishing.');
        }

        return $this->back($draft, $draft->is_demo
            ? 'Demonstration created with fictional presets. It cannot be published.'
            : 'Draft created. Enter teaching requirements, then generate suggestions.');
    }

    public function availability(Request $request, TimetableDraft $draft, TimetableService $service)
    {
        abort_unless($draft->status === 'draft', 422, 'Only drafts can be checked.');
        $data = $request->validate([
            'subject_id' => ['required', 'integer'],
            'rows' => ['required', 'array', 'max:100'],
        ] + $this->rowRules());
        $rooms = $service->locked(function () use ($draft, $service, $data) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            abort_unless($draft->status === 'draft', 422, 'Only drafts can be checked.');

            return $service->roomAvailability($draft, $data['rows'], (int) $data['subject_id']);
        });

        return response()->json(['rooms' => $rooms])->header('Cache-Control', 'private, no-store');
    }

    public function destroy(TimetableDraft $draft, TimetableService $service)
    {
        $service->locked(function () use ($draft) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            if (TimetableDraft::where('cohort_origin_id', $draft->id)->exists()
                || \App\Models\Enrollment::where('original_cohort_id', $draft->id)->exists()) {
                throw ValidationException::withMessages(['timetable' => 'This timetable identifies a recorded cohort. Preserve it and deactivate unavailable offerings instead.']);
            }
            $schedules = ClassSchedule::where('timetable_draft_id', $draft->id)->lockForUpdate()->get();
            foreach ($schedules as $schedule) {
                if ($schedule->enrollmentSelections()->exists()) {
                    $schedule->update(['is_active' => false]);
                    $schedule->update(['timetable_draft_id' => null]);
                } else {
                    $schedule->delete();
                }
            }
            $draft->delete();
        });

        return redirect()->route('admin.timetables.index')->with('success', 'Timetable deleted.');
    }

    public function destroyOffering(TimetableDraft $draft, CourseSubject $subject, TimetableService $service)
    {
        $hasEnrollments = false;
        $service->locked(function () use ($draft, $subject, &$hasEnrollments) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            abort_unless($draft->status === 'published', 404);
            $schedule = ClassSchedule::where('timetable_draft_id', $draft->id)
                ->where('course_subject_id', $subject->id)->lockForUpdate()->firstOrFail();
            $hasEnrollments = $schedule->enrollmentSelections()->exists();
            if ($hasEnrollments) {
                $schedule->update(['is_active' => false]);
            } else {
                $schedule->delete();
            }
            $proposals = collect($draft->proposals ?? [])->map(function ($row) use ($subject, $hasEnrollments) {
                if ((int) $row['subject_id'] !== $subject->id) {
                    return $row;
                }

                return $hasEnrollments
                    ? array_merge($row, ['room_id' => null, 'instructor_id' => null, 'pattern' => null, 'start' => null, 'end' => null, 'issue' => 'Unassigned. Enrolled students see TBA until this subject is reassigned.'])
                    : null;
            })->filter()->values()->all();
            $draft->update([
                'proposals' => $proposals,
                'configuration' => array_merge($draft->configuration, ['requirements' => $hasEnrollments
                    ? collect($draft->configuration['requirements'] ?? [])->put($subject->id, collect($draft->configuration['requirements'][$subject->id] ?? [])->only(['minutes', 'facility'])->all())->all()
                    : collect($draft->configuration['requirements'] ?? [])->except($subject->id)->all()]),
            ]);
        });

        return $this->back($draft, $hasEnrollments
            ? 'Offering unassigned. Enrolled students will see TBA until this subject is reassigned.'
            : 'Subject offering removed from the published timetable.');
    }

    public function updateSectionName(Request $request, TimetableDraft $draft, TimetableService $service)
    {
        $data = $request->validate([
            'group_code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9 ._-]*$/'],
            'cohort_origin_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);
        $name = strtoupper(trim($data['group_code']));

        $service->locked(function () use ($draft, $name, $data, $request) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            if (array_key_exists('cohort_origin_id', $data) && (int) $draft->cohort_origin_id !== (int) $data['cohort_origin_id']) {
                if ($draft->is_demo || TimetableDraft::where('cohort_origin_id', $draft->id)->exists()
                    || \App\Models\Enrollment::where('original_cohort_id', $draft->id)->exists()
                    || ClassSchedule::where('timetable_draft_id', $draft->id)->whereHas('enrollmentSelections')->exists()) {
                    throw ValidationException::withMessages(['cohort_origin_id' => 'Cohort links cannot change after enrollment assignment or use as a cohort origin.']);
                }
                $origin = empty($data['cohort_origin_id']) ? null : TimetableDraft::whereKey($data['cohort_origin_id'])->lockForUpdate()->first();
                if (! empty($data['cohort_origin_id']) && (! $origin || $origin->id === $draft->id
                    || $origin->cohort_origin_id || $origin->is_demo || $origin->status !== 'published'
                    || (int) $origin->program_id !== (int) $draft->program_id
                    || [$origin->school_year, (int) $origin->semester] >= [$draft->school_year, (int) $draft->semester])) {
                    throw ValidationException::withMessages(['cohort_origin_id' => 'Choose an earlier published cohort origin in this program.']);
                }
                $before = $draft->cohort_origin_id;
                if ($origin && TimetableDraft::where('cohort_origin_id', $origin->id)
                    ->where('school_year', $draft->school_year)->where('semester', $draft->semester)->whereKeyNot($draft->id)->exists()) {
                    throw ValidationException::withMessages(['cohort_origin_id' => 'This cohort already has a timetable for the selected term.']);
                }
                $draft->cohort_origin_id = $origin?->id;
                \App\Models\AuditLog::create(['user_id' => $request->user()->id, 'action' => 'timetable.cohort_linked',
                    'description' => 'Updated cohort link for timetable #'.$draft->id.'.',
                    'metadata' => ['timetable_draft_id' => $draft->id, 'previous_origin_id' => $before, 'cohort_origin_id' => $origin?->id]]);
            }
            if (! in_array($draft->status, ['draft', 'published'], true)) {
                throw ValidationException::withMessages(['group_code' => 'This timetable section cannot be renamed.']);
            }
            if (preg_match('/^(.+?)\s+([1-4])([A-Z]+)$/i', $name, $label)) {
                $namedProgram = Program::whereRaw('UPPER(code) = ?', [strtoupper($label[1])])->first();
                if ($namedProgram && ((int) $namedProgram->id !== (int) $draft->program_id || (int) $label[2] !== (int) $draft->year_level)) {
                    throw ValidationException::withMessages(['group_code' => 'The section program and year must match this timetable.']);
                }
            }
            if (TimetableDraft::where('school_year', $draft->school_year)->where('semester', $draft->semester)
                ->where('group_code', $name)->where('id', '!=', $draft->id)->exists()
                || ClassSchedule::where('school_year', $draft->school_year)->where('semester', $draft->semester)
                    ->where('section_code', $name)->where(function ($query) use ($draft) {
                        $query->whereNull('timetable_draft_id')->orWhere('timetable_draft_id', '!=', $draft->id);
                    })->exists()) {
                throw ValidationException::withMessages(['group_code' => 'Another timetable already uses this section name for the same term.']);
            }

            $draft->update(['group_code' => $name]);
            ClassSchedule::where('timetable_draft_id', $draft->id)->update(['section_code' => $name]);
        });

        return $this->back($draft, 'Section name updated. Published students’ CORs now show the new section name.');
    }

    public function update(Request $request, TimetableDraft $draft, TimetableService $service)
    {
        $preview = $request->input('action') === 'import';
        $importIssues = [];
        if ($preview) {
            $rows = $this->csvRows($request);
            $importIssues = collect($rows)->mapWithKeys(fn ($row) => [$row['subject_id'] => $row['_import_issue'] ?? null])->all();
            $request->merge(['rows' => $rows]);
        }
        $data = $request->validate([
            'action' => ['required', 'in:generate,review,publish,clear,import'],
            '_subject_index' => ['nullable', 'integer', 'between:0,99'],
            'reviewed' => ['exclude_unless:action,publish', 'required', 'accepted'],
            'confirmed' => ['exclude_unless:action,clear', 'required', 'accepted'],
            'rows' => ['exclude_if:action,clear,publish', 'required', 'array', 'max:100'],
        ] + $this->rowRules());
        $previewRows = $service->locked(function () use ($draft, $service, $data, $request, $preview, $importIssues) {
            $draft = TimetableDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            if ($draft->status === 'published' && ! in_array($data['action'], ['review', 'import'], true)) {
                throw ValidationException::withMessages(['timetable' => 'Published timetables can only be updated by reviewing a complete schedule.']);
            }
            if ($draft->status !== 'draft' && $draft->status !== 'published') {
                throw ValidationException::withMessages(['timetable' => 'This timetable cannot be edited.']);
            }
            if ($data['action'] === 'publish') {
                $service->publish($draft, $request->user()->id);

                return;
            }
            if ($data['action'] === 'clear') {
                $config = $draft->configuration;
                $config['requirements'] = collect($config['requirements'] ?? [])->map(fn ($row) => collect($row)->only(['minutes', 'facility'])->all())->all();
                $draft->update(['configuration' => $config, 'proposals' => null]);

                return;
            }
            $rows = $data['rows'];
            $ids = $service->subjects($draft)->pluck('id')->sort()->values()->all();
            $submittedIds = collect($rows)->pluck('subject_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($ids !== $submittedIds) {
                throw ValidationException::withMessages(['timetable' => 'Include every curriculum subject exactly once.']);
            }
            if ($preview) {
                $reviewed = $service->review($draft, $rows);
                foreach ($reviewed as &$row) {
                    if (! empty($importIssues[$row['subject_id']])) {
                        $row['issue'] = $importIssues[$row['subject_id']];
                    }
                }

                return collect($reviewed)->sortBy('subject_id')->values()->all();
            }
            $requirements = [];
            foreach ($rows as $row) {
                $requirements[$row['subject_id']] = collect($row)->only(['instructor_id', 'pattern', 'minutes', 'facility'])->all();
            }
            if ($draft->status === 'published') {
                return $service->amendPublished($draft, $rows);
            }
            $config = $draft->configuration;
            $config['requirements'] = $requirements;
            $draft->update(['configuration' => $config]);
            $draft->update(['proposals' => $data['action'] === 'generate' ? $service->generate($draft) : $service->review($draft, $rows)]);

            return $draft->proposals;
        });

        if ($preview) {
            return $this->back($draft, $draft->status === 'published' ? 'CSV preview ready. The saved timetable is unchanged until you select Apply CSV update.' : 'CSV preview loaded below. Review the assignments and issues, then Save draft to apply them.')
                ->withInput(['rows' => $previewRows]);
        }
        if ($data['action'] === 'clear') {
            return $this->back($draft, 'Draft assignments cleared. Subjects and group details were kept.');
        }
        $subjectIndex = $data['_subject_index'] ?? null;
        if ($data['action'] === 'review' && $subjectIndex !== null && ! empty($previewRows[$subjectIndex]['issue'])) {
            return $this->back($draft, 'Draft saved with issues. Review the subject assignment.')
                ->withInput(['rows' => $previewRows, '_subject_index' => $subjectIndex]);
        }

        return $this->back($draft, $draft->status === 'published' ? 'Published timetable updated. Students can access the revised schedule in their COR.' : ($data['action'] === 'publish' ? 'Timetable published. Eligible new enrollments can use this group for automatic section assignment. Existing holds still need Registrar assignment.' : 'Draft saved. Review the assignments and unresolved items.'));
    }

    private function csvRows(Request $request): array
    {
        $request->validate(['csv' => ['required', 'file', 'max:256']]);
        return $this->csvRowsFromFile($request->file('csv'));
    }

    private function csvRowsFromFile(UploadedFile $uploaded): array
    {
        $file = fopen($uploaded->getRealPath(), 'r');
        if ($file === false) {
            throw ValidationException::withMessages(['csv' => 'The uploaded CSV could not be read.']);
        }
        try {
            $header = fgetcsv($file, escape: '\\');
            if ($header) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            if ($header !== self::CSV_COLUMNS) {
                throw ValidationException::withMessages(['csv' => 'Use the exported CSV template without changing its column headings.']);
            }
            $rows = [];
            $resources = TimetableResource::all();
            while (($values = fgetcsv($file, escape: '\\')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                if (count($values) !== count($header) || count($rows) >= 100) {
                    throw ValidationException::withMessages(['csv' => 'CSV rows must contain all eight columns, with at most 100 subjects.']);
                }
                $row = array_combine($header, array_map(fn ($value) => trim((string) $value) === '' ? null : trim((string) $value), $values));
                foreach (['instructor_id' => 'instructor', 'room_id' => 'room'] as $column => $kind) {
                    $value = $row[$column];
                    if ($value === null || ($kind === 'room' && $value === 'demo-room') || ($kind === 'instructor' && $value === 'demo-instructor')) {
                        continue;
                    }
                    $resource = $resources->first(fn ($candidate) => $candidate->kind === $kind && (string) $candidate->id === $value);
                    if (! $resource) {
                        $matches = $resources->filter(
                            fn ($candidate) => $candidate->kind === $kind && mb_strtoupper(trim($candidate->name)) === mb_strtoupper($value)
                        );
                        $resource = $matches->count() === 1 ? $matches->first() : null;
                        if ($matches->count() > 1) {
                            $row['_import_issue'] = trim(($row['_import_issue'] ?? '').' More than one '.$kind.' matches “'.$value.'”. Choose the correct resource in the draft.');
                        } elseif (! $resource) {
                            $row['_import_issue'] = trim(($row['_import_issue'] ?? '').' No '.$kind.' matches “'.$value.'”. Choose an active resource in the draft.');
                        }
                    }
                    $row[$column] = $resource ? (string) $resource->id : null;
                }
                $rows[] = $row;
            }
        } finally {
            fclose($file);
        }

        return $rows;
    }

    private function bulkGroupCode(Program $program, int $yearLevel, string $schoolYear, int $semester): string
    {
        foreach (range('A', 'Z') as $suffix) {
            $groupCode = strtoupper($program->code).' '.$yearLevel.$suffix;
            $draftExists = TimetableDraft::where('school_year', $schoolYear)->where('semester', $semester)
                ->where('group_code', $groupCode)->exists();
            $offeringExists = ClassSchedule::where('school_year', $schoolYear)->where('semester', $semester)
                ->where('section_code', $groupCode)->exists();
            if (! $draftExists && ! $offeringExists) {
                return $groupCode;
            }
        }

        throw ValidationException::withMessages(['csv_files' => $program->code.' Year '.$yearLevel.' has no unused section code for this term.']);
    }

    private function markBulkConflicts(array &$entries, TimetableService $service): void
    {
        $rows = [];
        foreach ($entries as $entryIndex => $entry) {
            foreach ($entry['rows'] as $rowIndex => $row) {
                $rows[] = [$entryIndex, $rowIndex, $entry, $row];
            }
        }
        for ($i = 0; $i < count($rows); $i++) {
            [$leftEntryIndex, $leftRowIndex, $leftEntry, $left] = $rows[$i];
            $leftDays = $service->days($left['pattern'] ?? '');
            if (! $leftDays || empty($left['start']) || empty($left['end'])) {
                continue;
            }
            for ($j = $i + 1; $j < count($rows); $j++) {
                [$rightEntryIndex, $rightRowIndex, $rightEntry, $right] = $rows[$j];
                $shared = (! empty($left['room_id']) && (string) $left['room_id'] === (string) ($right['room_id'] ?? ''))
                    || (! empty($left['instructor_id']) && (string) $left['instructor_id'] === (string) ($right['instructor_id'] ?? ''))
                    || ((int) $leftEntry['program_id'] === (int) $rightEntry['program_id'] && $leftEntry['group_code'] === $rightEntry['group_code']);
                $rightDays = $service->days($right['pattern'] ?? '');
                if (! $shared || ! $rightDays || ! array_intersect($leftDays, $rightDays)
                    || empty($right['start']) || empty($right['end'])
                    || $left['start'] >= $right['end'] || $left['end'] <= $right['start']) {
                    continue;
                }
                $leftMessage = 'Overlaps '.$rightEntry['program_code'].' '.$right['subject_code'].' ('.$rightEntry['filename'].').';
                $rightMessage = 'Overlaps '.$leftEntry['program_code'].' '.$left['subject_code'].' ('.$leftEntry['filename'].').';
                $entries[$leftEntryIndex]['rows'][$leftRowIndex]['issue'] = trim(($entries[$leftEntryIndex]['rows'][$leftRowIndex]['issue'] ?? '').' '.$leftMessage);
                $entries[$rightEntryIndex]['rows'][$rightRowIndex]['issue'] = trim(($entries[$rightEntryIndex]['rows'][$rightRowIndex]['issue'] ?? '').' '.$rightMessage);
            }
        }
    }

    private function rowRules(): array
    {
        return [
            'rows.*.subject_id' => ['required', 'integer'],
            'rows.*.instructor_id' => ['nullable', 'string', 'max:50'],
            'rows.*.room_id' => ['nullable', 'string', 'max:50'],
            'rows.*.pattern' => ['nullable', Rule::in(TimetableService::PATTERNS)],
            'rows.*.minutes' => ['nullable', 'integer', 'between:30,480', 'multiple_of:30'],
            'rows.*.facility' => ['nullable', Rule::in(TimetableService::FACILITIES)],
            'rows.*.start' => ['nullable', 'date_format:H:i'], 'rows.*.end' => ['nullable', 'date_format:H:i'],
        ];
    }

    private function back(TimetableDraft $draft, string $message)
    {
        return redirect()->to(route('admin.timetables.index', ['program' => $draft->program_id, 'timetable' => $draft->id]).'#tt-selected')->with('success', $message);
    }
}
