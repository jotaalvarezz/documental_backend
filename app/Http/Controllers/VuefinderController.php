<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VuefinderController extends Controller
{
    private const STORAGE_DISK = 'public';

    /** Prefixo VueFinder: local://uploads -> carpeta 'vuefinder' en storage/app/public */
    private const PATH_PREFIX = 'local://';

    private const ROOT_RELATIVE = 'vuefinder';

    private function resolvePath(string $vuefinderPath): string
    {
        $path = preg_replace('#^'.preg_quote(self::PATH_PREFIX, '#').'#', '', $vuefinderPath);
        $path = trim($path, '/');
        if ($path === '' || $path === 'uploads') {
            return self::ROOT_RELATIVE;
        }
        if (str_starts_with($path, 'uploads/')) {
            $path = substr($path, strlen('uploads/'));
        }

        return self::ROOT_RELATIVE.'/'.$path;
    }

    private function toVuefinderPath(string $relativePath): string
    {
        if ($relativePath === self::ROOT_RELATIVE) {
            return 'local://uploads';
        }
        $sub = substr($relativePath, strlen(self::ROOT_RELATIVE) + 1);

        return 'local://uploads/'.$sub;
    }

    private function fileToItem(string $path, bool $isDir): array
    {
        $fullPath = self::ROOT_RELATIVE.'/'.$path;
        $dirPath = $isDir ? $fullPath : dirname($fullPath);
        $dirname = $this->toVuefinderPath($dirPath === '.' ? self::ROOT_RELATIVE : $dirPath);
        $basename = basename($path);
        $itemPath = $this->toVuefinderPath($fullPath);

        if ($isDir) {
            return [
                'dir' => $dirname,
                'basename' => $basename,
                'extension' => '',
                'path' => $itemPath,
                'storage' => 'local',
                'type' => 'dir',
                'file_size' => 0,
                'last_modified' => (int) now()->timestamp,
                'mime_type' => '',
                'visibility' => 'public',
            ];
        }

        return [
            'dir' => $dirname,
            'basename' => $basename,
            'extension' => pathinfo($path, PATHINFO_EXTENSION),
            'path' => $itemPath,
            'storage' => 'local',
            'type' => 'file',
            'file_size' => (int) Storage::disk(self::STORAGE_DISK)->size($fullPath),
            'last_modified' => (int) Storage::disk(self::STORAGE_DISK)->lastModified($fullPath),
            'mime_type' => Storage::disk(self::STORAGE_DISK)->mimeType($fullPath) ?: 'application/octet-stream',
            'visibility' => 'public',
        ];
    }

    private function listResponse(string $path): \Illuminate\Http\JsonResponse
    {
        $relative = $this->resolvePath($path);
        $files = [];

        if (! Storage::disk(self::STORAGE_DISK)->exists($relative)) {
            Storage::disk(self::STORAGE_DISK)->makeDirectory($relative);
        }

        $directories = Storage::disk(self::STORAGE_DISK)->directories($relative);
        foreach ($directories as $dir) {
            $subPath = substr($dir, strlen(self::ROOT_RELATIVE) + 1);
            $files[] = $this->fileToItem($subPath, true);
        }

        $fileList = Storage::disk(self::STORAGE_DISK)->files($relative);
        foreach ($fileList as $file) {
            $subPath = substr($file, strlen(self::ROOT_RELATIVE) + 1);
            $files[] = $this->fileToItem($subPath, false);
        }

        return response()->json([
            'storages' => ['local'],
            'adapter' => 'local',
            'dirname' => $path ?: 'local://uploads',
            'read_only' => false,
            'files' => $files,
        ]);
    }

    public function list(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');

        return $this->listResponse($path);
    }

    /** Para la vista en árbol: solo carpetas en formato { path, folders }. */
    public function subfolders(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $relative = $this->resolvePath($path);
        $folders = [];

        if (Storage::disk(self::STORAGE_DISK)->exists($relative)) {
            foreach (Storage::disk(self::STORAGE_DISK)->directories($relative) as $dir) {
                $subPath = substr($dir, strlen(self::ROOT_RELATIVE) + 1);
                $folders[] = $this->fileToItem($subPath, true);
            }
        }

        return response()->json([
            'path' => $path ?: 'local://uploads',
            'folders' => $folders,
        ]);
    }

    public function upload(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $relative = $this->resolvePath($path);

        if (! Storage::disk(self::STORAGE_DISK)->exists($relative)) {
            Storage::disk(self::STORAGE_DISK)->makeDirectory($relative);
        }

        $uploaded = $request->allFiles();
        foreach ($uploaded as $files) {
            $fileList = is_array($files) ? $files : [$files];
            foreach ($fileList as $file) {
                if ($file && $file->isValid()) {
                    $file->storeAs($relative, $file->getClientOriginalName(), self::STORAGE_DISK);
                }
            }
        }

        return response()->json([]);
    }

    public function delete(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $items = $request->input('items', []);

        foreach ($items as $item) {
            $itemPath = $item['path'] ?? '';
            $type = $item['type'] ?? 'file';
            $relative = $this->resolvePath($itemPath);

            if ($type === 'dir') {
                Storage::disk(self::STORAGE_DISK)->deleteDirectory($relative);
            } else {
                Storage::disk(self::STORAGE_DISK)->delete($relative);
            }
        }

        return $this->listResponse($path);
    }

    public function createFolder(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->input('path', $request->query('path', 'local://uploads'));
        $name = $request->input('name', 'nueva-carpeta');
        $relative = $this->resolvePath($path);

        $newPath = $relative.'/'.trim($name, '/');
        Storage::disk(self::STORAGE_DISK)->makeDirectory($newPath);

        return $this->listResponse($path);
    }

    public function rename(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $oldPath = $request->input('path', '');
        $newName = $request->input('newName', '');
        if ($newName === '') {
            return $this->listResponse($path);
        }

        $relativeOld = $this->resolvePath($oldPath);
        $parent = dirname($relativeOld);
        $relativeNew = $parent.'/'.$newName;

        if (Storage::disk(self::STORAGE_DISK)->exists($relativeOld)) {
            Storage::disk(self::STORAGE_DISK)->move($relativeOld, $relativeNew);
        }

        return $this->listResponse($path);
    }

    public function copy(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $items = $request->input('items', []);
        $destination = $request->input('destination', 'local://uploads');
        $destRelative = $this->resolvePath($destination);

        if (! Storage::disk(self::STORAGE_DISK)->exists($destRelative)) {
            Storage::disk(self::STORAGE_DISK)->makeDirectory($destRelative);
        }

        foreach ($items as $item) {
            $itemPath = $item['path'] ?? '';
            $type = $item['type'] ?? 'file';
            $relative = $this->resolvePath($itemPath);
            $basename = basename($relative);
            $target = $destRelative.'/'.$basename;

            if ($type === 'dir') {
                $this->copyDirectory($relative, $target);
            } else {
                Storage::disk(self::STORAGE_DISK)->copy($relative, $target);
            }
        }

        return $this->listResponse($path);
    }

    private function copyDirectory(string $from, string $to): void
    {
        Storage::disk(self::STORAGE_DISK)->makeDirectory($to);
        foreach (Storage::disk(self::STORAGE_DISK)->directories($from) as $dir) {
            $this->copyDirectory($dir, $to.'/'.basename($dir));
        }
        foreach (Storage::disk(self::STORAGE_DISK)->files($from) as $file) {
            Storage::disk(self::STORAGE_DISK)->copy($file, $to.'/'.basename($file));
        }
    }

    public function move(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $items = $request->input('items', []);
        $destination = $request->input('destination', 'local://uploads');
        $destRelative = $this->resolvePath($destination);

        if (! Storage::disk(self::STORAGE_DISK)->exists($destRelative)) {
            Storage::disk(self::STORAGE_DISK)->makeDirectory($destRelative);
        }

        foreach ($items as $item) {
            $itemPath = $item['path'] ?? '';
            $type = $item['type'] ?? 'file';
            $relative = $this->resolvePath($itemPath);
            $basename = basename($relative);
            $target = $destRelative.'/'.$basename;

            if ($type === 'dir') {
                Storage::disk(self::STORAGE_DISK)->move($relative, $target);
            } else {
                Storage::disk(self::STORAGE_DISK)->move($relative, $target);
            }
        }

        return $this->listResponse($path);
    }

    public function archive(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');

        return $this->listResponse($path);
    }

    public function unarchive(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');

        return $this->listResponse($path);
    }

    public function createFile(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->input('path', 'local://uploads');
        $name = $request->input('name', 'nuevo-archivo.txt');
        $relative = $this->resolvePath($path);
        $filePath = $relative.'/'.trim($name, '/');

        Storage::disk(self::STORAGE_DISK)->put($filePath, '');

        return $this->listResponse($path);
    }

    public function preview(Request $request): Response|StreamedResponse
    {
        $path = $request->query('path', '');
        $relative = $this->resolvePath($path);

        if (! Storage::disk(self::STORAGE_DISK)->exists($relative) || Storage::disk(self::STORAGE_DISK)->directoryExists($relative)) {
            abort(404);
        }

        $mime = Storage::disk(self::STORAGE_DISK)->mimeType($relative) ?: 'application/octet-stream';

        return response()->streamDownload(
            function () use ($relative) {
                $stream = Storage::disk(self::STORAGE_DISK)->readStream($relative);
                if (is_resource($stream)) {
                    fpassthru($stream);
                    fclose($stream);
                }
            },
            basename($relative),
            ['Content-Type' => $mime]
        );
    }

    public function download(Request $request): Response|StreamedResponse
    {
        $path = $request->query('path', '');
        $relative = $this->resolvePath($path);

        if (! Storage::disk(self::STORAGE_DISK)->exists($relative) || Storage::disk(self::STORAGE_DISK)->directoryExists($relative)) {
            abort(404);
        }

        return Storage::disk(self::STORAGE_DISK)->download(
            $relative,
            basename($relative),
            ['Content-Type' => Storage::disk(self::STORAGE_DISK)->mimeType($relative) ?: 'application/octet-stream']
        );
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        $path = $request->query('path', 'local://uploads');
        $filter = $request->query('filter', '');
        $relative = $this->resolvePath($path);
        $files = [];

        $this->searchInDir($relative, $path, $filter, $files);

        return response()->json([
            'storages' => ['local'],
            'dirname' => $path,
            'files' => $files,
        ]);
    }

    private function searchInDir(string $relative, string $vuefinderDir, string $filter, array &$files): void
    {
        foreach (Storage::disk(self::STORAGE_DISK)->directories($relative) as $dir) {
            $subPath = substr($dir, strlen(self::ROOT_RELATIVE) + 1);
            $files[] = $this->fileToItem($subPath, true);
            $this->searchInDir($dir, $vuefinderDir, $filter, $files);
        }
        foreach (Storage::disk(self::STORAGE_DISK)->files($relative) as $file) {
            $subPath = substr($file, strlen(self::ROOT_RELATIVE) + 1);
            $basename = basename($subPath);
            if ($filter === '' || fnmatch(str_replace('*', '*', $filter), $basename)) {
                $files[] = $this->fileToItem($subPath, false);
            }
        }
    }

    public function save(Request $request): Response|StreamedResponse
    {
        $path = $request->query('path', '');
        $content = $request->input('content', '');
        $relative = $this->resolvePath($path);

        Storage::disk(self::STORAGE_DISK)->put($relative, $content);

        return response()->streamDownload(
            function () use ($content) {
                echo $content;
            },
            basename($relative),
            ['Content-Type' => 'application/octet-stream']
        );
    }
}
