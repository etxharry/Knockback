<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\OwnershipVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function index(Request $request)
    {
        return Site::where('user_id', $request->user()->id)->get();
    }

    public function store(Request $request)
    {
        // A domain name only: no scheme, path, port or IP address.
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:253', 'regex:/^([a-z0-9-]{1,63}\.)+([a-z]{2,63}|xn--[a-z0-9-]+)\z/i'],
        ]);
        $url = 'https://' . strtolower($data['domain']);

        $site = Site::where('user_id', $request->user()->id)->where('url', $url)->first();
        if (!$site) {
            abort_if(Site::where('user_id', $request->user()->id)->count() >= 25, 422, 'You can save up to 25 websites.');
            $site = new Site(['url' => $url, 'verification_token' => Str::random(40)]);
            $site->user_id = $request->user()->id;
            $site->save();
        }

        return response()->json([
            'site' => $site,
            'dns_txt_record' => "security-audit={$site->verification_token}",
            'or_file' => ['url' => $url . OwnershipVerifier::FILE, 'contents' => $site->verification_token],
        ], 201);
    }

    public function checkout(Request $request, int $id)
    {
        $site = Site::where('user_id', $request->user()->id)->findOrFail($id);
        abort_unless($site->verified_at, 403, 'Verify this site first.');
        // Paths on the verified site only, never a full address.
        $path = ['nullable', 'string', 'max:255', 'regex:#^/(?!/)[^\s\\\\]*\z#'];
        $data = $request->validate(['checkout_path' => $path, 'cart_path' => $path]);
        $site->checkout_path = $data['checkout_path'] ?? null;
        $site->cart_path = $data['cart_path'] ?? null;
        $site->save();

        return $site;
    }

    public function destroy(Request $request, int $id)
    {
        Site::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->noContent();
    }

    public function verify(Request $request, int $id, OwnershipVerifier $verifier)
    {
        $site = Site::where('user_id', $request->user()->id)->findOrFail($id);
        if (!$verifier->verify($site)) {
            return response()->json(['message' => 'We could not find the DNS record or file yet.'], 422);
        }
        $site->verified_at = now();
        $site->save();

        return $site;
    }
}
