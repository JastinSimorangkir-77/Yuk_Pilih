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
        $totalAccounts = User::count();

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
                'total_accounts' => $totalAccounts,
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
                    'division_id' => null,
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
        /** @var User $actor */
        $actor = Auth::guard('web')->user();

        $poll->load(['choices', 'votes', 'creator:id,name']);
        $calculated = $this->resultService->calculate($poll);
        $now = now('Asia/Jakarta');
        $reportCode = 'YP-' . str_pad((string) $poll->id, 4, '0', STR_PAD_LEFT) . '-' . $now->format('YmdHi');
        $filename = 'Laporan-Hasil-' . Str::slug($poll->title) . '-' . $now->format('Ymd-His') . '.csv';

        $leaders = collect($calculated['ranked_results'])
            ->where('is_leading', true)
            ->where('total_votes', '>', 0);

        $outcomeSummary = 'Belum Ada Suara';
        if ($leaders->isNotEmpty()) {
            $leaderLabels = $leaders->pluck('label')->implode(' & ');
            $outcomeSummary = ($leaders->count() > 1 ? 'Seri: ' : '') . $leaderLabels . ' (' . $leaders->first()['total_votes'] . ' suara)';
        }

        return response()->streamDownload(function () use ($poll, $calculated, $now, $reportCode, $actor, $outcomeSummary) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Indonesian characters & Unicode block rendering in Excel
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            $divider = ['============================================================'];

            // Report Header
            fputcsv($out, ['LAPORAN RESMI HASIL PEMUNGUTAN SUARA — YUK_PILIH']);
            fputcsv($out, ['SMK Bina Mandiri Multimedia • Sistem Voting Anonim']);
            fputcsv($out, $divider);
            fputcsv($out, []);

            // Section A: Poll Information
            fputcsv($out, ['A. INFORMASI JAJAK PENDAPAT']);
            fputcsv($out, ['Kode Laporan', $reportCode]);
            fputcsv($out, ['Judul', $poll->title]);
            fputcsv($out, ['Deskripsi', $poll->description ?: '-']);
            fputcsv($out, ['Dibuat Oleh', $poll->creator->name ?? 'Administrator']);
            fputcsv($out, ['Batas Waktu', $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB']);
            fputcsv($out, ['Status Jajak Pendapat', $poll->isEnded() ? 'Selesai (Hasil Final)' : 'Sedang Berjalan (Hasil Sementara)']);
            fputcsv($out, ['Waktu Cetak Laporan', $now->translatedFormat('d F Y, H:i:s') . ' WIB']);
            fputcsv($out, ['Dicetak Oleh', $actor->name . ' (' . $actor->roleLabel() . ')']);
            fputcsv($out, []);

            // Section B: Participation Summary
            fputcsv($out, ['B. RINGKASAN PARTISIPASI & HASIL']);
            fputcsv($out, ['Indikator', 'Nilai', 'Keterangan']);
            fputcsv($out, ['Total Suara Masuk', $calculated['total_votes'], 'Suara sah & anonim (1 akun = 1 suara)']);
            fputcsv($out, ['Total Akun Terdaftar', $calculated['total_eligible_voters'], 'Seluruh pengguna aktif di sistem']);
            fputcsv($out, ['Tingkat Partisipasi', number_format($calculated['participation_rate'], 1, '.', '') . '%', 'Rasio suara masuk terhadap total akun']);
            fputcsv($out, ['Jumlah Opsi Pilihan', count($calculated['ranked_results']), 'Pilihan yang tersedia pada jajak pendapat']);
            fputcsv($out, ['Hasil Teratas', $outcomeSummary, $poll->isEnded() ? 'Keputusan akhir pemungutan suara' : 'Posisi sementara hingga batas waktu']);
            fputcsv($out, []);

            // Section C: Detailed Ranked Voting Results
            fputcsv($out, ['C. RINCIAN PEROLEHAN SUARA (BERDASARKAN PERINGKAT)']);
            fputcsv($out, ['Peringkat', 'Opsi Pilihan', 'Jumlah Suara', 'Persentase (%)', 'Distribusi Visual', 'Status']);

            foreach ($calculated['ranked_results'] as $row) {
                $filled = (int) round(($row['percentage'] / 100) * 20);
                $bar = str_repeat('█', $filled) . str_repeat('░', max(0, 20 - $filled));

                fputcsv($out, [
                    '#' . $row['rank'],
                    $row['label'],
                    $row['total_votes'],
                    number_format($row['percentage'], 1, '.', '') . '%',
                    $bar,
                    $row['status'],
                ]);
            }

            // Total Footer Row
            fputcsv($out, [
                '',
                'TOTAL KESELURUHAN',
                $calculated['total_votes'],
                $calculated['total_votes'] > 0 ? '100.0%' : '0.0%',
                '',
                $poll->isEnded() ? 'FINAL' : 'SEMENTARA',
            ]);
            fputcsv($out, []);

            // Section D: Audit & Integrity Statement
            fputcsv($out, ['D. CATATAN INTEGRITAS & PENGESAHAN']);
            fputcsv($out, ['Kerahasiaan Suara', 'Laporan ini bersifat anonim. Identitas pemilih dan pilihannya tidak pernah disimpan atau ditampilkan dalam laporan hasil.']);
            fputcsv($out, ['Integritas Data', 'Setiap akun hanya diizinkan memberikan 1 suara per jajak pendapat dengan penguncian unik di tingkat basis data.']);
            fputcsv($out, ['Referensi Waktu', 'Seluruh waktu mengacu pada zona waktu server Asia/Jakarta (WIB).']);
            fputcsv($out, []);
            fputcsv($out, ['Mengetahui,', '', '', 'Penanggung Jawab,', '']);
            fputcsv($out, []);
            fputcsv($out, []);
            fputcsv($out, ['( ________________________ )', '', '', '( ' . $actor->name . ' )', '']);
            fputcsv($out, ['Panitia / Pimpinan', '', '', $actor->roleLabel(), '']);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
