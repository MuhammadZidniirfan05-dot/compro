<?php

namespace Tests\Feature;

use App\Services\WebpImageService;
use Filament\Forms\Components\FileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Tests\TestCase;

class WebpImageUploadTest extends TestCase
{
    public function test_raster_image_upload_is_automatically_converted_to_webp(): void
    {
        Storage::fake('public');
        Storage::fake('tmp-for-tests');

        $fakePng = UploadedFile::fake()->image('banner-test.png', 120, 80);
        $storedPath = $fakePng->store('livewire-tmp', 'tmp-for-tests');
        $tempFile = new TemporaryUploadedFile(basename($storedPath), 'tmp-for-tests');

        $component = FileUpload::make('featured_image')
            ->disk('public')
            ->directory('news')
            ->visibility('public');

        $storedPath = app(WebpImageService::class)->storeUploadedFile($component, $tempFile);

        $this->assertNotNull($storedPath);
        $this->assertStringStartsWith('news/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $content = Storage::disk('public')->get($storedPath);
        $this->assertSame('RIFF', substr($content, 0, 4));
        $this->assertSame('WEBP', substr($content, 8, 4));
    }

    public function test_pdf_upload_keeps_original_pdf_extension(): void
    {
        Storage::fake('public');
        Storage::fake('tmp-for-tests');

        $fakePdf = UploadedFile::fake()->createWithContent('journal.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
        $storedPath = $fakePdf->store('livewire-tmp', 'tmp-for-tests');
        $tempFile = new TemporaryUploadedFile(basename($storedPath), 'tmp-for-tests');

        $component = FileUpload::make('document_path')
            ->disk('public')
            ->directory('publications/documents')
            ->visibility('public');

        $storedPath = app(WebpImageService::class)->storeUploadedFile($component, $tempFile);

        $this->assertNotNull($storedPath);
        $this->assertStringStartsWith('publications/documents/', $storedPath);
        $this->assertStringEndsWith('.pdf', $storedPath);
        Storage::disk('public')->assertExists($storedPath);
    }
}
