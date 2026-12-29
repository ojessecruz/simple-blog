<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Jessecruz\SimpleBlog\Livewire\Admin\PostForm;
use Jessecruz\SimpleBlog\Livewire\Admin\PostIndex;
use Jessecruz\SimpleBlog\Models\Post;
use Jessecruz\SimpleBlog\Models\PostCategory;
use Jessecruz\SimpleBlog\Support\Locales;
use Jessecruz\SimpleBlog\Support\Seo;
use Livewire\Livewire;

beforeEach(function () {
    $this->bootConfig = ['locales' => ['pt_BR', 'en', 'es']];
    $this->refreshApplication();

    $this->category = PostCategory::create(['slug' => 'journal', 'name' => 'Journal']);
    $this->pt = translatedPost('ola', null);
    $this->en = translatedPost('hello', 'en', ['translation_group' => $this->pt->startTranslationGroup()]);
});

function translatedPost(string $slug, ?string $locale, array $overrides = []): Post
{
    return Post::create([
        'slug' => $slug,
        'locale' => $locale,
        'title' => "Title {$slug}",
        'excerpt' => 'r',
        'body' => 'c',
        'blog_category_id' => PostCategory::firstOrFail()->id,
        'published_at' => now()->subDay(),
        ...$overrides,
    ]);
}

function hreflangs(string $html): array
{
    preg_match_all('/hreflang="([^"]+)" href="([^"]+)">\s/', $html, $found);

    return array_combine($found[1], $found[2]);
}

it('lists each language at its own address, whatever the app locale', function () {
    app()->setLocale('en');

    $this->get('/blog')->assertOk()->assertSee('<html lang="pt-BR">', false)->assertSee('Title ola')->assertDontSee('Title hello');
    $this->get('/blog/en')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Title hello')->assertDontSee('Title ola')
        ->assertSee(url('/blog/en/category/journal'));
    $this->get('/blog/en/category/journal')->assertOk()->assertSee('Title hello')->assertDontSee('Title ola');
    $this->get('/blog/en/feed')->assertOk()->assertSee('<language>en</language>', false)->assertSee('hello')->assertDontSee('Title ola');
    $this->get('/blog/feed')->assertOk()->assertSee('Title ola')->assertDontSee('Title hello');
});

it('shows a post in its own language, linked to its versions', function () {
    $html = $this->get('/blog/hello')->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('"inLanguage":"en"', false)
        ->assertSee('Ler em português')
        ->getContent();

    expect(hreflangs($html))->toBe(['pt-BR' => $this->pt->url(), 'en' => $this->en->url(), 'x-default' => $this->pt->url()]);

    $this->get('/blog/ola')->assertSee('<html lang="pt-BR">', false)->assertSee('Read in English');
});

it('does not reveal versions that are not published', function () {
    $this->en->update(['published_at' => null]);

    $this->get('/blog/ola')->assertOk()->assertDontSee('hreflang', false)->assertDontSee('hello');
});

it('links listings only to languages with posts, and only on page 1', function () {
    expect(hreflangs($this->get('/blog')->getContent()))
        ->toBe(['pt-BR' => url('/blog'), 'en' => url('/blog/en'), 'x-default' => url('/blog')]);

    config()->set('blog.per_page', 1);
    translatedPost('dois', 'pt_BR');
    $this->get('/blog?page=2')->assertOk()->assertDontSee('hreflang', false);
});

it('keeps related posts in the same language', function () {
    translatedPost('outro', 'pt_BR');

    $this->get('/blog/ola')->assertSee('Title outro')->assertDontSee('Title hello');
    $this->get('/blog/hello')->assertDontSee('Title outro');
});

it('lists every language in the sitemap', function () {
    preg_match_all('#<loc>(.+)</loc>#', $this->get('/blog/sitemap.xml')->assertOk()->getContent(), $found);
    $urls = $found[1];

    expect($urls)->toEqualCanonicalizing([
        url('/blog'), url('/blog/category/journal'), url('/blog/en'), url('/blog/en/category/journal'),
        $this->pt->url(), $this->en->url(),
    ]);
});

it('takes seo texts by language', function () {
    config()->set('blog.seo.blog_name', ['pt_BR' => 'Notas', 'en' => 'Notes']);

    $this->get('/blog')->assertSee('<title>Notas</title>', false);
    $this->get('/blog/en')->assertSee('<title>Notes</title>', false);
    app()->setLocale('es');
    expect(Seo::blogName())->toBe('Notas');
});

it('links posts without touching the original updated_at', function () {
    $post = translatedPost('novo', 'pt_BR');
    Post::whereKey($post->id)->toBase()->update(['updated_at' => '2020-01-01 00:00:00']);

    $post->refresh()->startTranslationGroup();

    expect($post->fresh()->updated_at->year)->toBe(2020)
        ->and($post->fresh()->translation_group)->toBe($post->translation_group);
});

it('keeps the other versions linked when one is deleted', function () {
    $es = translatedPost('hola', 'es', ['translation_group' => $this->pt->translation_group]);
    $this->pt->delete();

    expect($es->fresh()->otherVersions()->pluck('slug')->all())->toBe(['hello']);
});

it('creates and links a translation through the api', function () {
    $this->withToken('blog-token')->postJson('/api/blog/posts', [
        'title' => 'Hola', 'excerpt' => 'r', 'body' => 'c', 'category' => 'journal', 'locale' => 'ES', 'translation_of' => 'hello',
    ])->assertCreated()
        ->assertJsonPath('data.locale', 'es')
        ->assertJsonPath('data.translations.*.slug', ['ola', 'hello'])
        ->assertJsonPath('data.translations.0.locale', 'pt_BR');

    // Fields left out stay as they are; null unlinks.
    $this->patchJson('/api/blog/posts/hola', ['title' => 'Hola 2'])->assertOk()->assertJsonCount(2, 'data.translations');
    $this->patchJson('/api/blog/posts/hola', ['translation_of' => null])->assertOk()->assertJsonCount(0, 'data.translations');
    expect($this->pt->fresh()->otherVersions())->toHaveCount(1);
});

it('refuses links the api cannot make', function (array $payload, string $field) {
    $this->withToken('blog-token')->patchJson('/api/blog/posts/hello', $payload)->assertJsonValidationErrors($field);
})->with([
    'unknown language' => [['locale' => 'fr'], 'locale'],
    'language taken by its own group' => [['locale' => 'pt_BR'], 'locale'],
    'itself' => [['translation_of' => 'hello'], 'translation_of'],
    'missing post' => [['translation_of' => 'nope'], 'translation_of'],
    'language taken by the other post' => [['locale' => 'pt-BR', 'translation_of' => 'ola'], 'translation_of'],
    'listing address as slug' => [['slug' => 'en'], 'slug'],
]);

it('links and unlinks a translation in the form', function () {
    Livewire::test(PostForm::class)
        ->assertSet('locale', 'pt_BR')
        ->set('locale', 'es')
        ->assertSee('Title ola')
        ->set('translation_of', $this->pt->id)
        ->set('title', 'Hola')->set('excerpt', 'r')->set('body', 'c')
        ->set('blog_category_id', $this->category->id)
        ->call('save')->assertHasNoErrors();

    $es = Post::where('slug', 'hola')->firstOrFail();
    expect($es->locale)->toBe('es')->and($es->otherVersions())->toHaveCount(2);

    Livewire::test(PostForm::class, ['post' => $es])
        ->set('locale', 'en')->call('save')->assertHasErrors('translation_of')
        ->set('locale', 'es')->set('translation_of', null)->call('save')->assertHasNoErrors();

    expect($es->fresh()->translation_group)->toBeNull();
    Livewire::test(PostIndex::class)->assertSeeHtml('data-blog-locale')->assertSee('Español');
});

it('needs neither the columns nor any change with a single language', function () {
    $this->bootConfig = ['locales' => []];
    $this->refreshApplication();
    Schema::table('blog_posts', function ($table) {
        $table->dropIndex(['locale', 'published_at']);
        $table->dropIndex(['translation_group']);
    });
    Schema::dropColumns('blog_posts', ['locale', 'translation_group']);

    PostCategory::create(['slug' => 'journal', 'name' => 'Journal']);
    $this->withToken('blog-token')->postJson('/api/blog/posts', [
        'title' => 'Solo', 'excerpt' => 'r', 'body' => 'c', 'category' => 'journal', 'published_at' => now()->subHour()->toIso8601String(),
        'locale' => null, 'translation_of' => null,
    ])->assertCreated()->assertJsonPath('data.locale', null)->assertJsonPath('data.translations', []);
    $this->postJson('/api/blog/posts', ['locale' => 'en'])->assertJsonValidationErrors('locale');

    foreach (['/blog', '/blog/solo', '/blog/category/journal', '/blog/feed', '/blog/sitemap.xml'] as $url) {
        $this->get($url)->assertOk()->assertDontSee('hreflang', false);
    }
    $this->get('/blog/en')->assertNotFound();

    Livewire::test(PostForm::class, ['post' => Post::firstOrFail()])
        ->assertDontSeeHtml('data-blog-translations')
        ->set('title', 'Solo 2')->call('save')->assertHasNoErrors();
    Livewire::test(PostIndex::class)->assertSee('Solo 2')->assertDontSeeHtml('data-blog-locale');
});

it('matches locales however they are written', function () {
    expect(Locales::match('pt-br'))->toBe('pt_BR')
        ->and(Locales::match('fr'))->toBeNull()
        ->and(Locales::name('fr'))->toBe('fr')
        ->and(Locales::name('es'))->toBe('Español');
});
