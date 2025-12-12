<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContentController extends Controller
{
    public function showPage(string $slug)
    {
        try {
            $page = DB::selectOne(
                "SELECT title, body FROM cms_pages WHERE slug = ? LIMIT 1",
                [$slug]
            );
            
            if (!$page) {
                abort(404, 'Page not found');
            }
            
            return view('cms.page', [
                'content' => $page->body,
                'title' => $page->title,
                'slug' => $slug
            ]);
        } catch (\Throwable $e) {
            abort(500, 'Database error: ' . $e->getMessage());
        }
    }
}

