# Timetable navigation implementation plan

Move the existing timetable workspace to an admin Timetables destination while preserving its forms, authorization and scheduling behavior.

1. Add an admin-only GET route and sidebar entry; render the existing workspace in the shared page shell.
2. Point timetable links, filters, CSV preview and mutation redirects to the new route. Preserve old links with a timetable selection and old fragment links.
3. Keep the Programs and Subjects page focused on curriculum management and place saved timetables before creation and resources.
4. Verify route authorization, existing and legacy links, filtering, CSV and scheduling tests, plus responsive rendered layout where possible. Do not change published records or scheduling rules.
