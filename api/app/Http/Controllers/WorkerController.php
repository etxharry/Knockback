<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkerController extends Controller
{
    private function authorise(Request $request): void
    {
        $token = (string) config('services.worker.token');
        abort_unless($token !== '' && hash_equals($token, (string) $request->bearerToken()), 401);
    }

    public function claim(Request $request)
    {
        $this->authorise($request);

        return DB::transaction(function () {
            // Also picks up scans left "running" by a worker that stopped.
            $scan = DB::table('scans')->where('status', 'queued')
                ->orWhere(fn ($q) => $q->where('status', 'running')->where('started_at', '<', now()->subMinutes(30)))
                ->orderBy('id')->lockForUpdate()->first();
            if (!$scan) {
                return response()->noContent();
            }
            DB::table('scans')->where('id', $scan->id)->update(['status' => 'running', 'started_at' => now()]);
            $baseline = DB::table('script_snapshots')->where('site_id', $scan->site_id)->where('approved', true)
                ->pluck('content_hash', 'script_url');

            $site = Site::findOrFail($scan->site_id);

            return response()->json([
                'scan_id' => $scan->id,
                'url' => $site->url . '/',
                'checkout' => $site->verified_at ? $site->checkout_path : null,
                'cart' => $site->cart_path,
                'baseline' => $baseline->isEmpty() ? null : $baseline,
            ]);
        });
    }

    public function result(Request $request, int $id)
    {
        $this->authorise($request);
        $data = $request->validate([
            'ok' => 'required|boolean',
            'findings' => 'present|array|max:200',
            'findings.*.what_happened' => 'required|string',
            'findings.*.severity' => 'required|in:low,medium,high,critical',
            'findings.*.what_to_do' => 'required|string',
            'findings.*.evidence' => 'required|string',
            'scripts' => 'nullable|array|max:200',
            'scripts.*' => ['nullable', 'string', 'regex:/\A[a-f0-9]{64}\z/i'],
        ]);

        DB::transaction(function () use ($data, $id) {
            $scan = DB::table('scans')->where('id', $id)->where('status', 'running')->lockForUpdate()->first();
            abort_unless($scan, 409);
            $now = now();
            foreach ($data['findings'] as $f) {
                DB::table('findings')->insert([
                    'scan_id' => $id, 'what_happened' => $f['what_happened'], 'severity' => $f['severity'],
                    'what_to_do' => $f['what_to_do'], 'evidence' => $f['evidence'],
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $this->saveScripts($scan->site_id, $data['scripts'] ?? [], $now);
            DB::table('scans')->where('id', $id)
                ->update(['status' => $data['ok'] ? 'done' : 'failed', 'finished_at' => $now]);
        });

        // After the results are saved, so a mail problem cannot lose them.
        app(\App\Services\Alerter::class)->send($id);

        return response()->noContent();
    }

    private function saveScripts(int $siteId, array $scripts, $now): void
    {
        $rows = DB::table('script_snapshots')->where('site_id', $siteId)->get();
        // The home page and the checkout each start their own baseline.
        $checkout = fn (string $url) => str_starts_with($url, 'checkout:');
        $known = $rows->where('approved', true)->map(fn ($r) => $checkout($r->script_url))->unique()->all();
        $page = Site::findOrFail($siteId)->url . '/';

        foreach ($scripts as $url => $hash) {
            $same = $rows->filter(fn ($r) => $r->script_url === $url && ($hash === null || $r->content_hash === $hash));
            if ($same->isNotEmpty()) {
                DB::table('script_snapshots')->whereIn('id', $same->pluck('id'))->update(['last_seen_at' => $now]);
                continue;
            }
            DB::table('script_snapshots')->insert([
                'site_id' => $siteId, 'page_url' => $page, 'script_url' => $url, 'content_hash' => $hash,
                'approved' => !in_array($checkout($url), $known, true), 'first_seen_at' => $now, 'last_seen_at' => $now,
            ]);
        }
    }
}
