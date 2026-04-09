<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Supplier Details: ') }} {{ $supplier->name }}
            </h2>
            <div class="flex space-x-2 items-center">
                <form action="{{ route('suppliers.import', $supplier) }}" method="POST" enctype="multipart/form-data" class="flex items-center space-x-2">
                    @csrf
                    <input type="file" name="file" class="text-xs text-gray-500 file:mr-2 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" required>
                    <button type="submit" class="inline-flex items-center px-3 py-1 bg-indigo-600 text-white text-xs rounded hover:bg-indigo-700">Import</button>
                </form>
                <a href="{{ route('suppliers.export', $supplier) }}" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">
                    Export JSON
                </a>
                <a href="{{ route('suppliers.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    Back
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            @if(session('success'))
                <div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg dark:bg-green-200 dark:text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Section: Add New Layup -->
            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Add New CLT Layup</h3>
                <form action="{{ route('suppliers.layups.store', $supplier) }}" method="POST" class="flex items-end space-x-4">
                    @csrf
                    <div class="flex-1">
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Layup Name</label>
                        <input type="text" name="name" id="name" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm" placeholder="Ex: Standard 5-Layer" required>
                    </div>
                    <x-primary-button>Add Layup</x-primary-button>
                </form>
            </div>

            <!-- Section: Layups & Layers Tree -->
            @foreach($supplier->layups as $layup)
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                    <div class="p-4 bg-gray-50 dark:bg-gray-700 flex justify-between items-center border-b border-gray-200 dark:border-gray-600">
                        <h4 class="text-md font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                            Layup: {{ $layup->name }}
                        </h4>
                        <form action="{{ route('suppliers.layups.destroy', $layup) }}" method="POST" onsubmit="return confirm('Delete this layup and all its layers?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-bold uppercase">Delete Layup</button>
                        </form>
                    </div>

                    <div class="p-6">
                        <h5 class="text-sm font-semibold mb-3 text-gray-500 uppercase italic">Layers Specification:</h5>
                        <table class="min-w-full text-sm mb-6 border border-gray-100 dark:border-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900">
                                <tr>
                                    <th class="px-4 py-2 text-left">Order</th>
                                    <th class="px-4 py-2 text-left">Thickness (mm)</th>
                                    <th class="px-4 py-2 text-left">Width (mm)</th>
                                    <th class="px-4 py-2 text-left">Angle (°)</th>
                                    <th class="px-4 py-2 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($layup->layers as $layer)
                                    <tr class="border-t border-gray-100 dark:border-gray-700">
                                        <td class="px-4 py-2 font-medium">{{ $layer->layer_order }}</td>
                                        <td class="px-4 py-2">{{ $layer->thickness }}</td>
                                        <td class="px-4 py-2">{{ $layer->width }}</td>
                                        <td class="px-4 py-2">{{ $layer->angle }}</td>
                                        <td class="px-4 py-2 text-right">
                                            <form action="{{ route('layups.layers.destroy', $layer) }}" method="POST">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-gray-400 hover:text-red-600">×</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-4 text-center text-gray-400">No layers added yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>

                        <!-- Add Layer Form -->
                        <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-lg">
                            <p class="text-xs font-bold text-gray-400 mb-3 uppercase tracking-tighter">Quick Add Layer</p>
                            <form action="{{ route('layups.layers.store', $layup) }}" method="POST" class="grid grid-cols-2 md:grid-cols-5 gap-3">
                                @csrf
                                <input type="number" name="layer_order" placeholder="Order" class="text-xs border-gray-300 dark:bg-gray-800 rounded-md" required>
                                <input type="number" step="0.01" name="thickness" placeholder="Thick (mm)" class="text-xs border-gray-300 dark:bg-gray-800 rounded-md" required>
                                <input type="number" step="0.01" name="width" placeholder="Width (mm)" class="text-xs border-gray-300 dark:bg-gray-800 rounded-md" required>
                                <input type="number" step="0.01" name="angle" placeholder="Angle (°)" class="text-xs border-gray-300 dark:bg-gray-800 rounded-md" required>
                                <button type="submit" class="bg-indigo-500 text-white text-xs font-bold py-2 rounded shadow hover:bg-indigo-600 transition">Add Layer</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div>
</x-app-layout>
