<?php

namespace App\Http\Controllers;

use App\Exceptions\OushodhUnavailable;
use App\Services\Medicine;
use App\Services\Oushodh;
use finfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MedicineController extends Controller
{
    public function search(Request $request, Oushodh $oushodh): JsonResponse
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        if (mb_strlen($q) < 3 || mb_strlen($q) > 100) {
            return $this->json(['error' => 'Type at least 3 letters.'], 400);
        }

        try {
            $items = array_map(fn (Medicine $m) => $m->row(), $oushodh->search($q));
        } catch (OushodhUnavailable $e) {
            return $this->json(['error' => $e->getMessage()], 503);
        }

        return $this->json(['items' => $items]);
    }

    public function image(string $file, Oushodh $oushodh): Response
    {
        abort_unless(Medicine::isPictureName($file), 404);

        try {
            $picture = $oushodh->image($file);
        } catch (OushodhUnavailable) {
            abort(404);
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->buffer($picture);
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        // Pictures are the one answer a browser may keep: their file names never change.
        return response($picture, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'private, no-store']);
    }
}
