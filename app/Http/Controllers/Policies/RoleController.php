<?php

namespace App\Http\Controllers\Policies;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AssignRolePermissionRequest;
use App\Http\Requests\Settings\StoreRoleRequest;
use App\Services\AccessControlService;

class RoleController extends Controller
{
    public function __construct(
        private AccessControlService $accessControl
    ) {
    }

    public function store(StoreRoleRequest $request)
    {
        $this->accessControl->createRole($request->validated('role_name'));

        return back()->with('status', 'role-stored');
    }

    public function set_permission(AssignRolePermissionRequest $request)
    {
        $this->accessControl->assignPermission(
            (int) $request->validated('role_id'),
            (int) $request->validated('permission_id')
        );

        return back()->with('status', 'role-stored');
    }
}
