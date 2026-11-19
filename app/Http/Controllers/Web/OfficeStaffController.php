<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// El gerente gestiona el personal de su sucursal (agentes y mecánicos).
class OfficeStaffController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user();
        abort_unless($manager->branch_id, 403);

        $users = User::ofBranch($manager->branch_id)
            ->whereKeyNot($manager->id)
            ->with('branch')
            ->orderBy('name')
            ->paginate(15);

        $manager->load('branch');

        return view('office.staff.index', compact('users', 'manager'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $manager = $request->user();
        abort_unless($manager->branch_id && $user->worksAt($manager->branch_id), 404);
        abort_unless($user->id !== $manager->id, 403);

        $data = $request->validate([
            'rol' => ['required', 'in:' . implode(',', [User::CUSTOMER, User::AGENT, User::MECHANIC])],
        ]);

        // Si deja de ser empleado pierde la sucursal
        $user->update([
            'rol'       => $data['rol'],
            'branch_id' => $data['rol'] === User::CUSTOMER ? null : $user->branch_id,
        ]);

        return back()->with('success', __('Staff role updated.'));
    }
}
