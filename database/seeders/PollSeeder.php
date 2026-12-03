<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PollSeeder extends Seeder
{
    public function run(): void
    {
        $polls = json_decode(file_get_contents(base_path('media/polls.json')), true);
        $categories = DB::table('categories')->pluck('id', 'title');
        $now = now();

        DB::transaction(function () use ($polls, $categories, $now) {
            foreach ($polls as $poll) {
                $pollId = DB::table('polls')->insertGetId([
                    'category_id' => $categories[$poll['category']],
                    'title'       => $poll['title'],
                    'description' => $poll['description'],
                    'status'      => $poll['status'],
                    'starts_at'   => $this->date($poll['starts_at']),
                    'ends_at'     => $this->date($poll['ends_at']),
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);

                foreach ($poll['questions'] as $position => $question) {
                    $questionId = DB::table('poll_questions')->insertGetId([
                        'poll_id'     => $pollId,
                        'type'        => $question['type'],
                        'text'        => $question['text'],
                        'is_required' => $question['required'] ?? true,
                        'position'    => $position + 1,
                        'scale_max'   => $question['scale_max'] ?? null,
                        'min_choices' => $question['min_choices'] ?? null,
                        'max_choices' => $question['max_choices'] ?? null,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);

                    foreach ($question['options'] ?? [] as $optionPosition => $text) {
                        DB::table('question_options')->insert([
                            'question_id' => $questionId,
                            'text'        => $text,
                            'position'    => $optionPosition + 1,
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                    }
                }
            }
        });
    }

    private function date(?string $value): ?string
    {
        // В файле даты в UTC (суффикс Z), в БД хранится UTC.
        return $value ? Carbon::parse($value)->utc()->format('Y-m-d H:i:s') : null;
    }
}