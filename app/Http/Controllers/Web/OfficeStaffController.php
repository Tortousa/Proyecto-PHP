<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OfficeStaffController extends Controller
{
    public function index(Request $request): View
    {
        $manager = $request->user();
        abort_unless($manager->branch_city_id, 403);

        $users = User::where('branch_city_id', $manager->branch_city_id)
            ->whereKeyNot($manager->id)
            ->with('branchCity')
            ->orderBy('name')
            ->paginate(15);

        return view('office.staff.index', compact('users'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $manager = $request->user();
        abort_unless($manager->branch_city_id && $user->branch_city_id === $manager->branch_city_id, 404);
        abort_unless($user->id !== $manager->id, 403);

        $data = $request->validate([
            'rol' => ['required', 'in:user,agente_entrega,mecanico_taller'],
        ]);

        $user->update(['rol' => $data['rol']]);

        return back()->with('success', 'Rol del personal actualizado.');
    }
}