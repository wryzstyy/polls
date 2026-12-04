<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PollStatusException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollIndexRequest;
use App\Http\Requests\Admin\PollRequest;
use App\Http\Requests\Admin\PollStatusRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollService;
use Illuminate\Support\Facades\Gate;

class PollController extends Controller
{
    public function __construct(private PollService $polls)
    {
    }

    public function index(PollIndexRequest $request)
    {
        $filters = $request->validated();

        return view('admin.polls.index', [
            'polls'      => $this->polls->paginate($filters),
            'categories' => $this->categories(),
            'filters'    => $filters,
        ]);
    }

    public function trashed()
    {
        Gate::authorize('viewAny', Poll::class);

        return view('admin.polls.trashed', ['polls' => $this->polls->paginateTrashed()]);
    }

    public function create()
    {
        Gate::authorize('create', Poll::class);

        return view('admin.polls.create', ['categories' => $this->categories()]);
    }

    public function store(PollRequest $request)
    {
        $this->polls->create($request->validated());

        return redirect()->route('admin.polls.index')->with('success', 'Опрос создан.');
    }

    public function edit(Poll $poll)
    {
        Gate::authorize('update', $poll);

        return view('admin.polls.edit', [
            'poll'       => $poll,
            'mode'       => $poll->editMode(),
            'questions'  => $this->polls->formQuestions($poll),
            'categories' => $this->categories(),
        ]);
    }

    public function update(PollRequest $request, Poll $poll)
    {
        $this->polls->update($poll, $request->validated());

        return redirect()->route('admin.polls.index')->with('success', 'Опрос обновлён.');
    }

    public function destroy(Poll $poll)
    {
        Gate::authorize('delete', $poll);

        $poll->delete(); // мягкое удаление: ответы и статистика остаются

        return redirect()->route('admin.polls.index')->with('success', 'Опрос удалён.');
    }

    public function copy(Poll $poll)
    {
        Gate::authorize('update', $poll);

        $copy = $this->polls->copy($poll);

        return redirect()->route('admin.polls.index')->with('success', "Опрос скопирован: «{$copy->title}».");
    }

    public function changeStatus(PollStatusRequest $request, Poll $poll)
    {
        try {
            $this->polls->changeStatus($poll, $request->validated('status'));
        } catch (PollStatusException $e) {
            return redirect()->route('admin.polls.index')->with('error', $e->getMessage());
        }

        return redirect()->route('admin.polls.index')->with('success', 'Статус опроса изменён: ' . $poll->fresh()->statusLabel() . '.');
    }

    private function categories()
    {
        return Category::orderBy('title')->orderBy('id')->get(['id', 'title']);
    }
}