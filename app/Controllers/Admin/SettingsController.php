<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Setting;

/** Admin › Settings: the office details printed on every PDF, and the Official Receipt prefix. */
final class SettingsController extends Controller
{
    public function index(): Response
    {
        $s = new Setting();
        return $this->view('admin/settings/index', ['s' => $s->allValues()], 'Settings', 'settings');
    }

    public function update(): Response
    {
        $s = new Setting();
        foreach (Setting::EDITABLE as $key) {
            $value = mb_substr($this->request->string($key), 0, 190);
            if ($key !== 'treasurer_title' && $key !== 'school_address' && $value === '') {
                return $this->redirectWithInput('admin/settings', 'Please fill in every field.');
            }
            if ($key === 'or_prefix' && !preg_match('/^[A-Za-z0-9-]{1,10}$/', $value)) {
                return $this->redirectWithInput('admin/settings', 'The receipt prefix may only contain letters, numbers and dashes (up to 10).');
            }
            $s->set($key, $value);
        }
        $this->log('update_settings', 'Updated office settings');
        return $this->redirectWith('admin/settings', 'Settings saved. New PDFs use these details.');
    }
}
