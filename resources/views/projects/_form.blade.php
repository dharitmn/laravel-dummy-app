@php($project = $project ?? null)

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <x-label for="name" value="Project name *" />
        <div class="mt-1"><x-input id="name" name="name" :value="old('name', $project?->name)" required /></div>
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div>
        <x-label for="customer_id" value="Customer *" />
        <div class="mt-1">
            <x-select id="customer_id" name="customer_id" required>
                <option value="">Select a customer…</option>
                @foreach ($customers as $id => $name)
                    <option value="{{ $id }}" @selected((int) old('customer_id', $project?->customer_id) === $id)>{{ $name }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('customer_id')" />
    </div>

    <div>
        <x-label for="assigned_to" value="Assignee" />
        <div class="mt-1">
            <x-select id="assigned_to" name="assigned_to">
                <option value="">Unassigned</option>
                @foreach ($assignees as $id => $name)
                    <option value="{{ $id }}" @selected((int) old('assigned_to', $project?->assigned_to) === $id)>{{ $name }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('assigned_to')" />
    </div>

    <div>
        <x-label for="status" value="Status *" />
        <div class="mt-1">
            <x-select id="status" name="status" required>
                @foreach (\App\Modules\Project\Enums\ProjectStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $project?->status?->value ?? 'pending') === $value)>{{ $label }}</option>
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
                    <option value="{{ $value }}" @selected(old('priority', $project?->priority?->value ?? 'medium') === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <x-input-error :messages="$errors->get('priority')" />
    </div>

    <div>
        <x-label for="start_date" value="Start date" />
        <div class="mt-1"><x-input id="start_date" name="start_date" type="date" :value="old('start_date', $project?->start_date?->toDateString())" /></div>
        <x-input-error :messages="$errors->get('start_date')" />
    </div>

    <div>
        <x-label for="due_date" value="Due date" />
        <div class="mt-1"><x-input id="due_date" name="due_date" type="date" :value="old('due_date', $project?->due_date?->toDateString())" /></div>
        <x-input-error :messages="$errors->get('due_date')" />
    </div>

    <div>
        <x-label for="budget" value="Budget" />
        <div class="mt-1"><x-input id="budget" name="budget" type="number" step="0.01" min="0" :value="old('budget', $project?->budget)" /></div>
        <x-input-error :messages="$errors->get('budget')" />
    </div>

    <div class="sm:col-span-2">
        <x-label for="description" value="Description" />
        <div class="mt-1"><x-textarea id="description" name="description" rows="4">{{ old('description', $project?->description) }}</x-textarea></div>
        <x-input-error :messages="$errors->get('description')" />
    </div>
</div>
