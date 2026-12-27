<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class Alerter
{
    // Emails serious findings that were not in the site's previous completed scan.
    public function send(int $scanId): void
    {
        $scan = DB::table('scans')->find($scanId);
        if (!$scan || $scan->status !== 'done') {
            return;
        }
        $previous = DB::table('scans')->where('site_id', $scan->site_id)->where('status', 'done')
            ->where('id', '<', $scanId)->max('id');
        // Digits are ignored so that "expires in 9 days" and "in 8 days" count as one problem.
        $key = fn ($f) => preg_replace('/\d+/', '', $f->what_happened) . '|' . $f->evidence;
        $seen = DB::table('findings')->where('scan_id', $previous)->get()->map($key)->all();

        $new = DB::table('findings')->where('scan_id', $scanId)
            ->whereIn('severity', ['medium', 'high', 'critical'])->get()
            ->reject(fn ($f) => in_array($key($f), $seen, true));
        if ($new->isEmpty()) {
            return;
        }

        $site = DB::table('sites')->find($scan->site_id);
        // Never email an address that nobody has confirmed.
        $email = DB::table('users')->where('id', $site->user_id)->whereNotNull('email_verified_at')->value('email');
        if (!$email) {
            return;
        }
        $lines = $new->map(fn ($f) => strtoupper($f->severity) . ": {$f->what_happened}\nWhat to do: {$f->what_to_do}");
        $body = "We found new problems on {$site->url}:\n\n" . $lines->implode("\n\n");

        try {
            Mail::raw($body, fn ($m) => $m->to($email)->subject("Security alert for {$site->url}"));
            $status = 'sent';
        } catch (Throwable $e) {
            report($e);
            $status = 'failed';
        }

        foreach ($new as $f) {
            DB::table('alerts')->insert([
                'finding_id' => $f->id, 'status' => $status, 'sent_at' => $status === 'sent' ? now() : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
