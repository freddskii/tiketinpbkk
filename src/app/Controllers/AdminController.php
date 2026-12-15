<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\UserModel;

/** Admin only: users (FR-005/007), event categories, settings, audit log. */
class AdminController extends BaseController
{
    public function users()
    {
        return view('admin/users', [
            'users' => db_connect()->table('users u')->select('u.*, r.role_name')->join('roles r', 'r.id = u.role_id')->orderBy('u.id')->get()->getResultArray(),
            'roles' => db_connect()->table('roles')->orderBy('id')->get()->getResultArray(),
        ]);
    }

    public function saveUser(int $id = 0)
    {
        $users = new UserModel();
        if ($id && ! $users->find($id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $rules = [
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|max_length[191]',
            'phone'    => 'permit_empty|max_length[20]',
            'role_id'  => 'required|is_natural_no_zero|is_not_unique[roles.id]',
            'status'   => 'required|in_list[active,inactive]',
            'password' => ($id ? 'permit_empty' : 'required') . '|min_length[8]|max_length[72]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->request->getPost(['name', 'email', 'phone', 'role_id', 'status']);
        if (db_connect()->table('users')->where('email', $data['email'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That e-mail is already registered.');
        }
        $data['phone'] = $data['phone'] ?: null;
        if ($id === user_id() && ($data['status'] !== 'active' || (int) $data['role_id'] !== role_id('admin'))) {
            return redirect()->back()->with('error', 'You cannot deactivate or demote your own account.');
        }
        if ($pw = (string) $this->request->getPost('password')) {
            $data['password'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        $id ? $users->update($id, $data) : $users->insert($data);
        log_activity($id ? 'user.update' : 'user.create', $data['email'] . " ({$data['status']})");

        return redirect()->back()->with('success', 'User saved.');
    }

    public function categories()
    {
        return view('admin/categories', ['cats' => (new EventCategoryModel())->orderBy('id')->findAll()]);
    }

    public function saveCategory(int $id = 0)
    {
        if (! $this->validate(['category_name' => 'required|max_length[100]', 'description' => 'permit_empty|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = ['category_name' => $this->request->getPost('category_name'), 'description' => $this->request->getPost('description') ?: null];
        if (db_connect()->table('event_categories')->where('category_name', $data['category_name'])->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That category already exists.');
        }
        $m = new EventCategoryModel();
        $id ? $m->update($id, $data) : $m->insert($data);
        log_activity('category.save', $data['category_name']);

        return redirect()->back()->with('success', 'Category saved.');
    }

    public function deleteCategory(int $id)
    {
        if (db_connect()->table('events')->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'This category is used by events and cannot be deleted.');
        }
        (new EventCategoryModel())->delete($id);
        log_activity('category.delete', "Category #{$id}");

        return redirect()->back()->with('success', 'Category deleted.');
    }

    public function settings()
    {
        return view('admin/settings', ['cfg' => config('Tiketin'), 'email' => config('Email')]);
    }

    public function logs()
    {
        return view('admin/logs', ['logs' => db_connect()->query('SELECT l.*, u.name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 200')->getResultArray()]);
    }
}
