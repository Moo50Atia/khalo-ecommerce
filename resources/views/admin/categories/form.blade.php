<form method="post" class="grid gap-4" action="{{ isset($category) ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf
    @isset($category)
        @method('put')
    @endisset
    @foreach($errors->all() as $error)
        <p class="text-red-700">{{ $error }}</p>
    @endforeach
    <label>Name
        <input class="block w-full rounded" name="name" value="{{ old('name', $category->name ?? '') }}" maxlength="255" required>
    </label>
    <label>Description
        <textarea class="block w-full rounded" name="description" >{{ old('description', $category->description ?? '') }}</textarea>
    </label>
    <label>Parent category
        <select name="parent_id" class="block w-full rounded">
            <option value="">No parent</option>
            @foreach($parentCategories as $parent)
                @continue($parent->id === ($category->id ?? null))
                <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id ?? null) == $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
    </label>
    <input type="hidden" name="is_active" value="0">
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))> Active</label>
    <button type="submit" class="rounded bg-indigo-700 px-4 py-3 text-white">Save category</button>
</form>
