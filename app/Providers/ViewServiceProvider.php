<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use App\Models\AppointmentService;

class ViewServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (! Auth::check()) return;

            $user = Auth::user();

            $unreadCount = $user->unreadNotificationsCount();

            $notifItem = [
                'text'        => 'Notifications',
                'url'         => route('notifications.index'),
                'icon'        => 'bell',
                'label'       => $unreadCount ?: null,
                'label_color' => 'danger',
                'is_notification' => true,
            ];

            $sidebar = [];
            $promotionReview = request()->routeIs('registrar.enrollments.show') && request()->boolean('promotion');

            // ── ADMIN ─────────────────────────────────────────────────────────
            if ($user->hasRole('admin')) {

                // If we're anywhere inside Settings, swap the whole sidebar for a
                // dedicated "Settings" panel (ngrok-style context switch) instead
                // of the normal admin navigation.
                if (request()->routeIs('admin.settings.*')) {
                    $sidebar = [
                        [
                            'text'    => 'Settings',
                            'url'     => route('admin.dashboard'),
                            'icon'    => 'arrow-left',
                            'classes' => 'sidebar-context-back',
                        ],

                        ['header' => 'ACCOUNT'],
                        ['text' => 'General',          'url' => route('admin.settings.index'),         'icon' => 'settings'],
                        ['text' => 'Academic',         'url' => route('admin.settings.academic'),       'icon' => 'graduation-cap'],
                        ['text' => 'Payment',          'url' => route('admin.settings.payment'),        'icon' => 'credit-card'],
                        ['text' => 'Notifications',    'url' => route('admin.settings.notifications'),  'icon' => 'bell'],

                        ['header' => 'SYSTEM'],
                        ['text' => 'Security',         'url' => route('admin.settings.security'),       'icon' => 'shield'],
                        ['text' => 'Backup & Restore', 'url' => route('admin.settings.backup'),         'icon' => 'cloud-upload'],
                        ['text' => 'Audit Logs',       'url' => route('admin.settings.audit'),          'icon' => 'file-text'],
                    ];
                } else {
                    $sidebar = [
                        ['header' => 'ADMIN PANEL'],
                        ['text' => 'Dashboard',    'url' => route('admin.dashboard'),   'icon' => 'gauge'],
                        ['text' => 'Manage Users', 'url' => route('admin.users.index'), 'icon' => 'users'],
                        ['text' => 'Reports', 'icon' => 'chart-bar', 'submenu' => [
                            ['text' => 'Enrollment Report', 'url' => route('admin.reports.enrollment'), 'icon' => 'file-type'],
                            ['text' => 'Payment Reports', 'url' => route('reports.payments.index'), 'icon' => 'file-type', 'active' => ['regex:#^reports/payments(?:/|$)#']],
                        ]],

                        ['header' => 'ACADEMIC'],
                        ['text' => 'Programs', 'icon' => 'graduation-cap', 'submenu' => [
                            ['text' => 'Programs & Subjects', 'url' => route('admin.programs.index'), 'icon' => 'graduation-cap'],
                            ['text' => 'Saved timetables', 'url' => route('admin.timetables.index'), 'icon' => 'calendar'],
                            ['text' => 'Create timetable', 'url' => route('admin.timetables.create'), 'icon' => 'calendar-plus'],
                            ['text' => 'Manage resources', 'url' => route('admin.timetables.manage'), 'icon' => 'users'],
                        ]],

                        ['header' => 'REGISTRAR'],
                        ['text' => 'Registrar Dashboard',  'url' => route('registrar.dashboard'),          'icon' => 'gauge'],
                        ['text' => 'Applications',         'url' => route('registrar.applications.index'), 'icon' => 'user-plus'],
                        ...($user->can('entrance-exams.view') ? [['text' => 'Entrance examinations', 'url' => route('staff.examinations.index'), 'icon' => 'clipboard-check']] : []),
                        ['text' => 'Review Enrollments',   'url' => route('registrar.enrollments.index'),  'icon' => 'file-text', 'active' => $promotionReview ? false : ['registrar/enrollments*']],
                        ['text' => 'Students & Alumni',    'url' => route('registrar.students.index'),     'icon' => 'users', 'active' => $promotionReview ? true : ['registrar/students*']],
                        ['text' => 'Academic Import Center','url' => route('registrar.imports.index'),      'icon' => 'upload'],
                        ['text' => 'Appointments', 'icon' => 'calendar-check', 'submenu' => [
                            ['text' => 'Consultation requests', 'url' => route('registrar.appointments.index'), 'icon' => 'calendar-check'],
                            ['text' => 'Manage services', 'url' => route('registrar.appointments.services.index'), 'icon' => 'list', 'active' => ['registrar/appointments/services']],
                            ['text' => 'Manage slots', 'url' => route('registrar.appointments.slots'), 'icon' => 'clock', 'active' => ['registrar/appointments/slots']],
                        ]],
                        ['text' => 'Document Requests',    'url' => route('registrar.documents.index'),    'icon' => 'folder-open'],

                        ['header' => 'CASHIER'],
                        ['text' => 'Cashier Dashboard', 'url' => route('cashier.dashboard'),      'icon' => 'gauge'],
                        ['text' => 'Process Payments',  'url' => route('cashier.payments.index'), 'icon' => 'banknote'],
                        ['text' => 'Document Fees',    'url' => route('cashier.document-payments.index'), 'icon' => 'file-check'],
                        ['text' => 'Payment History', 'url' => route('admin.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^admin/transactions(?:/|$)#']],

                        ['header' => 'SYSTEM'],
                        $notifItem,
                        ['text' => 'Settings', 'url' => route('admin.settings.index'), 'icon' => 'settings'],
                    ];
                }
            }

            // ── REGISTRAR ─────────────────────────────────────────────────────
            elseif ($user->hasRole('registrar')) {
                $sidebar = [
                    ['header' => 'REGISTRAR PANEL'],
                    ['text' => 'Dashboard',            'url' => route('registrar.dashboard'),          'icon' => 'gauge'],
                    ['text' => 'Applications',         'url' => route('registrar.applications.index'), 'icon' => 'user-plus'],
                    ...($user->can('entrance-exams.view') ? [['text' => 'Entrance examinations', 'url' => route('staff.examinations.index'), 'icon' => 'clipboard-check']] : []),
                    ['text' => 'Review Enrollments',   'url' => route('registrar.enrollments.index'),  'icon' => 'file-text', 'active' => $promotionReview ? false : ['registrar/enrollments*']],
                    ['text' => 'Students & Alumni',    'url' => route('registrar.students.index'),     'icon' => 'users', 'active' => $promotionReview ? true : ['registrar/students*']],
                    ['text' => 'Academic Import Center','url' => route('registrar.imports.index'),      'icon' => 'upload'],
                    ['text' => 'Appointments', 'icon' => 'calendar-check', 'submenu' => [
                        ['text' => 'Consultation requests', 'url' => route('registrar.appointments.index'), 'icon' => 'calendar-check'],
                        ['text' => 'Manage services', 'url' => route('registrar.appointments.services.index'), 'icon' => 'list', 'active' => ['registrar/appointments/services']],
                        ['text' => 'Manage slots', 'url' => route('registrar.appointments.slots'), 'icon' => 'clock', 'active' => ['registrar/appointments/slots']],
                    ]],
                    ['text' => 'Document Requests',    'url' => route('registrar.documents.index'),    'icon' => 'folder-open'],
                    ['text' => 'Payment History',      'url' => route('registrar.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^registrar/transactions(?:/|$)#']],
                    ['header' => 'SYSTEM'],
                    $notifItem,
                ];
            }

            // ── CASHIER ───────────────────────────────────────────────────────
            elseif ($user->hasRole('cashier')) {
                $sidebar = [
                    ['header' => 'CASHIER PANEL'],
                    ['text' => 'Dashboard',       'url' => route('cashier.dashboard'),      'icon' => 'gauge'],
                    ['text' => 'Process Payments','url' => route('cashier.payments.index'), 'icon' => 'banknote'],
                    ['text' => 'Payment History','url' => route('cashier.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^cashier/transactions(?:/|$)#']],
                    ['text' => 'Document Fees',  'url' => route('cashier.document-payments.index'), 'icon' => 'file-check'],
                    ['text' => 'Payment Reports', 'url' => route('reports.payments.index'), 'icon' => 'chart-bar', 'active' => ['regex:#^reports/payments(?:/|$)#']],
                    ['header' => 'SYSTEM'],
                    $notifItem,
                ];
            }

            // ── STUDENT — full portal access ──────────────────────────────────
            elseif ($user->hasRole('student')) {
                $sidebar = [
                    ['header' => 'MY PORTAL'],
                    ['text' => 'Dashboard', 'url' => route('portal.dashboard'), 'icon' => 'gauge'],
                    ['text' => 'Enrollment', 'icon' => 'file-text', 'submenu' => [
                        ['text' => 'Enroll Now',           'url' => route('portal.enrollment.create'), 'icon' => 'plus'],
                        ['text' => 'My Enrollment Status', 'url' => route('portal.enrollment.index'),  'icon' => 'list'],
                    ]],
                    ['text' => 'Payment History', 'url' => route('portal.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^portal/transactions(?:/|$)#']],

                    ['text' => 'Document Requests', 'icon' => 'folder-open', 'active' => ['regex:#^portal/documents(?:/|$)#'], 'submenu' => [
                        ['text' => 'Request Documents', 'url' => route('portal.documents.create'), 'icon' => 'plus', 'active' => ['portal/documents/create']],
                        ['text' => 'My Requests', 'url' => route('portal.documents.index'), 'icon' => 'list', 'active' => ['portal/documents']],
                    ]],
                    ['text' => 'Appointments', 'icon' => 'calendar-check', 'submenu' => [
                        ['text' => 'Book Appointment', 'url' => route('portal.advising.index', ['section' => 'booking']), 'icon' => 'plus'],
                        ['text' => 'My Appointments', 'url' => route('portal.advising.index', ['section' => 'appointments']), 'icon' => 'list'],
                    ]],
                    ['text' => 'Certificate of Registration', 'url' => route('portal.cor.show'), 'icon' => 'file-badge'],
                    ['header' => 'SYSTEM'],
                    $notifItem,
                ];
            }

            // ── NEW APPLICANT — enrollment only ───────────────────────────────
            elseif ($user->hasRole('new_applicant')) {
                $sidebar = [
                    ['header' => 'MY PORTAL'],
                    ['text' => 'Dashboard',      'url' => route('portal.dashboard'),          'icon' => 'gauge'],
                    ['text' => 'My Application', 'url' => route('portal.application.show'),   'icon' => 'file-text'],
                    ['text' => 'Enrollment', 'icon' => 'file-text', 'submenu' => [
                        ['text' => 'Enroll Now',           'url' => route('portal.enrollment.create'), 'icon' => 'plus'],
                        ['text' => 'My Enrollment Status', 'url' => route('portal.enrollment.index'),  'icon' => 'list'],
                    ]],
                    ['text' => 'Payment History', 'url' => route('portal.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^portal/transactions(?:/|$)#']],
                    ...(AppointmentService::where('is_active', true)->whereJsonContains('eligible_roles', 'new_applicant')->exists() ? [[
                        'text' => 'Appointments', 'icon' => 'calendar-check', 'submenu' => [
                            ['text' => 'Book Appointment', 'url' => route('portal.advising.index', ['section' => 'booking']), 'icon' => 'plus'],
                            ['text' => 'My Appointments', 'url' => route('portal.advising.index', ['section' => 'appointments']), 'icon' => 'list'],
                        ],
                    ]] : []),
                    ['header' => 'SYSTEM'],
                    $notifItem,
                ];
            }

            // ── ALUMNI — document requests only ───────────────────────────────
            elseif ($user->hasRole('alumni')) {
                $sidebar = [
                    ['header' => 'MY PORTAL'],
                    ['text' => 'Dashboard', 'url' => route('portal.dashboard'), 'icon' => 'gauge'],
                    ['text' => 'Document Requests', 'icon' => 'folder-open', 'submenu' => [
                        ['text' => 'Request Documents', 'url' => route('portal.documents.create'), 'icon' => 'plus'],
                        ['text' => 'My Requests',      'url' => route('portal.documents.index'),  'icon' => 'list'],
                    ]],
                    ['text' => 'Payment History', 'url' => route('portal.transactions.index'), 'icon' => 'receipt', 'active' => ['regex:#^portal/transactions(?:/|$)#']],
                    ['text' => 'Appointments', 'icon' => 'calendar-check', 'submenu' => [
                        ['text' => 'Book Appointment', 'url' => route('portal.advising.index', ['section' => 'booking']), 'icon' => 'plus'],
                        ['text' => 'My Appointments', 'url' => route('portal.advising.index', ['section' => 'appointments']), 'icon' => 'list'],
                    ]],
                    ['header' => 'SYSTEM'],
                    $notifItem,
                ];
            }

            if ($sidebar !== []) {
                $sidebar[] = ['text' => 'Help Center', 'url' => route('help.index'), 'icon' => 'question-circle'];
            }

            foreach ($sidebar as &$menuItem) {
                if (isset($menuItem['header'])) {
                    $menuItem['header'] = __('ui.navigation.headers.' . $menuItem['header']);
                }
                if (isset($menuItem['text'])) {
                    $translated = __('ui.navigation.labels.' . $menuItem['text']);
                    $menuItem['text'] = $translated === 'ui.navigation.labels.' . $menuItem['text']
                        ? $menuItem['text']
                        : $translated;
                }
                if (isset($menuItem['submenu'])) {
                    foreach ($menuItem['submenu'] as &$submenuItem) {
                        $translated = __('ui.navigation.labels.' . $submenuItem['text']);
                        $submenuItem['text'] = $translated === 'ui.navigation.labels.' . $submenuItem['text']
                            ? $submenuItem['text']
                            : $translated;
                    }
                    unset($submenuItem);
                }
            }
            unset($menuItem);

            $workCounts = app(\App\Services\SidebarWorkCounts::class)->forUser($user);
            foreach ($sidebar as &$menuItem) {
                foreach ($workCounts as $route => $count) {
                    if (($menuItem['url'] ?? null) === route($route)) {
                        $menuItem['work_key'] = $route;
                        $menuItem['work_count'] = $count;
                        $menuItem['work_description'] = \App\Services\SidebarWorkCounts::LABELS[$route];
                    }
                }
            }
            unset($menuItem);
            config(['adminlte.menu' => $sidebar]);
        });
    }
}
