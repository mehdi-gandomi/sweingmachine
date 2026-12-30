<?php

namespace App\Http\Controllers;

use App\Models\CatalogItem;
use App\Models\LegalSource;
use App\Services\MediaIndexer;
use Illuminate\Http\Request;

/** Serves knowledge media (image / video / key frame) for the widget
 *  visual guide and panel preview. Only files inside the source's own
 *  media directory; video supports Range for seek/clip playback. */
class MediaController extends Controller
{
    public function show(Request $request, int $source, string $file)
    {
        $record = LegalSource::find($source);
        if (! $record || ! $record->isMedia()) {
            abort(404);
        }
        $isAdmin = $request->user() && method_exists($request->user(), 'hasWorkspaceRole');
        if (! $record->active && ! $isAdmin) {
            abort(404);
        }
        $path = MediaIndexer::mediaDir($source).DIRECTORY_SEPARATOR.basename($file);
        if (! is_file($path)) {
            abort(404);
        }
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $size = filesize($path);
        $range = $request->header('Range');
        if ($range && preg_match('/bytes=(\d+)-(\d*)/', $range, $m)) {
            $start = (int) $m[1];
            $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $size - 1;
            if ($start > $end) {
                return response('', 416)->header('Content-Range', 'bytes */'.$size);
            }
            $length = $end - $start + 1;

            return response()->stream(function () use ($path, $start, $length) {
                $handle = fopen($path, 'rb');
                fseek($handle, $start);
                $remaining = $length;
                while ($remaining > 0 && ! feof($handle)) {
                    $chunk = fread($handle, min(8192, $remaining));
                    echo $chunk;
                    $remaining -= strlen($chunk);
                }
                fclose($handle);
            }, 206, [
                'Content-Type' => $mime,
                'Content-Length' => $length,
                'Content-Range' => "bytes {$start}-{$end}/{$size}",
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        return response()->file($path, [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Uploaded/sample catalog image; only the item's own file. */
    public function catalog(Request $request, int $item, string $file)
    {
        $record = CatalogItem::find($item);
        if (! $record || ! $record->image_path || basename($record->image_path) !== basename($file)) {
            abort(404);
        }
        $isAdmin = $request->user() && method_exists($request->user(), 'hasWorkspaceRole');
        if (! $record->active && ! $isAdmin) {
            abort(404);
        }
        $path = storage_path('app/'.$record->image_path);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => mime_content_type($path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
