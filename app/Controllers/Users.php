<?php

namespace App\Controllers;

use App\Models\UserModel;

// Add and edit the people who are allowed to log in. Admin only.
class Users extends BaseController
{
    // Show the list of accounts.
    public function index()
    {
        $builder = db_connect()->table('UserTB')->select('UserID, Username, Fullname, UserType, isActive')->orderBy('Fullname', 'ASC');
        [$users, $pager] = $this->listPage($builder, null, ['Fullname', 'Username', 'UserType']);

        return view('users/index', ['users' => $users, 'pager' => $pager]);
    }

    // Show a blank form for a new account.
    public function create()
    {
        return view('users/form', ['user' => null]);
    }

    // Show the same form, already filled in with an existing account.
    public function edit($id)
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (! $user) {
            return redirect()->to('/users')->with('error', 'That user was not found.');
        }

        return view('users/form', ['user' => $user]);
    }

    // Save the form. Works for both "new" and "edit".
    public function save()
    {
        $id = (int) $this->request->getPost('UserID'); // int cast keeps POST text out of the is_unique rule string

        $rules = [
            // The username may not already be taken by somebody else.
            'Username' => "required|max_length[50]|is_unique[UserTB.Username,UserID,{$id}]",
            'Fullname' => 'required|max_length[100]',
            'UserType' => 'required|in_list[Admin,Staff]',
        ];

        // A new account must have a password. When editing, leaving it blank keeps the old one.
        if (! $id) {
            $rules['Password'] = 'required|min_length[8]';
        } elseif ($this->request->getPost('Password') !== '') {
            $rules['Password'] = 'min_length[8]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $userModel = new UserModel();

        $data = [
            'Username' => $this->request->getPost('Username'),
            'Fullname' => $this->request->getPost('Fullname'),
            'UserType' => $this->request->getPost('UserType'),
        ];

        // password_hash scrambles the password so nobody can read it in the database.
        $password = $this->request->getPost('Password');

        if ($password !== '') {
            $data['Password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($id) {
            $userModel->update($id, $data);
            $message = 'User updated.';
        } else {
            $data['isActive'] = 1;
            $userModel->insert($data);
            $message = 'User added.';
        }

        return redirect()->to('/users')->with('success', $message);
    }

    // Switch an account on or off.
    public function toggle($id)
    {
        // Do not let the Admin switch off their own account and get locked out.
        if ($id == session()->get('UserID')) {
            return redirect()->to('/users')->with('error', 'You cannot switch off your own account.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (! $user) {
            return redirect()->to('/users')->with('error', 'That user was not found.');
        }

        $userModel->update($id, ['isActive' => $user['isActive'] ? 0 : 1]);

        return redirect()->to('/users')->with('success', 'Account updated.');
    }
}
