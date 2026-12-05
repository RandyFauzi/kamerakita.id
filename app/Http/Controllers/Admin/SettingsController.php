<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MainAccountMode;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(MainAccountMode $mode)
    {
        return view('admin.settings.index', ['mainAccountEnabled' => $mode->enabled()]);
    }

    public function update(Request $request, MainAccountMode $mode)
    {
        $request->validate(['main_account_enabled' => ['required', 'boolean']]);
        $mode->update($request->boolean('main_account_enabled'));

        return redirect()->route('admin.settings.index')->with('status', 'Pengaturan disimpan.');
    }
}
