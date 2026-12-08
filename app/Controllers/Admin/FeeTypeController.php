<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\FeeType;

/** Admin › Fee Types: the catalog of fees the Treasury can assess, with default amounts. */
final class FeeTypeController extends Controller
{
    private FeeType $fees;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->fees = new FeeType();
    }

    public function index(): Response
    {
        return $this->page(null);
    }

    public function edit(int $id): Response
    {
        $row = $this->fees->find($id);
        return $row ? $this->page($row) : $this->notFound('Fee type not found');
    }

    private function page(?array $editRow): Response
    {
        return $this->view('admin/fee-types/index', ['editRow' => $editRow, 'fees' => $this->fees->allWithUsage(), 'categories' => FeeType::CATEGORIES], 'Fee Types', 'fee_types');
    }

    /** @return array{0:?array,1:string} */
    private function validated(int $exceptId = 0): array
    {
        $d = [
            'fee_code' => strtoupper($this->request->string('fee_code')),
            'fee_name' => $this->request->string('fee_name'),
            'category' => $this->request->string('category'),
            'default_amount' => $this->money('default_amount'),
        ];
        if ($d['fee_code'] === '' || $d['fee_name'] === '') {
            return [null, 'Fee code and name are required.'];
        }
        if (!preg_match('/^[A-Z0-9-]{1,20}$/', $d['fee_code'])) {
            return [null, 'The fee code may only contain letters, numbers and dashes (up to 20).'];
        }
        if (!in_array($d['category'], FeeType::CATEGORIES, true)) {
            return [null, 'Choose a category.'];
        }
        if ($d['default_amount'] === null) {
            return [null, 'Enter a valid default amount (0 is allowed).'];
        }
        if ($this->fees->codeTaken($d['fee_code'], $exceptId)) {
            return [null, 'That fee code already exists.'];
        }
        $d['fee_name'] = mb_substr($d['fee_name'], 0, 120);
        return [$d, ''];
    }

    public function store(): Response
    {
        [$d, $err] = $this->validated();
        if (!$d) {
            return $this->redirectWithInput('admin/fee-types', $err);
        }
        $this->fees->create($d + ['is_active' => 1]);
        $this->log('create_fee', 'Added fee ' . $d['fee_name'] . ' (PHP ' . number_format($d['default_amount'], 2) . ')');
        return $this->redirectWith('admin/fee-types', 'Fee type added.');
    }

    public function update(int $id): Response
    {
        if (!$this->fees->find($id)) {
            return $this->notFound('Fee type not found');
        }
        [$d, $err] = $this->validated($id);
        if (!$d) {
            return $this->redirectWithInput("admin/fee-types/$id/edit", $err);
        }
        $this->fees->update($id, $d);
        $this->log('update_fee', 'Updated fee ' . $d['fee_name']);
        return $this->redirectWith('admin/fee-types', 'Fee type updated. Charges already assessed keep their original amount.');
    }

    public function toggle(int $id): Response
    {
        $row = $this->fees->find($id);
        if (!$row) {
            return $this->notFound('Fee type not found');
        }
        $this->fees->update($id, ['is_active' => $row['is_active'] ? 0 : 1]);
        $this->log('toggle_fee', ($row['is_active'] ? 'Disabled ' : 'Enabled ') . $row['fee_name']);
        return $this->redirectWith('admin/fee-types', 'Fee type ' . ($row['is_active'] ? 'disabled' : 'enabled') . '.');
    }

    public function destroy(int $id): Response
    {
        $row = $this->fees->find($id);
        if (!$row) {
            return $this->notFound('Fee type not found');
        }
        if ($this->fees->isUsed($id)) {
            return $this->redirectWith('admin/fee-types', 'This fee is already used in charges or payments and cannot be deleted. Disable it instead.', 'error');
        }
        $this->fees->delete($id);
        $this->log('delete_fee', 'Deleted fee ' . $row['fee_name']);
        return $this->redirectWith('admin/fee-types', 'Fee type deleted.');
    }
}
