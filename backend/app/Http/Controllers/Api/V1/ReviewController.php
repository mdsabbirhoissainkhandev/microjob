<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Assignment;
use App\Models\Review;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    use ApiResponse;

    /**
     * Submit rating and comment for tester after assignment completion (Endpoint #37).
     */
    public function store(StoreReviewRequest $request): JsonResponse
    {
        $assignment = Assignment::with('project')->findOrFail($request->assignment_id);

        if ($assignment->project->owner_id !== $request->user()->id) {
            return $this->error('Only the project owner can review the tester.', 403);
        }

        if (! in_array($assignment->status, [AssignmentStatus::APPROVED, AssignmentStatus::COMPLETED], true)) {
            return $this->error('Review can only be submitted after assignment approval or completion.', 422);
        }

        $review = Review::create([
            'assignment_id' => $assignment->id,
            'reviewer_id' => $request->user()->id,
            'reviewee_id' => $assignment->tester_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return $this->success(
            new ReviewResource($review->load(['reviewer', 'reviewee'])),
            'Review submitted successfully.',
            201
        );
    }
}
