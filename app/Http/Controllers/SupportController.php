<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ContactStatus;
use App\Repositories\Contracts\ContactSubmissionRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(
        private readonly ContactSubmissionRepositoryInterface $repository,
    ) {}

    public function index(): View
    {
        return view('support.index');
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = $this->repository->query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return datatables()->eloquent($query)
            ->addColumn('actions', fn($sub) => $sub->id)
            ->toJson();
    }

    public function updateStatus(int $id, Request $request): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:pending,resolved,ignored'],
        ]);

        $submission = $this->repository->findById($id);
        $status = ContactStatus::from($request->status);

        $this->repository->updateStatus($submission, $status);

        return back()->with('success', 'Ticket status updated to ' . ucfirst($status->value) . '.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $submission = $this->repository->findById($id);
        $this->repository->delete($submission);

        return back()->with('success', 'Ticket deleted successfully.');
    }
}
