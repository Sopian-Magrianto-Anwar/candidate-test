<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\CltLayup;
use Illuminate\Http\Request;

class LayupController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $supplier->layups()->create($validated);

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Layup created successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CltLayup $layup)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $layup->update($validated);

        return redirect()->route('suppliers.show', $layup->supplier_id)->with('success', 'Layup updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CltLayup $layup)
    {
        $supplierId = $layup->supplier_id;
        $layup->delete();

        return redirect()->route('suppliers.show', $supplierId)->with('success', 'Layup deleted successfully.');
    }
}
