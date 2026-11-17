<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicSession\StoreAcademicSessionRequest;
use App\Http\Requests\AcademicSession\UpdateAcademicSessionRequest;
use App\Models\AcademicSession;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    public function index(Request $request)
    {
        $sessions = $this->orderedQuery()->paginate($this->perPage($request));

        return view('administration.academic-sessions.index', [
            'sessions' => $sessions,
            'perPage' => $this->perPage($request),
        ]);
    }

    public function exportPdf()
    {
        $rows = $this->orderedQuery()->get()->map(fn (AcademicSession $session) => [
            $session->label(),
            $session->start_date?->format('j F Y') ?? '—',
            $session->is_active ? 'Active' : 'Inactive',
        ])->all();

        return $this->exportListPdf('Academic Sessions', ['Session', 'Start Date', 'Status'], $rows);
    }

    public function create()
    {
        return view('administration.academic-sessions.create');
    }

    public function store(StoreAcademicSessionRequest $request)
    {
        $session = AcademicSession::create($this->payload($request));

        return redirect()->route('administration.academic-sessions.index')
            ->with('status', "Academic session \"{$session->label()}\" created.");
    }

    public function edit(AcademicSession $academicSession)
    {
        return view('administration.academic-sessions.edit', [
            'session' => $academicSession,
        ]);
    }

    public function update(UpdateAcademicSessionRequest $request, AcademicSession $academicSession)
    {
        $academicSession->update($this->payload($request));

        return redirect()->route('administration.academic-sessions.index')
            ->with('status', "Academic session \"{$academicSession->label()}\" updated.");
    }

    public function destroy(AcademicSession $academicSession)
    {
        $label = $academicSession->label();

        try {
            $academicSession->delete();
        } catch (QueryException $e) {
            return redirect()->route('administration.academic-sessions.index')
                ->with('error', "Cannot delete \"{$label}\" — this session is used by existing records. Mark it inactive instead.");
        }

        return redirect()->route('administration.academic-sessions.index')
            ->with('status', "Academic session \"{$label}\" deleted.");
    }

    private function orderedQuery()
    {
        return AcademicSession::orderByDesc('academic_year')->orderByDesc('semester');
    }

    private function payload(StoreAcademicSessionRequest $request): array
    {
        return [
            'semester' => (int) $request->validated('semester'),
            'academic_year' => $request->validated('academic_year'),
            'start_date' => $request->validated('start_date'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
