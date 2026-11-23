<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    /**
     * Display marketplace templates listing with full-width stock discovery layout.
     */
    public function index(Request $request): View
    {
        $queryStr = trim($request->input('q', ''));
        $categoryParam = trim($request->input('category', 'all'));
        $license = strtolower(trim($request->input('license', $request->input('price', 'all'))));
        $fileType = strtolower(trim($request->input('file_type', 'all')));
        $color = strtolower(trim($request->input('color', 'all')));
        $sort = strtolower(trim($request->input('sort', 'newest')));

        $templatesQuery = Template::where('status', 'approved')
            ->with(['owner', 'category']);

        // 1. Text Search (title, description, tags, category, creator)
        if (!empty($queryStr)) {
            $templatesQuery->where(function ($q) use ($queryStr) {
                $q->where('title', 'like', "%{$queryStr}%")
                  ->orWhere('description', 'like', "%{$queryStr}%")
                  ->orWhere('tags', 'like', "%{$queryStr}%")
                  ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$queryStr}%")->orWhere('slug', 'like', "%{$queryStr}%"))
                  ->orWhereHas('owner', fn($u) => $u->where('name', 'like', "%{$queryStr}%")->orWhere('username', 'like', "%{$queryStr}%"));
            });
        }

        // 2. Category Filter (by slug or ID)
        if (!empty($categoryParam) && $categoryParam !== 'all') {
            if (is_numeric($categoryParam)) {
                $templatesQuery->where('category_id', (int) $categoryParam);
            } else {
                $templatesQuery->where(function ($q) use ($categoryParam) {
                    $q->whereHas('category', function ($catQ) use ($categoryParam) {
                        $catQ->where('slug', $categoryParam)
                             ->orWhere('name', 'like', "%{$categoryParam}%");
                    })->orWhere('tags', 'like', "%{$categoryParam}%");
                });
            }
        }

        // 3. License Filter (All, Free, Premium)
        if ($license === 'free') {
            $templatesQuery->where(function ($q) {
                $q->where('price', '<=', 0)
                  ->orWhere('is_paid', false);
            });
        } elseif (in_array($license, ['premium', 'paid'])) {
            $templatesQuery->where(function ($q) {
                $q->where('price', '>', 0)
                  ->orWhere('is_paid', true);
            });
        }

        // 4. File Type / Format Filter (.FIG, .PSD, .AI, .SVG, .EPS, .ZIP)
        if (!empty($fileType) && $fileType !== 'all') {
            $cleanExt = ltrim($fileType, '.');
            $templatesQuery->where(function ($q) use ($cleanExt) {
                $q->where('file_type', 'like', "%{$cleanExt}%")
                  ->orWhere('source_file_path', 'like', "%.{$cleanExt}%")
                  ->orWhere('file_path', 'like', "%.{$cleanExt}%")
                  ->orWhere('tags', 'like', "%{$cleanExt}%")
                  ->orWhere('title', 'like', "%{$cleanExt}%");
            });
        }

        // 5. Color Swatch Filter
        if (!empty($color) && $color !== 'all') {
            $colorKeywords = match($color) {
                'purple', '20165c', '#20165c' => ['purple', 'violet', 'indigo', 'royal', '20165c'],
                'tangerine', 'f47402', '#f47402' => ['tangerine', 'orange', 'amber', 'yellow', 'f47402'],
                'emerald', '10b981', '#10b981' => ['emerald', 'green', 'mint', '10b981'],
                'dark', '0f172a', '#0f172a' => ['dark', 'black', 'slate', 'gray', '0f172a'],
                'white', 'ffffff', '#ffffff' => ['white', 'light', 'clean', 'minimal', 'ffffff'],
                default => [$color]
            };
            $templatesQuery->where(function ($q) use ($colorKeywords) {
                foreach ($colorKeywords as $kw) {
                    $q->orWhere('tags', 'like', "%{$kw}%")
                      ->orWhere('title', 'like', "%{$kw}%")
                      ->orWhere('description', 'like', "%{$kw}%");
                }
            });
        }

        // 6. Sort
        if (in_array($sort, ['popular', 'downloads', 'most_downloaded'])) {
            $templatesQuery->orderByDesc('downloads');
        } elseif ($sort === 'price_low') {
            $templatesQuery->orderBy('price', 'asc');
        } elseif ($sort === 'price_high') {
            $templatesQuery->orderBy('price', 'desc');
        } else {
            $templatesQuery->latest();
        }

        $templates = $templatesQuery->paginate(16)->withQueryString();
        $resources = $templates;

        $categories = Category::withCount(['resources' => function ($q) {
            $q->where('status', 'approved');
        }])->get();

        return view('templates.index', compact(
            'templates',
            'resources',
            'categories',
            'categoryParam',
            'queryStr',
            'license',
            'fileType',
            'color',
            'sort'
        ));
    }

    /**
     * Store a newly created template / asset in storage.
     */
    public function store(Request $request)
    {
        return app(AssetController::class)->store($request);
    }

    /**
     * Show single template.
     */
    public function show(string $id)
    {
        return app(ResourceController::class)->show($id);
    }
}
