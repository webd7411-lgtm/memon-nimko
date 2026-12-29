<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\RawMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function index()
    {
        $recipes = Recipe::with(['items.rawMaterial'])->latest()->get();
        return view('admin_panel.recipes.index', compact('recipes'));
    }

    public function create()
    {
        $rawMaterials = RawMaterial::orderBy('name')->get();
        return view('admin_panel.recipes.create', compact('rawMaterials'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'batch_weight_kg'   => 'required|numeric|min:0.001',
            'raw_material_id'   => 'required|array|min:1',
            'raw_material_id.*' => 'required|exists:raw_materials,id',
            'qty'               => 'required|array|min:1',
            'qty.*'             => 'required|numeric|min:0.001',
        ]);

        DB::beginTransaction();
        try {
            $recipe = Recipe::create([
                'name'            => trim($request->name),
                'batch_weight_kg' => (float) $request->batch_weight_kg,
            ]);

            foreach ($request->raw_material_id as $i => $rmId) {
                $qty = (float) ($request->qty[$i] ?? 0);
                if (!$rmId || $qty <= 0) continue;

                RecipeItem::create([
                    'recipe_id'       => $recipe->id,
                    'raw_material_id' => $rmId,
                    'qty'             => $qty,
                ]);
            }

            DB::commit();
            return redirect()->route('recipes.index')->with('success', 'Recipe created successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error saving recipe: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $recipe = Recipe::with('items')->findOrFail($id);
        $rawMaterials = RawMaterial::orderBy('name')->get();
        return view('admin_panel.recipes.edit', compact('recipe', 'rawMaterials'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'batch_weight_kg'   => 'required|numeric|min:0.001',
            'raw_material_id'   => 'required|array|min:1',
            'raw_material_id.*' => 'required|exists:raw_materials,id',
            'qty'               => 'required|array|min:1',
            'qty.*'             => 'required|numeric|min:0.001',
        ]);

        DB::beginTransaction();
        try {
            $recipe = Recipe::findOrFail($id);
            $recipe->update([
                'name'            => trim($request->name),
                'batch_weight_kg' => (float) $request->batch_weight_kg,
            ]);

            $recipe->items()->delete();
            foreach ($request->raw_material_id as $i => $rmId) {
                $qty = (float) ($request->qty[$i] ?? 0);
                if (!$rmId || $qty <= 0) continue;

                RecipeItem::create([
                    'recipe_id'       => $recipe->id,
                    'raw_material_id' => $rmId,
                    'qty'             => $qty,
                ]);
            }

            DB::commit();
            return redirect()->route('recipes.index')->with('success', 'Recipe updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error updating recipe: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $recipe = Recipe::findOrFail($id);
        $recipe->delete();
        return redirect()->route('recipes.index')->with('success', 'Recipe deleted successfully!');
    }
}
