<?php

use App\Http\Middleware\EnforceSessionInactivity;
use App\Http\Middleware\EnsureBranchAccess;
use App\Http\Middleware\EnsureRolePathAccess;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\SetActiveBranchContext;
use App\Http\Middleware\SetBusinessContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   // ->withMiddleware(function (Middleware $middleware) {
   //     $middleware->web(LocaleMiddleware::class);
   // }) --- IGNORE ---
    ->withMiddleware(function ($middleware) {
        $middleware->web(append: [
            EnforceSessionInactivity::class,
        ]);

        $middleware->alias([
            'active.user' => EnsureUserIsActive::class,
            'business.context' => SetBusinessContext::class,
            'role.path' => EnsureRolePathAccess::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'branch.access' => EnsureBranchAccess::class,
            'branch.context' => SetActiveBranchContext::class,

        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
