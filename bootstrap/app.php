<?php

use App\Http\Middleware\AgentResponses;
use App\Http\Middleware\CanonicalHost;
use App\Http\Middleware\CrawlerSession;
use App\Http\Middleware\MarkdownPath;
use App\Http\Middleware\RequireOAuthKeys;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // One public host in production (see CanonicalHost).
        $middleware->prepend(CanonicalHost::class);
        // Agents: `.md` paths are pages as Markdown; every page gets discovery Link headers.
        $middleware->prepend(MarkdownPath::class);
        $middleware->appendToGroup('web', AgentResponses::class);
        // Crawlers get a session that is never stored (see CrawlerSession).
        $middleware->prependToGroup('web', CrawlerSession::class);
        // Before the token guard, which can't start without Passport's keys.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, RequireOAuthKeys::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp', 'mcp/*', 'oauth/token', 'oauth/register') || $request->expectsJson(),
        );
    })->create();
