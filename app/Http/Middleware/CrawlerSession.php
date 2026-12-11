<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Crawlers send no cookies, so every page they fetch would start a new
 * session, and with the database session driver that is a write per fetch:
 * enough on its own to keep the serverless database awake. A crawler's GET
 * gets a session that lives only for the request.
 */
class CrawlerSession
{
    public const PATTERN = '/[a-z]bot[\/;)]|crawl|spider|slurp|webindexer|facebookexternalhit|(chatgpt|claude|perplexity)-user/i';

    public function handle(Request $request, Closure $next): Response
    {
        if (self::isCrawler($request) && ! $request->cookies->has(config('session.cookie'))) {
            config(['session.driver' => 'array']);
        }

        return $next($request);
    }

    public static function isCrawler(Request $request): bool
    {
        return $request->isMethodSafe() && preg_match(self::PATTERN, (string) $request->userAgent()) === 1;
    }
}
