<?php

namespace App\Http\Controllers;

use App\Models\FeedbackReport;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function create(Request $request): View
    {
        return view('feedback.create', ['post' => $request->query('post') ? Post::find($request->query('post')) : null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'in:feedback,bug,content'], 'subject' => ['required', 'string', 'min:4', 'max:180'], 'message' => ['required', 'string', 'min:15', 'max:5000'], 'post_id' => ['nullable', 'exists:posts,id']]);
        FeedbackReport::create([...$data, 'user_id' => $request->user()?->id]);

        return back()->with('success', 'Geri bildiriminiz GreenLife ekibine iletildi.');
    }
}
