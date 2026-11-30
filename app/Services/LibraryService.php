<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\LibraryMember;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Library: issue / renew / return. Overdue fines are charged at the
 * configured per-day rate and posted into the student's Phase 4 fee ledger
 * as a miscellaneous demand — there is no second ledger.
 */
class LibraryService
{
    public static function loanDays(string $schoolId): int
    {
        return (int) SystemSetting::where('school_id', $schoolId)->where('key', 'library_loan_days')->value('value')
            ?: (int) config('schoolos.library.loan_days', 14);
    }

    public static function finePerDayPaise(string $schoolId): int
    {
        return (int) SystemSetting::where('school_id', $schoolId)->where('key', 'library_fine_per_day_paise')->value('value')
            ?: (int) config('schoolos.library.fine_per_day_paise', 500);
    }

    public static function issue(Book $book, LibraryMember $member, User $user, ?string $issueDate = null): BookIssue
    {
        if ($member->status !== 'active') {
            throw new InvalidArgumentException('This library member is not active.');
        }
        if ((int) $book->available_copies <= 0) {
            throw new InvalidArgumentException('No copies of this book are available.');
        }
        $overdue = BookIssue::where('library_member_id', $member->id)->where('status', 'overdue')->exists();
        if ($overdue) {
            throw new InvalidArgumentException('This member has overdue books. Clear them before issuing more.');
        }

        return DB::transaction(function () use ($book, $member, $user, $issueDate) {
            $issueDate = $issueDate ?: today()->toDateString();
            $issue = BookIssue::create([
                'school_id' => $book->school_id, 'book_id' => $book->id, 'library_member_id' => $member->id,
                'student_id' => $member->student_id, 'issue_date' => $issueDate,
                'due_date' => now()->parse($issueDate)->addDays(self::loanDays($book->school_id))->toDateString(),
                'status' => 'issued',
            ]);
            $book->decrement('available_copies');

            return $issue;
        });
    }

    public static function renew(BookIssue $issue): BookIssue
    {
        if ($issue->status !== 'issued') {
            throw new InvalidArgumentException('Only an issued book can be renewed.');
        }
        if ((int) $issue->renewed_count >= 2) {
            throw new InvalidArgumentException('This book has already been renewed twice.');
        }
        $issue->update([
            'due_date' => now()->parse($issue->due_date)->addDays(self::loanDays($issue->school_id))->toDateString(),
            'renewed_count' => (int) $issue->renewed_count + 1,
        ]);

        return $issue->fresh();
    }

    /** Return a book; overdue fine (if any) becomes a fee-ledger demand. */
    public static function returnBook(BookIssue $issue, ?string $returnDate = null): BookIssue
    {
        if ($issue->status === 'returned') {
            throw new InvalidArgumentException('This book has already been returned.');
        }

        return DB::transaction(function () use ($issue, $returnDate) {
            $returnDate = $returnDate ?: today()->toDateString();
            $overdueDays = now()->parse($issue->due_date)->lt(now()->parse($returnDate))
                ? now()->parse($issue->due_date)->diffInDays(now()->parse($returnDate))
                : 0;
            $fine = (int) $overdueDays * self::finePerDayPaise($issue->school_id);
            $issue->update(['return_date' => $returnDate, 'status' => 'returned', 'fine_paise' => $fine]);
            $issue->book->increment('available_copies');
            if ($fine > 0 && $issue->student_id) {
                self::postFineToLedger($issue, $fine);
            }

            return $issue->fresh();
        });
    }

    /** Mark issues past their due date as overdue (called by the return flow + reports). */
    public static function refreshOverdue(string $schoolId): int
    {
        return BookIssue::where('school_id', $schoolId)->where('status', 'issued')
            ->whereDate('due_date', '<', today())->update(['status' => 'overdue']);
    }

    public static function overdueIssues(string $schoolId)
    {
        self::refreshOverdue($schoolId);

        return BookIssue::where('school_id', $schoolId)->where('status', 'overdue')->with(['book', 'member', 'student'])->get();
    }

    /** Post a library fine as a Phase 4 fee demand + ledger entry. */
    protected static function postFineToLedger(BookIssue $issue, int $finePaise): void
    {
        $student = $issue->student;
        if (! $student) {
            return;
        }
        $head = FeeHead::firstOrCreate(
            ['school_id' => $issue->school_id, 'code' => 'LIB-FINE'],
            ['name' => 'Library Fine', 'category' => 'library', 'description' => 'Overdue library book fine.', 'is_active' => true]
        );
        $period = today()->format('Y-m');
        $installment = (int) FeeDemand::where('school_id', $issue->school_id)->where('student_id', $student->id)
            ->where('fee_head_id', $head->id)->where('billing_period', $period)->count();
        $demand = FeeDemand::create([
            'school_id' => $issue->school_id, 'student_id' => $student->id,
            'academic_session_id' => $student->academic_session_id, 'fee_head' => $head->name,
            'fee_head_id' => $head->id, 'installment_no' => $installment, 'billing_period' => $period,
            'amount_paise' => $finePaise, 'due_date' => today()->addDays(7)->toDateString(),
            'status' => 'unpaid', 'notes' => "Library fine — {$issue->book->title} ({$issue->id}).",
        ]);
        LedgerService::append($issue->school_id, $student->id, $student->academic_session_id, 'demand', $finePaise,
            FeeDemand::class, $demand->id, "Library fine — {$issue->book->title}");
    }
}
