<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PollIndexRequest;
use App\Http\Requests\Admin\PollRequest;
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
            'categories' => Category::orderBy('title')->orderBy('id')->get(['id', 'title']),
            'filters'    => $filters,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Poll::class);

        return view('admin.polls.create', [
            'categories' => Category::orderBy('title')->orderBy('id')->get(['id', 'title']),
        ]);
    }

    public function store(PollRequest $request)
    {
        $this->polls->create($request->validated());

        return redirect()->route('admin.polls.index')->with('success', 'Опрос создан.');
    }
}