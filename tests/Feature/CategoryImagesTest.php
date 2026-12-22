<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Services\CategoryImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryImagesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function media(string $status = 'ok'): Media
    {
        static $n = 0;
        $n++;

        return Media::query()->create(['source_url' => "https://exemplu.test/{$n}.jpg", 'source_hash' => hash('sha256', "m{$n}"), 'path' => $status === 'ok' ? "p/{$n}.jpg" : null, 'status' => $status]);
    }

    public function test_categories_without_a_working_image_get_a_product_photo(): void
    {
        $parent = $this->category('Feronerie');
        $child = Category::query()->create(['name' => 'Balamale', 'slug' => 'balamale', 'path' => $parent->path.'/balamale', 'parent_id' => $parent->id, 'depth' => 1, 'is_active' => true]);
        $broken = $this->category('Scule');
        $broken->update(['image_media_id' => $this->media('missing')->id]);
        $own = $this->category('Vopsele');
        $own->update(['image_media_id' => ($kept = $this->media())->id]);
        $noPhoto = $this->category('Fara poze');

        $a = $this->variant(1000, [], $child)->product;
        $a->media()->attach([($m1 = $this->media())->id => ['position' => 0], ($m2 = $this->media())->id => ['position' => 1]]);
        $b = $this->variant(1000, [], $broken)->product;
        $b->media()->attach($this->media('missing')->id, ['position' => 0]);
        $b->media()->attach(($m3 = $this->media())->id, ['position' => 1]);
        $draft = $this->variant(1000, [], $noPhoto)->product;
        $draft->media()->attach($this->media()->id, ['position' => 0]);
        $draft->update(['status' => 'draft']);
        $this->variant(1000, [], $own)->product->media()->attach($this->media()->id, ['position' => 0]);

        $r = app(CategoryImages::class)->fill();

        $this->assertSame(3, $r['filled']);
        // părintele ia fotografia din subcategorie; subcategoria primește alta, dacă există
        $this->assertSame($m1->id, $parent->fresh()->image_media_id);
        $this->assertSame($m2->id, $child->fresh()->image_media_id);
        $this->assertSame($m3->id, $broken->fresh()->image_media_id);       // imaginea stricată e înlocuită cu una bună
        $this->assertSame($kept->id, $own->fresh()->image_media_id);        // imaginea bună existentă nu se schimbă
        $this->assertNull($noPhoto->fresh()->image_media_id);               // produsele nepublicate nu contează
        $this->assertContains($noPhoto->path, $r['empty']);
        $this->assertSame(0, app(CategoryImages::class)->fill()['filled']); // a doua rulare nu mai schimbă nimic
    }
}
