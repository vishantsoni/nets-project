<?php

namespace App\Filament\Resources\AIExamGenerationResource\Pages;

use App\Filament\Resources\AIExamGenerationResource;
use App\Models\AIExamGeneration;
use App\Models\Question;
use App\Services\QuestionAiService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class CreateAIExamGeneration extends CreateRecord
{
    protected static string $resource = AIExamGenerationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = Auth::id();
        $data['status'] = 'generating';
        $data['generated_questions'] = [];

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var AIExamGeneration $record */
        $record = $this->getRecord();
        $record->loadMissing(['subject', 'chapter', 'topic']);

        try {
            $existingQuestions = Question::query()
                ->when(
                    $record->subject_id !== null,
                    fn ($query) => $query->where('subject_id', $record->subject_id),
                )
                ->when(
                    $record->topic_id !== null,
                    fn ($query) => $query->where('topic_id', $record->topic_id),
                    fn ($query) => $query->when(
                        $record->chapter_id !== null,
                        fn ($query) => $query->whereHas(
                            'topic',
                            fn ($topicQuery) => $topicQuery->where('chapter_id', $record->chapter_id),
                        ),
                    ),
                )
                ->latest('id')
                ->limit(60)
                ->pluck('question_text')
                ->all();

            $questions = app(QuestionAiService::class)->generateQuestions(
                $record->prompt,
                $record->difficulty,
                $record->count,
                $record->language,
                $record->chapter?->name,
                $record->subject?->name,
                $record->topic?->name,
                $existingQuestions,
            );
            $questions = array_map(
                fn (array $question): array => [
                    ...$question,
                    'selected' => true,
                    'imported_question_id' => null,
                ],
                $questions,
            );

            $shortfallNotice = count($questions) < $record->count
                ? 'Generated '.count($questions)." unique question(s) out of {$record->count} requested (duplicates were filtered out)."
                : null;

            $record->update([
                'generated_questions' => $questions,
                'status' => 'completed',
                'error_message' => $shortfallNotice,
            ]);

            $notification = Notification::make()
                ->title('AI questions are ready to review')
                ->body(
                    $shortfallNotice
                        ?? count($questions).' unique question(s) generated. Review and edit them before importing.'
                );

            if ($shortfallNotice !== null) {
                $notification->warning();
            } else {
                $notification->success();
            }

            $notification->send();
        } catch (Throwable $exception) {
            Log::error('AI question generation failed.', [
                'ai_generation_id' => $record->getKey(),
                'exception' => $exception,
            ]);

            $record->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
            ]);

            Notification::make()
                ->danger()
                ->title('Could not generate questions')
                ->body($exception->getMessage())
                ->send();
        }
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
