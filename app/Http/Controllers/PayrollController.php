<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\SalaryComponent;
use App\Models\SalaryStructure;
use App\Models\SystemSetting;
use App\Services\PayrollService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PayrollController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $runs = PayrollRun::query()->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('month'), fn ($q, $v) => $q->where('month', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('month')->paginate(15)->withQueryString();

        return view('payroll.index', ['runs' => $runs, 'school' => $school,
            'structures' => $school ? SalaryStructure::where('school_id', $school->id)->where('is_active', true)->count() : 0]);
    }

    public function store(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['month' => 'required|date_format:Y-m', 'notes' => 'nullable|string',
            'academic_session_id' => 'nullable|exists:academic_sessions,id']);
        $v['school_id'] = $school->id;
        $run = PayrollRun::create($v);

        return redirect()->route('payroll.runs.show', $run)->with('success', 'Payroll run created. Process it to compute salaries.');
    }

    public function show(Request $request, PayrollRun $run)
    {
        $this->ensureSchoolScope($run);
        $items = $run->items()->with(['employee', 'structure'])->orderBy('employee_id')->paginate(25);

        return view('payroll.show', ['run' => $run, 'items' => $items,
            'totals' => ['gross' => (int) $run->items()->sum('gross_paise'), 'net' => (int) $run->items()->sum('net_paise'),
                'deductions' => (int) $run->items()->sum('deductions_paise'), 'count' => $run->items()->count()]]);
    }

    public function process(Request $request, PayrollRun $run)
    {
        $this->ensureSchoolScope($run);
        try {
            PayrollService::processRun($run, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Payroll processed. Review the computed payslips before approving.');
    }

    public function approve(Request $request, PayrollRun $run)
    {
        $this->ensureSchoolScope($run);
        try {
            PayrollService::approveRun($run, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Payroll run approved.');
    }

    public function markPaid(Request $request, PayrollRun $run)
    {
        $this->ensureSchoolScope($run);
        try {
            PayrollService::markPaid($run);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Payroll run marked as paid.');
    }

    public function payslip(Request $request, PayrollItem $item)
    {
        $this->ensureSchoolScope($item->run);
        $this->authorize('view', $item);
        $item->load(['employee', 'structure', 'run']);

        return view('payroll.payslip', ['item' => $item]);
    }

    public function payslipPdf(Request $request, PayrollItem $item)
    {
        $this->ensureSchoolScope($item->run);
        $this->authorize('view', $item);
        $item->load(['employee', 'structure', 'run']);
        $html = view('payroll.payslip-pdf', ['item' => $item])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->download('payslip-'.$item->run->month.'-'.$item->employee->employee_id.'.pdf');
    }

    // --- Salary structures ---
    public function structures(Request $request)
    {
        $school = $this->school($request);
        $structures = SalaryStructure::query()->with(['employee', 'components'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('payroll.structures', ['structures' => $structures, 'school' => $school,
            'employees' => $school ? Employee::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get() : collect()]);
    }

    public function structureStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'employee_id' => 'nullable|exists:employees,id',
            'basic_paise' => 'required|integer|min:0', 'effective_from' => 'nullable|date']);
        $v['school_id'] = $school->id;
        $structure = SalaryStructure::create($v);

        return redirect()->route('payroll.structures')->with('success', 'Salary structure created. Add allowances and deductions.');
    }

    public function componentStore(Request $request, SalaryStructure $structure)
    {
        $this->ensureSchoolScope($structure);
        $v = $request->validate(['kind' => 'required|in:allowance,deduction', 'name' => 'required|string|max:255',
            'calculation_type' => 'required|in:fixed,percentage_of_basic',
            'amount_paise' => 'nullable|integer|min:0', 'percent' => 'nullable|numeric|min:0|max:100']);
        if ($v['calculation_type'] === 'fixed' && empty($v['amount_paise'])) {
            return back()->withErrors('A fixed component needs an amount (paise).');
        }
        if ($v['calculation_type'] === 'percentage_of_basic' && empty($v['percent'])) {
            return back()->withErrors('A percentage component needs a percent value.');
        }
        $structure->components()->create($v);

        return back()->with('success', 'Salary component added.');
    }

    public function componentDestroy(SalaryComponent $component)
    {
        $this->ensureSchoolScope($component->structure);
        $component->delete();

        return back()->with('success', 'Salary component removed.');
    }

    // --- Statutory settings (editable rates — never hardcoded) ---
    public function settings(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $keys = ['payroll_pf_rate', 'payroll_esi_rate', 'payroll_esi_threshold_paise', 'payroll_professional_tax_paise', 'payroll_standard_deduction_paise', 'payroll_tds_slabs'];
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = SystemSetting::where('school_id', $school->id)->where('key', $key)->value('value')
                ?? $this->defaultSetting($key);
        }

        return view('payroll.settings', ['school' => $school, 'values' => $values]);
    }

    public function settingsUpdate(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate([
            'payroll_pf_rate' => 'required|numeric|min:0|max:50',
            'payroll_esi_rate' => 'required|numeric|min:0|max:10',
            'payroll_esi_threshold_paise' => 'required|integer|min:0',
            'payroll_professional_tax_paise' => 'required|integer|min:0',
            'payroll_standard_deduction_paise' => 'required|integer|min:0',
            'payroll_tds_slabs' => 'required|json',
        ]);
        $slabs = json_decode($v['payroll_tds_slabs'], true);
        if (! is_array($slabs)) {
            return back()->withErrors('TDS slabs must be a valid JSON array.');
        }
        foreach ($v as $key => $value) {
            SystemSetting::updateOrCreate(['school_id' => $school->id, 'key' => $key], ['value' => (string) $value]);
        }

        return back()->with('success', 'Payroll statutory settings saved. New runs will use these rates.');
    }

    private function defaultSetting(string $key): string
    {
        return (string) match ($key) {
            'payroll_pf_rate' => config('schoolos.payroll.pf_rate', 12),
            'payroll_esi_rate' => config('schoolos.payroll.esi_rate', 0.75),
            'payroll_esi_threshold_paise' => config('schoolos.payroll.esi_threshold_paise', 2100000),
            'payroll_professional_tax_paise' => config('schoolos.payroll.professional_tax_paise', 20000),
            'payroll_standard_deduction_paise' => config('schoolos.payroll.standard_deduction_paise', 5000000),
            'payroll_tds_slabs' => json_encode(config('schoolos.payroll.tds_slabs', [])),
            default => '',
        };
    }

    // --- Monthly report + salary history ---
    public function report(Request $request)
    {
        $school = $this->school($request);
        $month = $request->input('month', now()->format('Y-m'));
        $items = PayrollItem::query()->with(['employee', 'run'])->whereHas('run', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id))->where('month', $month))
            ->orderBy('employee_id')->paginate(25)->withQueryString();

        return view('payroll.report', ['items' => $items, 'month' => $month, 'school' => $school,
            'totals' => ['gross' => (int) $items->sum('gross_paise'), 'net' => (int) $items->sum('net_paise'), 'tax' => (int) $items->sum('tax_paise')]]);
    }

    public function history(Request $request, Employee $employee)
    {
        $this->ensureSchoolScope($employee);
        $items = PayrollItem::where('employee_id', $employee->id)->with('run')->orderByDesc('created_at')->paginate(15);

        return view('payroll.history', ['employee' => $employee, 'items' => $items]);
    }
}
