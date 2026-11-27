<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language switch in the top bar of the admin panel and the console (components/admin/shell.blade.php):
 * saves the choice on the account, the same field as My account → Language, and returns to the page.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(SetUserLocale::LOCALES)]]);

        $request->user()->update(['locale' => $data['locale']]);

        return back();
    }
}
