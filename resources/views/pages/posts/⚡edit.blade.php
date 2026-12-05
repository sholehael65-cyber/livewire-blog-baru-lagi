<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Post $post;

    #[Validate('required|string|min:3|max:255')]
    public string $title = '';

    #[Validate('nullable|string|max:500')]
    public string $excerpt = '';

    #[Validate('required|string|min:10')]
    public string $content = '';

    #[Validate('nullable|image|max:2048')]
    public $featured_image = null;

    #[Validate('required|in:draft,published,archived')]
    public string $status = 'draft';

    public string $existing_image = '';

    #[Validate([
        'selectedCategories' => 'required|array|min:1',
        'selectedCategories.*' => 'integer|exists:categories,id',
    ])]
    public array $selectedCategories = [];

    #[Validate([
        'selectedTags' => 'nullable|array',
        'selectedTags.*' => 'integer|exists:tags,id',
    ])]
    public array $selectedTags = [];

    public function mount(Post $post): void
    {
        if (!Gate::allows('edit all posts') && 
            !(Gate::allows('edit own posts') && $post->user_id === Auth::id())) {
            abort(403);
        }

        $this->post = $post;
        $this->title = $post->title;
        $this->excerpt = $post->excerpt ?? '';
        $this->content = $post->content;
        $this->status = $post->status;
        $this->existing_image = $post->featured_image ?? '';

        $this->selectedCategories = $post->categories->pluck('id')->toArray();
        $this->selectedTags = $post->tags->pluck('id')->toArray();
    }

    public function with(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name', 'color']),
            'tags' => Tag::orderBy('name')->get(['id', 'name']),
        ];
    }

    public function update(): void
    {
        $this->validate();

        if (in_array($this->status, ['published', 'archived']) && Gate::denies('publish posts')) {
            $this->status = 'draft';
        }

        DB::transaction(function () {
            if ($this->post->title !== $this->title) {
                $baseSlug = Str::slug($this->title);
                $slug = $baseSlug;
                $counter = 1;

                while (Post::where('slug', $slug)->where('id', '!=', $this->post->id)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $this->post->slug = $slug;
            }

            $this->post->title = $this->title;
            $this->post->excerpt = $this->excerpt;
            $this->post->content = $this->content;
            $this->post->status = $this->status;

            if ($this->featured_image) {
                if ($this->existing_image && Storage::disk('public')->exists($this->existing_image)) {
                    Storage::disk('public')->delete($this->existing_image);
                }

                $path = $this->featured_image->store('posts', 'public');
                $this->post->featured_image = $path;
                $this->existing_image = $path;
            }

            if ($this->status === 'published' && !$this->post->published_at) {
                $this->post->published_at = now();
            }

            $this->post->save();

            $this->post->categories()->sync($this->selectedCategories);
            $this->post->tags()->sync($this->selectedTags);
        });

        session()->flash('success', 'Post updated successfully!');

        $this->redirect(route('posts.index'), navigate: true);
    }
};
?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Edit Post</h1>
        <p class="mt-1 text-sm text-gray-600">Update your blog post</p>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <form wire:submit="update" class="space-y-6">
            <!-- Title -->
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700">
                    Title
                </label>
                <input 
                    type="text"
                    id="title"
                    wire:model.live.debounce.300ms="title" 
                    placeholder="Enter post title"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Excerpt -->
            <div>
                <label for="excerpt" class="block text-sm font-medium text-gray-700">
                    Excerpt
                </label>
                <textarea 
                    id="excerpt"
                    wire:model="excerpt" 
                    placeholder="A short summary of your post (optional)"
                    rows="2"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                ></textarea>
                @error('excerpt')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Content -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Content
                </label>
                <div 
                    wire:ignore
                    x-data="{ content: $wire.entangle('content') }"
                    x-init="$nextTick(() => {
                        if ($refs.trix) {
                            $refs.trix.editor.loadHTML(content)
                        }
                    })"
                >
                    <input id="trix-content" type="hidden" x-ref="input" x-bind:value="content">
                    <trix-editor
                        x-ref="trix"
                        input="trix-content"
                        x-on:trix-change="content = $refs.input.value"
                        class="trix-content min-h-[250px] border-gray-300 rounded-md shadow-sm"
                    ></trix-editor>
                </div>
                @error('content')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Featured Image -->
            <div>
                <label class="block text-sm font-medium text-gray-700">
                    Featured Image
                </label>
                
                @if ($existing_image && !$featured_image)
                    <div class="mt-2 mb-3">
                        <p class="text-sm text-gray-600 mb-1">Current image:</p>
                        <img src="{{ Storage::url($existing_image) }}" class="h-32 w-auto rounded border border-gray-300" alt="Current image">
                    </div>
                @endif
                
                <input 
                    type="file" 
                    wire:model="featured_image"
                    accept="image/*"
                    class="mt-1 block w-full text-sm text-gray-500
                        file:mr-4 file:py-2 file:px-4
                        file:rounded-md file:border-0
                        file:text-sm file:font-semibold
                        file:bg-indigo-50 file:text-indigo-700
                        hover:file:bg-indigo-100"
                />
                @error('featured_image')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                
                @if ($featured_image)
                    <div class="mt-3">
                        <p class="text-sm text-gray-600 mb-1">New image:</p>
                        <img src="{{ $featured_image->temporaryUrl() }}" class="h-32 w-auto rounded border border-gray-300" alt="Preview">
                    </div>
                @endif
                
                <div wire:loading wire:target="featured_image" class="mt-2 text-sm text-gray-500">
                    Uploading...
                </div>
            </div>

            <!-- Categories -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Categories (Required)
                </label>
                <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-300 rounded-md p-3">
                    @forelse($categories as $category)
                        <label class="flex items-center cursor-pointer">
                            <input 
                                type="checkbox" 
                                wire:model="selectedCategories" 
                                value="{{ $category->id }}"
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                            />
                            <span class="ml-3 flex items-center">
                                @if($category->color)
                                    <span 
                                        class="inline-block w-3 h-3 rounded-full mr-2" 
                                        $post->user_id = auth()->user()->id;
                                    ></span>
                                @endif
                                <span class="text-sm font-medium text-gray-700">{{ $category->name }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500">No categories found.</p>
                    @endforelse
                </div>
                @error('selectedCategories')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tags -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Tags (Optional)
                </label>
                <div class="space-y-2 max-h-48 overflow-y-auto border border-gray-300 rounded-md p-3">
                    @forelse($tags as $tag)
                        <label class="flex items-center cursor-pointer">
                            <input 
                                type="checkbox" 
                                wire:model="selectedTags" 
                                value="{{ $tag->id }}"
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                            />
                            <span class="ml-3 text-sm font-medium text-gray-700">{{ $tag->name }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-gray-500">No tags found.</p>
                    @endforelse
                </div>
                @error('selectedTags')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-sm text-gray-500">Select relevant tags to help readers find your content</p>
            </div>

            <!-- Status -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Status
                </label>
                <div class="space-y-2">
                    <label class="flex items-center cursor-pointer">
                        <input 
                            type="radio" 
                            wire:model="status" 
                            value="draft"
                            class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                        />
                        <span class="ml-3 block text-sm font-medium text-gray-700">Draft</span>
                    </label>

                    @can('publish posts')
                        <label class="flex items-center cursor-pointer">
                            <input 
                                type="radio" 
                                wire:model="status" 
                                value="published"
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                            />
                            <span class="ml-3 block text-sm font-medium text-gray-700">Published</span>
                        </label>
                        
                        <label class="flex items-center cursor-pointer">
                            <input 
                                type="radio" 
                                wire:model="status" 
                                value="archived"
                                class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                            />
                            <span class="ml-3 block text-sm font-medium text-gray-700">Archived</span>
                        </label>
                    @endcan
                </div>
                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Actions -->
            <div class="flex gap-3">
                <button 
                    type="submit" 
                    wire:loading.attr="disabled"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="update">Update Post</span>
                    <span wire:loading wire:target="update">Updating...</span>
                </button>
                <a 
                    href="{{ route('posts.index') }}" 
                    wire:navigate
                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150"
                >
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>