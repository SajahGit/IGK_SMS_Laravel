<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Support\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveBranchContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isBranchAdmin()) {
            $branch = $user->branch_id
                ? Branch::withoutGlobalScope('assigned-branch')->where('is_active', true)->find($user->branch_id)
                : null;

            if (! $branch || ! $user->is_active) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => 'Your branch assignment is missing or inactive. Contact the Super Admin.']);
            }

            // Pin the branch; any stale/tampered session value is discarded.
            $request->session()->put('active_branch_id', $branch->id);
            View::share('branchContextOptions', collect());
            View::share('activeBranch', $branch);
            View::share('allCampusesSelected', false);

            return $next($request);
        }

        if (! BranchContext::canAccessAllBranches($user)) {
            View::share('branchContextOptions', collect());

            return $next($request);
        }

        $branches = Branch::withoutGlobalScope('assigned-branch')
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        if (BranchContext::canAccessAllBranches($user) && ! $request->session()->get('branch_context_initialized')) {
            $request->session()->put('active_branch_id', 'all');
            $request->session()->put('branch_context_initialized', true);
        }

        $selectedBranchId = $request->session()->get('active_branch_id');
        $activeBranch = $selectedBranchId === 'all'
            ? null
            : $branches->firstWhere('id', (int) $selectedBranchId);
        if (! $activeBranch) {
            if ($selectedBranchId !== 'all') {
                $activeBranch = $branches->first();
                if ($activeBranch) {
                    $request->session()->put('active_branch_id', $activeBranch->id);
                } else {
                    $request->session()->forget('active_branch_id');
                }
            }
        }

        View::share('branchContextOptions', $branches);
        View::share('activeBranch', $activeBranch);
        View::share('allCampusesSelected', $selectedBranchId === 'all');

        return $next($request);
    }
}
