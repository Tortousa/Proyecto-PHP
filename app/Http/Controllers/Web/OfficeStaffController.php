<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// El gerente gestiona el personal de su sucursal (agentes y mecánicos). Permisos → BranchPolicy.
class OfficeStaffController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user();
        $branch  = $this->branchOf($manager);
        $this->authorize('manageStaff', $branch);

        $users = User::ofBranch($branch)
            ->whereKeyNot($manager->id)
            ->with('branch')
            ->orderBy('name')
            ->paginate(15);

        $manager->setRelation('branch', $branch);

        return view('office.staff.index', compact('users', 'manager'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $manager = $request->user();
        $this->authorize('changeRole', [$this->branchOf($manager), $user]);

        $data = $request->validate([
            'rol' => ['required', Rule::in([User::CUSTOMER, User::AGENT, User::MECHANIC])],
        ]);

        // Si deja de ser empleado pierde la sucursal
        $user->update([
            'rol'       => $data['rol'],
            'branch_id' => $data['rol'] === User::CUSTOMER ? null : $user->branch_id,
        ]);

        return back()->with('success', __('Staff role updated.'));
    }

    // Sucursal del gerente; sin sucursal asignada no hay personal que gestionar
    private function branchOf(User $manager): Branch
    {
        abort_unless($manager->branch_id, 403);

        return $manager->branch ?? Branch::findOrFail($manager->branch_id);
    }
}
