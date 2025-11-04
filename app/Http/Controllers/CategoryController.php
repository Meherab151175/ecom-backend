<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Exception;
use App\Traits\ApiResponse;

class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * ✅ List all categories
     */
    public function index()
    {
        try {
            $categories = Category::with('products')->latest()->get();
            return $this->successResponse("Categories fetched successfully", $categories);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to fetch categories", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Show single category
     */
    public function show($id)
    {
        try {
            $category = Category::with('products')->findOrFail($id);
            return $this->successResponse("Category fetched successfully", $category);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to fetch category", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Create category
     */
    public function store(Request $request)
    {
        // Check authentication
        if (!auth()->check()) {
            return $this->errorResponse("Unauthorized", [], 401);
        }

        $validator = Validator::make($request->all(), [
            "category_name" => "required|string|max:255",
            "category_description" => "nullable|string",
            "image" => "nullable|image|mimes:jpg,jpeg,png,webp|max:2048"
        ]);

        if ($validator->fails()) {
            return $this->errorResponse("Validation failed", $validator->errors(), 422);
        }

        try {
            $category = new Category();
            $category->category_name = $request->category_name;
            $category->category_description = $request->category_description;

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('category', 'public');
                $category->image = $path;
            }

            $category->save();

            return $this->successResponse("Category created successfully", $category, 201);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to create category", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Update category
     */
    public function update(Request $request, $id)
    {
        if (!auth()->check()) {
            return $this->errorResponse("Unauthorized", [], 401);
        }

        $validator = Validator::make($request->all(), [
            "category_name" => "nullable|string|max:255",
            "category_description" => "nullable|string",
            "image" => "nullable|image|mimes:jpg,jpeg,png,webp|max:2048"
        ]);

        if ($validator->fails()) {
            return $this->errorResponse("Validation failed", $validator->errors(), 422);
        }

        try {
            $category = Category::findOrFail($id);

            $category->category_name = $request->category_name ?? $category->category_name;
            $category->category_description = $request->category_description ?? $category->category_description;

            if ($request->hasFile('image')) {
                // Delete old image
                if ($category->image) {
                    Storage::disk('public')->delete($category->image);
                }

                $path = $request->file('image')->store('category', 'public');
                $category->image = $path;
            }

            $category->save();

            return $this->successResponse("Category updated successfully", $category);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to update category", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Delete category
     */
    public function destroy($id)
    {
        if (!auth()->check()) {
            return $this->errorResponse("Unauthorized", [], 401);
        }

        try {
            $category = Category::findOrFail($id);

            // Delete image if exists
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }

            $category->delete();

            return $this->successResponse("Category deleted successfully");
        } catch (Exception $e) {
            return $this->errorResponse("Failed to delete category", $e->getMessage(), 500);
        }
    }
}
