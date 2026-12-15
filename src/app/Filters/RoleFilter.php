<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * RBAC filter. Usage: 'role' (any logged-in user) or 'role:admin,organizer'.
 * Guests are redirected to /login, logged-in users with the wrong role get 403.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        // Read the account on every request, so deactivating or demoting a user takes effect immediately.
        $user = $session->get('user_id')
            ? db_connect()->table('users u')->select('u.status, r.role_name')->join('roles r', 'r.id = u.role_id')
                ->where('u.id', $session->get('user_id'))->get()->getRowArray()
            : null;

        if (! $user || $user['status'] !== 'active') {
            $session->remove(['user_id', 'name', 'role']);
            if ($request->getMethod() === 'GET') {
                $session->set('redirect_to', current_url());
            }

            return redirect()->to('/login')->with('error', 'Please log in first.');
        }
        $session->set('role', $user['role_name']);

        if ($arguments && ! in_array($user['role_name'], $arguments, true)) {
            return service('response')->setStatusCode(403)
                ->setBody('<h1>403 Forbidden</h1><p>You do not have access to this page. <a href="' . base_url() . '">Home</a></p>');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
