<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class ScanController extends Controller
{
    private function site(Request $request, int $id): Site
    {
        return Site::where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function store(Request $request, int $id)
    {
        $site = $this->site($request, $id);
        abort_unless($request->user()->hasVerifiedEmail(), 403, 'Confirm your email address before scanning.');
        $limit = 'scans:' . $request->user()->id;
        abort_if(RateLimiter::tooManyAttempts($limit, 20), 429, 'You have reached the daily limit of 20 scans.');
        $busy = DB::table('scans')->where('site_id', $site->id)->whereIn('status', ['queued', 'running'])->exists();
        abort_if($busy, 409, 'A scan is already in progress.');
        $scanId = DB::table('scans')->insertGetId([
            'site_id' => $site->id, 'scanner' => 'basic', 'created_at' => now(), 'updated_at' => now(),
        ]);

        RateLimiter::hit($limit, 86400);

        return response()->json(['scan_id' => $scanId], 202);
    }

    public function show(Request $request, int $id)
    {
        $scan = DB::table('scans')->where('site_id', $this->site($request, $id)->id)->latest('id')->first();
        abort_unless($scan, 404, 'No scans yet.');

        return ['scan' => $scan, 'findings' => DB::table('findings')->where('scan_id', $scan->id)->get()];
    }

    public function index(Request $request, int $id)
    {
        $scans = DB::table('scans')->where('site_id', $this->site($request, $id)->id)->latest('id')->limit(10)->get();
        $problems = DB::table('findings')->whereIn('scan_id', $scans->pluck('id'))
            ->where('what_to_do', '!=', 'Nothing to do now.')->get()->countBy('scan_id');

        return $scans->map(fn ($s) => [
            'id' => $s->id, 'status' => $s->status, 'created_at' => $s->created_at,
            'problems' => $problems->get($s->id, 0),
        ]);
    }

    // Accept the scripts seen in the latest scan as the new normal.
    public function approve(Request $request, int $id)
    {
        $rows = DB::table('script_snapshots')->where('site_id', $this->site($request, $id)->id);
        $latest = (clone $rows)->max('last_seen_at');
        DB::transaction(function () use ($rows, $latest) {
            (clone $rows)->where('last_seen_at', '<', $latest)->delete();
            (clone $rows)->update(['approved' => true]);
        });

        return response()->noContent();
    }
}
