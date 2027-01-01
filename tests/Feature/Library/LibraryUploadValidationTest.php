<?php

namespace Tests\Feature\Library;

use App\Modules\Library\Support\LibraryUploadRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

class LibraryUploadValidationTest extends LibraryTestCase
{
    private function passes(UploadedFile $file, string $type, bool $student = false, bool $official = false): bool
    {
        return Validator::make(['upload' => $file], ['upload' => LibraryUploadRules::file($type, $student, $official)])->passes();
    }

    private function file(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_rejects_disguised_and_dangerous_files(): void
    {
        $this->assertFalse($this->passes($this->file('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'), 'imagen'));
        $this->assertFalse($this->passes($this->file('a.pdf', '<html><script>alert(1)</script></html>'), 'documento'));
        $this->assertFalse($this->passes($this->file('a.mp3', "MZ\x90\x00".str_repeat("\x00", 100)), 'cancion'));

        $zip = tempnam(sys_get_temp_dir(), 'doc');
        $archive = new \ZipArchive();
        $archive->open($zip, \ZipArchive::OVERWRITE);
        $archive->addFromString('[Content_Types].xml', '<Types/>');
        $archive->addFromString('word/document.xml', '<w/>');
        $archive->addFromString('word/vbaProject.bin', 'x');
        $archive->close();
        $this->assertFalse($this->passes(new UploadedFile($zip, 'a.docx', null, null, true), 'documento'));
    }

    public function test_accepts_real_audio(): void
    {
        $this->assertTrue($this->passes($this->mp3(), 'cancion'));
        $this->assertTrue($this->passes($this->file('b.mp3', "\xFF\xFB\x90\x00".str_repeat("\x00", 100)), 'cancion'));
        $this->assertTrue($this->passes($this->file('c.m4a', "\x00\x00\x00\x20ftypM4A \x00\x00\x00\x00".str_repeat("\x00", 100)), 'cancion'));
    }

    public function test_size_limits_for_student_staff_and_official(): void
    {
        $sixMb = UploadedFile::fake()->createWithContent('g.pdf', "%PDF-1.4\n".str_repeat('a', 6 * 1024 * 1024));
        $this->assertFalse($this->passes($sixMb, 'documento', true));
        $this->assertTrue($this->passes($sixMb, 'documento'));

        $twelveMb = UploadedFile::fake()->createWithContent('g.pdf', "%PDF-1.4\n".str_repeat('a', 12 * 1024 * 1024));
        $this->assertFalse($this->passes($twelveMb, 'documento'));
        $this->assertTrue($this->passes($twelveMb, 'documento', false, true));
    }

    public function test_urls(): void
    {
        $passes = fn (string $url, string $type): bool => Validator::make(['url' => $url], ['url' => LibraryUploadRules::url($type)])->passes();

        $this->assertTrue($passes('https://example.com/a', 'link'));
        $this->assertFalse($passes('javascript:alert(1)', 'link'));
        $this->assertFalse($passes('data:text/html,hola', 'link'));
        $this->assertTrue($passes('https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video'));
        $this->assertFalse($passes('https://vimeo.com/1', 'video'));
    }

    public function test_other_forms_keep_their_own_limit(): void
    {
        $this->assertSame(['required', 'file', 'max:20480'], config('livewire.temporary_file_upload.rules'));
        $this->assertNotNull(config('livewire.temporary_file_upload.cleanup'), 'Se perdieron los valores por defecto.');
        $this->assertNotNull(config('livewire.class_namespace'));
    }
}
