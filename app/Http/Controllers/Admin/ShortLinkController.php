<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShortCodeGenerationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Support\Facades\Gate;

class ShortLinkController extends Controller
{
    public function __construct(private ShortLinkService $links)
    {
    }

    public function index(Poll $poll)
    {
        Gate::authorize('viewAny', ShortLink::class);

        return view('admin.links.index', [
            'poll'  => $poll,
            'links' => $this->links->paginate($poll),
        ]);
    }

    public function store(ShortLinkRequest $request, Poll $poll)
    {
        try {
            $link = $this->links->create($poll, $request->validated());
        } catch (ShortCodeGenerationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // flash-сообщение живёт один запрос: после обновления страницы исчезает
        return redirect()
            ->route('admin.polls.links.index', $poll)
            ->with('success', 'Короткая ссылка создана: ' . $link->fullUrl());
    }

    public function toggle(ShortLink $link)
    {
        Gate::authorize('update', $link);

        $this->links->toggle($link);

        return back()->with('success', $link->is_active ? 'Ссылка включена.' : 'Ссылка отключена.');
    }

    public function destroy(ShortLink $link)
    {
        Gate::authorize('delete', $link);

        $this->links->delete($link);

        return back()->with('success', 'Ссылка удалена.');
    }
}