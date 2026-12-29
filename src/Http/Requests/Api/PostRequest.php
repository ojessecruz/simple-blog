<?php

declare(strict_types=1);

namespace Jessecruz\SimpleBlog\Http\Requests\Api;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\NotIn;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;
use Jessecruz\SimpleBlog\Models\Post;
use Jessecruz\SimpleBlog\Models\PostCategory;
use Jessecruz\SimpleBlog\Support\Images;
use Jessecruz\SimpleBlog\Support\Locales;

/**
 * Validates post creation (POST, fields required) and partial updates (PATCH, fields optional).
 */
final class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, Exists|In|NotIn|Unique|string>>
     */
    public function rules(): array
    {
        $presence = $this->isCreating() ? 'required' : 'sometimes';

        /** @var Post|null $post */
        $post = $this->route('post');

        return [
            'title' => [$presence, 'string', 'max:255'],
            'slug' => [$presence, 'string', 'max:255', 'alpha_dash', Rule::unique('blog_posts', 'slug')->ignore($post?->id), Rule::notIn(Post::reservedSlugs())],
            'locale' => ['nullable', 'string', Rule::in(Locales::enabled() ? Locales::all() : [])],
            'translation_of' => ['nullable', 'string', Locales::enabled() ? Rule::exists('blog_posts', 'slug') : 'prohibited'],
            'excerpt' => [$presence, 'string', 'max:255'],
            'body' => [$presence, 'string'],
            'category' => [$presence, 'string', Rule::exists('blog_categories', 'slug')],
            'published_at' => ['nullable', 'date'],
            'reading_time' => ['sometimes', 'integer', 'min:1', 'max:120'],
            'cover_image' => Images::urlRules(),
            'og_image' => Images::urlRules(),
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'keywords' => ['nullable', 'array'],
            'keywords.*' => ['string', 'max:100'],
            'author_id' => $this->authorRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.not_in' => __('blog::messages.slug_reserved'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! Locales::enabled()) {
                return;
            }

            /** @var Post|null $post */
            $post = $this->route('post');
            $original = $this->original();

            if ($original !== null && $post !== null && $original->is($post)) {
                $validator->errors()->add('translation_of', __('blog::messages.translation_of_itself'));

                return;
            }

            // Which posts it ends up grouped with: the ones sent, or the ones it already has.
            $group = $this->has('translation_of') ? $original : $post?->otherVersions()->first();
            $locale = $this->has('locale') ? ($this->input('locale') ?? Locales::default()) : ($post?->effectiveLocale() ?? Locales::default());

            if ($group?->hasVersionIn($locale, $post)) {
                $validator->errors()->add($original !== null ? 'translation_of' : 'locale', __('blog::messages.translation_exists', ['language' => Locales::name($locale)]));
            }
        }];
    }

    /**
     * Maps the validated payload to Post attributes: resolves the category slug and
     * estimates the reading time from the body when it is not sent.
     *
     * @return array<string, mixed>
     */
    public function postAttributes(): array
    {
        $attributes = $this->validated();

        if (array_key_exists('category', $attributes)) {
            $attributes['blog_category_id'] = PostCategory::where('slug', $attributes['category'])->value('id');
            unset($attributes['category']);
        }

        if (array_key_exists('translation_of', $attributes)) {
            unset($attributes['translation_of']);

            // Turned off, the column may not even exist.
            if (Locales::enabled()) {
                $attributes['translation_group'] = $this->original()?->startTranslationGroup();
            }
        }

        if (! Locales::enabled()) {
            unset($attributes['locale']);
        }

        if (isset($attributes['body']) && ! isset($attributes['reading_time'])) {
            $attributes['reading_time'] = Post::estimateReadingTime($attributes['body']);
        }

        return $attributes;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('locale'))) {
            $this->merge(['locale' => Locales::match($this->input('locale')) ?? $this->input('locale')]);
        }

        if ($this->isCreating() && blank($this->input('slug')) && filled($this->input('title'))) {
            $this->merge(['slug' => Str::slug((string) $this->input('title'))]);
        }
    }

    /**
     * `author_id` must reference the host's author model; without one it is accepted as-is,
     * matching the relation that resolves to no author.
     *
     * @return array<int, Exists|string>
     */
    private function authorRules(): array
    {
        /** @var class-string<Model>|null $model */
        $model = config('blog.author_model');

        $rules = ['nullable', 'integer'];

        if ($model !== null) {
            $rules[] = Rule::exists($model, (new $model)->getKeyName());
        }

        return $rules;
    }

    /** The post this one is a version of, from `translation_of`. */
    private function original(): ?Post
    {
        $slug = $this->input('translation_of');

        return is_string($slug) && $slug !== '' ? Post::where('slug', $slug)->first() : null;
    }

    private function isCreating(): bool
    {
        return $this->isMethod('POST');
    }
}
