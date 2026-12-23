<?php

namespace App\Http\Controllers;

use App\Models\ApprovalWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApprovalWorkflowController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            ApprovalWorkflow::with('steps')->orderBy('request_type')->orderBy('name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);

        $workflow = DB::transaction(function () use ($data) {
            $workflow = ApprovalWorkflow::create([
                'request_type' => $data['request_type'],
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
            ]);
            $this->syncSteps($workflow, $data['steps']);
            $this->deactivateOthers($workflow);

            return $workflow;
        });

        return response()->json($workflow->load('steps'), 201);
    }

    public function update(Request $request, ApprovalWorkflow $approvalWorkflow): JsonResponse
    {
        $data = $this->validateData($request);

        DB::transaction(function () use ($data, $approvalWorkflow) {
            $approvalWorkflow->update([
                'request_type' => $data['request_type'],
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? $approvalWorkflow->is_active,
            ]);
            $this->syncSteps($approvalWorkflow, $data['steps']);
            $this->deactivateOthers($approvalWorkflow);
        });

        return response()->json($approvalWorkflow->fresh()->load('steps'));
    }

    public function destroy(ApprovalWorkflow $approvalWorkflow): JsonResponse
    {
        $approvalWorkflow->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'request_type' => ['required', Rule::in(['Transfer', 'Asset', 'WorkOrder'])],
            'name' => 'required|string|max:255',
            'is_active' => 'sometimes|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.step_order' => 'required|integer|min:1',
            'steps.*.approver_type' => ['required', Rule::in(['role', 'user'])],
            'steps.*.approver_value' => 'required|string|max:100',
        ]);
    }

    private function syncSteps(ApprovalWorkflow $workflow, array $steps): void
    {
        $workflow->steps()->delete();
        foreach (array_values($steps) as $i => $step) {
            $workflow->steps()->create([
                'step_order' => $step['step_order'] ?? $i + 1,
                'approver_type' => $step['approver_type'],
                'approver_value' => $step['approver_value'],
            ]);
        }
    }

    // Hanya satu workflow aktif per jenis pengajuan: matikan yang lain.
    private function deactivateOthers(ApprovalWorkflow $workflow): void
    {
        if (! $workflow->is_active) {
            return;
        }
        ApprovalWorkflow::where('request_type', $workflow->request_type)
            ->where('id', '!=', $workflow->id)
            ->update(['is_active' => false]);
    }
}
