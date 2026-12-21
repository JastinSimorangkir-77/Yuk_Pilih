<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\User;

class PollResultService
{
    public function canViewResults(User $user, Poll $poll, bool $hasVoted): bool
    {
        return $user->isAdmin() || $poll->isEnded() || $hasVoted;
    }

    /**
     * Calculate anonymous vote counts for a poll (no division weighting).
     * Every voter has exactly 1 vote. Winner is determined by highest vote count.
     *
     * @return array<string, mixed>
     */
    public function calculate(Poll $poll): array
    {
        $poll->loadMissing(['choices', 'votes']);

        $choices = $poll->choices;
        $totalVotes = $poll->votes->count();
        $totalEligibleVoters = User::query()->where('role', 'user')->count();
        // If admins also vote, include them cleanly so participation never exceeds 100%
        $totalAccounts = User::query()->count();
        $denominator = max($totalEligibleVoters, $totalVotes);
        if ($totalVotes > $totalEligibleVoters) {
            $denominator = $totalAccounts;
        }
        $participationRate = $denominator > 0
            ? min(100, round(($totalVotes / $denominator) * 100, 1))
            : 0.0;

        $counts = [];
        foreach ($choices as $choice) {
            $counts[$choice->id] = 0;
        }
        foreach ($poll->votes as $vote) {
            $chId = (int) $vote->choice_id;
            if (array_key_exists($chId, $counts)) {
                $counts[$chId]++;
            }
        }

        $maxVotes = ! empty($counts) ? max($counts) : 0;
        $leaderCount = 0;
        if ($maxVotes > 0) {
            foreach ($counts as $c) {
                if ($c === $maxVotes) {
                    $leaderCount++;
                }
            }
        }

        $results = [];
        foreach ($choices as $choice) {
            $voteCount = (int) ($counts[$choice->id] ?? 0);
            $percentage = $totalVotes > 0
                ? round(($voteCount / $totalVotes) * 100, 1)
                : 0.0;

            $isLeading = $maxVotes > 0 && $voteCount === $maxVotes;
            $status = '—';
            if ($isLeading) {
                $status = $leaderCount > 1 ? 'Seri' : ($poll->isEnded() ? 'Pemenang' : 'Unggul');
            }

            $results[] = [
                'choice_id' => $choice->id,
                'label' => $choice->label,
                'total_votes' => $voteCount,
                'votes' => $voteCount,
                'percentage' => $percentage,
                'is_leading' => $isLeading,
                'is_tie' => $isLeading && $leaderCount > 1,
                'status' => $status,
            ];
        }

        // Compute competition ranking (1, 1, 3) for clean reporting
        $sorted = $results;
        usort($sorted, function (array $a, array $b) {
            if ($b['total_votes'] !== $a['total_votes']) {
                return $b['total_votes'] <=> $a['total_votes'];
            }

            return strcmp($a['label'], $b['label']);
        });

        $rank = 0;
        $prevVotes = null;
        foreach ($sorted as $index => &$row) {
            if ($prevVotes === null || $row['total_votes'] !== $prevVotes) {
                $rank = $index + 1;
                $prevVotes = $row['total_votes'];
            }
            $row['rank'] = $rank;
        }
        unset($row);

        $rankMap = [];
        foreach ($sorted as $row) {
            $rankMap[$row['choice_id']] = $row['rank'];
        }
        foreach ($results as &$row) {
            $row['rank'] = $rankMap[$row['choice_id']] ?? 1;
        }
        unset($row);

        return [
            'total_votes' => $totalVotes,
            'total_eligible_voters' => $totalAccounts,
            'participation_rate' => $participationRate,
            'is_tie' => $leaderCount > 1,
            'max_votes' => $maxVotes,
            'results' => $results,
            'ranked_results' => $sorted,
        ];
    }

    /**
     * Format a poll summary/detail payload safely.
     *
     * @return array<string, mixed>
     */
    public function formatPoll(Poll $poll, User $user, bool $includeResults = false): array
    {
        $poll->loadMissing(['choices', 'creator:id,username,name']);

        $hasVoted = $poll->votes()->where('user_id', $user->id)->exists();
        $canViewResults = $this->canViewResults($user, $poll, $hasVoted);
        $serverNow = now('Asia/Jakarta');

        $payload = [
            'id' => $poll->id,
            'title' => $poll->title,
            'description' => $poll->description,
            'deadline' => $poll->deadline->copy()->setTimezone('Asia/Jakarta')->toIso8601String(),
            'deadline_formatted' => $poll->deadline->copy()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
            'server_now' => $serverNow->toIso8601String(),
            'status' => $poll->isEnded() ? 'ended' : 'ongoing',
            'is_ended' => $poll->isEnded(),
            'has_voted' => $hasVoted,
            'can_view_results' => $canViewResults,
            'created_by' => $poll->creator ? [
                'id' => $poll->creator->id,
                'name' => $poll->creator->name,
                'username' => $poll->creator->username,
            ] : null,
            'choices' => $poll->choices->map(fn ($choice) => [
                'id' => $choice->id,
                'label' => $choice->label,
            ])->values()->all(),
            'total_votes' => $canViewResults ? $poll->votes()->count() : null,
        ];

        if ($includeResults) {
            if ($canViewResults) {
                $calculated = $this->calculate($poll);
                $payload['results'] = $calculated['results'];
                $payload['ranked_results'] = $calculated['ranked_results'];
                $payload['total_votes'] = $calculated['total_votes'];
                $payload['total_eligible_voters'] = $calculated['total_eligible_voters'];
                $payload['participation_rate'] = $calculated['participation_rate'];
                $payload['is_tie'] = $calculated['is_tie'];
            } else {
                $payload['results'] = null;
                $payload['ranked_results'] = null;
            }
        }

        return $payload;
    }
}
