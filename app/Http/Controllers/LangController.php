<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App;

class LangController extends Controller
{
    /** A language slug such as "en", "fr" or "pt-BR"; anything else is ignored. */
    public static function isValidLocale($lang): bool
    {
        return is_string($lang) && preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/', $lang) === 1;
    }

    public function change(Request $request)
    {
        // The locale is written into every page, so it must never be free text.
        if (self::isValidLocale($request->lang)) {
            App::setLocale($request->lang);
            session()->put('locale', $request->lang);
        }

        // Only go back to a page of this site (the Referer can be forged).
        $previous = url()->previous();
        $sameHost = parse_url($previous, PHP_URL_HOST) === $request->getHost();
        return redirect($sameHost ? $previous : url('/'));
    }
}
