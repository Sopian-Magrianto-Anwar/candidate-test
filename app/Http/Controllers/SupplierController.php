<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('layups')->get();
        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('layups.layers');
        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted successfully.');
    }

    public function export(Supplier $supplier)
    {
        $data = $supplier->load('layups.layers');
        
        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="' . $supplier->name . '_export.json"',
        ]);
    }

    public function import(Request $request, Supplier $supplier)
    {
        $request->validate([
            'file' => 'required|file|mimes:json,txt',
        ]);

        $content = json_decode(file_get_contents($request->file('file')->getRealPath()), true);

        if (!$content) {
            return back()->with('error', 'Invalid JSON file.');
        }

        // Mulai transaksi database agar data aman jika terjadi error di tengah jalan
        \DB::transaction(function () use ($content, $supplier) {
            foreach ($content['layups'] as $layupData) {
                // Rule 1: Layup-Level Conflict (Cek nama yang sama)
                $layup = $supplier->layups()->updateOrCreate(
                    ['name' => $layupData['name']],
                    ['name' => $layupData['name']]
                );

                foreach ($layupData['layers'] as $layerData) {
                    // Rule 2: Layer-Level Conflict (Cek layer_order yang sama)
                    // Jika ditemukan order yang sama, kita Overwrite (Perbarui) datanya.
                    $layup->layers()->updateOrCreate(
                        ['layer_order' => $layerData['layer_order']],
                        [
                            'thickness' => $layerData['thickness'],
                            'width' => $layerData['width'],
                            'angle' => $layerData['angle'],
                        ]
                    );
                }
            }
        });

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Data imported successfully with conflict resolution (Overwrite).');
    }
}
