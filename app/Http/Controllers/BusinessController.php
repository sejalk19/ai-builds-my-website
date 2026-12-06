<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessSource;
use App\Models\ExtractedFact;
use App\Models\GeneratedWebsite;
use App\Services\GeminiService;
use App\Services\PdfExtractionService;
use App\Services\ResearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    public function dashboard(Request $request)
    {
        $businesses = $request->user()->businesses()->with('website')->latest()->take(6)->get();
        return view('dashboard', compact('businesses'));
    }

    public function index(Request $request)
    {
        $businesses = $request->user()->businesses()->with('website')->latest()->paginate(12);
        return view('websites.index', compact('businesses'));
    }

    public function create()
    {
        return view('business.create');
    }

    public function store(Request $request, PdfExtractionService $pdf, ResearchService $research, GeminiService $ai)
    {
        $data = $request->validate([
            'name' => 'required|string|max:160',
            'category' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:4000',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:190',
            'address' => 'nullable|string|max:500',
            'instagram' => 'nullable|url:http,https|max:500',
            'facebook' => 'nullable|url:http,https|max:500',
            'linkedin' => 'nullable|url:http,https|max:500',
            'website_url' => 'nullable|url:http,https|max:500',
            'google_url' => 'nullable|url:http,https|max:500',
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf|max:10240',
            'photos' => 'nullable|array|max:20',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        $existing = $request->user()->businesses()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['name']))])
            ->when(isset($data['city']), fn ($query) => $query->whereRaw('LOWER(city) = ?', [mb_strtolower(trim($data['city']))]), fn ($query) => $query->whereNull('city'))
            ->first();

        if ($existing) {
            return redirect()->route('business.create')
                ->withInput()
                ->with('duplicate_business_id', $existing->id)
                ->withErrors(['name' => 'You already have a project with this business name and city. Open that project or change the city if this is a separate location.']);
        }

        $business = $request->user()->businesses()->create([
            'name' => trim($data['name']),
            'category' => $data['category'] ?? null,
            'city' => $data['city'] ?? null,
            'description' => $data['description'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'social_links' => array_filter([
                'Instagram' => $data['instagram'] ?? null,
                'Facebook' => $data['facebook'] ?? null,
                'LinkedIn' => $data['linkedin'] ?? null,
                'Website' => $data['website_url'] ?? null,
                'Google Business' => $data['google_url'] ?? null,
            ]),
        ]);

        foreach ($business->social_links ?? [] as $label => $url) {
            $business->sources()->create([
                'type' => $label === 'Google Business' ? 'google_business' : 'online',
                'url' => $url,
                'label' => $label,
                'status' => 'link_saved',
                'metadata' => ['analysis' => 'not_attempted', 'reason' => 'No platform API integration is configured.'],
            ]);
        }

        foreach ($request->file('documents', []) as $file) {
            $path = $file->store('business-files/'.$business->id, 'private');
            $text = $pdf->extract(Storage::disk('private')->path($path));
            $saved = $business->files()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'kind' => 'pdf',
                'extracted_text' => $text,
            ]);
            $business->sources()->create([
                'type' => 'pdf',
                'label' => $saved->original_name,
                'status' => $text !== '' ? 'text_extracted' : 'unavailable',
            ]);

            foreach ($this->factsFromPdf($text, $saved->original_name) as $fact) {
                $business->facts()->create($fact);
            }

            if ($text !== '') {
                try {
                    foreach ($ai->extractDocument($text, $saved->original_name) as $fact) {
                        if (! is_array($fact) || empty($fact['field']) || empty($fact['value'])) {
                            continue;
                        }

                        $field = $fact['field'] === 'business_name' ? 'name' : $fact['field'];
                        $business->facts()->create([
                            'field' => substr($field, 0, 120),
                            'value' => substr($fact['value'], 0, 4000),
                            'source_label' => 'PDF: '.$saved->original_name,
                            'confidence' => min(1, max(0, (float) ($fact['confidence'] ?? 0.5))),
                            'status' => 'unverified',
                        ]);
                    }
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }

        foreach ($request->file('photos', []) as $file) {
            $path = $file->store('business-photos/'.$business->id, 'private');
            $business->files()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'kind' => 'image',
            ]);
        }

        foreach (['name' => 'Business name', 'city' => 'City', 'category' => 'Category', 'description' => 'Description', 'phone' => 'Phone', 'email' => 'Email', 'address' => 'Address'] as $field => $label) {
            if (! empty($data[$field])) {
                $business->facts()->create([
                    'field' => $field,
                    'value' => $data[$field],
                    'source_label' => 'Owner provided',
                    'confidence' => 1,
                    'status' => 'owner_confirmed',
                ]);
            }
        }

        $this->runResearch($business, $research);

        GeneratedWebsite::create([
            'business_id' => $business->id,
            'slug' => $this->uniqueSlug($business),
            'status' => 'draft',
        ]);

        return redirect()->route('business.verify', $business)
            ->with('success', 'Business details saved. Review sources and confirm facts before generating your site.');
    }

    private function factsFromPdf(string $text, string $source): array
    {
        $facts = [];
        foreach (['phone' => '/\b(?:\+?\d[\d\s().-]{7,}\d)\b/', 'email' => '/[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}/'] as $field => $pattern) {
            if (preg_match($pattern, $text, $match)) {
                $facts[] = [
                    'field' => $field,
                    'value' => trim($match[0]),
                    'source_label' => 'PDF: '.$source,
                    'confidence' => 0.65,
                    'status' => 'unverified',
                ];
            }
        }

        return $facts;
    }

    private function uniqueSlug(Business $business): string
    {
        $base = str($business->name.'-'.$business->city)->slug()->limit(75, '')->value();
        $slug = $base ?: 'business';
        $number = 1;
        while (GeneratedWebsite::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$number++;
        }

        return $slug;
    }

    private function runResearch(Business $business, ResearchService $research): void
    {
        $links = $business->social_links ?? [];
        $query = implode(' ', array_filter([
            $business->name,
            $business->city,
            $business->category,
            $links['Website'] ?? null,
        ]));

        $result = $research->research($query);
        $business->sources()->create([
            'type' => 'web_search_run',
            'label' => 'Web search',
            'status' => $result['status'],
            'metadata' => ['query' => $query, 'result_count' => count($result['results']), 'message' => $result['message'] ?? null],
        ]);

        foreach ($result['results'] as $item) {
            $business->sources()->create([
                'type' => 'web_result',
                'url' => $item['url'],
                'label' => $item['title'],
                'status' => 'discovered',
                'metadata' => ['query' => $query, 'snippet' => $item['snippet']],
            ]);
        }
    }

    public function research(Request $request, Business $business, ResearchService $research)
    {
        abort_unless($business->user_id === $request->user()->id, 404);
        $this->runResearch($business, $research);

        return back()->with('success', 'Search completed. Review the result links and snippets below; they have not been verified as facts.');
    }

    public function verify(Request $request, Business $business)
    {
        abort_unless($business->user_id === $request->user()->id, 404);
        $business->load('facts', 'sources', 'files', 'website');
        $conflicts = $business->facts->where('status', '!=', 'rejected')
            ->groupBy('field')
            ->filter(fn ($items) => $items->pluck('value')->unique()->count() > 1);

        return view('business.verify', compact('business', 'conflicts'));
    }

    public function updateFact(Request $request, Business $business, ExtractedFact $fact)
    {
        abort_unless($business->user_id === $request->user()->id && $fact->business_id === $business->id, 404);
        $data = $request->validate([
            'value' => 'required|string|max:4000',
            'decision' => 'required|in:owner_confirmed,verified,rejected,unverified',
        ]);

        $fact->update(['value' => $data['value'], 'status' => $data['decision']]);
        $business->website()->update(['status' => 'draft']);

        return back()->with('success', 'Fact updated. Review the draft again before republishing.');
    }

    public function addSearchFact(Request $request, Business $business, BusinessSource $source)
    {
        abort_unless($business->user_id === $request->user()->id && $source->business_id === $business->id, 404);
        abort_unless($source->type === 'web_result', 404);

        $data = $request->validate([
            'field' => 'required|string|in:business_name,category,city,description,phone,email,address,services,products,prices,hours,other',
            'value' => 'required|string|max:4000',
        ]);

        $business->facts()->create([
            'field' => $data['field'] === 'business_name' ? 'name' : $data['field'],
            'value' => $data['value'],
            'source_label' => 'Search result: '.$source->label,
            'source_url' => $source->url,
            'status' => 'unverified',
        ]);

        return back()->with('success', 'Added as an unverified fact. Confirm it before it can be used in generation.');
    }
}
