<?php

namespace App\Console\Commands;

use App\Models\CurrentAffair;
use App\Models\Post;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Weekly current affairs from a JSON file. A question with a slug that already exists is updated, so the same file
 * can be run again. Each week also gets its blog post.
 *
 * File: {"weeks": [{"week": "2026-11-29", "items": [{slug, scope, topic, question, answer, detail, question_en,
 * answer_en, event_date, source_name, source_url}]}]}. "week" is any date of the week; it is moved to its Sunday.
 */
#[Signature('current-affairs:import {file : Path to the JSON file} {--dry-run : Only check the file}')]
#[Description('Add or update weekly current affairs questions (and their weekly blog posts) from a JSON file')]
class ImportCurrentAffairs extends Command
{
    public function handle(): int
    {
        $path = (string) $this->argument('file');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($data) || ! is_array($data['weeks'] ?? null)) {
            $this->error(is_file($path) ? 'The file is not valid: '.json_last_error_msg() : "File not found: {$path}");

            return self::FAILURE;
        }

        $rows = [];
        $failed = false;
        $weeks = [];

        DB::beginTransaction();

        try {
            foreach ($data['weeks'] as $w => $block) {
                $week = CurrentAffair::weekOf((string) ($block['week'] ?? 'invalid'))->toDateString();
                $weeks[] = $week;
                $positions = [];

                foreach ($block['items'] ?? [] as $i => $item) {
                    $errors = Validator::make((array) $item, [
                        'slug' => ['required', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:120', Rule::notIn(['week'])],
                        'scope' => ['required', Rule::in(array_keys(CurrentAffair::SCOPES))],
                        'topic' => ['nullable', 'string', 'max:60'],
                        'question' => ['required', 'string', 'max:500'],
                        'answer' => ['required', 'string', 'max:500'],
                        'detail' => ['required', 'string'],
                        'question_en' => ['nullable', 'string', 'max:500'],
                        'answer_en' => ['nullable', 'string', 'max:500'],
                        'event_date' => ['nullable', 'date'],
                        'source_name' => ['nullable', 'string', 'max:120'],
                        'source_url' => ['nullable', 'url', 'max:500'],
                    ])->errors()->all();

                    if ($errors) {
                        $failed = true;
                        $rows[] = ["ERROR week #{$w} item #{$i}", $item['slug'] ?? '', implode(' ', $errors)];

                        continue;
                    }

                    $positions[$item['scope']] = ($positions[$item['scope']] ?? 0) + 1;
                    $affair = CurrentAffair::query()->firstOrNew(['slug' => $item['slug']]);
                    $rows[] = [$affair->exists ? 'UPDATED' : 'ADDED', $item['slug'], mb_strimwidth($item['question'], 0, 70, '…')];
                    $affair->fill([
                        ...Arr::only($item, ['scope', 'topic', 'question', 'answer', 'detail', 'question_en', 'answer_en', 'event_date', 'source_name', 'source_url']),
                        'week_start' => $week,
                        'position' => $positions[$item['scope']],
                        'is_published' => true,
                    ])->save();
                }
            }

            if (! $failed && ! $this->option('dry-run')) {
                // Saving a question already rewrote its week's blog post.
                foreach (array_unique($weeks) as $week) {
                    $post = Post::query()->firstWhere('slug', "current-affairs-{$week}");
                    $rows[] = ['BLOG POST', $post?->slug ?? '', $post?->title ?? ''];
                }
            }

        } catch (\Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        // Any error saves nothing, so the file can be fixed and run again.
        $failed || $this->option('dry-run') ? DB::rollBack() : DB::commit();

        $this->table(['Result', 'Slug', 'Question'], $rows);
        $this->info(match (true) {
            $failed => 'Errors found: nothing was saved. Fix the file and run again.',
            (bool) $this->option('dry-run') => 'Dry run: nothing was saved.',
            default => 'Done.',
        });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
