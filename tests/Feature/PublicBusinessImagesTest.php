<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicBusinessImagesTest extends TestCase
{
    use RefreshDatabase;

    private ?string $testStoragePath = null;

    protected function tearDown(): void
    {
        if ($this->testStoragePath !== null) {
            File::deleteDirectory($this->testStoragePath);
        }

        parent::tearDown();
    }

    public function test_uploaded_business_image_is_rendered_and_served_for_published_site(): void
    {
        $this->testStoragePath = storage_path('framework/testing/public-images-'.Str::uuid());
        Storage::set('private', Storage::build([
            'driver' => 'local',
            'root' => $this->testStoragePath,
            'throw' => true,
        ]));

        $owner = User::factory()->create();
        $upload = UploadedFile::fake()->image('studio.jpg');
        $this->actingAs($owner)
            ->post(route('business.store'), [
                'name' => 'Image Test Studio',
                'photos' => [$upload],
            ])
            ->assertRedirect();

        $business = $owner->businesses()->firstOrFail();
        $website = $business->website()->firstOrFail();
        $website->update(['status' => 'published']);
        $file = $business->files()->where('kind', 'image')->firstOrFail();

        $this->assertStringStartsWith('business-photos/'.$business->id.'/', $file->path);
        $this->assertTrue(Storage::disk('private')->exists($file->path));

        $website->sections()->create([
            'type' => 'hero',
            'title' => 'Welcome',
            'data' => ['image_file_id' => $file->id],
            'position' => 0,
            'visible' => true,
        ]);

        $imageUrl = route('site.image', [$website->slug, $file]);
        $page = $this->get(route('site.public', $website->slug))
            ->assertOk()
            ->assertSee($imageUrl, false);

        $this->assertSame(2, substr_count($page->getContent(), $imageUrl));

        $this->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', $upload->getMimeType())
            ->assertStreamedContent($upload->get());

        $website->update(['status' => 'draft']);
        $privateImageUrl = route('website.image', [$website, $file]);
        $preview = $this->actingAs($owner)
            ->get(route('website.preview', $website))
            ->assertOk()
            ->assertSee($privateImageUrl, false);

        $this->assertSame(2, substr_count($preview->getContent(), $privateImageUrl));
        $this->get($privateImageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', $upload->getMimeType())
            ->assertStreamedContent($upload->get());
        $this->get(route('site.image', [$website->slug, $file]))->assertNotFound();
    }

    public function test_private_image_route_hides_an_image_from_another_owner(): void
    {
        [$owner, $website, $file] = $this->uploadedImageFixture();

        $this->actingAs(User::factory()->create())
            ->get(route('website.image', [$website, $file]))
            ->assertNotFound();
    }

    public function test_missing_image_returns_not_found_for_private_and_public_routes(): void
    {
        [$owner, $website, $file] = $this->uploadedImageFixture();
        Storage::disk('private')->delete($file->path);

        $this->actingAs($owner)
            ->get(route('website.image', [$website, $file]))
            ->assertNotFound();

        $website->update(['status' => 'published']);
        $this->get(route('site.image', [$website->slug, $file]))->assertNotFound();
    }

    private function uploadedImageFixture(): array
    {
        $this->testStoragePath = storage_path('framework/testing/public-images-'.Str::uuid());
        Storage::set('private', Storage::build([
            'driver' => 'local',
            'root' => $this->testStoragePath,
            'throw' => true,
        ]));

        $owner = User::factory()->create();
        $this->actingAs($owner)->post(route('business.store'), [
            'name' => 'Image Test Studio',
            'photos' => [UploadedFile::fake()->image('studio.jpg')],
        ])->assertRedirect();

        $business = $owner->businesses()->firstOrFail();
        return [$owner, $business->website()->firstOrFail(), $business->files()->where('kind', 'image')->firstOrFail()];
    }
}
