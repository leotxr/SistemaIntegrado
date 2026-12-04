<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserGroupRequest;
use App\Http\Requests\Users\UpdateUserPasswordRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\UpdateUserRoleRequest;
use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Repositories\Contracts\UserGroupRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\UserService;

class UserController extends Controller
{
    public function __construct(
        private UserService $users,
        private UserRepositoryInterface $userRepository,
        private UserGroupRepositoryInterface $groupRepository,
        private AccessControlRepositoryInterface $accessControlRepository
    ) {
    }

    public function index()
    {
        return view('users.usuarios');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $groups = $this->groupRepository->allForSelection();
        $permissions = $this->accessControlRepository->allPermissions();
        $roles = $this->accessControlRepository->allRoles();

        return view('users.create', compact('groups', 'permissions', 'roles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $photo = $request->file('photo');
        unset($data['photo']);

        $this->users->create($data, $photo);

        return back()->with('status', 'user-created');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $permissions = $this->accessControlRepository->allPermissions();
        $roles = $this->accessControlRepository->allRoles();
        $groups = $this->groupRepository->allForSelection();

        return view('users.edit', compact('user', 'permissions', 'roles', 'groups'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateUserRequest $request, $id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $data = $request->validated();
        unset($data['profile_img'], $data['signature']);

        $this->users->update(
            $user,
            $data,
            $request->file('profile_img'),
            $request->file('signature')
        );

        return back()->with('status', 'user-updated');
    }

    public function setUserRole(UpdateUserRoleRequest $request, $id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $this->users->assignRole($user, $request->validated('role'));

        return back()->with('status', 'permission-updated');
    }

    public function removeUserRole(UpdateUserRoleRequest $request, $id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $this->users->removeRole($user, $request->validated('role'));

        return back()->with('status', 'permission-updated');
    }

    public function setUserGroup(UpdateUserGroupRequest $request, $id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $this->users->updateGroup($user, (int) $request->validated('group'));

        return back()->with('status', 'group-updated');
    }

    public function passwordUpdate(UpdateUserPasswordRequest $request, $id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $this->users->updatePassword($user, $request->validated('password'));

        return back()->with('status', 'password-updated');
    }



    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $user = $this->userRepository->findOrFail((int) $id);
        $this->users->delete($user);

        return redirect()->route('users.index')->with('success', 'Usuário excluído com sucesso!');
    }
}
