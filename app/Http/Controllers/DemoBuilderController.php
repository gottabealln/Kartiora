<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DemoBuilderController extends Controller
{
    public function show()
    {
        return view('public.demo-builder');
    }

    public function handlePost(Request $request)
    {
        if ($request->query('action') === 'launch_preview') {
            $data = $request->all();
            if (empty($data)) {
                $decoded = json_decode($request->getContent() ?: '', true);
                if (is_array($decoded)) $data = $decoded;
            }
            if (!is_array($data)) {
                return response()->json(['ok' => false, 'error' => 'Invalid payload'], 400);
            }

            $name = trim((string) ($data['name'] ?? 'Aura Craft Bakery')) ?: 'Aura Craft Bakery';
            $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($data['slug'] ?? ''))));
            if ($slug === '') {
                $slug = preg_replace('/[^a-z0-9]+/', '', strtolower($name)) ?: 'mystore';
            }

            session([
                'demo_store' => [
                    'subdomain'     => $slug,
                    'name'          => $name,
                    'business_type' => trim((string) ($data['type'] ?? 'Online Store')) ?: 'Online Store',
                    'location'      => trim((string) ($data['city'] ?? '')),
                    'tagline'       => trim((string) ($data['tagline'] ?? '')),
                    'bio'           => trim((string) ($data['bio'] ?? '')),
                    'theme_primary' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['primary'] ?? '')) ? strtoupper($data['primary']) : '#003B95',
                    'theme_accent'  => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($data['accent'] ?? '')) ? strtoupper($data['accent']) : '#FF7A00',
                    'logo_path'     => (string) ($data['logo'] ?? ''),
                    'banner_path'   => (string) ($data['cover'] ?? ''),
                    'products'      => is_array($data['products'] ?? null) ? array_slice($data['products'], 0, 12) : [],
                ],
            ]);

            $target = (($data['target'] ?? 'store') === 'admin') ? 'admin' : 'store';
            return response()->json([
                'ok'  => true,
                'url' => $target === 'admin'
                    ? '/admin/store?preview=demo'
                    : ('/store/' . urlencode($slug) . '?preview=demo'),
            ]);
        }

        return redirect('/demo-builder');
    }
}
