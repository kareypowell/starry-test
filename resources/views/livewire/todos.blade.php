<?php

use App\Models\Todo;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.public')] class extends Component {
    public string $title = '';
    public string $description = '';
    public int $priority = 1;
    public string $due_date = '';
    public string $filter = 'all';
    public string $search = '';
    public ?Todo $editing = null;
    public string $editTitle = '';
    public string $editDescription = '';
    public int $editPriority = 1;
    public string $editDueDate = '';

    public function mount(): void
    {
        // Only seed demo todos in non-test environments
        if (!app()->environment('testing') && Todo::count() === 0) {
            Todo::factory()->count(8)->create();
        }
    }

    public function todos()
    {
        $query = Todo::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        match ($this->filter) {
            'completed' => $query->completed(),
            'pending' => $query->pending(),
            'high' => $query->where('priority', 3),
            default => $query,
        };

        return $query->byPriority()->latest()->get();
    }

    public function create(): void
    {
        $this->validate([
            'title' => 'required|min:3|max:255',
            'description' => 'nullable|max:1000',
            'priority' => 'required|integer|between:1,3',
            'due_date' => 'nullable|date|after:now',
        ]);

        Todo::create([
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'due_date' => $this->due_date ?: null,
        ]);

        $this->reset('title', 'description', 'priority', 'due_date');
        $this->dispatch('todo-created');
    }

    public function toggle(Todo $todo): void
    {
        $todo->update(['is_completed' => !$todo->is_completed]);
        $this->dispatch('todo-toggled');
    }

    public function delete(Todo $todo): void
    {
        $todo->delete();
        $this->dispatch('todo-deleted');
    }

    public function edit(Todo $todo): void
    {
        $this->editing = $todo;
        $this->editTitle = $todo->title;
        $this->editDescription = $todo->description ?? '';
        $this->editPriority = $todo->priority;
        $this->editDueDate = $todo->due_date ? $todo->due_date->format('Y-m-d\TH:i') : '';
    }

    public function update(): void
    {
        $this->validate([
            'editTitle' => 'required|min:3|max:255',
            'editDescription' => 'nullable|max:1000',
            'editPriority' => 'required|integer|between:1,3',
            'editDueDate' => 'nullable|date|after:now',
        ], [
            'editTitle.required' => 'The title field is required.',
            'editTitle.min' => 'The title must be at least 3 characters.',
        ]);

        $this->editing->update([
            'title' => $this->editTitle,
            'description' => $this->editDescription,
            'priority' => $this->editPriority,
            'due_date' => $this->editDueDate ?: null,
        ]);

        $this->cancelEdit();
        $this->dispatch('todo-updated');
    }

    public function cancelEdit(): void
    {
        $this->editing = null;
        $this->reset('editTitle', 'editDescription', 'editPriority', 'editDueDate');
    }

    public function clearCompleted(): void
    {
        Todo::completed()->delete();
        $this->dispatch('todos-cleared');
    }

    public function markAllComplete(): void
    {
        Todo::pending()->update(['is_completed' => true]);
        $this->dispatch('all-marked-complete');
    }
}; ?>

<div class="max-w-6xl mx-auto p-6 space-y-8 content-layer">
    <!-- Hero Header -->
    <div class="relative text-center py-16 animate-slide-up">
        <!-- Floating Brand Card -->
        <div class="glass dark:glass-dark rounded-3xl p-8 mx-auto max-w-2xl glass-hover dark:glass-hover-dark transition-all duration-500">
            <div class="flex items-center justify-center gap-4 mb-6">
                <div class="relative">
                    <div class="w-16 h-16 gradient-animated dark:gradient-animated-dark rounded-2xl flex items-center justify-center animate-pulse-glow shadow-2xl">
                        <svg class="w-8 h-8 text-white drop-shadow-lg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                        </svg>
                    </div>
                    <!-- Floating particles -->
                    <div class="absolute -top-2 -right-2 w-3 h-3 bg-blue-400 rounded-full animate-bounce opacity-60"></div>
                    <div class="absolute -bottom-1 -left-2 w-2 h-2 bg-purple-400 rounded-full animate-pulse opacity-40"></div>
                </div>
                <div>
                    <h1 class="text-5xl font-bold bg-gradient-to-r from-white via-blue-100 to-purple-100 bg-clip-text text-transparent mb-2">
                        TaskFlow
                    </h1>
                    <div class="h-1 w-24 bg-gradient-to-r from-blue-400 to-purple-400 rounded-full mx-auto"></div>
                </div>
            </div>
            <p class="text-white/80 text-xl font-medium leading-relaxed">
                Transform your productivity with intelligent task management
            </p>
            <div class="mt-6 flex items-center justify-center gap-6 text-white/60">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                    <span class="text-sm">Smart Organization</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse" style="animation-delay: 0.5s;"></div>
                    <span class="text-sm">Real-time Sync</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 bg-purple-400 rounded-full animate-pulse" style="animation-delay: 1s;"></div>
                    <span class="text-sm">Premium Experience</span>
                </div>
            </div>
        </div>
        <!-- Decorative elements -->
        <div class="absolute top-10 left-10 w-20 h-20 bg-gradient-to-br from-blue-400/20 to-purple-400/20 rounded-full blur-xl animate-pulse"></div>
        <div class="absolute bottom-10 right-10 w-32 h-32 bg-gradient-to-br from-purple-400/20 to-pink-400/20 rounded-full blur-2xl animate-pulse" style="animation-delay: 2s;"></div>
    </div>

    <!-- Analytics Dashboard -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 animate-slide-up">
        <!-- Total Tasks Card -->
        <div class="group glass dark:glass-dark rounded-2xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-left stagger-1 relative overflow-hidden">
            <div class=\"absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-400/10 to-cyan-400/10 rounded-full blur-xl transform translate-x-8 -translate-y-8\"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></div>
                </div>
                <div class="text-3xl font-bold text-white mb-1 group-hover:scale-110 transition-transform duration-300">{{ $this->todos()->count() }}</div>
                <div class="text-white/70 text-sm font-medium">Total Tasks</div>
                <div class="mt-2 text-xs text-blue-300">All your organized work</div>
            </div>
        </div>

        <!-- Completed Tasks Card -->
        <div class="group glass dark:glass-dark rounded-2xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-left stagger-2 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-green-400/10 to-emerald-400/10 rounded-full blur-xl transform translate-x-8 -translate-y-8"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-500 rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                </div>
                <div class="text-3xl font-bold text-white mb-1 group-hover:scale-110 transition-transform duration-300">{{ $this->todos()->where('is_completed', true)->count() }}</div>
                <div class="text-white/70 text-sm font-medium">Completed</div>
                <div class="mt-2 text-xs text-green-300">Achievement unlocked!</div>
            </div>
        </div>

        <!-- Pending Tasks Card -->
        <div class="group glass dark:glass-dark rounded-2xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-left stagger-3 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-orange-400/10 to-amber-400/10 rounded-full blur-xl transform translate-x-8 -translate-y-8"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-500 rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="w-2 h-2 bg-orange-400 rounded-full animate-pulse"></div>
                </div>
                <div class="text-3xl font-bold text-white mb-1 group-hover:scale-110 transition-transform duration-300">{{ $this->todos()->where('is_completed', false)->count() }}</div>
                <div class="text-white/70 text-sm font-medium">In Progress</div>
                <div class="mt-2 text-xs text-orange-300">Keep up the momentum</div>
            </div>
        </div>

        <!-- High Priority Card -->
        <div class="group glass dark:glass-dark rounded-2xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-left stagger-4 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-red-400/10 to-pink-400/10 rounded-full blur-xl transform translate-x-8 -translate-y-8"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-pink-500 rounded-xl flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                        </svg>
                    </div>
                    <div class="w-2 h-2 bg-red-400 rounded-full animate-pulse"></div>
                </div>
                <div class="text-3xl font-bold text-white mb-1 group-hover:scale-110 transition-transform duration-300">{{ $this->todos()->where('priority', 3)->count() }}</div>
                <div class="text-white/70 text-sm font-medium">High Priority</div>
                <div class="mt-2 text-xs text-red-300">Needs attention</div>
            </div>
        </div>
    </div>

    <!-- Task Creation Studio -->
    <div class="glass dark:glass-dark rounded-3xl p-8 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-right relative overflow-hidden">
        <!-- Decorative background -->
        <div class="absolute inset-0 bg-gradient-to-br from-blue-500/5 via-purple-500/5 to-pink-500/5 rounded-3xl"></div>
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-400/10 to-purple-400/10 rounded-full blur-2xl transform translate-x-16 -translate-y-16"></div>
        
        <div class="relative">
            <!-- Header -->
            <div class="flex items-center gap-4 mb-8">
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-xl animate-pulse-glow">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-white mb-1">Create New Task</h2>
                    <p class="text-white/70">Transform ideas into actionable goals</p>
                </div>
            </div>
            
            <form wire:submit="create" class="space-y-6">
                <!-- Primary Fields -->
                <div class="grid lg:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <flux:field>
                            <flux:label class="text-white/90 font-medium">Task Title</flux:label>
                            <div class="relative">
                                <flux:input 
                                    wire:model="title" 
                                    placeholder="What needs to be accomplished?" 
                                    required 
                                    class="bg-white/10 border-white/20 text-white placeholder-white/50 focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300"
                                />
                                <div class="absolute inset-0 rounded-xl bg-gradient-to-r from-blue-500/10 to-purple-500/10 pointer-events-none opacity-0 group-focus-within:opacity-100 transition-opacity duration-300"></div>
                            </div>
                            <flux:error name="title" />
                        </flux:field>
                    </div>

                    <div class="space-y-2">
                        <flux:field>
                            <flux:label class="text-white/90 font-medium">Priority Level</flux:label>
                            <flux:select 
                                wire:model="priority"
                                class="bg-white/10 border-white/20 text-white focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300"
                            >
                                <option value="1" class="bg-gray-800 text-white">🟢 Low Priority</option>
                                <option value="2" class="bg-gray-800 text-white">🟡 Medium Priority</option>
                                <option value="3" class="bg-gray-800 text-white">🔴 High Priority</option>
                            </flux:select>
                            <flux:error name="priority" />
                        </flux:field>
                    </div>
                </div>

                <!-- Description Field -->
                <div class="space-y-2">
                    <flux:field>
                        <flux:label class="text-white/90 font-medium">Task Description</flux:label>
                        <flux:textarea 
                            wire:model="description" 
                            placeholder="Add context, notes, or detailed requirements..." 
                            rows="3"
                            class="bg-white/10 border-white/20 text-white placeholder-white/50 focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300 resize-none"
                        />
                        <flux:error name="description" />
                    </flux:field>
                </div>

                <!-- Due Date Field -->
                <div class="space-y-2">
                    <flux:field>
                        <flux:label class="text-white/90 font-medium">Due Date & Time</flux:label>
                        <input 
                            type="datetime-local" 
                            wire:model="due_date" 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 text-white placeholder-white/50 rounded-xl focus:bg-white/15 focus:border-white/30 focus:ring-2 focus:ring-white/20 focus:outline-none transition-all duration-300"
                        >
                        <flux:error name="due_date" />
                    </flux:field>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-between pt-6 border-t border-white/10">
                    <div class="flex items-center gap-2 text-white/60 text-sm">
                        <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                        Ready to organize your workflow
                    </div>
                    
                    <div class="flex gap-3">
                        <button 
                            type="button"
                            class="px-6 py-3 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-all duration-300 font-medium border border-white/20 hover:border-white/30"
                            wire:click="$set('title', '')" 
                            wire:click="$set('description', '')" 
                            wire:click="$set('due_date', '')"
                        >
                            Reset
                        </button>
                        
                        <button 
                            type="submit" 
                            class="px-8 py-3 bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white rounded-xl transition-all duration-300 font-medium shadow-lg hover:shadow-xl hover:shadow-blue-500/25 transform hover:scale-105 flex items-center gap-2"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Create Task
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Control Center -->
    <div class="glass dark:glass-dark rounded-3xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-up relative overflow-hidden">
        <!-- Decorative background -->
        <div class="absolute inset-0 bg-gradient-to-r from-indigo-500/5 via-purple-500/5 to-pink-500/5 rounded-3xl"></div>
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-gradient-to-br from-indigo-400/10 to-purple-400/10 rounded-full blur-3xl"></div>
        
        <div class="relative">
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.707A1 1 0 013 7V4z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white">Control Center</h3>
                </div>
                <div class="text-white/60 text-sm">
                    {{ $this->todos()->count() }} tasks total
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-6">
                <!-- Filter Pills -->
                <div>
                    <label class="text-white/90 text-sm font-medium mb-3 block">Filter by Status</label>
                    <div class="flex flex-wrap gap-2">
                        <button 
                            wire:click="$set('filter', 'all')"
                            class="px-4 py-2 rounded-xl font-medium transition-all duration-300 text-sm {{ $filter === 'all' ? 'bg-gradient-to-r from-blue-500 to-purple-600 text-white shadow-lg' : 'bg-white/10 text-white/80 hover:bg-white/20 border border-white/20' }}"
                        >
                            <span class="flex items-center gap-2">
                                📋 All <span class="bg-white/20 px-2 py-1 rounded-lg text-xs">{{ $this->todos()->count() }}</span>
                            </span>
                        </button>
                        
                        <button 
                            wire:click="$set('filter', 'pending')"
                            class="px-4 py-2 rounded-xl font-medium transition-all duration-300 text-sm {{ $filter === 'pending' ? 'bg-gradient-to-r from-orange-500 to-amber-600 text-white shadow-lg' : 'bg-white/10 text-white/80 hover:bg-white/20 border border-white/20' }}"
                        >
                            <span class="flex items-center gap-2">
                                ⏳ Pending <span class="bg-white/20 px-2 py-1 rounded-lg text-xs">{{ $this->todos()->where('is_completed', false)->count() }}</span>
                            </span>
                        </button>
                        
                        <button 
                            wire:click="$set('filter', 'completed')"
                            class="px-4 py-2 rounded-xl font-medium transition-all duration-300 text-sm {{ $filter === 'completed' ? 'bg-gradient-to-r from-green-500 to-emerald-600 text-white shadow-lg' : 'bg-white/10 text-white/80 hover:bg-white/20 border border-white/20' }}"
                        >
                            <span class="flex items-center gap-2">
                                ✅ Done <span class="bg-white/20 px-2 py-1 rounded-lg text-xs">{{ $this->todos()->where('is_completed', true)->count() }}</span>
                            </span>
                        </button>
                        
                        <button 
                            wire:click="$set('filter', 'high')"
                            class="px-4 py-2 rounded-xl font-medium transition-all duration-300 text-sm {{ $filter === 'high' ? 'bg-gradient-to-r from-red-500 to-pink-600 text-white shadow-lg' : 'bg-white/10 text-white/80 hover:bg-white/20 border border-white/20' }}"
                        >
                            <span class="flex items-center gap-2">
                                🚨 High Priority <span class="bg-white/20 px-2 py-1 rounded-lg text-xs">{{ $this->todos()->where('priority', 3)->count() }}</span>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Search & Actions -->
                <div class="space-y-4">
                    <!-- Search -->
                    <div>
                        <label class="text-white/90 text-sm font-medium mb-3 block">Search Tasks</label>
                        <div class="relative">
                            <svg class="w-5 h-5 text-white/50 absolute left-4 top-1/2 transform -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input 
                                wire:model.live.debounce.300ms="search" 
                                placeholder="Search by title or description..." 
                                class="w-full pl-12 pr-4 py-3 bg-white/10 border border-white/20 text-white placeholder-white/50 rounded-xl focus:bg-white/15 focus:border-white/30 focus:ring-2 focus:ring-white/20 focus:outline-none transition-all duration-300"
                            />
                            @if($search)
                                <button 
                                    wire:click="$set('search', '')"
                                    class="absolute right-3 top-1/2 transform -translate-y-1/2 text-white/50 hover:text-white/80 transition-colors duration-200"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Bulk Actions -->
                    @if($this->todos()->where('is_completed', true)->count() > 0 || $this->todos()->where('is_completed', false)->count() > 0)
                        <div>
                            <label class="text-white/90 text-sm font-medium mb-3 block">Bulk Actions</label>
                            <div class="flex gap-2">
                                @if($this->todos()->where('is_completed', true)->count() > 0)
                                    <button 
                                        wire:click="clearCompleted" 
                                        wire:confirm="Are you sure you want to delete all completed todos?"
                                        class="px-4 py-2 bg-red-500/20 hover:bg-red-500/30 text-red-200 rounded-xl transition-all duration-300 font-medium border border-red-400/30 hover:border-red-400/50 text-sm flex items-center gap-2"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Clear Done
                                    </button>
                                @endif

                                @if($this->todos()->where('is_completed', false)->count() > 0)
                                    <button 
                                        wire:click="markAllComplete" 
                                        wire:confirm="Mark all pending todos as complete?"
                                        class="px-4 py-2 bg-green-500/20 hover:bg-green-500/30 text-green-200 rounded-xl transition-all duration-300 font-medium border border-green-400/30 hover:border-green-400/50 text-sm flex items-center gap-2"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Complete All
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Task Workspace -->
    <div class="space-y-4">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-white flex items-center gap-3">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
                Your Tasks
            </h2>
            @if($search || $filter !== 'all')
                <div class="text-white/60 text-sm">
                    Showing filtered results
                </div>
            @endif
        </div>

        @forelse($this->todos() as $index => $todo)
            <div 
                wire:key="todo-{{ $todo->id }}" 
                class="group glass dark:glass-dark rounded-2xl p-6 glass-hover dark:glass-hover-dark transition-all duration-500 {{ $todo->is_completed ? 'opacity-75' : '' }} animate-slide-up relative overflow-hidden"
                style="animation-delay: {{ $index * 0.1 }}s;"
            >
                
                @if($editing && $editing->id === $todo->id)
                    <!-- Edit Mode -->
                    <div class="absolute inset-0 bg-gradient-to-br from-blue-500/10 via-purple-500/10 to-pink-500/10 rounded-2xl"></div>
                    <div class="relative">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-xl flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-white">Edit Task</h3>
                                <p class="text-white/70 text-sm">Update your task details</p>
                            </div>
                        </div>
                        
                        <form wire:submit="update" class="space-y-4">
                            <div class="grid lg:grid-cols-2 gap-4">
                                <flux:field>
                                    <flux:label class="text-white/90 font-medium">Title</flux:label>
                                    <flux:input 
                                        wire:model="editTitle" 
                                        required 
                                        class="bg-white/10 border-white/20 text-white placeholder-white/50 focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300"
                                    />
                                    <flux:error name="editTitle" />
                                </flux:field>

                                <flux:field>
                                    <flux:label class="text-white/90 font-medium">Priority</flux:label>
                                    <flux:select 
                                        wire:model="editPriority"
                                        class="bg-white/10 border-white/20 text-white focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300"
                                    >
                                        <option value="1" class="bg-gray-800 text-white">🟢 Low Priority</option>
                                        <option value="2" class="bg-gray-800 text-white">🟡 Medium Priority</option>
                                        <option value="3" class="bg-gray-800 text-white">🔴 High Priority</option>
                                    </flux:select>
                                    <flux:error name="editPriority" />
                                </flux:field>
                            </div>

                            <flux:field>
                                <flux:label class="text-white/90 font-medium">Description</flux:label>
                                <flux:textarea 
                                    wire:model="editDescription" 
                                    rows="3" 
                                    class="bg-white/10 border-white/20 text-white placeholder-white/50 focus:bg-white/15 focus:border-white/30 rounded-xl transition-all duration-300 resize-none"
                                />
                                <flux:error name="editDescription" />
                            </flux:field>

                            <flux:field>
                                <flux:label class="text-white/90 font-medium">Due Date</flux:label>
                                <input 
                                    type="datetime-local" 
                                    wire:model="editDueDate" 
                                    class="w-full px-4 py-3 bg-white/10 border border-white/20 text-white placeholder-white/50 rounded-xl focus:bg-white/15 focus:border-white/30 focus:ring-2 focus:ring-white/20 focus:outline-none transition-all duration-300"
                                >
                                <flux:error name="editDueDate" />
                            </flux:field>

                            <div class="flex justify-between items-center pt-4 border-t border-white/10">
                                <div class="text-white/60 text-sm">
                                    Making changes to your task
                                </div>
                                <div class="flex gap-3">
                                    <button 
                                        type="button"
                                        wire:click="cancelEdit" 
                                        class="px-6 py-2 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-all duration-300 font-medium border border-white/20 hover:border-white/30"
                                    >
                                        Cancel
                                    </button>
                                    <button 
                                        type="submit" 
                                        class="px-6 py-2 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white rounded-xl transition-all duration-300 font-medium shadow-lg hover:shadow-green-500/25 transform hover:scale-105"
                                    >
                                        Save Changes
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @else
                    <!-- View Mode -->
                    <div class="absolute inset-0 bg-gradient-to-br from-{{ $todo->is_completed ? 'green' : ($todo->priority === 3 ? 'red' : ($todo->priority === 2 ? 'orange' : 'blue')) }}-500/5 via-purple-500/5 to-pink-500/5 rounded-2xl"></div>
                    <div class="absolute top-4 right-4 w-20 h-20 bg-gradient-to-br from-{{ $todo->is_completed ? 'green' : ($todo->priority === 3 ? 'red' : ($todo->priority === 2 ? 'orange' : 'blue')) }}-400/10 to-purple-400/10 rounded-full blur-xl transform translate-x-8 -translate-y-8"></div>
                    
                    <div class="relative">
                        <div class="flex items-start gap-6">
                            <!-- Status Indicator & Checkbox -->
                            <div class="flex flex-col items-center gap-3">
                                <div class="relative">
                                    <input 
                                        type="checkbox" 
                                        wire:click="toggle({{ $todo->id }})"
                                        {{ $todo->is_completed ? 'checked' : '' }}
                                        class="w-6 h-6 text-blue-600 bg-white/20 border-white/30 rounded-lg focus:ring-blue-500 focus:ring-2 cursor-pointer transition-all duration-300 {{ $todo->is_completed ? 'bg-green-500 border-green-400' : '' }}"
                                    >
                                    @if($todo->is_completed)
                                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                
                                <!-- Priority Indicator -->
                                <div class="w-2 h-12 rounded-full {{ $todo->priority === 3 ? 'bg-red-400' : ($todo->priority === 2 ? 'bg-orange-400' : 'bg-blue-400') }} opacity-60"></div>
                            </div>

                            <!-- Content -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-xl font-semibold text-white mb-1 {{ $todo->is_completed ? 'line-through opacity-60' : '' }} group-hover:text-blue-100 transition-colors duration-300">
                                            {{ $todo->title }}
                                        </h3>
                                        
                                        @if($todo->description)
                                            <p class="text-white/70 leading-relaxed {{ $todo->is_completed ? 'line-through opacity-60' : '' }} group-hover:text-white/80 transition-colors duration-300">
                                                {{ $todo->description }}
                                            </p>
                                        @endif
                                    </div>
                                    
                                    <!-- Priority Badge -->
                                    <div class="flex items-center gap-2 ml-4">
                                        <span class="px-3 py-1 bg-{{ $todo->priority === 3 ? 'red' : ($todo->priority === 2 ? 'orange' : 'blue') }}-500/20 border border-{{ $todo->priority === 3 ? 'red' : ($todo->priority === 2 ? 'orange' : 'blue') }}-400/30 text-{{ $todo->priority === 3 ? 'red' : ($todo->priority === 2 ? 'orange' : 'blue') }}-200 rounded-xl text-xs font-medium">
                                            {{ $todo->priority === 3 ? '🔴 High' : ($todo->priority === 2 ? '🟡 Medium' : '🟢 Low') }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Metadata -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-4 text-white/60 text-sm">
                                        @if($todo->due_date)
                                            <div class="flex items-center gap-2 px-3 py-1 bg-white/10 rounded-lg {{ $todo->due_date->isPast() && !$todo->is_completed ? 'bg-red-500/20 border border-red-400/30 text-red-200' : '' }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <span>
                                                    {{ $todo->due_date->format('M j, g:i A') }}
                                                    @if($todo->due_date->isPast() && !$todo->is_completed)
                                                        • Overdue
                                                    @endif
                                                </span>
                                            </div>
                                        @endif
                                        
                                        <div class="flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ $todo->created_at->diffForHumans() }}</span>
                                        </div>
                                        
                                        @if($todo->updated_at != $todo->created_at)
                                            <div class="flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>Updated {{ $todo->updated_at->diffForHumans() }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Actions -->
                                    <div class="flex gap-2 opacity-0 group-hover:opacity-100 transition-all duration-300">
                                        <button 
                                            wire:click="edit({{ $todo->id }})" 
                                            class="p-2 bg-white/10 hover:bg-blue-500/20 text-white/80 hover:text-blue-200 rounded-lg transition-all duration-300 border border-white/20 hover:border-blue-400/30"
                                            title="Edit task"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                        <button 
                                            wire:click="delete({{ $todo->id }})" 
                                            wire:confirm="Are you sure you want to delete this task?"
                                            class="p-2 bg-white/10 hover:bg-red-500/20 text-white/80 hover:text-red-200 rounded-lg transition-all duration-300 border border-white/20 hover:border-red-400/30"
                                            title="Delete task"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <!-- Empty State -->
            <div class="glass dark:glass-dark rounded-3xl p-12 text-center glass-hover dark:glass-hover-dark transition-all duration-500 animate-slide-up relative overflow-hidden">
                <!-- Decorative background -->
                <div class="absolute inset-0 bg-gradient-to-br from-blue-500/5 via-purple-500/5 to-pink-500/5 rounded-3xl"></div>
                <div class="absolute top-0 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-40 h-40 bg-gradient-to-br from-blue-400/10 to-purple-400/10 rounded-full blur-3xl"></div>
                
                <div class="relative">
                    <!-- Empty State Icon -->
                    <div class="w-24 h-24 mx-auto mb-6 bg-gradient-to-br from-blue-500/20 to-purple-600/20 rounded-2xl flex items-center justify-center border border-white/20">
                        <svg class="w-12 h-12 text-white/60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>

                    @if($search || $filter !== 'all')
                        <!-- No Results State -->
                        <h3 class="text-2xl font-bold text-white mb-3">No tasks found</h3>
                        <p class="text-white/70 text-lg mb-6 max-w-md mx-auto leading-relaxed">
                            Your search didn't match any tasks. Try adjusting your filters or search terms.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-3 justify-center">
                            <button 
                                wire:click="$set('search', '')"
                                class="px-6 py-3 bg-white/10 hover:bg-white/20 text-white rounded-xl transition-all duration-300 font-medium border border-white/20 hover:border-white/30 flex items-center gap-2 justify-center"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Clear Search
                            </button>
                            <button 
                                wire:click="$set('filter', 'all')"
                                class="px-6 py-3 bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white rounded-xl transition-all duration-300 font-medium shadow-lg hover:shadow-blue-500/25 transform hover:scale-105 flex items-center gap-2 justify-center"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                </svg>
                                Show All Tasks
                            </button>
                        </div>
                    @else
                        <!-- Welcome State -->
                        <h3 class="text-3xl font-bold text-white mb-3">Ready to get organized?</h3>
                        <p class="text-white/70 text-lg mb-8 max-w-lg mx-auto leading-relaxed">
                            Your task workspace is empty. Create your first task and start building productive habits that stick.
                        </p>
                        
                        <!-- Feature highlights -->
                        <div class="grid sm:grid-cols-3 gap-4 mb-8 max-w-2xl mx-auto">
                            <div class="p-4 bg-white/5 rounded-xl border border-white/10">
                                <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                </div>
                                <h4 class="text-white font-medium text-sm mb-1">Smart Organization</h4>
                                <p class="text-white/60 text-xs">Prioritize and categorize tasks</p>
                            </div>
                            <div class="p-4 bg-white/5 rounded-xl border border-white/10">
                                <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5 text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <h4 class="text-white font-medium text-sm mb-1">Time Tracking</h4>
                                <p class="text-white/60 text-xs">Set due dates and reminders</p>
                            </div>
                            <div class="p-4 bg-white/5 rounded-xl border border-white/10">
                                <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5 text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                </div>
                                <h4 class="text-white font-medium text-sm mb-1">Progress Insights</h4>
                                <p class="text-white/60 text-xs">Track your achievements</p>
                            </div>
                        </div>
                        
                        <div class="text-white/60 text-sm">
                            ✨ Scroll up to create your first task
                        </div>
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    <!-- Premium Loading State -->
    <div wire:loading class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 animate-slide-up">
        <div class="glass dark:glass-dark rounded-3xl p-8 mx-4 max-w-sm w-full text-center relative overflow-hidden">
            <!-- Animated background -->
            <div class="absolute inset-0 bg-gradient-to-br from-blue-500/10 via-purple-500/10 to-pink-500/10 rounded-3xl animate-pulse"></div>
            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-400/20 to-purple-400/20 rounded-full blur-xl transform translate-x-8 -translate-y-8 animate-pulse"></div>
            
            <div class="relative">
                <!-- Animated loader -->
                <div class="w-16 h-16 mx-auto mb-6 relative">
                    <div class="absolute inset-0 rounded-full border-4 border-white/20"></div>
                    <div class="absolute inset-0 rounded-full border-4 border-transparent border-t-blue-400 border-r-purple-400 animate-spin"></div>
                    <div class="absolute inset-2 rounded-full border-2 border-transparent border-t-blue-300 border-r-purple-300 animate-spin" style="animation-duration: 1.5s; animation-direction: reverse;"></div>
                </div>
                
                <h3 class="text-xl font-semibold text-white mb-2">Processing</h3>
                <p class="text-white/70 mb-4">Your request is being handled with care...</p>
                
                <!-- Progress dots -->
                <div class="flex justify-center gap-2">
                    <div class="w-2 h-2 bg-blue-400 rounded-full animate-pulse"></div>
                    <div class="w-2 h-2 bg-purple-400 rounded-full animate-pulse" style="animation-delay: 0.2s;"></div>
                    <div class="w-2 h-2 bg-pink-400 rounded-full animate-pulse" style="animation-delay: 0.4s;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Notification Toasts -->
<script>
document.addEventListener('livewire:init', function () {
    Livewire.on('todo-created', () => {
        showToast('Todo created successfully! 🎉', 'success');
    });

    Livewire.on('todo-updated', () => {
        showToast('Todo updated successfully! ✅', 'success');
    });

    Livewire.on('todo-deleted', () => {
        showToast('Todo deleted successfully! 🗑️', 'info');
    });

    Livewire.on('todo-toggled', () => {
        showToast('Todo status updated! 🔄', 'success');
    });

    Livewire.on('todos-cleared', () => {
        showToast('Completed todos cleared! 🧹', 'info');
    });

    Livewire.on('all-marked-complete', () => {
        showToast('All todos marked as complete! 🎊', 'success');
    });

    function showToast(message, type = 'info') {
        // Create toast container
        const toast = document.createElement('div');
        toast.className = `fixed top-6 right-6 z-50 transform transition-all duration-500 translate-x-full opacity-0 scale-95`;
        
        // Determine colors and icons based on type
        const config = {
            success: {
                bg: 'from-green-500/90 to-emerald-600/90',
                border: 'border-green-400/30',
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>`
            },
            error: {
                bg: 'from-red-500/90 to-pink-600/90',
                border: 'border-red-400/30',
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>`
            },
            info: {
                bg: 'from-blue-500/90 to-purple-600/90',
                border: 'border-blue-400/30',
                icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>`
            }
        };
        
        const currentConfig = config[type] || config.info;
        
        toast.innerHTML = `
            <div class="backdrop-filter backdrop-blur-md bg-gradient-to-r ${currentConfig.bg} rounded-2xl border ${currentConfig.border} shadow-xl max-w-sm">
                <div class="p-4 flex items-center gap-4">
                    <div class="flex-shrink-0 text-white">
                        ${currentConfig.icon}
                    </div>
                    <div class="flex-1">
                        <p class="text-white font-medium text-sm leading-relaxed">
                            ${message}
                        </p>
                    </div>
                    <button 
                        onclick="this.closest('.fixed').remove()" 
                        class="flex-shrink-0 text-white/70 hover:text-white transition-colors duration-200 rounded-lg p-1 hover:bg-white/10"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <!-- Progress bar -->
                <div class="h-1 bg-white/20 rounded-b-2xl overflow-hidden">
                    <div class="h-full bg-white/50 rounded-b-2xl animate-toast-progress"></div>
                </div>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in with stagger effect if multiple toasts
        const existingToasts = document.querySelectorAll('.fixed.top-6.right-6');
        const index = existingToasts.length - 1;
        
        setTimeout(() => {
            toast.classList.remove('translate-x-full', 'opacity-0', 'scale-95');
            toast.classList.add('translate-x-0', 'opacity-100', 'scale-100');
            toast.style.transform = `translateY(${index * 80}px)`;
        }, 100);
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            toast.classList.add('translate-x-full', 'opacity-0', 'scale-95');
            setTimeout(() => {
                if (document.body.contains(toast)) {
                    document.body.removeChild(toast);
                }
            }, 500);
        }, 4000);
    }
});
</script>