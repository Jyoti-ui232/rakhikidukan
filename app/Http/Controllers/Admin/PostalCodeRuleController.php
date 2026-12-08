<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\PostalCodeRule;
use App\Services\Admin\ActivityLogger;
use App\Services\Shipping\PostalCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostalCodeRuleController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly PostalCodeService $postalCodes,
    ) {}

    public function index(Request $request): View
    {
        $rules = PostalCodeRule::query()
            ->with('country:id,name,iso2')
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->integer('country_id')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $countries = Country::query()->orderBy('name')->get(['id', 'name', 'iso2']);
        $check = null;

        if ($request->filled('check_postal') && $request->filled('check_country_id')) {
            $check = $this->postalCodes->check(
                $request->integer('check_country_id'),
                (string) $request->string('check_postal'),
            );
        }

        return view('admin.shipping.postal-codes.index', compact('rules', 'countries', 'check'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'exists:countries,id'],
            'pattern' => ['nullable', 'string', 'max:64'],
            'postal_from' => ['nullable', 'string', 'max:32'],
            'postal_to' => ['nullable', 'string', 'max:32'],
            'is_serviceable' => ['sometimes', 'boolean'],
            'extra_days' => ['nullable', 'integer', 'min:0'],
            'extra_fee' => ['nullable', 'numeric', 'min:0'],
            'label' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (empty($data['pattern']) && (empty($data['postal_from']) || empty($data['postal_to']))) {
            return back()->withErrors(['pattern' => 'Provide a regex/pattern or a postal_from–postal_to range.']);
        }

        $rule = PostalCodeRule::query()->create([
            'country_id' => $data['country_id'],
            'pattern' => $data['pattern'] ?? null,
            'postal_from' => $data['postal_from'] ?? null,
            'postal_to' => $data['postal_to'] ?? null,
            'is_serviceable' => (bool) ($data['is_serviceable'] ?? true),
            'extra_days' => $data['extra_days'] ?? null,
            'extra_fee' => isset($data['extra_fee']) ? number_format((float) $data['extra_fee'], 2, '.', '') : null,
            'label' => $data['label'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->logger->log('postal_rule_created', 'shipping', $rule);

        return back()->with('status', 'Pincode rule saved.');
    }

    public function import(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'exists:countries,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['file' => 'Could not read that file.']);
        }

        $created = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if ($created + $skipped >= 500) {
                break;
            }

            $cells = array_map(static fn ($cell): string => trim((string) $cell), $row);
            if (implode('', $cells) === '') {
                continue;
            }

            if ($created === 0 && $skipped === 0 && preg_match('/pattern|postal/i', $cells[0] ?? '') === 1) {
                continue;
            }

            $pattern = $cells[0] ?? '';
            $from = $cells[1] ?? '';
            $to = $cells[2] ?? '';
            if ($pattern === '' && ($from === '' || $to === '')) {
                $skipped++;

                continue;
            }

            $serviceableRaw = strtolower($cells[3] ?? '1');
            PostalCodeRule::query()->create([
                'country_id' => $data['country_id'],
                'pattern' => $pattern !== '' ? $pattern : null,
                'postal_from' => $from !== '' ? $from : null,
                'postal_to' => $to !== '' ? $to : null,
                'is_serviceable' => ! in_array($serviceableRaw, ['0', 'no', 'false', 'n'], true),
                'extra_days' => ($cells[4] ?? '') !== '' ? (int) $cells[4] : null,
                'extra_fee' => ($cells[5] ?? '') !== '' ? number_format((float) $cells[5], 2, '.', '') : null,
                'label' => ($cells[6] ?? '') !== '' ? $cells[6] : null,
                'is_active' => true,
            ]);
            $created++;
        }

        fclose($handle);
        $this->logger->log('postal_rules_imported', 'shipping', null, [
            'created' => $created,
            'skipped' => $skipped,
        ]);

        $message = "Imported {$created} pincode rules";
        if ($skipped > 0) {
            $message .= " ({$skipped} skipped)";
        }

        return back()->with('status', $message.'.');
    }

    public function destroy(PostalCodeRule $postalCode): RedirectResponse
    {
        $postalCode->delete();
        $this->logger->log('postal_rule_deleted', 'shipping', null, ['id' => $postalCode->id]);

        return back()->with('status', 'Pincode rule deleted.');
    }
}
