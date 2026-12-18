<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CronJobController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'administrator', 403, 'Only administrators can access cron diagnostics.');

        $projectPath = base_path();
        return view('admin.settings.cron', compact('projectPath'));
    }
}
