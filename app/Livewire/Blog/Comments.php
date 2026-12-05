<div class="mt-12 border-t border-gray-200 pt-8">
    <h3 class="text-lg font-bold text-gray-900 mb-6">Comments</h3>

    <!-- Session Success Message -->
    @if (session()->has('comment-success'))
        <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">
            {{ session('comment-success') }}
        </div>
    @endif

    <!-- Main Comment Form -->
    <form wire:submit="postComment" class="mb-8">
        <div>
            <textarea 
                wire:model="newComment" 
                rows="3" 
                placeholder="Share your thoughts..."
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            ></textarea>
            @error('newComment')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="mt-3 flex justify-end">
            <button 
                type="submit" 
                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                Post Comment
            </button>
        </div>
    </form>

    <!-- Comments List -->
    <div class="space-y-6">
        @forelse($comments as $comment)
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center space-x-3">
                        <div class="font-medium text-gray-900">{{ $comment->user->name }}</div>
                        <span class="text-gray-300">&bull;</span>
                        <div class="text-sm text-gray-500">{{ $comment->created_at->diffForHumans() }}</div>
                    </div>
                </div>

                <div class="text-gray-700 text-sm">
                    {{ $comment->content }}
                </div>

                <!-- Reply Button -->
                <div class="mt-4">
                    <button 
                        wire:click="startReply({{ $comment->id }})" 
                        class="text-sm text-indigo-600 hover:text-indigo-900 font-medium"
                    >
                        Reply
                    </button>
                </div>

                <!-- Reply Form -->
                @if(isset($replyingTo) && $replyingTo === $comment->id)
                    <div class="mt-4 pl-6 border-l-2 border-indigo-100">
                        <form wire:submit="postReply({{ $comment->id }})">
                            <textarea 
                                wire:model="replyContent" 
                                rows="2" 
                                placeholder="Write a reply..."
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            ></textarea>
                            @error('replyContent')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <div class="mt-2 flex justify-end space-x-2">
                                <button 
                                    type="button" 
                                    wire:click="cancelReply" 
                                    class="px-3 py-1 bg-gray-100 border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase hover:bg-gray-200"
                                >
                                    Cancel
                                </button>
                                <button 
                                    type="submit" 
                                    class="px-3 py-1 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase hover:bg-indigo-700"
                                >
                                    Post Reply
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                <!-- Nested Replies -->
                @if(isset($comment->replies) && $comment->replies->count() > 0)
                    <div class="mt-6 ml-6 space-y-4 border-l-2 border-gray-200 pl-6">
                        @foreach($comment->replies as $reply)
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center space-x-3 mb-2">
                                    <div class="font-medium text-gray-900 text-sm">{{ $reply->user->name }}</div>
                                    <span class="text-gray-300">&bull;</span>
                                    <div class="text-xs text-gray-500">{{ $reply->created_at->diffForHumans() }}</div>
                                </div>
                                <div class="text-gray-700 text-sm">
                                    {{ $reply->content }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <div class="text-center py-12">
                <p class="text-gray-500">No comments yet. Be the first to share your thoughts!</p>
            </div>
        @endforelse
    </div>
</div>