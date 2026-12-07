@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto px-6 py-10">
    <h1 class="text-2xl font-semibold mb-2">Habits</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-8">The things you're tracking clean days for. Names are only visible to you.</p>

    <ul class="space-y-3">
        @forelse ($habits as $habit)
            <li class="rounded-xl border border-gray-200 dark:border-gray-800 p-3" x-data="{ editing: false }">
                <div class="flex items-center gap-2" x-show="!editing">
                    <span class="flex-1 font-medium truncate">{{ $habit->name }}</span>

                    @unless ($loop->first)
                        <form method="POST" action="{{ route('habits.move', [$habit, 'up']) }}">
                            @csrf
                            <button class="px-2 text-gray-400 hover:text-gray-900 dark:hover:text-gray-100" aria-label="Move up">↑</button>
                        </form>
                    @endunless
                    @unless ($loop->last)
                        <form method="POST" action="{{ route('habits.move', [$habit, 'down']) }}">
                            @csrf
                            <button class="px-2 text-gray-400 hover:text-gray-900 dark:hover:text-gray-100" aria-label="Move down">↓</button>
                        </form>
                    @endunless

                    <button type="button" @click="editing = true" class="px-2 text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">Rename</button>

                    <form method="POST" action="{{ route('habits.destroy', $habit) }}"
                          @submit="if (! confirm('Delete “{{ addslashes($habit->name) }}” and all its logged days?')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button class="px-2 text-sm text-red-600 hover:text-red-800">Delete</button>
                    </form>
                </div>

                <form method="POST" action="{{ route('habits.update', $habit) }}" class="flex items-center gap-2" x-show="editing" x-cloak>
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $habit->name }}" maxlength="50" required
                           class="flex-1 rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 py-1.5">
                    <button class="px-3 py-1.5 rounded-lg bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 text-sm">Save</button>
                    <button type="button" @click="editing = false" class="px-2 text-sm text-gray-500">Cancel</button>
                </form>
            </li>
        @empty
            <li class="text-gray-500 dark:text-gray-400">Nothing yet — add your first habit below.</li>
        @endforelse
    </ul>

    <form method="POST" action="{{ route('habits.store') }}" class="mt-8 flex gap-2">
        @csrf
        <input name="name" placeholder="e.g. Nail biting" maxlength="50" required
               class="flex-1 rounded-lg border border-gray-300 dark:border-gray-700 bg-transparent px-3 py-2">
        <button class="px-4 py-2 rounded-lg bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 font-medium">Add</button>
    </form>
    @error('name')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
@endsection
