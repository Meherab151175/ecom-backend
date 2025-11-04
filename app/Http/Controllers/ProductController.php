<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Exception;
use App\Traits\ApiResponse;

class ProductController extends Controller
{
    use ApiResponse;

    /**
     * ✅ List Products
     */
    public function index()
    {
        try {
            $products = Product::with("images")->latest()->get();
            return $this->successResponse("Products fetched successfully", $products);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to fetch products", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Show Product
     */
    public function show($id)
    {
        try {
            $product = Product::with("images")->findOrFail($id);
            return $this->successResponse("Product fetched successfully", $product);
        } catch (Exception $e) {
            return $this->errorResponse("Failed to fetch product", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Create Product
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "category_id"       => "required|exists:categories,id",
            "product_name"      => "required|string|max:255",
            "description"       => "nullable|string",
            "price"             => "required|numeric|min:0",
            "purchase_price"    => "nullable|numeric|min:0",
            "quantity"          => "required|integer|min:0",
            "available"         => "in:yes,no",
            "low_stock_quantity" => "nullable|numeric|min:0",
            "sku"               => "nullable|string|max:255|unique:products,sku",
            "images"            => "nullable|array",
            "images.*"          => "file|mimes:jpg,jpeg,png,webp|max:2048"
        ]);

        if ($validator->fails()) {
            return $this->errorResponse("Validation failed", $validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            $sku = $request->sku ?? 'SKU-' . Str::upper(Str::random(8));

            $product = Product::create([
                "category_id"       => $request->category_id,
                "product_name"      => $request->product_name,
                "description"       => $request->description,
                "price"             => $request->price,
                "purchase_price"    => $request->purchase_price ?? 0,
                "quantity"          => $request->quantity,
                "available"         => $request->available ?? 'yes',
                "sku"               => $sku,
                "low_stock_quantity" => $request->low_stock_quantity ?? 5,
            ]);

            /** ✅ Store images */
            if ($request->hasFile("images")) {
                $folder = date("Y") . "/{$product->id}";

                foreach ($request->file("images") as $image) {
                    $path = $image->store("products/{$folder}", "public");

                    Image::create([
                        "product_id" => $product->id,
                        "image_path" => $path
                    ]);
                }
            }

            DB::commit();

            return $this->successResponse("Product created successfully", $product->load("images"), 201);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->errorResponse("Failed to create product", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Update Product
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            "category_id"       => "nullable|exists:categories,id",
            "product_name"      => "nullable|string|max:255",
            "description"       => "nullable|string",
            "price"             => "nullable|numeric|min:0",
            "purchase_price"    => "nullable|numeric|min:0",
            "quantity"          => "nullable|integer|min:0",
            "available"         => "in:yes,no",
            "low_stock_quantity" => "nullable|numeric|min:0",
            "sku"               => "nullable|string|max:255|unique:products,sku," . $id,
            "old_images"        => "nullable|array",
            "new_images"        => "nullable|array",
            "new_images.*"      => "file|mimes:jpg,jpeg,png,webp|max:2048"
        ]);

        if ($validator->fails()) {
            return $this->errorResponse("Validation failed", $validator->errors(), 422);
        }

        DB::beginTransaction();

        try {
            $product = Product::with("images")->findOrFail($id);

            $product->update([
                "category_id"       => $request->category_id ?? $product->category_id,
                "product_name"      => $request->product_name ?? $product->product_name,
                "description"       => $request->description ?? $product->description,
                "price"             => $request->price ?? $product->price,
                "purchase_price"    => $request->purchase_price ?? $product->purchase_price,
                "quantity"          => $request->quantity ?? $product->quantity,
                "available"         => $request->available ?? $product->available,
                "sku"               => $request->sku ?? $product->sku,
                "low_stock_quantity" => $request->low_stock_quantity ?? $product->low_stock_quantity,
            ]);

            /** ✅ Image Handling */
            $keep = $request->old_images ?? [];

            $product->images()
                ->whereNotIn("id", $keep)
                ->get()
                ->each(function ($img) {
                    Storage::disk("public")->delete($img->image_path);
                    $img->delete();
                });

            if ($request->hasFile("new_images")) {
                $folder = date("Y") . "/{$product->id}";

                foreach ($request->file("new_images") as $image) {
                    $path = $image->store("products/{$folder}", "public");

                    Image::create([
                        "product_id" => $product->id,
                        "image_path" => $path
                    ]);
                }
            }

            DB::commit();

            return $this->successResponse("Product updated successfully", $product->load("images"));
        } catch (Exception $e) {
            DB::rollBack();
            return $this->errorResponse("Failed to update product", $e->getMessage(), 500);
        }
    }

    /**
     * ✅ Delete Product
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $product = Product::with("images")->findOrFail($id);

            foreach ($product->images as $img) {
                Storage::disk("public")->delete($img->image_path);
            }

            $product->delete();

            DB::commit();

            return $this->successResponse("Product deleted successfully");
        } catch (Exception $e) {
            DB::rollBack();
            return $this->errorResponse("Failed to delete product", $e->getMessage(), 500);
        }
    }
}
