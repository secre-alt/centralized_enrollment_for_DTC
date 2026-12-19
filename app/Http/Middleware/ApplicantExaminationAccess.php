<?php

namespace App\Http\Middleware;

use App\Services\ApplicantExaminationAccessService;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApplicantExaminationAccess
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $request->attributes->set('admission_case', app(ApplicantExaminationAccessService::class)->resolve($request));
        } catch (HttpException|ModelNotFoundException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('public.application.status.form')->with('error', 'Your private examination session is unavailable or has expired. Check your application status to request a current email link.');
        }

        return $next($request);
    }
}
