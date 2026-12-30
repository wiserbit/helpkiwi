<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\CrawlSiteJob;
use App\Models\Site;
use App\Services\SsrfUrlValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SiteController extends Controller
{
    public function __construct(
        protected SsrfUrlValidator $ssrf,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $sites = Site::query()
            ->with('user:id,name,email,plan')
            ->withCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('primary_url', 'like', "%{$search}%")
                        ->orWhere('site_key', 'like', "%{$search}%");
                });
            })
            ->when(in_array($statusFilter, ['active', 'paused'], true), function ($query) use ($statusFilter): void {
                $query->where('status', $statusFilter);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Sites/Index', [
            'sites' => $sites,
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function updateStatus(Request $request, Site $site): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'paused'])],
        ]);

        $site->update([
            'status' => $validated['status'],
        ]);

        return back()->with('status', "Site \"{$site->name}\" marked as {$validated['status']}.");
    }

    public function crawl(Site $site): RedirectResponse
    {
        try {
            $this->ssrf->assertSafe($site->primary_url);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors([
                'crawl' => $e->getMessage(),
            ]);
        }

        CrawlSiteJob::dispatch($site);

        return back()->with('status', "Crawl dispatched for \"{$site->name}\".");
    }
}
