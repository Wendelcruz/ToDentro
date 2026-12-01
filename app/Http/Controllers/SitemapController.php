<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Event;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** sitemap.xml: home, páginas de cidade com eventos e eventos públicos (a área +18 fica de fora). */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $upcoming = Event::query()->published()->area(false)->where('ends_at', '>', now());
            $urls = [[route('home'), now()], [route('producers'), null]];
            City::query()->whereIn('id', (clone $upcoming)->select('city_id'))->get(['id', 'name', 'state', 'slug'])
                ->each(function (City $c) use (&$urls) {
                    $urls[] = [$c->url(), now()];
                });
            (clone $upcoming)->orderBy('starts_at')->limit(5000)->get(['id', 'slug', 'adult', 'updated_at'])
                ->each(function (Event $e) use (&$urls) {
                    $urls[] = [$e->publicUrl(), $e->updated_at];
                });
            $urls[] = [route('legal.terms'), null];
            $urls[] = [route('legal.privacy'), null];

            $body = '';
            foreach ($urls as [$loc, $mod]) {
                $body .= '<url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toDateString().'</lastmod>' : '').'</url>';
            }

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$body.'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
