<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LampController extends Controller
{
    private function espUrl(string $path): string
    {
        return rtrim(env('ESP32_BASE_URL', 'http://192.168.100.206'), '/') . $path;
    }

    public function index()
    {
        return view('lamp');
    }

    public function status()
    {
        try {
            $res = Http::timeout(3)->get($this->espUrl('/status'));
            return response()->json($res->json(), $res->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'ESP32 tidak terjangkau'], 503);
        }
    }

    public function toggle(Request $request)
    {
        $state = $request->input('state') === 'on' ? 'on' : 'off';
        try {
            $res = Http::timeout(3)->get($this->espUrl('/lamp'), ['state' => $state]);
            return response()->json($res->json(), $res->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Gagal mengirim perintah'], 503);
        }
    }

    public function mode(Request $request)
    {
        $mode = $request->input('set') === 'auto' ? 'auto' : 'manual';
        try {
            $res = Http::timeout(3)->get($this->espUrl('/mode'), ['set' => $mode]);
            return response()->json($res->json(), $res->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Gagal mengubah mode'], 503);
        }
    }

    public function schedule(Request $request)
    {
        $request->validate([
            'on'  => 'required|date_format:H:i',
            'off' => 'required|date_format:H:i',
        ]);

        try {
            $res = Http::timeout(3)->get($this->espUrl('/schedule'), [
                'on'  => $request->input('on'),
                'off' => $request->input('off'),
            ]);
            return response()->json($res->json(), $res->status());
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Gagal menyimpan jadwal'], 503);
        }
    }
}