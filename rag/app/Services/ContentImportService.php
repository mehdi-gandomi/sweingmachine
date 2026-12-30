<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

/**
 * Bring the customer's article/tutorial list into the panel.
 * Accepts a sitemap URL, an RSS/Atom feed URL, or pasted CSV text
 * (title, url, summary). Nothing is guessed about the real site:
 * the admin previews the parsed rows and picks what to import.
 */
class ContentImportService
{
    /** @return array<int, array{title:string,url:string,summary:string}> */
    public function preview(string $url = '', string $text = ''): array
    {
        $raw = trim($text);
        if ($raw === '' && trim($url) !== '') {
            $raw = $this->fetch(trim($url));
        }
        if ($raw === '') {
            return [];
        }

        return $this->parse($raw);
    }

    /** @return array<int, array{title:string,url:string,summary:string}> */
    public function parse(string $raw): array
    {
        $rows = [];
        if (str_contains($raw, '<loc>')) {
            preg_match_all('#<loc>\s*([^<\s]+)\s*</loc>#i', $raw, $m);
            foreach ($m[1] ?? [] as $loc) {
                $loc = html_entity_decode(trim($loc), ENT_QUOTES, 'UTF-8');
                $rows[] = ['title' => $this->titleFromUrl($loc), 'url' => $loc, 'summary' => ''];
            }
        } elseif (preg_match('/<(rss|feed)[\s>]/i', $raw)) {
            preg_match_all('#<item>(.*?)</item>#is', $raw, $items);
            if (! ($items[1] ?? [])) {
                preg_match_all('#<entry>(.*?)</entry>#is', $raw, $items);
            }
            foreach ($items[1] ?? [] as $item) {
                $title = $this->tag($item, 'title');
                $link = $this->tag($item, 'link');
                if ($link === '' && preg_match('#<link[^>]+href="([^"]+)"#i', $item, $lm)) {
                    $link = $lm[1];
                }
                if ($title === '' && $link !== '') {
                    $title = $this->titleFromUrl($link);
                }
                if ($title !== '' || $link !== '') {
                    $rows[] = ['title' => $title, 'url' => $link,
                        'summary' => strip_tags($this->tag($item, 'description') ?: $this->tag($item, 'summary'))];
                }
            }
        } else {
            foreach (preg_split('/\R+/u', $raw) ?: [] as $line) {
                $parts = array_map('trim', str_getcsv($line));
                if (count($parts) < 2 || $parts[0] === '' || in_array(mb_strtolower($parts[0]), ['title', 'عنوان'], true)) {
                    continue;
                }
                $rows[] = ['title' => $parts[0], 'url' => $parts[1] ?? '', 'summary' => $parts[2] ?? ''];
            }
        }

        $seen = [];
        return array_values(array_filter($rows, function ($row) use (&$seen) {
            $key = $row['url'] ?: $row['title'];
            if ($key === '' || isset($seen[$key])) {
                return false;
            }
            $seen[$key] = true;

            return true;
        }));
    }

    private function fetch(string $url): string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('invalid_url');
        }
        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP) && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new InvalidArgumentException('private_url');
        }
        $response = Http::timeout(15)->withHeaders(['User-Agent' => 'SewingGuide/1.0'])->get($url);
        if (! $response->successful()) {
            throw new InvalidArgumentException('fetch_failed_'.$response->status());
        }

        return mb_substr($response->body(), 0, 2_000_000);
    }

    private function tag(string $xml, string $name): string
    {
        if (preg_match('#<'.$name.'[^>]*>(.*?)</'.$name.'>#is', $xml, $m)) {
            $value = trim(preg_replace('/^<!\[CDATA\[(.*)\]\]>$/s', '$1', trim($m[1])) ?? '');

            return html_entity_decode($value, ENT_QUOTES, 'UTF-8');
        }

        return '';
    }

    private function titleFromUrl(string $url): string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $slug = basename($path);
        $title = trim(str_replace(['-', '_'], ' ', urldecode($slug)));

        return $title !== '' ? $title : $url;
    }
}
