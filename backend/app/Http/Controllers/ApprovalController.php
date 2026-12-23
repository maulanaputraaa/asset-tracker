<?php

namespace App\Http\Controllers;

use App\Events\TenantNotification;
use App\Models\ApprovalRequest;
use App\Models\ApprovalAction;
use App\Models\ApprovalWorkflowStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function pending(Request $request): JsonResponse
    {
        $pending = ApprovalRequest::where('status', 'Pending')
            ->where('current_step', '>', 0)
            ->with(['approvable', 'requester', 'workflow.steps'])
            ->get();

        return response()->json($pending);
    }

    public function decide(ApprovalRequest $approvalRequest, Request $request): JsonResponse
    {
        if ($approvalRequest->status !== 'Pending') {
            return response()->json(['message' => 'Request is not pending.'], 422);
        }

        $request->validate([
            'action' => 'required|in:Approve,Reject,RequestChanges',
            'comment' => 'nullable|string|max:1000',
        ]);

        $actor = $request->user();

        // FR-6A.7: segregation of duties
        if ((int) $actor->id === (int) $approvalRequest->requester_id) {
            return response()->json(['message' => 'You cannot approve your own request.'], 403);
        }

        // FR-6A: approver step harus cocok dengan konfigurasi workflow (role atau user ID).
        $currentStep = ApprovalWorkflowStep::where('workflow_id', $approvalRequest->workflow_id)
            ->where('step_order', $approvalRequest->current_step)
            ->first();
        if ($currentStep) {
            $allowed = $currentStep->approver_type === 'role'
                ? $actor->role === $currentStep->approver_value
                : (int) $actor->id === (int) $currentStep->approver_value;
            if (! $allowed) {
                return response()->json(['message' => 'You are not the approver for this step.'], 403);
            }
        }

        ApprovalAction::create([
            'approval_request_id' => $approvalRequest->id,
            'approver_id' => $actor->id,
            'action' => $request->action,
            'comment' => $request->comment,
        ]);

        // AC7: keputusan approval masuk audit log
        activity('approval')->performedOn($approvalRequest)->causedBy($actor)
            ->withProperties(['action' => $request->action, 'comment' => $request->comment])
            ->log('Approval ' . strtolower($request->action));

        if ($request->action === 'Reject' || $request->action === 'RequestChanges') {
            $approvalRequest->update([
                'status' => $request->action === 'RequestChanges' ? 'Changes Requested' : 'Rejected',
            ]);
            $this->notify($approvalRequest, $request->action === 'RequestChanges' ? 'Perubahan diminta' : 'Approval ditolak',
                $request->comment ?: 'Pengajuan #' . $approvalRequest->id . ' oleh ' . $actor->name . '.');

            return response()->json(['message' => ucfirst(strtolower($request->action)) . '.']);
        }

        $step = ApprovalWorkflowStep::where('workflow_id', $approvalRequest->workflow_id)
            ->where('step_order', $approvalRequest->current_step + 1)
            ->first();

        if ($step) {
            $approvedStep = $approvalRequest->current_step;
            $approvalRequest->update(['current_step' => $approvedStep + 1]);
            $this->notify($approvalRequest, 'Menunggu approval', 'Pengajuan #' . $approvalRequest->id . ' lanjut ke step ' . ($approvedStep + 1) . '.');

            return response()->json(['message' => 'Step ' . $approvedStep . ' approved. Next step pending.']);
        }

        $approvalRequest->update([
            'status' => 'Approved',
            'approved_at' => now(),
        ]);

        $this->executePostApproval($approvalRequest);
        $this->notify($approvalRequest, 'Approval selesai', 'Pengajuan #' . $approvalRequest->id . ' disetujui.');

        return response()->json(['message' => 'Fully approved. Action executed.']);
    }

    protected function notify(ApprovalRequest $request, string $title, string $message): void
    {
        broadcast(new TenantNotification((int) $request->tenant_id, $title, $message));
    }

    protected function executePostApproval(ApprovalRequest $request): void
    {
        $approvable = $request->approvable;

        if (! $approvable) {
            return;
        }

        match (get_class($approvable)) {
            \App\Models\Transfer::class => $approvable->update(['status' => 'Approved']),
            \App\Models\WorkOrder::class => $approvable->update([
                'status' => $approvable->technician_id ? 'Assigned' : 'Open',
            ]),
            default => null,
        };
    }
}