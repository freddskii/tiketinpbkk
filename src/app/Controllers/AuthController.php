<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Services\ReferralService;

class AuthController extends BaseController
{
    public function login()
    {
        return session()->get('user_id') ? redirect()->to(home_path()) : view('auth/login');
    }

    public function processLogin()
    {
        $email = trim((string) $this->request->getPost('email'));
        $user  = (new UserModel())->where('email', $email)->first();

        // One generic message for unknown e-mail / wrong password (no account enumeration)
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            log_activity('login.failed', $email);

            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Your account is inactive. Please contact the admin.');
        }
        $role = db_connect()->table('roles')->where('id', $user['role_id'])->get()->getRow()->role_name;
        session()->regenerate(true); // new session id after login (fixation protection)
        session()->set(['user_id' => (int) $user['id'], 'name' => $user['name'], 'role' => $role]);
        log_activity('login', $email, (int) $user['id']);

        $to = session()->get('redirect_to') ?: home_path();
        session()->remove('redirect_to');

        return redirect()->to($to);
    }

    public function register()
    {
        return view('auth/register');
    }

    public function processRegister()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|max_length[191]|is_unique[users.email]',
            'phone'    => 'permit_empty|max_length[20]|regex_match[/^[0-9+\- ]+$/]',
            'password' => 'required|min_length[8]|max_length[72]',
            'confirm'  => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        (new UserModel())->insert([
            'role_id' => role_id('customer'), 'name' => $this->request->getPost('name'), 'email' => strtolower($this->request->getPost('email')),
            'phone' => $this->request->getPost('phone') ?: null, 'status' => 'active',
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/login')->with('success', 'Account created. Please log in.');
    }

    public function logout()
    {
        log_activity('logout');
        session()->destroy();

        return redirect()->to('/');
    }

    // ---- FR-004 forgot / reset password. The link works once, for one hour.
    public function forgot()
    {
        return view('auth/forgot');
    }

    public function processForgot()
    {
        $user = (new UserModel())->where('email', trim((string) $this->request->getPost('email')))->first();
        $link = null;
        if ($user && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(32));
            db_connect()->table('password_resets')->insert([
                'user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);
            $link = site_url("reset-password/{$token}");
            $this->mailResetLink($user['email'], $link);
        }

        // Same answer whether or not the e-mail exists. In development the link is also shown on screen.
        return redirect()->back()->with('success', 'If that e-mail is registered, a reset link has been sent (valid for 1 hour).')
            ->with('dev_link', ENVIRONMENT === 'development' ? $link : null);
    }

    public function reset(string $token)
    {
        return $this->resetRow($token) ? view('auth/reset', ['token' => $token]) : redirect()->to('/login')->with('error', 'Reset link is invalid or expired.');
    }

    public function processReset()
    {
        $reset = $this->resetRow((string) $this->request->getPost('token'));
        if (! $reset) {
            return redirect()->to('/login')->with('error', 'Reset link is invalid or expired.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]|max_length[72]', 'confirm' => 'required|matches[password]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        // one use only: this also retires every other link issued to the same account
        db_connect()->table('password_resets')->where('user_id', $reset['user_id'])->where('used_at', null)->update(['used_at' => date('Y-m-d H:i:s')]);
        (new UserModel())->update($reset['user_id'], ['password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT)]);
        log_activity('password.reset', "User #{$reset['user_id']}", (int) $reset['user_id']);

        return redirect()->to('/login')->with('success', 'Password changed. Please log in.');
    }

    private function resetRow(string $token): ?array
    {
        return db_connect()->table('password_resets')->where('token_hash', hash('sha256', $token))
            ->where('used_at', null)->where('expires_at >=', date('Y-m-d H:i:s'))->get()->getRowArray();
    }

    private function mailResetLink(string $to, string $link): void
    {
        $config = config('Email');
        if ($config->SMTPHost === '') {
            return;
        }
        $mail = service('email');
        $mail->setFrom($config->fromEmail ?: 'no-reply@tiketin.test', $config->fromName ?: 'TIKETIN');
        $mail->setTo($to);
        $mail->setSubject('Reset your TIKETIN password');
        $mail->setMessage("Open this link within one hour to choose a new password:\n{$link}");
        if (! $mail->send(false)) {
            log_message('error', 'Password reset e-mail could not be sent.');
        }
    }

    // ---- Profile (all roles): data, change password, own activity history
    public function profile()
    {
        $user = (new UserModel())->find(user_id());
        $logs = db_connect()->query('SELECT * FROM activity_logs WHERE user_id = ? ORDER BY id DESC LIMIT 15', [user_id()])->getResultArray();

        $referral = null;
        if (user_role() === 'customer') {
            $service  = new ReferralService();
            $referral = ['code' => $service->codeFor(user_id()), 'uses' => $service->paidUses(user_id())];
        }

        return view('profile', ['user' => $user, 'logs' => $logs, 'referral' => $referral]);
    }

    public function updateProfile()
    {
        $users = new UserModel();
        $user  = $users->find(user_id());
        $rules = ['name' => 'required|min_length[3]|max_length[100]', 'phone' => 'permit_empty|max_length[20]|regex_match[/^[0-9+\- ]+$/]'];
        $newPw = (string) $this->request->getPost('new_password');
        if ($newPw !== '') {
            $rules['new_password'] = 'min_length[8]|max_length[72]';
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = ['name' => $this->request->getPost('name'), 'phone' => $this->request->getPost('phone') ?: null];
        if ($newPw !== '') {
            if (! password_verify((string) $this->request->getPost('old_password'), $user['password'])) {
                return redirect()->back()->withInput()->with('error', 'Current password is wrong.');
            }
            $data['password'] = password_hash($newPw, PASSWORD_DEFAULT);
        }
        $users->update(user_id(), $data);
        session()->set('name', $data['name']);
        log_activity('profile.update');

        return redirect()->back()->with('success', 'Profile saved.');
    }
}
