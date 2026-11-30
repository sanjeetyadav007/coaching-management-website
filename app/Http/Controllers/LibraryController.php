<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\Employee;
use App\Models\LibraryMember;
use App\Models\Student;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class LibraryController extends Controller
{
    private function school(Request $request)
    {
        [$school] = DashboardController::context($request);

        return $school;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        LibraryService::refreshOverdue($school->id);
        $books = Book::query()->with('category')->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('search'), fn ($q, $v) => $q->where(function ($s) use ($v) {
                $s->where('title', 'like', "%{$v}%")->orWhere('author', 'like', "%{$v}%")->orWhere('isbn', 'like', "%{$v}%");
            }))
            ->when($request->input('book_category_id'), fn ($q, $v) => $q->where('book_category_id', $v))
            ->orderBy('title')->paginate(15)->withQueryString();

        return view('library.index', ['books' => $books, 'school' => $school,
            'categories' => $school ? BookCategory::where('school_id', $school->id)->orderBy('name')->get() : collect(),
            'overdueCount' => BookIssue::where('school_id', $school->id)->where('status', 'overdue')->count(),
            'issuedCount' => BookIssue::where('school_id', $school->id)->where('status', 'issued')->count()]);
    }

    public function bookStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['title' => 'required|string|max:255', 'isbn' => 'nullable|string|max:50',
            'author' => 'nullable|string|max:255', 'publisher' => 'nullable|string|max:255', 'edition' => 'nullable|string|max:50',
            'published_year' => 'nullable|integer|min:1500|max:2100', 'book_category_id' => 'nullable|exists:book_categories,id',
            'total_copies' => 'required|integer|min:1', 'shelf_location' => 'nullable|string|max:100', 'price_paise' => 'nullable|integer|min:0']);
        $v['school_id'] = $school->id;
        $v['available_copies'] = $v['total_copies'];
        $v['price_paise'] = $v['price_paise'] ?? 0;
        Book::create($v);

        return back()->with('success', 'Book added to the catalogue.');
    }

    public function categoryStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['name' => 'required|string|max:255', 'code' => 'required|string|max:50']);
        $v['school_id'] = $school->id;
        BookCategory::create($v);

        return back()->with('success', 'Book category added.');
    }

    public function bookShow(Book $book)
    {
        $this->ensureSchoolScope($book);

        return view('library.book-show', ['book' => $book->load(['issues.member', 'issues.student'])]);
    }

    // --- Members ---
    public function members(Request $request)
    {
        $school = $this->school($request);
        $members = LibraryMember::query()->with(['student', 'employee'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('search'), fn ($q, $v) => $q->where('membership_no', 'like', "%{$v}%"))
            ->orderBy('membership_no')->paginate(15)->withQueryString();

        return view('library.members', ['members' => $members, 'school' => $school,
            'students' => $school ? Student::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->limit(300)->get() : collect(),
            'employees' => $school ? Employee::where('school_id', $school->id)->where('status', 'active')->orderBy('first_name')->get() : collect()]);
    }

    public function memberStore(Request $request)
    {
        $school = $this->school($request);
        abort_if(! $school, 404);
        $v = $request->validate(['member_type' => 'required|in:student,employee', 'student_id' => 'nullable|exists:students,id',
            'employee_id' => 'nullable|exists:employees,id']);
        if ($v['member_type'] === 'student' && empty($v['student_id'])) {
            return back()->withErrors('Choose a student for a student membership.');
        }
        if ($v['member_type'] === 'employee' && empty($v['employee_id'])) {
            return back()->withErrors('Choose an employee for a staff membership.');
        }
        $prefix = $v['member_type'] === 'student' ? 'LIB-S' : 'LIB-E';
        $seq = LibraryMember::where('school_id', $school->id)->count() + 1;
        LibraryMember::create(array_merge($v, ['school_id' => $school->id, 'membership_no' => $prefix.'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT)]));

        return back()->with('success', 'Library member created.');
    }

    // --- Issue / return / renew ---
    public function issues(Request $request)
    {
        $school = $this->school($request);
        LibraryService::refreshOverdue($school->id);
        $issues = BookIssue::query()->with(['book', 'member', 'student'])->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('issue_date')->paginate(15)->withQueryString();

        return view('library.issues', ['issues' => $issues, 'school' => $school,
            'books' => $school ? Book::where('school_id', $school->id)->where('available_copies', '>', 0)->orderBy('title')->get() : collect(),
            'members' => $school ? LibraryMember::where('school_id', $school->id)->where('status', 'active')->orderBy('membership_no')->get() : collect()]);
    }

    public function issueStore(Request $request)
    {
        $v = $request->validate(['book_id' => 'required|exists:books,id', 'library_member_id' => 'required|exists:library_members,id']);
        $book = Book::findOrFail($v['book_id']);
        $this->ensureSchoolScope($book);
        $member = LibraryMember::findOrFail($v['library_member_id']);
        try {
            LibraryService::issue($book, $member, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage())->withInput();
        }

        return back()->with('success', 'Book issued. Due in '.LibraryService::loanDays($book->school_id).' days.');
    }

    public function returnBook(Request $request, BookIssue $issue)
    {
        $this->ensureSchoolScope($issue);
        try {
            $issue = LibraryService::returnBook($issue);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }
        $msg = 'Book returned.';
        if ((int) $issue->fine_paise > 0) {
            $msg .= ' Overdue fine '.\App\Support\Money::format((int) $issue->fine_paise).' posted to the student fee ledger.';
        }

        return back()->with('success', $msg);
    }

    public function renew(Request $request, BookIssue $issue)
    {
        $this->ensureSchoolScope($issue);
        try {
            LibraryService::renew($issue);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('success', 'Book renewed. New due date: '.$issue->fresh()->due_date->format('d M Y').'.');
    }

    // --- Reservations ---
    public function reservations(Request $request)
    {
        $school = $this->school($request);
        $reservations = BookReservation::query()->with(['book', 'member', 'student'])->whereHas('book', fn ($q) => $q->when($school, fn ($s) => $s->where('school_id', $school->id)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('library.reservations', ['reservations' => $reservations, 'school' => $school,
            'books' => $school ? Book::where('school_id', $school->id)->orderBy('title')->get() : collect(),
            'members' => $school ? LibraryMember::where('school_id', $school->id)->where('status', 'active')->orderBy('membership_no')->get() : collect()]);
    }

    public function reservationStore(Request $request)
    {
        $v = $request->validate(['book_id' => 'required|exists:books,id', 'library_member_id' => 'required|exists:library_members,id']);
        $book = Book::findOrFail($v['book_id']);
        $this->ensureSchoolScope($book);
        $member = LibraryMember::findOrFail($v['library_member_id']);
        BookReservation::create(['book_id' => $book->id, 'library_member_id' => $member->id, 'student_id' => $member->student_id,
            'status' => 'pending', 'reserved_at' => now(), 'expires_at' => now()->addDays(7)]);

        return back()->with('success', 'Book reserved for 7 days.');
    }

    public function reservationStatus(Request $request, BookReservation $reservation)
    {
        $this->ensureSchoolScope($reservation->book);
        $v = $request->validate(['status' => 'required|in:fulfilled,cancelled']);
        $reservation->update($v);

        return back()->with('success', 'Reservation updated.');
    }

    // --- Reports ---
    public function reports(Request $request)
    {
        $school = $this->school($request);
        $overdue = LibraryService::overdueIssues($school->id);

        return view('library.reports', ['school' => $school, 'overdue' => $overdue,
            'totalBooks' => Book::where('school_id', $school->id)->sum('total_copies'),
            'issuedNow' => BookIssue::where('school_id', $school->id)->where('status', 'issued')->count(),
            'finesTotal' => (int) BookIssue::where('school_id', $school->id)->sum('fine_paise'),
            'topBooks' => Book::where('school_id', $school->id)->withCount('issues')->orderByDesc('issues_count')->limit(10)->get()]);
    }
}
