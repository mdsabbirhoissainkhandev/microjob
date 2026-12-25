<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bug\ReviewBugRequest;
use App\Http\Resources\BugReportResource;
use App\Models\BugReport;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BugController extends Controller
{
    use ApiResponse;

    /**
     * Owner reviews a bug report (accept/reject).
     */
    public function review(ReviewBugRequest $request, BugReport $bug): JsonResponse
    {
        $projectOwnerId = $bug->assignment->project->owner_id;

        if ($request->user()->id !== $projectOwnerId && ! $request->user()->isAdmin()) {
            return $this->error('Unauthorized to review this bug report.', 403);
        }

        $bug->update([
            'status' => $request->status,
            'review_comment' => $request->review_comment,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return $this->success(
            new BugReportResource($bug->fresh(['tester', 'reviewer'])),
            "Bug report marked as {$request->status}."
        );
    }
}
