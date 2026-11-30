<?php

namespace App\Http\Controllers;

use App\Models\Tutorial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'feature' => ['nullable', 'string', 'max:100'],
        ]);
        $query = Tutorial::publiclyListed();
        if ($search = $filters['q'] ?? null) {
            $query->where(fn (Builder $query) => $query->where('title', 'like', '%'.$search.'%')
                ->orWhere('feature', 'like', '%'.$search.'%'));
        }
        if ($feature = $filters['feature'] ?? null) {
            $query->where('feature', $feature);
        }

        return view('help.index', [
            'tutorials' => $query->orderBy('feature')->orderBy('title')->paginate(12)->withQueryString(),
            'features' => Tutorial::publiclyListed()->select('feature')->distinct()->orderBy('feature')->pluck('feature'),
        ]);
    }

    public function show(Tutorial $tutorial): View|RedirectResponse
    {
        abort_unless($tutorial->status === 'published', 404);
        $destination = $tutorial->publishedDestination();
        abort_if($destination === null, 404);
        if ($destination->id !== $tutorial->id) {
            return redirect()->route('tutorials.show', $destination, 302);
        }

        return view('help.show', ['tutorial' => $destination]);
    }
}
