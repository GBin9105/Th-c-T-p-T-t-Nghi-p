<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductImageRequest;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; // ✅ Cần thiết để lưu file

class AdminProductImageController extends Controller
{
    /**
     * =========================================================
     * HELPER: TỰ ĐỘNG CHUYỂN ĐỔI CHUỖI BASE64 THÀNH FILE ẢNH THẬT
     * =========================================================
     */
    protected function processBase64Image($imageString, $folder = 'products/gallery')
    {
        if (preg_match('/^data:image\/(\w+);base64,/', $imageString, $matches)) {
            $extension = strtolower($matches[1]);
            $imageData = substr($imageString, strpos($imageString, ',') + 1);
            $imageData = base64_decode($imageData);

            $fileName = Str::uuid() . '.' . $extension;
            $filePath = $folder . '/' . $fileName;

            Storage::disk('public')->put($filePath, $imageData);

            return 'storage/' . $filePath;
        }
        return $imageString;
    }

    /**
     * =========================================================
     * LIST IMAGES OF A PRODUCT
     * =========================================================
     * API: GET /api/admin/products/{productId}/images
     */
    public function index($productId)
    {
        return ProductImage::where('product_id', $productId)
            ->orderByDesc('is_main')
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * =========================================================
     * STORE IMAGE
     * =========================================================
     * API: POST /api/admin/product-images
     */
    public function store(ProductImageRequest $request)
    {
        $data = $request->validated();

        return DB::transaction(function () use ($data) {

            // ✅ Xử lý giải mã và tải file ảnh từ Base64
            if (!empty($data['image'])) {
                $data['image'] = $this->processBase64Image($data['image'], 'products/gallery');
            }

            /**
             * Nếu ảnh này là main → unset main cũ
             */
            if (!empty($data['is_main']) && $data['is_main']) {
                ProductImage::where('product_id', $data['product_id'])
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }

            $image = ProductImage::create($data);

            return response()->json([
                'status' => true,
                'data'   => $image,
            ], 201);
        });
    }

    /**
     * =========================================================
     * UPDATE IMAGE
     * =========================================================
     * API: PUT /api/admin/product-images/{id}
     */
    public function update(ProductImageRequest $request, $id)
    {
        $image = ProductImage::findOrFail($id);
        $data  = $request->validated();

        DB::transaction(function () use ($image, $data) {

            // ✅ Xử lý giải mã nếu upload ảnh thay thế
            if (!empty($data['image'])) {
                $data['image'] = $this->processBase64Image($data['image'], 'products/gallery');
            }

            /**
             * Nếu set main → unset các ảnh main khác
             */
            if (!empty($data['is_main']) && $data['is_main']) {
                ProductImage::where('product_id', $image->product_id)
                    ->where('is_main', true)
                    ->where('id', '!=', $image->id)
                    ->update(['is_main' => false]);
            }

            $image->update($data);
        });

        return response()->json([
            'status' => true,
            'data'   => $image->fresh(),
        ]);
    }

    /**
     * =========================================================
     * DELETE IMAGE
     * =========================================================
     * API: DELETE /api/admin/product-images/{id}
     */
    public function destroy($id)
    {
        $image = ProductImage::findOrFail($id);

        $image->delete();

        return response()->json([
            'status' => true,
        ]);
    }

    /**
     * =========================================================
     * SET MAIN IMAGE (QUICK ACTION)
     * =========================================================
     * API: POST /api/admin/product-images/{id}/set-main
     */
    public function setMain($id)
    {
        $image = ProductImage::findOrFail($id);

        DB::transaction(function () use ($image) {

            ProductImage::where('product_id', $image->product_id)
                ->where('is_main', true)
                ->update(['is_main' => false]);

            $image->update(['is_main' => true]);
        });

        return response()->json([
            'status' => true,
            'data'   => $image->fresh(),
        ]);
    }

    /**
     * =========================================================
     * REORDER IMAGES
     * =========================================================
     * API: POST /api/admin/product-images/reorder
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'items'               => 'required|array',
            'items.*.id'          => 'required|integer|exists:product_images,id',
            'items.*.sort_order'  => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->items as $item) {
                ProductImage::where('id', $item['id'])
                    ->update(['sort_order' => $item['sort_order']]);
            }
        });

        return response()->json([
            'status' => true,
        ]);
    }
}