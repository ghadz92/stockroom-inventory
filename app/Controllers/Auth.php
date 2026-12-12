<?php

namespace App\Controllers;

use App\Models\UserModel;

// Handles logging in and logging out.
class Auth extends BaseController
{
    // Show the login page.
    public function index()
    {
        // Already logged in? Go straight to the dashboard.
        if (session()->get('UserID')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login');
    }

    // Check the username and password that were typed in.
    public function login()
    {
        // At most 5 tries a minute per address, so passwords cannot be guessed all day.
        if (! service('throttler')->check('login_' . md5($this->request->getIPAddress()), 5, MINUTE)) {
            return redirect()->to('/login')->with('error', 'Too many tries. Wait a minute and try again.');
        }

        $username = (string) $this->request->getPost('Username');
        $password = (string) $this->request->getPost('Password');

        $userModel = new UserModel();
        $user      = $userModel->where('Username', $username)->first();

        // password_verify compares the typed password with the scrambled one in the database.
        // An unknown username is checked against a fixed hash so it takes as long as a real one.
        $hash = $user['Password'] ?? '$2y$12$S7avLpqfzTnccIG9h./5hOGz93sX3QP6nQ/1LTc5xYXJQX47uQKpC';
        if (! password_verify($password, $hash) || ! $user) {
            return redirect()->to('/login')->with('error', 'Wrong username or password.');
        }

        // Only now say why: the password was right, but the account is waiting for approval or switched off.
        if ((int) $user['isActive'] !== 1) {
            return redirect()->to('/login')->with('error', 'This account is not active yet. Ask the Admin to turn it on.');
        }

        // Correct! A fresh session id stops an old one planted by someone else from being reused.
        session()->regenerate(true);
        session()->set([
            'UserID'   => $user['UserID'],
            'Fullname' => $user['Fullname'],
            'UserType' => $user['UserType'],
        ]);

        return redirect()->to('/dashboard');
    }

    // Show the sign up page.
    public function signup()
    {
        if (session()->get('UserID')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/signup');
    }

    // Save a new account. The person picks Admin or Staff, but the account stays switched off
    // until an Admin approves it, so picking Admin gives no access by itself.
    public function register()
    {
        // At most 5 sign-ups an hour per address, so nobody can fill the Admin's Users list with pending accounts.
        if (! service('throttler')->check('signup_' . md5($this->request->getIPAddress()), 5, HOUR)) {
            return redirect()->to('/signup')->with('error', 'Too many sign-ups from this address. Try again later.');
        }

        $rules = [
            'Fullname'        => 'required|max_length[100]',
            'UserType'        => 'required|in_list[Admin,Staff]',
            'Username'        => 'required|max_length[50]|is_unique[UserTB.Username]',
            'Password'        => 'required|min_length[8]',
            'PasswordConfirm' => 'required|matches[Password]',
        ];

        // Plain-language messages for the two mistakes people actually make here
        $messages = [
            'Username'        => ['is_unique' => 'That username is taken. Try another one.'],
            'PasswordConfirm' => ['matches' => 'The two passwords do not match.'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $userModel = new UserModel();
        $userModel->insert([
            'Username' => $this->request->getPost('Username'),
            'Fullname' => $this->request->getPost('Fullname'),
            'Password' => password_hash($this->request->getPost('Password'), PASSWORD_DEFAULT),
            // in_list above guarantees this is exactly 'Admin' or 'Staff'.
            'UserType' => $this->request->getPost('UserType'),
            // Never trust the form for this: not active until an Admin approves.
            'isActive' => 0,
        ]);

        return redirect()->to('/login')
            ->with('success', 'Account created. Wait for an Admin to approve it before logging in.');
    }

    // Forget who is logged in and go back to the login page.
    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}
