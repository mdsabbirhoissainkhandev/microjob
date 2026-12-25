<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AssignmentDayStatus;
use App\Enums\AssignmentStatus;
use App\Enums\RewardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\ReviewDayRequest;
use App\Http\Requests\Assignment\SubmitDayRequest;
use App\Http\Requests\Bug\StoreBugRequest;
use App\Http\Resources\AssignmentDayResource;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\BugReportResource;
use App\Models\Assignment;
use App\Models\AssignmentDay;
use App\Models\BugReport;
use App\Models\Reward;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssignmentController extends Controller
{
    use ApiResponse;

    /**
     * List all testing assignments assigned to current tester.
     */
    public function mine(Request $request): JsonResponse
    {
        $assignments = Assignment::where('tester_id', $request->user()->id)
            ->with(['project.owner', 'days'])
            ->latest()
            ->get();

        return $this->success(
            AssignmentResource::collection($assignments),
            'My assignments retrieved successfully.'
        );
    }

    /**
     * View assignment details with 14-day schedule and bugs.
     */
    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('view', $assignment);

        $assignment->load(['project.owner', 'tester', 'days.reviewer', 'bugs']);

        return $this->success(
            new AssignmentResource($assignment),
            'Assignment details retrieved successfully.'
        );
    }

    /**
     * Owner starts the testing clock (sets 14-day schedule).
     */
    public function start(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('start', $assignment);

        return DB::transaction(function () use ($assignment) {
            $startDate = now();
            $endDate = now()->addDays(14);

            $assignment->update([
                'status' => AssignmentStatus::ACTIVE,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);

            // Assign scheduled dates for day 1 through 14
            foreach ($assignment->days as $day) {
                $day->update([
                    'scheduled_date' => $startDate->copy()->addDays($day->day_number - 1)->toDateString(),
                ]);
            }

            return $this->success(
                new AssignmentResource($assignment->fresh(['days', 'project'])),
                'Testing assignment activated and 14-day timeline started.'
            );
        });
    }

    /**
     * Tester submits daily screenshot and feedback (Endpoint #23).
     */
    public function submitDay(SubmitDayRequest $request, Assignment $assignment, AssignmentDay $day): JsonResponse
    {
        Gate::authorize('submitDay', $assignment);

        if ($day->assignment_id !== $assignment->id) {
            return $this->error('The requested day does not belong to this assignment.', 422);
        }

        // Validate scheduled date rule (cannot submit future days)
        if ($day->scheduled_date && now()->startOfDay()->lt($day->scheduled_date->startOfDay())) {
            return $this->error('You cannot submit testing feedback ahead of the scheduled date.', 422);
        }

        $screenshotPath = $request->file('screenshot')->store("assignments/{$assignment->id}", 'public');

        $day->update([
            'status' => AssignmentDayStatus::SUBMITTED,
            'screenshot_path' => $screenshotPath,
            'feedback' => $request->feedback,
            'submitted_at' => now(),
        ]);

        return $this->success(
            new AssignmentDayResource($day),
            "Day {$day->day_number} feedback submitted successfully."
        );
    }

    /**
     * Owner/Admin approves, rejects, or requests resubmission for a day (Endpoint #24).
     */
    public function reviewDay(ReviewDayRequest $request, Assignment $assignment, AssignmentDay $day): JsonResponse
    {
        Gate::authorize('reviewDay', $assignment);

        if ($day->assignment_id !== $assignment->id) {
            return $this->error('The requested day does not belong to this assignment.', 422);
        }

        $day->update([
            'status' => $request->status,
            'review_feedback' => $request->review_feedback,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return $this->success(
            new AssignmentDayResource($day->fresh('reviewer')),
            "Day {$day->day_number} review updated to {$request->status}."
        );
    }

    /**
     * Tester requests completion after all 14 days are approved (Endpoint #25).
     */
    public function complete(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('requestCompletion', $assignment);

        $approvedDaysCount = $assignment->days()
            ->where('status', AssignmentDayStatus::APPROVED)
            ->count();

        if ($approvedDaysCount < 14) {
            return $this->error("All 14 days must be approved before requesting completion. Currently approved: {$approvedDaysCount}/14.", 422);
        }

        return DB::transaction(function () use ($assignment) {
            $assignment->update([
                'status' => AssignmentStatus::COMPLETION_REQUESTED,
                'completed_at' => now(),
            ]);

            // Create pending reward record
            Reward::firstOrCreate([
                'assignment_id' => $assignment->id,
            ], [
                'user_id' => $assignment->tester_id,
                'amount' => $assignment->project->reward_per_tester,
                'status' => RewardStatus::PENDING,
            ]);

            return $this->success(
                new AssignmentResource($assignment->fresh(['days', 'project'])),
                'Testing completion requested. Pending owner approval.'
            );
        });
    }

    /**
     * Owner approves tester completion and transitions reward to approved (Endpoint #26).
     */
    public function approve(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('approve', $assignment);

        return DB::transaction(function () use ($assignment) {
            $assignment->update([
                'status' => AssignmentStatus::APPROVED,
                'approved_at' => now(),
            ]);

            // Move reward from pending to approved
            $reward = Reward::where('assignment_id', $assignment->id)->first();
            if ($reward) {
                $reward->update([
                    'status' => RewardStatus::APPROVED,
                ]);
            }

            return $this->success(
                new AssignmentResource($assignment->fresh(['days', 'project'])),
                'Assignment approved. Reward is now approved and queued for finance release.'
            );
        });
    }

    /**
     * List bugs for this assignment.
     */
    public function bugs(Request $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('view', $assignment);

        $bugs = $assignment->bugs()->with(['tester', 'reviewer'])->latest()->get();

        return $this->success(
            BugReportResource::collection($bugs),
            'Bug reports retrieved successfully.'
        );
    }

    /**
     * Tester submits a bug report (Endpoint #27).
     */
    public function storeBug(StoreBugRequest $request, Assignment $assignment): JsonResponse
    {
        Gate::authorize('submitBug', $assignment);

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store("bugs/{$assignment->id}", 'public');
        }

        $bug = $assignment->bugs()->create([
            'tester_id' => $request->user()->id,
            'title' => $request->title,
            'description' => $request->description,
            'severity' => $request->severity,
            'steps_to_reproduce' => $request->steps_to_reproduce,
            'evidence_path' => $evidencePath,
        ]);

        return $this->success(
            new BugReportResource($bug->load('tester')),
            'Bug report submitted successfully.',
            201
        );
    }
}
