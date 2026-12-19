<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Choice;
use App\Models\Poll;
use App\Models\User;
use App\Models\Vote;
use App\Services\PollResultService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    public function __construct(
        private readonly PollResultService $resultService
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $now = now('Asia/Jakarta');

        $query = Poll::query()->with(['choices', 'creator:id,username,name']);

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

        $data = $polls->map(fn (Poll $poll) => $this->resultService->formatPoll($poll, $user, false));

        return response()->json([
            'server_now' => $now->toIso8601String(),
            'filter' => $status,
            'search' => $search,
            'data' => $data,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'deadline' => ['required', 'date'],
            'choices' => ['required', 'array', 'min:2'],
            'choices.*' => ['required', 'string', 'max:255'],
        ], [
            'title.required' => 'Judul jajak pendapat wajib diisi.',
            'deadline.required' => 'Batas waktu wajib diisi.',
            'deadline.date' => 'Format batas waktu tidak valid.',
            'choices.required' => 'Pilihan wajib diisi.',
            'choices.min' => 'Minimal harus ada 2 pilihan.',
            'choices.*.required' => 'Label pilihan tidak boleh kosong.',
        ]);

        $deadline = Carbon::parse($validated['deadline'], 'Asia/Jakarta');
        if ($deadline->lessThanOrEqualTo(now('Asia/Jakarta'))) {
            return response()->json([
                'message' => 'Batas waktu harus berada di masa mendatang.',
                'errors' => [
                    'deadline' => ['Batas waktu harus berada di masa mendatang.'],
                ],
            ], 422);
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

        return response()->json([
            'message' => 'Jajak pendapat berhasil dibuat.',
            'data' => $this->resultService->formatPoll($poll, $user, true),
        ], 201);
    }

    public function show(int $pollId): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $poll = Poll::with(['choices', 'creator:id,username,name'])->find($pollId);
        if (! $poll) {
            return response()->json([
                'message' => 'Jajak pendapat tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $this->resultService->formatPoll($poll, $user, true),
        ]);
    }

    public function vote(int $pollId, int $choiceId): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $poll = Poll::find($pollId);
        if (! $poll) {
            return response()->json([
                'message' => 'Jajak pendapat tidak ditemukan.',
            ], 404);
        }

        if ($poll->isEnded()) {
            return response()->json([
                'message' => 'Jajak pendapat telah berakhir. Suara tidak dapat diterima.',
            ], 422);
        }

        $choice = Choice::where('id', $choiceId)
            ->where('poll_id', $poll->id)
            ->first();

        if (! $choice) {
            return response()->json([
                'message' => 'Pilihan tidak ditemukan pada jajak pendapat ini.',
            ], 404);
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
            // SQLSTATE 23000: Integrity constraint violation (unique user_id + poll_id)
            if ($e->getCode() === '23000' || in_array($e->errorInfo[1] ?? null, [1062, 19], true)) {
                return response()->json([
                    'message' => 'Anda sudah memberikan suara pada jajak pendapat ini.',
                ], 409);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Suara Anda berhasil direkam secara anonim.',
            'data' => $this->resultService->formatPoll($poll->fresh(['choices', 'creator:id,username,name']), $user, true),
        ], 201);
    }

    public function destroy(int $pollId): JsonResponse
    {
        $poll = Poll::find($pollId);
        if (! $poll) {
            return response()->json([
                'message' => 'Jajak pendapat tidak ditemukan.',
            ], 404);
        }

        $poll->delete();

        return response()->json([
            'message' => 'Jajak pendapat berhasil dihapus.',
        ]);
    }
}
