<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Verification\VerificationCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function show(): View
    {
        return view('auth.verify-email');
    }

    public function send(Request $request): RedirectResponse
    {
        try {
            app(VerificationCodeService::class)->send($request->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', 'A new email code has been sent.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);

        try {
            app(VerificationCodeService::class)->verify($request->user(), $data['code']);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return redirect()->route($this->dashboardRoute($request))->with('status', 'Email address verified.');
    }

    private function dashboardRoute(Request $request): string
    {
        $user = $request->user();

        return $user->isStaff() && ! $user->isPreviewingStorefront()
            ? 'admin.account.dashboard'
            : 'account.dashboard';
    }
}
