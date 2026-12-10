<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{

	public function __construct()
	{
		$this->middleware('auth');
	}

	public function index($id = null, $type = null)
	{
		$id = $id ?? @$_COOKIE['section_id'];
		$type = $type ?? @$_COOKIE['service_type'];
		
		switch ($type) {
			case "cab-service":
				return view('dashboard.cab', compact('id','type'));
			case "delivery-service":
				return view('dashboard.delivery', compact('id','type'));
			case "ecommerce-service":
				return view('dashboard.ecommerce', compact('id','type'));
			case "parcel_delivery":
				return view('dashboard.parcel', compact('id','type'));
			case "rental-service":
				return view('dashboard.rental', compact('id','type'));
			case "ondemand-service":
				return view('dashboard.ondemand', compact('id','type'));
			default:
				return view('dashboard.delivery', compact('id','type'));
		}
	}

	/**
	 * Saves the Firebase service-account file once, from the download link the
	 * global settings page stored. Only Firebase Storage links are fetched, and
	 * only a real service-account JSON is written: this used to hand any path or
	 * URL to file_get_contents (local file read / server-side request forgery).
	 */
	public function storeFirebaseService(Request $request)
	{
		if (empty($request->serviceJson) || Storage::disk('local')->has('firebase/credentials.json')) {
			return response()->noContent();
		}

		$url = base64_decode((string) $request->serviceJson, true);
		$parts = $url ? parse_url($url) : null;
		$allowedHosts = ['firebasestorage.googleapis.com', 'storage.googleapis.com'];
		if (!$parts || ($parts['scheme'] ?? '') !== 'https' || !in_array(strtolower($parts['host'] ?? ''), $allowedHosts, true)) {
			return response()->json(['message' => 'Invalid service file link.'], 422);
		}

		try {
			$response = Http::timeout(10)->withOptions(['allow_redirects' => false])->get($url);
		} catch (\Throwable $e) {
			return response()->json(['message' => 'Service file could not be downloaded.'], 502);
		}
		$json = $response->successful() ? json_decode($response->body(), true) : null;
		if (!is_array($json) || ($json['type'] ?? null) !== 'service_account' || empty($json['private_key']) || empty($json['client_email'])) {
			return response()->json(['message' => 'Not a service account file.'], 422);
		}

		Storage::disk('local')->put('firebase/credentials.json', $response->body());
		return response()->noContent();
	}
}
