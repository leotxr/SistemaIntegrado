<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(
        private AccessControlRepositoryInterface $accessControlRepository
    ) {
    }

    /**
     * Handle the incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function __invoke(Request $request)
    {
        $permissions = $this->accessControlRepository->allPermissions();
        $roles = $this->accessControlRepository->allRoles();

        return view('settings.roles-and-permissions', compact('permissions', 'roles'));
    }
}
