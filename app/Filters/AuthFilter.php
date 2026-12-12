<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * This little guard runs BEFORE a page is shown.
 *
 *  - Not logged in?          -> send back to the login page.
 *  - Staff opening an Admin  -> send back to the dashboard with a message.
 *    page?
 *
 * It is written once here instead of being copy-pasted into every controller.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Nobody is logged in.
        if (! $session->get('UserID')) {
            return redirect()->to('/login');
        }

        // Read the account fresh, so switching it off or changing its role works at once.
        $user = (new UserModel())->find($session->get('UserID'));
        if (! $user || (int) $user['isActive'] !== 1) {
            $session->remove(['UserID', 'Fullname', 'UserType']);

            return redirect()->to('/login')->with('error', 'This account is not active. Ask the Admin to turn it on.');
        }
        $session->set('UserType', $user['UserType']);

        // The route asked for 'auth:admin' but this person is only Staff.
        if ($arguments && in_array('admin', $arguments, true) && $user['UserType'] !== 'Admin') {
            return redirect()->to('/dashboard')->with('error', 'That page is for the Admin only.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do after the page is shown.
    }
}
