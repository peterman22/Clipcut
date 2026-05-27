<?php

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SocialAccountController extends Controller
{
    public function index()
    {
        $accounts = SocialAccount::all();
        return view('accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('accounts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform'     => 'required|in:youtube,facebook,instagram,tiktok',
            'account_name' => 'required|string|max:100',
            'account_id'   => 'nullable|string|max:100',
            'access_token' => 'required|string',
            'refresh_token'=> 'nullable|string',
            'extra_data'   => 'nullable|json',
        ]);

        if (isset($validated['extra_data'])) {
            $validated['extra_data'] = json_decode($validated['extra_data'], true);
        }

        SocialAccount::create($validated);

        return redirect()->route('accounts.index')->with('success', 'Social account connected.');
    }

    public function destroy(SocialAccount $account): RedirectResponse
    {
        $account->delete();
        return redirect()->route('accounts.index')->with('success', 'Account removed.');
    }

    public function toggle(SocialAccount $account): RedirectResponse
    {
        $account->update(['is_active' => ! $account->is_active]);
        return back()->with('success', 'Account ' . ($account->is_active ? 'enabled' : 'disabled') . '.');
    }
}
