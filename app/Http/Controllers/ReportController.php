<?php

namespace App\Http\Controllers;

use App\Exports\FeesReportExport;
use App\Models\AcademicSession;
use App\Models\Campus;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\ReportingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    /** Category-level access: a parent may read student/attendance/financial
     *  reports (rows are scoped to linked children) but never HR payroll. */
    public static function canViewReport(\App\Models\User $user, string $key): bool
    {
        $def = ReportingService::definition($key);
        if (! $def) {
            return false;
        }

        return match ($def['category']) {
            'student', 'attendance' => $user->can('students.view') || $user->can('attendance.view'),
            'financial' => $user->can('fees.view') || $user->can('accounting.view'),
            'academic' => $user->can('exams.view') || $user->can('academics.view'),
            'hr' => $user->can('hr.view') || $user->can('payroll.view'),
            'operational' => match ($key) {
                'operational.transport' => $user->can('transport.view'),
                'operational.library' => $user->can('library.view'),
                'operational.hostel' => $user->can('hostel.view'),
                default => $user->can('inventory.view'),
            },
            default => false,
        };
    }

    /** Reporting centre: every report grouped by category. */
    public function index(Request $request)
    {
        $definitions = [];
        foreach (ReportingService::definitions() as $key => $def) {
            if (! self::canViewReport($request->user(), $key)) {
                continue;
            }
            $definitions[$def[0]][] = array_merge(['key' => $key], ['label' => $def[1], 'description' => $def[2]]);
        }

        return view('reports.index', ['definitions' => $definitions, 'categories' => ReportingService::categories()]);
    }

    public function show(Request $request, string $key)
    {
        [$school, $session] = DashboardController::context($request);
        abort_if(! $school, 404);
        $def = ReportingService::definition($key);
        abort_if(! $def, 404);
        abort_unless(self::canViewReport($request->user(), $key), 403);

        $filters = array_filter($request->only([
            'from', 'to', 'month', 'academic_session_id', 'campus_id', 'class_id',
            'section_id', 'status', 'method', 'exam_id', 'sort', 'dir',
        ]));
        $filters['academic_session_id'] ??= $session?->id;

        $result = ReportingService::run($school, $key, $filters, $request->user());
        $format = $request->input('format');
        if ($format && in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            abort_unless($request->user()->can('reports.export'), 403);
            return $this->export($key, $result, $format);
        }

        $rows = ReportingService::paginate($result['rows']);

        return view('reports.show', [
            'definition' => $result['definition'], 'rows' => $rows, 'summary' => $result['summary'],
            'headingLabels' => array_map(fn ($h) => $h[1], $result['definition']['headings']),
            'filters' => $filters, 'sessions' => AcademicSession::where('school_id', $school->id)->orderByDesc('start_date')->get(),
            'campuses' => Campus::where('school_id', $school->id)->orderBy('name')->get(),
            'classes' => SchoolClass::where('school_id', $school->id)->orderBy('numeric_level')->get(),
            'sections' => Section::whereIn('class_id', SchoolClass::where('school_id', $school->id)->pluck('id'))->with('schoolClass')->get(),
            'exams' => Exam::where('school_id', $school->id)->orderByDesc('start_date')->limit(100)->get(),
        ]);
    }

    private function export(string $key, array $result, string $format)
    {
        $def = $result['definition'];
        $headings = array_map(fn ($h) => $h[1], $def['headings']);
        $keys = array_map(fn ($h) => $h[0], $def['headings']);
        $rows = $result['rows']->map(fn ($r) => array_map(fn ($k) => $r[$k] ?? '', $keys))->all();
        $filename = 'report-'.str_replace('.', '-', $key).'-'.now()->format('Y-m-d');

        if ($format === 'xlsx') {
            return Excel::download(new FeesReportExport($rows, $headings), $filename.'.xlsx');
        }
        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.report-pdf', [
                'title' => $def['label'], 'headings' => $headings, 'rows' => $rows,
                'summary' => $result['summary'],
            ]);

            return $pdf->download($filename.'.pdf');
        }

        $callback = function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headings);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        };

        return response()->streamDownload($callback, $filename.'.csv', ['Content-Type' => 'text/csv']);
    }
}
