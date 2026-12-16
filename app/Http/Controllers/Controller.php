<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Branch the current user is working in (null = owner looking at all branches). */
    protected function branchId(): ?int
    {
        return auth()->user()->activeBranchId();
    }

    /** Stop employees from opening another branch's record by changing the URL. */
    protected function checkBranch(?int $branchId): void
    {
        abort_unless(auth()->user()->canAccessBranch($branchId), 403, 'This record belongs to another branch.');
    }
}
