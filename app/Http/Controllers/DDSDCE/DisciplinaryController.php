<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Controller;
use App\Http\Requests\DisciplinaryRecord\StoreDisciplinaryRecordRequest;
use App\Http\Requests\DisciplinaryRecord\UpdateDisciplinaryRecordRequest;
use App\Mail\DisciplinaryCancelledMail;
use App\Mail\DisciplinaryNoticeMail;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordPhoto;
use App\Models\Offense;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class DisciplinaryController extends Controller
{
    public function index(Request $request)
    {
        $sort = $request->get('sort', 'created_at');
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';
        $search = $request->get('search');
        $status = $request->get('status');
        $filterMonth = $request->get('month');
        $filterYear = $request->get('year');

        $records = $this->filteredQuery($sort, $direction, $search, $status, $filterMonth, $filterYear)
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('ddsdce.disciplinary.index', [
            'records' => $records,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
            'status' => $status,
            'filterMonth' => $filterMonth,
            'filterYear' => $filterYear,
            'perPage' => $this->perPage($request),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $sort = $request->get('sort', 'created_at');
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';
        $search = $request->get('search');
        $status = $request->get('status');
        $filterMonth = $request->get('month');
        $filterYear = $request->get('year');

        $records = $this->filteredQuery($sort, $direction, $search, $status, $filterMonth, $filterYear)->get();

        $rows = $records->map(fn (DisciplinaryRecord $record) => [
            $record->student->name,
            $record->student->matric_no,
            $record->date->format('d M Y'),
            $record->offense->name ?? '—',
            ucfirst($record->status),
            $record->notified_at ? $record->due_date->format('d M Y') : '—',
            $record->notified_at ? 'Sent' : 'Not Sent',
            $record->status !== 'cancelled' ? '—' : ($record->closure_notified_at ? 'Sent' : 'Not Sent'),
        ])->all();

        $parts = [];
        if ($search) {
            $parts[] = "Search: \"{$search}\"";
        }
        if ($status) {
            $parts[] = 'Status: '.ucfirst($status);
        }
        if ($filterMonth) {
            $parts[] = 'Month: '.date('F', mktime(0, 0, 0, (int) $filterMonth, 1));
        }
        if ($filterYear) {
            $parts[] = "Year: {$filterYear}";
        }

        return $this->exportListPdf(
            'Disciplinary Records',
            ['Student', 'Matric No.', 'Date', 'Offense', 'Status', 'Due Date', 'Disciplinary Notice', 'Case Closed'],
            $rows,
            implode(', ', $parts)
        );
    }

    private function filteredQuery(string $sort, string $direction, ?string $search, ?string $status, $filterMonth, $filterYear)
    {
        $sortable = [
            'student_name' => 'students.name',
            'matric_no' => 'students.matric_no',
            'date' => 'disciplinary_records.date',
            'offense' => 'offenses.name',
            'location' => 'disciplinary_records.location',
            'status' => 'disciplinary_records.status',
            'due_date' => 'disciplinary_records.due_date',
            'created_at' => 'disciplinary_records.created_at',
        ];

        $sortColumn = $sortable[$sort] ?? $sortable['created_at'];

        return DisciplinaryRecord::query()
            ->select('disciplinary_records.*')
            ->join('students', 'students.id', '=', 'disciplinary_records.student_id')
            ->leftJoin('offenses', 'offenses.id', '=', 'disciplinary_records.offense_id')
            ->with(['student', 'offense'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('students.name', 'like', "%{$search}%")
                        ->orWhere('students.matric_no', 'like', "%{$search}%")
                        ->orWhere('offenses.name', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('disciplinary_records.status', $status);
            })
            ->when($filterMonth, function ($query) use ($filterMonth) {
                $query->whereMonth('disciplinary_records.date', $filterMonth);
            })
            ->when($filterYear, function ($query) use ($filterYear) {
                $query->whereYear('disciplinary_records.date', $filterYear);
            })
            ->orderBy($sortColumn, $direction)
            ->orderByDesc('disciplinary_records.id');
    }

    public function create()
    {
        return view('ddsdce.disciplinary.create', $this->formData());
    }

    public function store(StoreDisciplinaryRecordRequest $request)
    {
        $data = $request->validated();

        $record = DisciplinaryRecord::create([
            'student_id' => $data['student_id'],
            'email' => $data['email'] ?? null,
            'date' => $data['date'],
            'offense_id' => $data['offense_id'] ?? null,
            'location' => $data['location'],
            'remarks' => $data['remarks'] ?? null,
            'status' => 'pending',
            'due_date' => now()->addDays(14),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->storePhotos($record, $request->file('photos', []));

        return $this->redirectToEmailPanel(
            $record,
            "Disciplinary record for {$record->student->name} created. Copy the notice below into your email, attach the photos, send it, then click \"Mark as Sent\".",
        );
    }

    public function show(DisciplinaryRecord $disciplinaryRecord)
    {
        $disciplinaryRecord->load(['student.program', 'student.department.kulliyyah', 'offense', 'creator', 'updater', 'photos']);

        // Until the notice is marked as sent, preview the deadline it will
        // get when sent today (Mark as Sent sets the same date).
        $preview = clone $disciplinaryRecord;
        if (! $preview->notified_at) {
            $preview->due_date = today()->addDays(14);
        }

        return view('ddsdce.disciplinary.show', [
            'disciplinaryRecord' => $disciplinaryRecord,
            'emailPreviewRecord' => $preview,
            'salutationTitle' => $disciplinaryRecord->student->salutationTitle(),
            'noticeSubject' => DisciplinaryNoticeMail::SUBJECT,
            'closureSubject' => DisciplinaryCancelledMail::SUBJECT,
        ]);
    }

    public function edit(DisciplinaryRecord $disciplinaryRecord)
    {
        $disciplinaryRecord->load(['student.program', 'student.department.kulliyyah', 'photos']);

        return view('ddsdce.disciplinary.edit', [
            'disciplinaryRecord' => $disciplinaryRecord,
            ...$this->formData(),
        ]);
    }

    public function update(UpdateDisciplinaryRecordRequest $request, DisciplinaryRecord $disciplinaryRecord)
    {
        $data = $request->validated();

        $disciplinaryRecord->update([
            'student_id' => $data['student_id'],
            'email' => $data['email'] ?? null,
            'date' => $data['date'],
            'offense_id' => $data['offense_id'] ?? null,
            'location' => $data['location'],
            'remarks' => $data['remarks'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        $this->storePhotos($disciplinaryRecord, $request->file('photos', []));

        return $this->redirectToEmailPanel($disciplinaryRecord, "Disciplinary record for {$disciplinaryRecord->student->name} updated.");
    }

    public function destroyPhoto(DisciplinaryRecord $disciplinaryRecord, DisciplinaryRecordPhoto $photo)
    {
        abort_unless($photo->disciplinary_record_id === $disciplinaryRecord->id, 404);

        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        return redirect()->route('ddsdce.disciplinary.edit', $disciplinaryRecord)
            ->with('status', 'Photo removed.');
    }

    public function destroy(DisciplinaryRecord $disciplinaryRecord)
    {
        $name = $disciplinaryRecord->student->name;

        $disciplinaryRecord->delete();

        return redirect()->route('ddsdce.disciplinary.index')
            ->with('status', "Disciplinary record for {$name} deleted.");
    }

    public function cancel(Request $request, DisciplinaryRecord $disciplinaryRecord)
    {
        if ($disciplinaryRecord->status !== 'pending') {
            return redirect()->route('ddsdce.disciplinary.index')
                ->with('error', 'Only pending records can be cancelled.');
        }

        $disciplinaryRecord->update([
            'status' => 'cancelled',
            'resolved_at' => now(),
            'updated_by' => $request->user()->id,
        ]);

        return $this->redirectToEmailPanel(
            $disciplinaryRecord,
            "Disciplinary record for {$disciplinaryRecord->student->name} cancelled. Copy the case-closed email below, send it to the student, then click \"Mark as Sent\".",
        );
    }

    /**
     * Staff emailed the notice manually — record it and start the 14 days.
     */
    public function markNoticeSent(DisciplinaryRecord $disciplinaryRecord)
    {
        if ($disciplinaryRecord->status !== 'pending') {
            return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
                ->with('error', 'Only pending records have a notice to send.');
        }

        $disciplinaryRecord->update([
            'notified_at' => now(),
            'due_date' => today()->addDays(14),
        ]);

        return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
            ->with('status', "Notice marked as sent. The student must visit the DDSDCE Office by {$disciplinaryRecord->due_date->format('d M Y')}.");
    }

    public function markClosureSent(DisciplinaryRecord $disciplinaryRecord)
    {
        if ($disciplinaryRecord->status !== 'cancelled') {
            return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
                ->with('error', 'Only cancelled records have a case-closed email.');
        }

        $disciplinaryRecord->update(['closure_notified_at' => now()]);

        return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
            ->with('status', 'Case-closed email marked as sent.');
    }

    /**
     * Optional: send the notice through the system's mailer instead.
     */
    public function sendNoticeEmail(DisciplinaryRecord $disciplinaryRecord)
    {
        if ($disciplinaryRecord->status !== 'pending') {
            return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
                ->with('error', 'Only pending records have a notice to send.');
        }

        return $this->redirectWithSendResult($disciplinaryRecord, 'Notice', $this->sendNotice($disciplinaryRecord));
    }

    public function sendClosureEmail(DisciplinaryRecord $disciplinaryRecord)
    {
        if ($disciplinaryRecord->status !== 'cancelled') {
            return redirect()->route('ddsdce.disciplinary.show', $disciplinaryRecord)
                ->with('error', 'Only cancelled records have a case-closed email.');
        }

        return $this->redirectWithSendResult($disciplinaryRecord, 'Case-closed email', $this->sendCancellation($disciplinaryRecord));
    }

    private function storePhotos(DisciplinaryRecord $record, array $photos): void
    {
        foreach ($photos as $photo) {
            if (! $photo) {
                continue;
            }

            $path = $photo->store('disciplinary-photos', 'public');

            DisciplinaryRecordPhoto::create([
                'disciplinary_record_id' => $record->id,
                'path' => $path,
            ]);
        }
    }

    /**
     * Email the notice (with the photo evidence attached) and start the
     * 14-day window from the moment it is actually sent.
     *
     * @return 'sent'|'no_email'|'failed'
     */
    private function sendNotice(DisciplinaryRecord $record): string
    {
        $record->loadMissing(['student', 'offense', 'photos']);
        $email = $record->recipientEmail();

        if (! $email) {
            return 'no_email';
        }

        $record->update(['due_date' => today()->addDays(14)]);

        try {
            Mail::to($email)->send(new DisciplinaryNoticeMail($record));
        } catch (\Throwable $e) {
            Log::error('Failed to send disciplinary notice email', [
                'disciplinary_record_id' => $record->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return 'failed';
        }

        $record->update(['notified_at' => now()]);

        return 'sent';
    }

    /**
     * @return 'sent'|'no_email'|'failed'
     */
    private function sendCancellation(DisciplinaryRecord $record): string
    {
        $record->loadMissing(['student', 'offense']);
        $email = $record->recipientEmail();

        if (! $email) {
            return 'no_email';
        }

        try {
            Mail::to($email)->send(new DisciplinaryCancelledMail($record));
        } catch (\Throwable $e) {
            Log::error('Failed to send disciplinary cancellation email', [
                'disciplinary_record_id' => $record->id,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return 'failed';
        }

        $record->update(['closure_notified_at' => now()]);

        return 'sent';
    }

    private function redirectToEmailPanel(DisciplinaryRecord $record, string $message): RedirectResponse
    {
        $redirect = redirect()->route('ddsdce.disciplinary.show', $record)->with('status', $message);

        if (! $record->recipientEmail()) {
            $redirect->with('warning', 'No email address on this record. Edit the record to add the student\'s email before sending.');
        }

        return $redirect;
    }

    /**
     * @param  'sent'|'no_email'|'failed'  $result
     */
    private function redirectWithSendResult(DisciplinaryRecord $record, string $what, string $result): RedirectResponse
    {
        $redirect = redirect()->route('ddsdce.disciplinary.show', $record);

        return match ($result) {
            'sent' => $redirect->with('status', "{$what} sent by the system to {$record->recipientEmail()}."),
            'no_email' => $redirect->with('warning', 'No email address on this record — nothing was sent.'),
            default => $redirect->with('warning', "{$what} could not be sent by the system (the error has been logged). Copy it below and send it manually instead."),
        };
    }

    private function formData(): array
    {
        return [
            'students' => Student::with(['program', 'department.kulliyyah'])->orderBy('name')->get(),
            'offenses' => Offense::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
