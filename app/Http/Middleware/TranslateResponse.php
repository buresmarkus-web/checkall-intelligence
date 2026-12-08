<?php

namespace App\Http\Middleware;

use App\Support\Translator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Wählt der Kunde Englisch, werden die fertigen Kundenseiten (HTML) übersetzt. Admin-Bereich, Livewire und Downloads bleiben unberührt. */
class TranslateResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (app()->getLocale() !== 'en' || $request->is('admin', 'admin/*', 'livewire*') || $response->getStatusCode() !== 200) {
            return $response;
        }
        if (! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html') || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
            || $response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            return $response;
        }
        $html = $response->getContent();
        if (is_string($html) && $html !== '') {
            $response->setContent(app(Translator::class)->translateHtml($html));
        }

        return $response;
    }
}
