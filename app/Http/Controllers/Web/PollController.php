<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Choice;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
use App\Services\PollResultService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PollController extends Controller
{
    public function __construct(
        private readonly PollResultService $resultService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $now = now('Asia/Jakarta');

        $query = Poll::query()->with(['choices', 'creator:id,name']);

        if ($status === 'ongoing') {
            $query->where('deadline', '>', $now);
        } elseif ($status === 'ended') {
            $query->where('deadline', '<=', $now);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $polls = $query->orderByDesc('created_at')->get();
        $userVotedPollIds = Vote::query()
            ->where('user_id', $user->id)
            ->pluck('poll_id')
            ->all();

        $totalAll = Poll::count();
        $totalOngoing = Poll::where('deadline', '>', $now)->count();
        $totalEnded = Poll::where('deadline', '<=', $now)->count();

        $voteCounts = Vote::query()
            ->selectRaw('poll_id, COUNT(*) as total')
            ->groupBy('poll_id')
            ->pluck('total', 'poll_id');

        $totalVotesAll = Vote::count();
        $totalDivisions = \App\Models\Division::count();
        $totalVoters = User::where('role', 'user')->count();

        return view('polls.index', [
            'polls' => $polls,
            'status' => $status,
            'search' => $search,
            'userVotedPollIds' => $userVotedPollIds,
            'voteCounts' => $voteCounts,
            'stats' => [
                'all' => $totalAll,
                'ongoing' => $totalOngoing,
                'ended' => $totalEnded,
                'user_voted' => count($userVotedPollIds),
                'total_votes_all' => $totalVotesAll,
                'total_divisions' => $totalDivisions,
                'total_voters' => $totalVoters,
            ],
            'serverNow' => $now->toIso8601String(),
        ]);
    }

    public function results(): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $now = now('Asia/Jakarta');

        $polls = Poll::query()
            ->with(['choices', 'votes', 'creator:id,name'])
            ->orderByDesc('deadline')
            ->get();

        $userVotedPollIds = Vote::query()
            ->where('user_id', $user->id)
            ->pluck('poll_id')
            ->all();

        $items = $polls->map(function (Poll $poll) use ($user, $userVotedPollIds) {
            $hasVoted = in_array($poll->id, $userVotedPollIds, true);
            $canView = $this->resultService->canViewResults($user, $poll, $hasVoted);

            return [
                'poll' => $poll,
                'has_voted' => $hasVoted,
                'can_view' => $canView,
                'calculated' => $canView ? $this->resultService->calculate($poll) : null,
            ];
        });

        return view('polls.results', [
            'items' => $items,
            'serverNow' => $now->toIso8601String(),
        ]);
    }

    public function create(): View
    {
        return view('polls.create', [
            'defaultDeadline' => now('Asia/Jakarta')->addDays(2)->setTime(17, 0)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();

        // Filter out empty choice strings before validation
        $rawChoices = $request->input('choices', []);
        if (is_array($rawChoices)) {
            $cleaned = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $rawChoices), fn ($v) => $v !== ''));
            $request->merge(['choices' => $cleaned]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['required', 'date'],
            'choices' => ['required', 'array', 'min:2'],
            'choices.*' => ['required', 'string', 'max:255'],
        ], [
            'title.required' => 'Judul jajak pendapat wajib diisi.',
            'deadline.required' => 'Batas waktu wajib ditentukan.',
            'deadline.date' => 'Format batas waktu tidak valid.',
            'choices.required' => 'Tambahkan minimal 2 pilihan.',
            'choices.min' => 'Minimal harus ada 2 pilihan yang berbeda.',
            'choices.*.required' => 'Label pilihan tidak boleh kosong.',
        ]);

        $deadline = Carbon::parse($validated['deadline'], 'Asia/Jakarta');
        if ($deadline->lessThanOrEqualTo(now('Asia/Jakarta'))) {
            return back()
                ->withInput()
                ->withErrors(['deadline' => 'Batas waktu harus berada di masa mendatang (WIB).']);
        }

        $poll = DB::transaction(function () use ($validated, $deadline, $user) {
            $poll = Poll::create([
                'title' => trim($validated['title']),
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
                'deadline' => $deadline,
                'created_by' => $user->id,
            ]);

            foreach ($validated['choices'] as $label) {
                Choice::create([
                    'poll_id' => $poll->id,
                    'label' => trim($label),
                ]);
            }

            return $poll;
        });

        return redirect()->route('polls.show', $poll->id)
            ->with('success', 'Jajak pendapat berhasil dibuat dan dipublikasikan.');
    }

    public function show(Poll $poll): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $poll->load(['choices', 'creator:id,name,username']);

        $hasVoted = Vote::query()
            ->where('poll_id', $poll->id)
            ->where('user_id', $user->id)
            ->exists();

        $canViewResults = $this->resultService->canViewResults($user, $poll, $hasVoted);
        $calculated = $canViewResults ? $this->resultService->calculate($poll) : null;

        return view('polls.show', [
            'poll' => $poll,
            'hasVoted' => $hasVoted,
            'canViewResults' => $canViewResults,
            'calculated' => $calculated,
            'serverNow' => now('Asia/Jakarta')->toIso8601String(),
        ]);
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();

        $validated = $request->validate([
            'choice_id' => ['required', 'integer'],
        ], [
            'choice_id.required' => 'Pilih salah satu opsi terlebih dahulu.',
        ]);

        if ($poll->isEnded()) {
            return redirect()->route('polls.show', $poll->id)
                ->with('error', 'Jajak pendapat telah berakhir. Suara tidak dapat dikirim.');
        }

        $choice = Choice::where('id', $validated['choice_id'])
            ->where('poll_id', $poll->id)
            ->first();

        if (! $choice) {
            return redirect()->route('polls.show', $poll->id)
                ->with('error', 'Pilihan tidak ditemukan pada jajak pendapat ini.');
        }

        try {
            DB::transaction(function () use ($poll, $choice, $user) {
                Vote::create([
                    'poll_id' => $poll->id,
                    'choice_id' => $choice->id,
                    'user_id' => $user->id,
                    'division_id' => $user->division_id,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || in_array($e->errorInfo[1] ?? null, [1062, 19], true)) {
                return redirect()->route('polls.show', $poll->id)
                    ->with('warning', 'Anda sudah memberikan suara pada jajak pendapat ini.');
            }

            throw $e;
        }

        return redirect()->route('polls.show', $poll->id)
            ->with('success', 'Suara Anda telah direkam secara anonim. Terima kasih sudah berpartisipasi.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $title = $poll->title;
        $poll->delete();

        return redirect()->route('polls.index')
            ->with('success', "Jajak pendapat \"{$title}\" berhasil dihapus.");
    }

    public function exportCsv(Poll $poll): StreamedResponse
    {
        $poll->load(['choices', 'votes']);
        $calculated = $this->resultService->calculate($poll);
        $exportedAt = now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB';
        $filename = 'laporan-yuk-pilih-' . Str::slug($poll->title) . '-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($poll, $calculated, $exportedAt) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean display in Microsoft Excel
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['LAPORAN HASIL JAJAK PENDAPAT — YUK_PILIH']);
            fputcsv($out, ['Judul', $poll->title]);
            fputcsv($out, ['Batas Waktu', $poll->deadline->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB']);
            fputcsv($out, ['Status', $poll->isEnded() ? 'Selesai' : 'Sedang Berjalan']);
            fputcsv($out, ['Waktu Ekspor', $exportedAt]);
            fputcsv($out, ['Total Suara Masuk', $calculated['total_votes']]);
            fputcsv($out, []);

            fputcsv($out, ['RINGKASAN POIN AKHIR']);
            fputcsv($out, ['Pilihan', 'Total Poin', 'Total Suara', 'Persentase Poin (%)']);
            foreach ($calculated['results'] as $row) {
                fputcsv($out, [
                    $row['label'],
                    number_format($row['points'], 2, '.', ''),
                    $row['total_votes'],
                    number_format($row['percentage'], 1, '.', ''),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['RINCIAN PER DIVISI']);

            $header = ['Divisi', 'Partisipasi (Suara/Anggota)', 'Status', 'Kontribusi Poin'];
            foreach ($poll->choices as $choice) {
                $header[] = 'Suara: ' . $choice->label;
                $header[] = 'Poin: ' . $choice->label;
            }
            fputcsv($out, $header);

            foreach ($calculated['division_breakdown'] as $div) {
                $line = [
                    $div['division_name'],
                    $div['total_votes'] . '/' . $div['total_members'],
                    $div['status'],
                    number_format($div['point_contribution'], 2, '.', ''),
                ];
                foreach ($div['choices'] as $c) {
                    $line[] = $c['votes'];
                    $line[] = number_format($c['points'], 2, '.', '');
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
