<x-app-layout title="Edit Gas" header="Edit Gas Product">
    <div class="max-w-lg bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('admin.inventory.update', $product) }}" class="space-y-4"
            x-data="{ cost: {{ (float) old('cost_price', $product->cost_price ?? $product->gas_price) }}, margin: {{ (float) old('profit_margin', $product->profit_margin ?? 20) }} }">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Gas product name</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                    class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                @error('name')<p class="text-xs text-status-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit-cost-price" class="block text-xs font-medium text-gray-600 mb-1">Cost price (₱)</label>
                    <input id="edit-cost-price" type="number" step="0.01" min="0" name="cost_price" x-model.number="cost" value="{{ old('cost_price', $product->cost_price ?? $product->gas_price) }}" required
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('cost_price')<p class="text-xs text-status-danger mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="edit-profit-margin" class="block text-xs font-medium text-gray-600 mb-1">Profit margin (%)</label>
                    <input id="edit-profit-margin" type="number" step="0.01" min="0" max="1000" name="profit_margin" x-model.number="margin" value="{{ old('profit_margin', $product->profit_margin ?? 20) }}" required
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('profit_margin')<p class="text-xs text-status-danger mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Profit amount per unit (₱)</label>
                    <div class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-700"
                        x-text="'₱' + ((cost || 0) * (margin || 0) / 100).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Selling price (₱)</label>
                    <div class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-700"
                        x-text="'₱' + ((cost || 0) * (1 + (margin || 0) / 100)).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})"></div>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Cylinder size</label>
                <select name="cylinder_id" required class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @foreach($cylinders as $cylinder)
                    <option value="{{ $cylinder->id }}" @selected(old('cylinder_id', $product->cylinder_id) == $cylinder->id)>{{ $cylinder->name }} — cylinder ₱{{ number_format($cylinder->price, 2) }}</option>
                    @endforeach
                </select>
                @error('cylinder_id')<p class="text-xs text-status-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Gas in stock</label>
                    <input type="text" disabled value="{{ $product->current_stock }}"
                        class="w-full rounded-lg border-gray-200 bg-gray-50 text-sm text-gray-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Max capacity</label>
                    <input type="number" min="1" name="max_capacity" value="{{ old('max_capacity', $product->max_capacity) }}" required
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Reorder level</label>
                    <input type="number" min="0" name="reorder_level" value="{{ old('reorder_level', $product->reorder_level) }}" required
                        class="w-full rounded-lg border-gray-300 text-sm focus:border-maroon-500 focus:ring-maroon-500">
                </div>
            </div>
            <p class="text-xs text-gray-400">To change the stock, use <strong>Stock In</strong> or <strong>Stock Out</strong> on the Inventory page so every change is recorded.</p>
            <div class="pt-2 flex gap-3">
                <button type="submit" class="bg-maroon-600 hover:bg-maroon-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg">Save Gas</button>
                <a href="{{ route('admin.inventory.index') }}" class="text-sm text-gray-500 px-2 py-2.5">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
