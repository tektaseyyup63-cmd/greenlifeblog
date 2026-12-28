<?php

namespace App\Http\Controllers;

use App\Models\ExceptionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionLogController extends Controller
{
    public function index(): View
    {
        return view('admin.exception-logs', ['logs' => ExceptionLog::latest()->paginate(30)]);
    }

    public function resolve(Request $request, ExceptionLog $log): RedirectResponse
    {
        $log->update(['is_resolved' => true, 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);

        return back()->with('success', 'Hata kaydı çözüldü olarak işaretlendi.');
    }

    public function reopen(ExceptionLog $log): RedirectResponse
    {
        $log->update(['is_resolved' => false, 'resolved_by' => null, 'resolved_at' => null]);

        return back()->with('success', 'Hata kaydı yeniden açıldı.');
    }
}
