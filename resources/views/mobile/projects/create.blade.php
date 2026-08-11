<x-mobile-layout title="New project">
    <a href="{{ route('mobile.projects') }}" class="mb-3 inline-block text-sm text-indigo-600 dark:text-indigo-400">&larr; Cancel</a>

    @if (count($customers) === 0)
        <x-empty-state title="No customers yet" description="Create a customer first — every project belongs to one.">
            <a href="{{ route('mobile.customers.create') }}"><x-button type="button">New customer</x-button></a>
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('mobile.projects.store') }}" class="space-y-4 rounded-xl bg-white dark:bg-gray-800 p-4 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
            @csrf

            <div>
                <x-label for="name" value="Project name *" />
                <div class="mt-1"><x-input id="name" name="name" :value="old('name')" required /></div>
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-label for="customer" value="Customer *" />
                <div class="mt-1">
                    <x-select id="customer" name="customer" required>
                        <option value="">Select a customer…</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer['uuid'] }}" @selected(old('customer') === $customer['uuid'])>{{ $customer['name'] }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-input-error :messages="$errors->get('customer_id')" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-label for="status" value="Status *" />
                    <div class="mt-1">
                        <x-select id="status" name="status" required>
                            @foreach (\App\Modules\Project\Enums\ProjectStatus::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', 'pending') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-input-error :messages="$errors->get('status')" />
                </div>
                <div>
                    <x-label for="priority" value="Priority *" />
                    <div class="mt-1">
                        <x-select id="priority" name="priority" required>
                            @foreach (\App\Modules\Project\Enums\ProjectPriority::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('priority', 'medium') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-input-error :messages="$errors->get('priority')" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-label for="start_date" value="Start date" />
                    <div class="mt-1"><x-input id="start_date" name="start_date" type="date" :value="old('start_date')" /></div>
                    <x-input-error :messages="$errors->get('start_date')" />
                </div>
                <div>
                    <x-label for="due_date" value="Due date" />
                    <div class="mt-1"><x-input id="due_date" name="due_date" type="date" :value="old('due_date')" /></div>
                    <x-input-error :messages="$errors->get('due_date')" />
                </div>
            </div>

            @if (count($assignees) > 0)
                <div>
                    <x-label for="assignee" value="Assignee" />
                    <div class="mt-1">
                        <x-select id="assignee" name="assignee">
                            <option value="">Unassigned</option>
                            @foreach ($assignees as $assignee)
                                <option value="{{ $assignee['uuid'] }}" @selected(old('assignee') === $assignee['uuid'])>{{ $assignee['name'] }}</option>
                            @endforeach
                        </x-select>
                    </div>
                    <x-input-error :messages="$errors->get('assigned_to')" />
                </div>
            @endif

            <div>
                <x-label for="budget" value="Budget" />
                <div class="mt-1"><x-input id="budget" name="budget" type="number" step="0.01" min="0" :value="old('budget')" /></div>
                <x-input-error :messages="$errors->get('budget')" />
            </div>

            <div>
                <x-label for="description" value="Description" />
                <div class="mt-1"><x-textarea id="description" name="description" rows="3">{{ old('description') }}</x-textarea></div>
                <x-input-error :messages="$errors->get('description')" />
            </div>

            <x-button class="w-full py-3">Create project</x-button>
        </form>
    @endif
</x-mobile-layout>
