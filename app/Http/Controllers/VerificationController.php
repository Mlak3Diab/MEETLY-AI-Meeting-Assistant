<?php

namespace App\Http\Controllers;

use App\Http\Responses\Response;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class VerificationController extends Controller
{
//    public function verify(Request $request)
//    {
//        $user = User::find($request->route('id'));
//
//        if (!$user || !hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
//            return Response::error('Invalid verification link.', 401);
//        }
//
//        if ($user->hasVerifiedEmail()) {
//            return Response::success('Email already verified.');
//        }
//
//        $user->markEmailAsVerified();
//
//        return Response::success('Email verified successfully.');
//    }

    public function verify(Request $request)
    {
        $user = User::find($request->route('id'));

        if (!$user || !hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            return "Invalid verification link.";
        }

        if ($user->hasVerifiedEmail()) {
            return "Email already verified.";
        }

        $user->markEmailAsVerified();

        return View::make('auth.verified');
    }
}
