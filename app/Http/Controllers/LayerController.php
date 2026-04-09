<?php

namespace App\Http\Controllers;

use App\Models\CltLayup;
use App\Models\CltLayer;
use Illuminate\Http\Request;

class LayerController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, CltLayup $layup)
    {
        $validated = $request->validate([
            'layer_order' => 'required|integer',
            'thickness' => 'required|numeric',
            'width' => 'required|numeric',
            'angle' => 'required|numeric',
        ]);

        $layup->layers()->create($validated);

        return redirect()->route('suppliers.show', $layup->supplier_id)->with('success', 'Layer added successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CltLayer $layer)
    {
        $validated = $request->validate([
            'layer_order' => 'required|integer',
            'thickness' => 'required|numeric',
            'width' => 'required|numeric',
            'angle' => 'required|numeric',
        ]);

        $layer->update($validated);

        return redirect()->route('suppliers.show', $layer->layup->supplier_id)->with('success', 'Layer updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CltLayer $layer)
    {
        $supplierId = $layer->layup->supplier_id;
        $layer->delete();

        return redirect()->route('suppliers.show', $supplierId)->with('success', 'Layer removed successfully.');
    }
}
