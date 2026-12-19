<?php

namespace App\Services;

use App\Models\Division;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Collection;

class PollResultService
{
    public function canViewResults(User $user, Poll $poll, bool $hasVoted): bool
    {
        return $user->isAdmin() || $poll->isEnded() || $hasVoted;
    }

    /**
     * Calculate anonymous, division-weighted results for a poll.
     * Each division contributes at most 1 point per poll:
     * - No votes => "Belum Ada Suara", 0 points
     * - Single top choice => "Menang", 1 point to that choice
     * - Tied top choices => "Seri", 1 point split equally among tied winners
     *
     * @return array<string, mixed>
     */
    public function calculate(Poll $poll): array
    {
        $poll->loadMissing(['choices', 'votes']);

        /** @var Collection<int, Division> $divisions */
        $divisions = Division::query()
            ->withCount(['users as total_members' => function ($query) {
                $query->where('role', 'user');
            }])
            ->orderBy('name')
            ->get();

        $choices = $poll->choices;
        $choicePoints = [];
        $choiceVoteCounts = [];

        foreach ($choices as $choice) {
            $choicePoints[$choice->id] = 0.0;
            $choiceVoteCounts[$choice->id] = 0;
        }

        // Aggregate votes by division_id and choice_id without exposing user identities
        $voteCountsByDivision = [];
        foreach ($poll->votes as $vote) {
            $divId = (int) $vote->division_id;
            $chId = (int) $vote->choice_id;
            $voteCountsByDivision[$divId][$chId] = ($voteCountsByDivision[$divId][$chId] ?? 0) + 1;
            if (array_key_exists($chId, $choiceVoteCounts)) {
                $choiceVoteCounts[$chId]++;
            }
        }

        $divisionBreakdown = [];
        $totalPointsAllocated = 0.0;

        foreach ($divisions as $division) {
            $countsForDiv = $voteCountsByDivision[$division->id] ?? [];
            $totalVotesInDiv = array_sum($countsForDiv);

            $choiceDetails = [];
            $maxVotes = 0;

            foreach ($choices as $choice) {
                $count = (int) ($countsForDiv[$choice->id] ?? 0);
                if ($count > $maxVotes) {
                    $maxVotes = $count;
                }
                $choiceDetails[] = [
                    'choice_id' => $choice->id,
                    'label' => $choice->label,
                    'votes' => $count,
                    'points' => 0.0,
                    'is_winner' => false,
                ];
            }

            if ($totalVotesInDiv === 0) {
                $status = 'Belum Ada Suara';
                $pointContribution = 0.0;
                $winnerLabels = [];
            } else {
                $winnersIndexes = [];
                foreach ($choiceDetails as $index => $detail) {
                    if ($detail['votes'] === $maxVotes && $maxVotes > 0) {
                        $winnersIndexes[] = $index;
                    }
                }

                $winnerCount = count($winnersIndexes);
                $pointPerWinner = round(1 / $winnerCount, 2);

                if ($winnerCount === 1) {
                    $status = 'Menang';
                    $pointContribution = 1.0;
                } else {
                    $status = 'Seri';
                    $pointContribution = $pointPerWinner;
                }

                $winnerLabels = [];
                foreach ($winnersIndexes as $idx) {
                    $choiceDetails[$idx]['is_winner'] = true;
                    $choiceDetails[$idx]['points'] = $pointPerWinner;
                    $winnerLabels[] = $choiceDetails[$idx]['label'];
                    $choicePoints[$choiceDetails[$idx]['choice_id']] = round(
                        ($choicePoints[$choiceDetails[$idx]['choice_id']] ?? 0.0) + $pointPerWinner,
                        2
                    );
                }

                $totalPointsAllocated = round($totalPointsAllocated + 1.0, 2);
            }

            $divisionBreakdown[] = [
                'division_id' => $division->id,
                'division_name' => $division->name,
                'total_members' => (int) $division->total_members,
                'total_votes' => $totalVotesInDiv,
                'participation_label' => $division->name . ' • ' . $totalVotesInDiv . '/' . $division->total_members . ' suara',
                'status' => $status,
                'point_contribution' => $pointContribution,
                'winners' => $winnerLabels,
                'choices' => $choiceDetails,
            ];
        }

        $maxTotalPoints = count($divisions);
        $results = [];
        foreach ($choices as $choice) {
            $pts = round($choicePoints[$choice->id] ?? 0.0, 2);
            $percentage = $totalPointsAllocated > 0
                ? round(($pts / $totalPointsAllocated) * 100, 1)
                : 0.0;

            $results[] = [
                'choice_id' => $choice->id,
                'label' => $choice->label,
                'points' => $pts,
                'total_votes' => $choiceVoteCounts[$choice->id] ?? 0,
                'percentage' => $percentage,
            ];
        }

        // Sort copy by points desc for summary winner insight (keep original choice order in results)
        $highestPoints = ! empty($results) ? max(array_column($results, 'points')) : 0.0;
        $leadingChoiceIds = [];
        if ($highestPoints > 0) {
            foreach ($results as $row) {
                if ($row['points'] === $highestPoints) {
                    $leadingChoiceIds[] = $row['choice_id'];
                }
            }
        }

        foreach ($results as &$row) {
            $row['is_leading'] = in_array($row['choice_id'], $leadingChoiceIds, true);
        }
        unset($row);

        return [
            'total_votes' => $poll->votes->count(),
            'total_divisions' => $maxTotalPoints,
            'total_points_allocated' => $totalPointsAllocated,
            'results' => $results,
            'division_breakdown' => $divisionBreakdown,
        ];
    }

    /**
     * Format a poll summary/detail payload safely.
     *
     * @return array<string, mixed>
     */
    public function formatPoll(Poll $poll, User $user, bool $includeBreakdown = false): array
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

        if ($includeBreakdown) {
            if ($canViewResults) {
                $calculated = $this->calculate($poll);
                $payload['results'] = $calculated['results'];
                $payload['division_breakdown'] = $calculated['division_breakdown'];
                $payload['total_points_allocated'] = $calculated['total_points_allocated'];
                $payload['total_divisions'] = $calculated['total_divisions'];
                $payload['total_votes'] = $calculated['total_votes'];
            } else {
                $payload['results'] = null;
                $payload['division_breakdown'] = null;
            }
        }

        return $payload;
    }
}
