<div class="tt-workspace" id="timetable-workspace">
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if(!request()->routeIs('admin.timetables.create', 'admin.timetables.manage') && !old('intent') && !$timetableDraft)
    @if(request()->routeIs('admin.timetables.index'))
        <section class="card tt-card" aria-labelledby="tt-bulk-import-heading">
            <div class="card-header"><h2 id="tt-bulk-import-heading" class="tt-card-title">Bulk import timetables</h2></div>
            <div class="card-body">
                <p class="tt-help">Select up to 16 sample CSVs together. Use program-year-N-section-b-semN.csv to target a specific section. Existing sections are previewed as updates; missing sections will be created as drafts. Files without a section suffix require an unambiguous program/year destination. Nothing changes until you apply a clean preview.</p>
                <form method="POST" action="{{ route('admin.timetables.bulk-import.preview') }}" enctype="multipart/form-data" class="tt-bulk-import-form">
                    @csrf
                    <label for="tt-bulk-csv">Timetable sample CSV files<input id="tt-bulk-csv" class="form-control" type="file" name="csv_files[]" accept=".csv,text/csv" multiple required></label>
                    <p class="tt-help">Select the files in <code>docs/timetable-import-samples</code>. Use the configured term's sample files and keep their filenames unchanged.</p>
                    <div class="tt-actions"><button type="submit" class="dtc-btn dtc-btn-primary">Preview bulk import</button></div>
                </form>
                @if(is_array($bulkTimetablePreview) && !empty($bulkTimetablePreview['entries']))
                    @php
                        $bulkEntries = collect($bulkTimetablePreview['entries']);
                        $bulkIssues = $bulkEntries->sum(fn ($entry) => collect($entry['rows'])->filter(fn ($row) => !empty($row['issue']))->count());
                        $bulkPublished = $bulkEntries->where('status', 'published')->count();
                        $bulkDrafts = $bulkEntries->count() - $bulkPublished;
                        $bulkExpired = ($bulkTimetablePreview['expires_at'] ?? 0) < now()->timestamp;
                    @endphp
                    <section class="tt-saved-summary mt-4" aria-labelledby="tt-bulk-preview-heading">
                        <h3 id="tt-bulk-preview-heading">Bulk CSV preview</h3>
                        @if($bulkExpired)
                            <p class="tt-issue" role="alert">This preview expired. Upload the files and preview again before applying.</p>
                        @else
                            <p class="tt-help">{{ $bulkEntries->count() }} timetable files · {{ $bulkPublished }} published update(s) · {{ $bulkDrafts }} draft(s) · {{ $bulkIssues }} subject(s) need attention. Preview expires in 20 minutes.</p>
                            <p class="tt-help">No schedules have changed. Applying updates published timetables and enrolled students’ CORs; new timetables are saved as drafts.</p>
                        @endif
                        <div class="tt-bulk-preview-list">
                            @foreach($bulkEntries as $entry)
                                @php $fileIssues = collect($entry['rows'])->filter(fn ($row) => !empty($row['issue']))->count(); @endphp
                                <details class="tt-section" @if($fileIssues) open @endif>
                                    <summary>{{ $entry['program_code'] }} · Year {{ $entry['year_level'] }} · {{ $entry['group_code'] }} · {{ $entry['status'] === 'published' ? 'Published update' : ($entry['status'] === 'draft' ? 'Draft update' : 'New draft') }} · {{ $fileIssues }} issue(s)</summary>
                                    <p class="tt-help">{{ $entry['filename'] }} · {{ count($entry['rows']) }} subjects · Capacity {{ $entry['capacity'] }}</p>
                                    <div class="tt-table-wrap" role="region" aria-label="{{ $entry['filename'] }} preview" tabindex="0">
                                        <table class="tt-table"><thead><tr><th scope="col">Subject</th><th scope="col">Days / time</th><th scope="col">Room</th><th scope="col">Instructor</th><th scope="col">Review</th></tr></thead><tbody>
                                            @foreach($entry['rows'] as $row)
                                                <tr><th scope="row">{{ $row['subject_code'] ?? $row['subject_id'] }}</th><td>{{ $row['pattern'] ?? 'TBA' }}<br>{{ $row['start'] ?? 'TBA' }}–{{ $row['end'] ?? 'TBA' }}</td><td>{{ $row['room_name'] ?? 'Unassigned' }}</td><td>{{ $row['instructor_name'] ?? 'Unassigned' }}</td><td>@if(!empty($row['issue']))<span class="tt-issue">{{ $row['issue'] }}</span>@else<span>Ready for review</span>@endif</td></tr>
                                            @endforeach
                                        </tbody></table>
                                    </div>
                                </details>
                            @endforeach
                        </div>
                        <div class="tt-actions d-flex flex-wrap u-gap-8 mt-3">
                            @if(!$bulkExpired && !$bulkIssues)
                                <form id="tt-bulk-apply-form" method="POST" action="{{ route('admin.timetables.bulk-import.apply') }}">
                                    @csrf<input type="hidden" name="token" value="{{ $bulkTimetablePreview['token'] }}">
                                    <button type="submit" class="dtc-btn dtc-btn-primary" data-dtc-confirm data-dtc-confirm-title="Apply bulk timetable import?" data-dtc-confirm-message="This will update {{ $bulkPublished }} published timetable(s) and their enrolled students’ CORs, and save {{ $bulkDrafts }} draft(s)." data-dtc-confirm-ok="Apply import" data-dtc-confirm-tone="warning" data-dtc-confirm-form="#tt-bulk-apply-form">Apply bulk import</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.timetables.bulk-import.cancel') }}">@csrf @method('DELETE')<button type="submit" class="dtc-btn dtc-btn-secondary">Clear preview</button></form>
                        </div>
                    </section>
                @endif
            </div>
        </section>
    @endif
    @php $ttFilterCount = collect(['tt_program', 'tt_status'])->filter(fn ($key) => request()->filled($key))->count(); @endphp
            <form method="GET" action="{{ route('admin.timetables.index') }}#timetable-workspace" class="dtc-fl dtc-fl-expanded tt-saved-filters" aria-label="Search and filter saved timetables">
                @if(request()->filled('program'))<input type="hidden" name="program" value="{{ request('program') }}">@endif
                @if($timetableDraft)<input type="hidden" name="timetable" value="{{ $timetableDraft->id }}">@endif
                <div class="dtc-fl-toolbar">
                    <div class="dtc-pay-search dtc-fl-search"><i data-lucide="search" class="dtc-pay-search-icon" aria-hidden="true"></i><input type="search" name="tt_search" class="dtc-pay-search-input" value="{{ request('tt_search') }}" maxlength="100" placeholder="Search groups" aria-label="Search saved timetable groups"></div>
                    <button type="button" class="dtc-fl-toggle {{ $ttFilterCount ? 'has-filters' : '' }}" data-toggle="collapse" data-target="#timetableFilters" aria-expanded="{{ $ttFilterCount ? 'true' : 'false' }}" aria-controls="timetableFilters"><i data-lucide="sliders-horizontal" aria-hidden="true"></i><span>Filters</span>@if($ttFilterCount)<span class="dtc-fl-count">{{ $ttFilterCount }}</span>@endif</button>
                    <button type="submit" class="sr-only">Search timetables</button>
                </div>
                <div class="collapse {{ $ttFilterCount ? 'show' : '' }}" id="timetableFilters"><div class="dtc-fl-panel">
                    <div class="dtc-fl-field"><label for="tt-filter-program">Program</label><select id="tt-filter-program" class="form-control" name="tt_program"><option value="">All programs</option>@foreach($hostingPrograms as $choice)<option value="{{ $choice->id }}" @selected((string)request('tt_program') === (string)$choice->id)>{{ $choice->name }}</option>@endforeach</select></div>
                    <div class="dtc-fl-field"><label for="tt-filter-status">Status</label><select id="tt-filter-status" class="form-control" name="tt_status"><option value="">All statuses</option>@foreach(['draft' => 'Draft', 'published' => 'Published', 'demonstration' => 'Demonstration'] as $value => $label)<option value="{{ $value }}" @selected(request('tt_status') === $value)>{{ $label }}</option>@endforeach</select></div>
                    <div class="dtc-fl-actions"><button class="btn btn-primary" type="submit">Apply</button><a class="dtc-fl-clear" href="{{ route('admin.timetables.index', array_filter(['program' => request('program'), 'timetable' => $timetableDraft?->id])) }}#timetable-workspace">Reset</a></div>
                </div></div>
            </form>
    <section class="card tt-card" aria-labelledby="tt-saved-heading">
        <div class="card-header d-flex justify-content-between align-items-center"><h2 id="tt-saved-heading" class="tt-card-title">Saved timetables</h2><span class="u-text-secondary-sm">{{ $timetableDrafts->total() }} total</span></div>
        <div class="card-body p-0">
            <div class="table-responsive" role="region" aria-label="Saved timetables" tabindex="0">
                <table class="table dtc-table mb-0 dtc-mobile-records tt-record-table"><thead><tr><th scope="col">Program</th><th scope="col">Student group</th><th scope="col">Academic term</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
                @forelse($timetableDrafts as $saved)
                    <tr><td data-mobile-label="Program">{{ $saved->program->code }}</td><td data-mobile-label="Student group">{{ $saved->group_code }}</td><td data-mobile-label="Academic term">{{ $saved->school_year }} · Semester {{ $saved->semester }}</td><td data-mobile-label="Status"><x-dtc.status-badge :status="$saved->is_demo ? 'Demonstration' : ucfirst($saved->status)" :variant="$saved->is_demo ? 'neutral' : ($saved->status === 'published' ? 'success' : 'warning')" /></td><td data-mobile-label="Actions"><div class="d-flex flex-wrap u-gap-8"><a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.index', ['program'=>$saved->program_id, 'timetable'=>$saved->id]) }}#tt-selected">{{ $saved->status === 'published' ? 'Edit' : 'Continue editing' }}<span class="sr-only"> {{ $saved->group_code }}</span></a><form id="delete-timetable-{{ $saved->id }}" method="POST" action="{{ route('admin.timetables.destroy', $saved) }}">@csrf @method('DELETE')<button type="submit" class="dtc-btn dtc-btn-secondary" aria-label="Delete {{ $saved->group_code }} timetable" data-dtc-confirm data-dtc-confirm-title="Delete timetable?" data-dtc-confirm-message="{{ $saved->group_code }} will be removed. Unassigned offerings will be deleted; enrolled students keep their enrollment and see TBA for inactive offerings." data-dtc-confirm-ok="Delete" data-dtc-confirm-tone="danger" data-dtc-confirm-form="#delete-timetable-{{ $saved->id }}">Delete<span class="sr-only"> {{ $saved->group_code }}</span></button></form></div></td></tr>
                @empty
                    <tr><td colspan="5" class="text-center">No matching timetables.</td></tr>
                @endforelse
                </tbody></table>
            </div>
            @if($timetableDrafts->hasPages())<div class="card-footer">{{ $timetableDrafts->links('pagination::bootstrap-4') }}</div>@endif
        </div>
    </section>
    @endif
    @if(request()->routeIs('admin.timetables.create') || old('intent'))
    <section id="tt-create" class="card tt-card tt-create-section" aria-labelledby="tt-create-heading">
        <div class="card-header"><h2 id="tt-create-heading" class="tt-card-title">Choose how to start</h2></div>
        <div class="card-body">
        <p class="tt-help">Drafts do not reserve seats or create enrollment offerings. After creating a draft, add or review the schedule before publishing.</p>
        @include('admin.programs.partials.timetable-start')



        </div>
    </section>
    @endif
    @if(request()->routeIs('admin.timetables.manage'))
    <div id="tt-resources">
            <p class="tt-help">Rooms are shared across programs. Use one consistent room name and one record per instructor. Resources used by published timetables are protected from changes.</p>
            <div class="tt-resource-tabs u-gap-8" aria-label="Resource categories">
                <a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.manage', ['resource_kind' => 'room']) }}" @if($resourceKind === 'room') aria-current="page" @endif>Rooms ({{ $timetableResources->where('kind', 'room')->count() }})</a>
                <a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.manage', ['resource_kind' => 'instructor']) }}" @if($resourceKind === 'instructor') aria-current="page" @endif>Instructors ({{ $timetableResources->where('kind', 'instructor')->count() }})</a>
            </div>
            @php $resourceFilterCount = (int) request()->filled('resource_status') + (int) ($resourceKind === 'room' && request()->filled('resource_facility')); @endphp
            <form class="dtc-fl dtc-fl-expanded tt-resource-filters" method="GET" action="{{ route('admin.timetables.manage') }}" aria-label="Search and filter {{ $resourceKind === 'room' ? 'rooms' : 'instructors' }}">
                <input type="hidden" name="resource_kind" value="{{ $resourceKind }}">
                <div class="dtc-fl-toolbar"><div class="dtc-pay-search dtc-fl-search"><i data-lucide="search" class="dtc-pay-search-icon" aria-hidden="true"></i><input type="search" name="resource_search" class="dtc-pay-search-input" maxlength="100" value="{{ request('resource_search') }}" placeholder="Search {{ $resourceKind === 'room' ? 'rooms' : 'instructors' }}" aria-label="Search {{ $resourceKind === 'room' ? 'rooms' : 'instructors' }}"></div><button type="button" class="dtc-fl-toggle {{ $resourceFilterCount ? 'has-filters' : '' }}" data-toggle="collapse" data-target="#resourceFilters" aria-expanded="{{ $resourceFilterCount ? 'true' : 'false' }}" aria-controls="resourceFilters"><i data-lucide="sliders-horizontal" aria-hidden="true"></i><span>Filters</span>@if($resourceFilterCount)<span class="dtc-fl-count">{{ $resourceFilterCount }}</span>@endif</button><button type="submit" class="sr-only">Search resources</button></div>
                <div class="collapse {{ $resourceFilterCount ? 'show' : '' }}" id="resourceFilters"><div class="dtc-fl-panel">
                    <div class="dtc-fl-field"><label for="tt-resource-status">Status</label><select id="tt-resource-status" name="resource_status" class="form-control"><option value="">All statuses</option><option value="active" @selected(request('resource_status') === 'active')>Active</option><option value="inactive" @selected(request('resource_status') === 'inactive')>Inactive</option></select></div>
                    @if($resourceKind === 'room')<div class="dtc-fl-field"><label for="tt-resource-facility">Facility</label><select id="tt-resource-facility" name="resource_facility" class="form-control"><option value="">All facilities</option>@foreach(\App\Services\TimetableService::FACILITIES as $facility)<option value="{{ $facility }}" @selected(request('resource_facility') === $facility)>{{ ucwords(str_replace('_', ' ', $facility)) }}</option>@endforeach</select></div>@endif
                    <div class="dtc-fl-actions"><button class="btn btn-primary" type="submit">Apply</button><a class="dtc-fl-clear" href="{{ route('admin.timetables.manage', ['resource_kind' => $resourceKind]) }}">Reset</a></div>
                </div></div>
            </form>
            <section class="card tt-card tt-resource-group" data-kind="{{ $resourceKind }}" aria-labelledby="tt-resource-title">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap u-gap-8"><div><h2 id="tt-resource-title" class="tt-card-title">{{ $resourceKind === 'room' ? 'Rooms' : 'Instructors' }}</h2><span class="u-text-secondary-sm">{{ $resourceResults->total() }} total</span></div><button type="button" class="dtc-btn dtc-btn-secondary" data-toggle="modal" data-target="#tt-resource-new"><i data-lucide="plus" aria-hidden="true"></i> Add {{ $resourceKind }}</button></div>
                <div class="card-body">
                <div class="modal fade" id="tt-resource-new" tabindex="-1" role="dialog" aria-labelledby="tt-resource-new-title" aria-hidden="true" @if($errors->any() && old('kind') === $resourceKind && !old('id')) data-reopen-resource @endif><div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="tt-resource-new-title">Add {{ $resourceKind }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">@include('admin.programs.partials.timetable-resource', ['resource' => null])</div></div></div></div>
                <div class="tt-resource-head {{ $resourceKind === 'instructor' ? 'tt-instructor-head' : '' }}" aria-hidden="true"><span>{{ $resourceKind === 'room' ? 'Room' : 'Instructor' }}</span>@if($resourceKind === 'room')<span>Facility</span><span>Capacity</span>@endif<span>Status</span><span>Actions</span></div>
                @forelse($resourceResults as $resource)
                    @php $resourceLocked = in_array((string) $resource->id, $lockedTimetableResources, true); @endphp
                    <div class="tt-resource tt-resource-record" data-resource-name="{{ $resource->name }}"><div class="tt-resource-row"><strong>{{ $resource->name }}</strong>@if($resourceKind === 'room')<span data-label="Facility">{{ ucwords(str_replace('_', ' ', $resource->configuration['facility'] ?? 'Not set')) }}</span><span data-label="Capacity">{{ $resource->configuration['capacity'] ?? '—' }} seats</span>@endif<span data-label="Status"><x-dtc.status-badge :status="($resource->configuration['active'] ?? false) ? 'Active' : 'Inactive'" :variant="($resource->configuration['active'] ?? false) ? 'success' : 'neutral'" /></span><button type="button" class="dtc-icon-btn tt-resource-action" data-toggle="modal" data-target="#tt-resource-{{ $resource->id }}" aria-label="{{ $resourceLocked ? 'View' : 'Edit' }} {{ $resource->name }}" title="{{ $resourceLocked ? 'View' : 'Edit' }} {{ $resource->name }}"><i data-lucide="{{ $resourceLocked ? 'eye' : 'pencil' }}" aria-hidden="true"></i></button></div></div>
                    <div class="modal fade" id="tt-resource-{{ $resource->id }}" tabindex="-1" role="dialog" aria-labelledby="tt-resource-title-{{ $resource->id }}" aria-hidden="true" @if($errors->any() && old('kind') === $resourceKind && (string) old('id') === (string) $resource->id) data-reopen-resource @endif><div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="tt-resource-title-{{ $resource->id }}">{{ $resourceLocked ? 'View' : 'Edit' }} {{ $resourceKind }}: {{ $resource->name }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">@include('admin.programs.partials.timetable-resource')</div></div></div></div>
                @empty <p class="tt-help">No matching resources.</p> @endforelse
                @if($resourceResults->hasPages()){{ $resourceResults->links('pagination::bootstrap-4') }}@endif
                </div>
            </section>
    </div>
    @endif
    @if($timetableDraft && !request()->routeIs('admin.timetables.create', 'admin.timetables.manage'))
    <section id="tt-selected" class="card tt-card" aria-label="Selected timetable">
        <div class="card-body">
        @if($timetableDraft)
            @php
                $draft = $timetableDraft;
                $proposalRows = collect($draft->proposals ?? [])->keyBy('subject_id');
                $resourceChoices = collect($timetableChoices);
                $unresolved = $timetableSubjects->filter(fn($subject) => !$proposalRows->has($subject->id) || !empty($proposalRows->get($subject->id)['issue']))->count();
                $canPublish = $timetableSubjects->isNotEmpty() && $unresolved === 0;
            @endphp
            <div class="tt-draft-heading"><div><h5>{{ $draft->group_code }} <x-dtc.status-badge :status="$draft->is_demo ? 'Demonstration only' : ucfirst($draft->status)" :variant="$draft->is_demo ? 'neutral' : ($draft->status === 'published' ? 'success' : 'warning')" /></h5><p class="tt-help mb-0">{{ $draft->program->name }} · Year {{ $draft->year_level }} · {{ $draft->school_year }} · Semester {{ $draft->semester }} · {{ $draft->capacity }} students</p></div></div>
            @if(in_array($draft->status, ['draft', 'published'], true))
                <details class="tt-section tt-section-name-editor mt-3"><summary>Edit section name</summary><form method="POST" action="{{ route('admin.timetables.section-name', $draft) }}" class="tt-section-name-form">@csrf @method('PATCH')<label for="tt-section-name">Section name<input id="tt-section-name" class="form-control" type="text" name="group_code" value="{{ old('group_code', $draft->group_code) }}" maxlength="30" pattern="[A-Za-z0-9][A-Za-z0-9 ._-]*" required aria-describedby="tt-section-name-help{{ $errors->has('group_code') ? ' tt-section-name-error' : '' }}">@error('group_code')<span id="tt-section-name-error" class="tt-issue" role="alert">{{ $message }}</span>@enderror</label><p id="tt-section-name-help" class="tt-section-name-help">Use the same program and year as this timetable. Saving a published section name also updates enrolled students’ CORs.</p><button type="submit" class="dtc-btn dtc-btn-primary">Save section name</button></form></details>
                @if(!$draft->is_demo)
                    <details class="tt-section mt-3">
                        <summary>Cohort continuity</summary>
                        <form method="POST" action="{{ route('admin.timetables.section-name', $draft) }}" class="p-3">
                            @csrf @method('PATCH')
                            <input type="hidden" name="group_code" value="{{ $draft->group_code }}">
                            <label for="tt-cohort-origin">Original cohort</label>
                            <select id="tt-cohort-origin" name="cohort_origin_id" class="form-control" aria-describedby="tt-cohort-help">
                                <option value="">This timetable starts a new cohort</option>
                                @foreach(\App\Models\TimetableDraft::where('program_id', $draft->program_id)->where('status', 'published')->where('is_demo', false)->whereNull('cohort_origin_id')->where('id', '!=', $draft->id)->orderBy('school_year')->orderBy('id')->get() as $origin)
                                    <option value="{{ $origin->id }}" @selected((string) old('cohort_origin_id', $draft->cohort_origin_id) === (string) $origin->id)>{{ $origin->group_code }} · {{ $origin->school_year }} · Semester {{ $origin->semester }}</option>
                                @endforeach
                            </select>
                            <p id="tt-cohort-help">Link to the cohort's first published timetable before assigning students. Matching section letters alone do not identify the same batch. Links are preserved after assignment.</p>
                            @error('cohort_origin_id')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                            <button class="dtc-btn dtc-btn-primary" type="submit">Save cohort link</button>
                        </form>
                    </details>
                @endif
            @endif
            @if($draft->status !== 'published')<p class="tt-notice" role="status">@if($unresolved) {{ $unresolved }} {{ $unresolved === 1 ? 'subject needs' : 'subjects need' }} attention. Update the assignments below and save the draft. @else All subjects are placed. Review the saved schedule{{ $draft->is_demo ? '; demonstrations cannot be published.' : ' before publishing.' }} @endif</p>@endif
            @if($draft->is_demo)<p class="tt-notice">Demonstration data. The room, instructor, availability and meeting requirements below are fictional presets and cannot become live offerings.</p>@endif
            <details class="tt-section {{ $draft->status === 'published' ? 'tt-published-section' : '' }}" @if($draft->status === 'published' && old('rows') !== null) open @endif>
                <summary>{{ $draft->status === 'published' ? 'Export and update timetable' : 'CSV and draft tools' }}</summary>
                @if($draft->status === 'published')
                    <div class="tt-published-intro"><p class="tt-help">Export the saved assignments as a CSV template for Excel. Keep the column headings and subject IDs unchanged. Use the instructor and room IDs shown in the editor. Days use MWF, TTH or a single-day code; times use HH:MM (24-hour format).</p><div class="tt-actions"><a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.export', $draft) }}">Export CSV</a><a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.pdf', $draft) }}">Download PDF</a></div></div>
                @else
                    <p class="tt-help">Export the saved assignments as a CSV template for Excel. Keep the column headings and subject IDs unchanged. Use the instructor and room IDs shown in the editor. Days use MWF, TTH or a single-day code; times use HH:MM (24-hour format).</p>
                    <div class="tt-actions"><a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.export', $draft) }}">Export CSV</a><a class="dtc-btn dtc-btn-secondary" href="{{ route('admin.timetables.pdf', $draft) }}">Download PDF</a></div>
                @endif
                @if(in_array($draft->status, ['draft', 'published'], true))
                    <form method="POST" action="{{ route('admin.timetables.update', $draft) }}" enctype="multipart/form-data" class="mt-3 {{ $draft->status === 'published' ? 'tt-published-import' : '' }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="action" value="import">
                        <label for="tt-csv">Import CSV preview<input id="tt-csv" class="form-control" type="file" name="csv" accept=".csv,text/csv" aria-describedby="tt-csv-help" required></label>
                        <p id="tt-csv-help" class="tt-help">{{ $draft->status === 'published' ? 'Keep the subject IDs unchanged. The reviewed update changes days, times, room and instructor on enrolled students’ CORs.' : 'Preview replaces unsaved editor values. Nothing is saved until you choose Save draft.' }} Maximum file size: 256 KB; include every subject exactly once.</p>
                        <div class="tt-actions"><button class="dtc-btn dtc-btn-secondary" type="submit">Preview CSV</button></div>
                    </form>
                    @if($draft->status === 'published' && old('rows') !== null)
                        @php $importPreviewRows = collect(old('rows'))->keyBy('subject_id'); $importPreviewHasIssues = $importPreviewRows->contains(fn ($row) => !empty($row['issue'])); @endphp
                        <section class="tt-import-review" aria-labelledby="tt-import-review-title">
                            <h3 id="tt-import-review-title">CSV preview ready</h3>
                            <p class="tt-help">This preview has not changed the saved timetable yet. Review the complete schedule, then apply it. A successful update appears in enrolled students’ CORs.@if($importPreviewHasIssues) Resolve every flagged subject with its pencil action before applying the update.@endif</p>
                            <div class="tt-table-wrap" role="region" aria-label="CSV schedule preview" tabindex="0">
                                <table class="tt-table"><thead><tr><th>Subject</th><th>Days / time</th><th>Room</th><th>Instructor</th><th>Review</th></tr></thead><tbody>
                                @foreach($timetableSubjects as $subject)
                                    @php $previewRow = $importPreviewRows->get($subject->id, []); @endphp
                                    <tr><th scope="row">{{ $subject->subject_code }}</th><td>{{ $previewRow['pattern'] ?? 'TBA' }} {{ $previewRow['start'] ?? '' }}–{{ $previewRow['end'] ?? '' }}</td><td>{{ $resourceChoices->firstWhere('id', $previewRow['room_id'] ?? null)['name'] ?? 'Unassigned' }}</td><td>{{ $resourceChoices->firstWhere('id', $previewRow['instructor_id'] ?? null)['name'] ?? 'Unassigned' }}</td><td>{{ $previewRow['issue'] ?? 'Ready for full review' }}</td></tr>
                                @endforeach
                                </tbody></table>
                            </div>
                            <form method="POST" action="{{ route('admin.timetables.update', $draft) }}" class="tt-import-apply">
                                @csrf @method('PUT')<input type="hidden" name="action" value="review">
                                @foreach(old('rows') as $rowIndex => $previewRow)
                                    @foreach(['subject_id', 'instructor_id', 'room_id', 'pattern', 'minutes', 'facility', 'start', 'end'] as $field)<input type="hidden" name="rows[{{ $rowIndex }}][{{ $field }}]" value="{{ $previewRow[$field] ?? '' }}">@endforeach
                                @endforeach
                                <button class="dtc-btn dtc-btn-primary" type="submit" @disabled($importPreviewHasIssues)>Apply CSV update</button>
                            </form>
                        </section>
                    @endif
                    @if($draft->status === 'draft')<form method="POST" action="{{ route('admin.timetables.update', $draft) }}" class="mt-4">
                        @csrf @method('PUT')
                        <input type="hidden" name="action" value="clear">
                        <p class="tt-help">Clear days, times, rooms and instructors. Keep the subjects, meeting durations, facility requirements and group details.</p>
                        <label class="tt-confirm"><input type="checkbox" name="confirmed" value="1" required> Clear all schedule assignments for this draft</label>
                        <div class="tt-actions"><button class="dtc-btn dtc-btn-secondary" type="submit">Clear draft schedule</button></div>
                    </form>@endif
                @endif
            </details>
            @if($draft->status === 'published')
                <p class="tt-notice"><strong>Published {{ $draft->published_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}.</strong> Import and review a CSV to change meeting days, times, rooms or instructors. Saving a valid update changes the schedule shown on enrolled students’ CORs. Subject IDs and section assignments stay the same.</p>
            @else
                <p class="tt-help">Enter requirements, then generate suggestions. MWF means Monday, Wednesday and Friday; TTH means Tuesday and Thursday; single weekdays are also available. Your examples commonly begin at 8:00 AM and leave 12:00–1:00 PM free. Set actual hours and instructor availability for your term. Generation uses a first-fit search; an unresolved item may need a manual adjustment rather than another room.</p>
                <p class="tt-help">Each offering currently supports one time block repeated on its meeting days. A split morning/afternoon class needs an approved meeting model before publication; do not enter it as an uninterrupted block across lunch.</p>
            @endif
        </div>
    </section>
            <section class="card tt-card tt-saved-summary" aria-labelledby="tt-saved-title">
                <div class="card-header"><h2 class="tt-card-title" id="tt-saved-title">Saved schedule</h2></div>
                <div class="card-body">
                <p class="tt-help">{{ $timetableSubjects->count() - $unresolved }} of {{ $timetableSubjects->count() }} subjects placed · {{ $unresolved }} need attention. This summary shows saved assignments.@if($draft->status === 'draft') Edit a subject and save the draft to update it.@endif</p>
                <div class="tt-table-wrap" role="region" aria-label="Saved subject assignments" tabindex="0">
                    <table class="tt-table tt-schedule-table"><thead><tr><th>Subject</th><th>Days / time</th><th>Room</th><th>Instructor</th><th>Review</th>@if($draft->status === 'draft' || $draft->status === 'published')<th>Actions</th>@endif</tr></thead><tbody>
                    @foreach($timetableSubjects as $index => $subject)
                        @php $savedRow = $proposalRows->get($subject->id, []); @endphp
                        <tr><th scope="row">{{ $subject->subject_code }}</th><td data-label="Days / time"><span>{{ $savedRow['pattern'] ?? 'TBA' }}<br>{{ $savedRow['start'] ?? 'TBA' }}–{{ $savedRow['end'] ?? 'TBA' }}</span></td><td data-label="Room"><span>{{ $resourceChoices->firstWhere('id', $savedRow['room_id'] ?? null)['name'] ?? 'TBA' }}</span></td><td data-label="Instructor"><span>{{ $resourceChoices->firstWhere('id', $savedRow['instructor_id'] ?? null)['name'] ?? 'TBA' }}</span></td><td data-label="Review"><span>{{ empty($savedRow) ? 'Needs assignment' : ($savedRow['issue'] ?? 'Placed') }}</span></td>@if($draft->status === 'draft' || $draft->status === 'published')<td data-label="Actions"><div class="tt-row-actions"><button type="button" class="dtc-icon-btn" data-toggle="modal" data-target="#tt-subject-modal-{{ $index }}" aria-label="Edit {{ $subject->subject_code }}" title="Edit {{ $subject->subject_code }}"><i data-lucide="pencil" aria-hidden="true"></i></button>@if($draft->status === 'published')<form class="tt-row-action-form" id="delete-offering-{{ $draft->id }}-{{ $subject->id }}" method="POST" action="{{ route('admin.timetables.subjects.destroy', [$draft, $subject]) }}">@csrf @method('DELETE')<button type="submit" class="dtc-icon-btn" aria-label="Delete {{ $subject->subject_code }} offering" title="Delete {{ $subject->subject_code }} offering" data-dtc-confirm data-dtc-confirm-title="Remove subject offering?" data-dtc-confirm-message="{{ $subject->subject_code }} will be unassigned. Enrolled students keep the subject on their enrollment and see TBA until it is reassigned." data-dtc-confirm-ok="Remove" data-dtc-confirm-tone="warning" data-dtc-confirm-form="#delete-offering-{{ $draft->id }}-{{ $subject->id }}"><i data-lucide="trash-2" aria-hidden="true"></i></button></form>@endif</div></td>@endif</tr>
                    @endforeach
                    </tbody></table>
                </div>
                </div>
            </section>
            <section class="card tt-card"><div class="card-body">
            @if($draft->status === 'published')<details class="tt-section" open><summary>View teaching requirements</summary>@else<h2 class="tt-card-title">Schedule actions</h2><p class="tt-help">Edit individual subjects in the saved schedule, or generate suggestions for the timetable.</p>@endif
            <form id="tt-edit-form" method="POST" action="{{ route('admin.timetables.update', $draft) }}" data-availability-url="{{ route('admin.timetables.availability', $draft) }}">
                @csrf @method('PUT')
                @if(old('rows') !== null)<span data-restored-edits hidden></span>@endif
                <input type="hidden" name="_timetable_form" value="1">
                <input type="hidden" name="_subject_index" value="{{ old('_subject_index') }}">
                <fieldset>
                    @foreach($timetableSubjects as $index => $subject)
                        @php
                            $row = old('creation_preview') ? $proposalRows->get($subject->id, $draft->configuration['requirements'][$subject->id] ?? []) : old('rows.'.$index, $proposalRows->get($subject->id, $draft->configuration['requirements'][$subject->id] ?? []));
                            $needsAttention = !empty($row['issue']) || collect(['instructor_id', 'pattern', 'minutes', 'facility', 'room_id', 'start', 'end'])->contains(fn ($field) => empty($row[$field]));
                            $hasConflict = str_contains(mb_strtolower((string) ($row['issue'] ?? '')), 'overlap')
                                || str_contains(mb_strtolower((string) ($row['issue'] ?? '')), 'shared room')
                                || str_contains(mb_strtolower((string) ($row['issue'] ?? '')), 'shared resource');
                        @endphp
                        <div class="modal fade" id="tt-subject-modal-{{ $index }}" tabindex="-1" role="dialog" aria-labelledby="tt-subject-modal-title-{{ $index }}" aria-describedby="tt-subject-summary-{{ $index }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h2 class="modal-title" id="tt-subject-modal-title-{{ $index }}">Edit subject: {{ $subject->subject_code }}</h2><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body">
                        <div id="tt-edit-subject-{{ $index }}" @class(['tt-subject', 'tt-needs-attention' => $needsAttention, 'tt-has-conflict' => $hasConflict])>
                            <p id="tt-subject-summary-{{ $index }}" class="sr-only">Edit the meeting schedule, instructor, facility and room for {{ $subject->subject_code }}.</p>
                            <div class="tt-subject-title"><div class="tt-subject-heading"><strong>{{ $subject->subject_code }}</strong>@if($needsAttention)<span class="tt-attention-label">Needs attention</span>@endif</div><span class="tt-subject-meta">{{ $subject->subject_name }} · {{ $subject->units }} units</span><span class="tt-subject-id">CSV subject ID: {{ $subject->id }}</span></div>
                            @if($hasConflict)<div class="tt-conflict-callout" role="alert"><strong>Conflict to resolve before publishing</strong><span>{{ $row['issue'] }}</span><small>Change a meeting or resource value, then save the timetable and review it again.</small></div>@endif
                            <p class="tt-help tt-subject-context">Section capacity: {{ $draft->capacity }} students. Each subject uses one room for its recurring schedule; the section has no permanent room. Rooms can be shared at non-overlapping times.</p>
                            <input type="hidden" name="rows[{{ $index }}][subject_id]" value="{{ $subject->id }}">
                            @if((string)old('_subject_index', '') === (string)$index && $errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                            <div class="tt-grid" data-subject-index="{{ $index }}" @if((string)old('_subject_index', '') === (string)$index) data-reopen-subject @endif>
                                <h3 class="tt-field-group-title">Meeting schedule</h3>
                                <label for="tt-pattern-{{ $index }}">Meeting days<select id="tt-pattern-{{ $index }}" name="rows[{{ $index }}][pattern]" class="form-control"><option value="">Choose pattern</option>@foreach(\App\Services\TimetableService::PATTERNS as $pattern)<option value="{{ $pattern }}" @selected(($row['pattern'] ?? '') === $pattern)>{{ $pattern }}</option>@endforeach</select>@error('rows.'.$index.'.pattern')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <label for="tt-minutes-{{ $index }}">Minutes per meeting<input id="tt-minutes-{{ $index }}" type="number" min="30" max="480" step="30" class="form-control" name="rows[{{ $index }}][minutes]" value="{{ $row['minutes'] ?? '' }}">@error('rows.'.$index.'.minutes')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <label for="tt-time-start-{{ $index }}">Start<input id="tt-time-start-{{ $index }}" type="time" class="form-control" name="rows[{{ $index }}][start]" value="{{ $row['start'] ?? '' }}">@error('rows.'.$index.'.start')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <label for="tt-time-end-{{ $index }}">End<input id="tt-time-end-{{ $index }}" type="time" class="form-control" name="rows[{{ $index }}][end]" value="{{ $row['end'] ?? '' }}">@error('rows.'.$index.'.end')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <h3 class="tt-field-group-title">Teaching resources</h3>
                                <label for="tt-instructor-{{ $index }}">Instructor<select data-timetable-picker id="tt-instructor-{{ $index }}" name="rows[{{ $index }}][instructor_id]" class="form-control"><option value="">Choose instructor</option>@foreach($resourceChoices->where('kind','instructor') as $choice)<option value="{{ $choice['id'] }}" @selected((string)($row['instructor_id'] ?? '') === (string)$choice['id'])>{{ $choice['name'] }} (ID {{ $choice['id'] }})</option>@endforeach</select>@error('rows.'.$index.'.instructor_id')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <label for="tt-required-facility-{{ $index }}">Required facility<select id="tt-required-facility-{{ $index }}" name="rows[{{ $index }}][facility]" class="form-control"><option value="">Choose facility</option>@foreach(\App\Services\TimetableService::FACILITIES as $facility)<option value="{{ $facility }}" @selected(($row['facility'] ?? '') === $facility)>{{ ucwords(str_replace('_',' ',$facility)) }}</option>@endforeach</select>@error('rows.'.$index.'.facility')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                                <label for="tt-room-{{ $index }}">Room<select data-timetable-picker id="tt-room-{{ $index }}" name="rows[{{ $index }}][room_id]" class="form-control" aria-describedby="tt-room-status-{{ $index }}"><option value="">Unassigned</option>@foreach($resourceChoices->where('kind','room') as $choice)<option value="{{ $choice['id'] }}" @selected((string)($row['room_id'] ?? '') === (string)$choice['id'])>{{ $choice['name'] }} · {{ ucwords(str_replace('_', ' ', $choice['configuration']['facility'] ?? 'Unknown facility')) }} · {{ $choice['configuration']['capacity'] ?? 'Unknown' }} seats{{ empty($choice['configuration']['active']) ? ' · Inactive' : '' }}</option>@endforeach</select><span class="tt-help tt-room-status" id="tt-room-status-{{ $index }}" role="status" aria-live="polite">Not checked. Set meeting days and start/end times to check rooms. Capacity and facility are checked separately.</span>@error('rows.'.$index.'.room_id')<span class="tt-issue d-block" role="alert">{{ $message }}</span>@enderror</label>
                            </div>
                            @if(!empty($row['issue']))<p class="tt-issue" role="status">{{ $row['issue'] }}</p>@endif
                        </div>
                        <p class="tt-help tt-modal-note mb-0">{{ $draft->status === 'published' ? 'Saving rechecks the full timetable and updates enrolled students’ COR schedule.' : 'Close keeps these edits in the form without saving.' }}</p></div><div class="modal-footer u-gap-8"><button type="button" class="dtc-btn dtc-btn-secondary" data-dismiss="modal">Close</button><button type="submit" name="action" value="review" class="dtc-btn dtc-btn-primary">{{ $draft->status === 'published' ? 'Save schedule changes' : 'Save changes' }}</button></div></div></div></div>
                    @endforeach
                    @if($draft->status === 'draft')
                        <div class="tt-actions"><button type="submit" name="action" value="review" class="dtc-btn dtc-btn-secondary">{{ $draft->status === 'published' ? 'Save schedule changes' : 'Save draft' }}</button>@if($draft->status === 'draft')<button type="submit" name="action" value="generate" class="dtc-btn dtc-btn-primary">Generate suggestions</button>@endif</div>
                    @endif
                </fieldset>
            </form>
            @if($draft->status === 'published')</details>@endif
            @if(!$draft->is_demo && $draft->status === 'draft')
                <form method="POST" action="{{ route('admin.timetables.update', $draft) }}" class="tt-publish" data-ready="{{ $canPublish ? '1' : '0' }}">
                    @csrf @method('PUT')<input type="hidden" name="action" value="publish">
                    <input type="hidden" name="_timetable_form" value="1">
                    <h6>Publish reviewed schedule</h6>
                    <p class="tt-help">{{ $canPublish ? 'All subjects are placed. Review the saved schedule before publishing.' : 'Generate or save assignments and resolve every subject before publishing.' }} Publication rechecks current room, instructor and group conflicts.</p>
                    <p id="tt-unsaved" class="tt-notice" role="status" hidden>Unsaved changes. Save draft or generate suggestions before publishing.</p>
                    <label class="tt-confirm"><input type="checkbox" name="reviewed" value="1" required @disabled(!$canPublish)> I reviewed the saved timetable, teaching requirements and resource details</label>
                    <div class="tt-actions"><button type="submit" class="dtc-btn dtc-btn-primary" @disabled(!$canPublish)>Publish saved timetable</button></div>
                </form>
            @endif
        @endif
        </div>
    </section>
    @endif
</div>
@push('css')<link rel="stylesheet" href="{{ asset('css/dtc-filters.css') }}"><link rel="stylesheet" href="{{ asset('css/timetables.css') }}">@endpush
@push('js')<script src="{{ asset('js/timetable-review.js') }}" defer></script><script src="{{ asset('js/timetable-picker.js') }}" defer></script><script src="{{ asset('js/timetable-actions.js') }}" defer></script>@endpush
