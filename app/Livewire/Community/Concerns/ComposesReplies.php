<?php

declare(strict_types=1);

namespace App\Livewire\Community\Concerns;

use App\Modules\Community\Actions\StoreCommunityAttachmentsAction;

/** La caja para escribir, compartida por foros, mesas y publicaciones. */
trait ComposesReplies
{
    public string $content = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $uploads = [];

    public string $link = '';

    public bool $showLink = false;

    public ?int $replyingTo = null;

    public string $replyContent = '';

    public function startReply(int $id): void
    {
        $this->replyingTo = $id;
        $this->replyContent = '';
        $this->resetErrorBag();
    }

    public function cancelReply(): void
    {
        $this->replyingTo = null;
        $this->replyContent = '';
    }

    public function discardUpload(int $index): void
    {
        unset($this->uploads[$index]);
        $this->uploads = array_values($this->uploads);
    }

    /** @return array{photos: array<int, mixed>, documents: array<int, mixed>} */
    private function splitUploads(): array
    {
        $this->validate([
            'uploads' => ['array', 'max:4'],
            'uploads.*' => ['file', 'max:'.StoreCommunityAttachmentsAction::MAX_DOCUMENT_KB],
        ], ['uploads.max' => 'Máximo 4 adjuntos.', 'uploads.*.max' => 'Cada archivo puede pesar máximo 10 MB.']);

        $split = ['photos' => [], 'documents' => []];

        foreach ($this->uploads as $file) {
            $split[str_starts_with((string) $file->getMimeType(), 'image/') ? 'photos' : 'documents'][] = $file;
        }

        return $split;
    }

    private function clearComposer(): void
    {
        $this->content = '';
        $this->uploads = [];
        $this->link = '';
        $this->showLink = false;
    }
}
