<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Term;

/** Admin › School Terms: school year + semester, and which one is current. */
final class TermController extends Controller
{
    private Term $terms;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->terms = new Term();
    }

    public function index(): Response
    {
        return $this->view('admin/terms/index', ['terms' => $this->terms->allOrdered(), 'semesters' => Term::SEMESTERS], 'School Terms', 'terms');
    }

    public function store(): Response
    {
        $sy = $this->request->string('school_year');
        $sem = $this->request->string('semester');
        if (!preg_match('/^(\d{4})-(\d{4})$/', $sy, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            return $this->redirectWithInput('admin/terms', 'The school year must look like 2026-2027 (two consecutive years).');
        }
        if (!in_array($sem, Term::SEMESTERS, true)) {
            return $this->redirectWithInput('admin/terms', 'Choose the semester.');
        }
        if ($this->terms->exists($sy, $sem)) {
            return $this->redirectWithInput('admin/terms', 'That term already exists.');
        }
        $id = $this->terms->create(['school_year' => $sy, 'semester' => $sem, 'sort_key' => Term::sortKey($sy, $sem), 'is_current' => 0]);
        if ($this->request->string('make_current') === '1') {
            $this->terms->setCurrent($id);
        }
        $this->log('create_term', "Added term $sy $sem");
        return $this->redirectWith('admin/terms', 'School term added.');
    }

    public function setCurrent(int $id): Response
    {
        $t = $this->terms->find($id);
        if (!$t) {
            return $this->notFound('Term not found');
        }
        $this->terms->setCurrent($id);
        $this->log('set_current_term', 'Current term set to ' . term_label($t));
        return $this->redirectWith('admin/terms', term_label($t) . ' is now the current term.');
    }

    public function destroy(int $id): Response
    {
        $t = $this->terms->find($id);
        if (!$t) {
            return $this->notFound('Term not found');
        }
        if ($t['is_current']) {
            return $this->redirectWith('admin/terms', 'The current term cannot be deleted.', 'error');
        }
        if ($this->terms->isUsed($id)) {
            return $this->redirectWith('admin/terms', 'This term already has charges or payments and cannot be deleted.', 'error');
        }
        $this->terms->delete($id);
        $this->log('delete_term', 'Deleted term ' . term_label($t));
        return $this->redirectWith('admin/terms', 'Term deleted.');
    }
}
