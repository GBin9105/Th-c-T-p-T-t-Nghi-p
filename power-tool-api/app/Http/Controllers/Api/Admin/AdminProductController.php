<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; // ✅ Cần thiết để lưu file

class AdminProductController extends Controller
{
    /**
     * =========================================================
     * HELPER: TỰ ĐỘNG CHUYỂN ĐỔI CHUỖI BASE64 THÀNH FILE ẢNH THẬT
     * =========================================================
     */
    protected function processBase64Image($imageString, $folder = 'products')
    {
        // Kiểm tra xem chuỗi Frontend gửi lên có phải dạng Base64 không
        if (preg_match('/^data:image\/(\w+);base64,/', $imageString, $matches)) {
            $extension = strtolower($matches[1]); // Lấy đuôi file (png, jpg...)
            $imageData = substr($imageString, strpos($imageString, ',') + 1);
            $imageData = base64_decode($imageData);

            // Tạo tên file ngẫu nhiên độc nhất
            $fileName = Str::uuid() . '.' . $extension;
            $filePath = $folder . '/' . $fileName;

            // Lưu file vào disk public (Mặc định: storage/app/public/products)
            Storage::disk('public')->put($filePath, $imageData);

            // Trả về đường dẫn public để lưu vào Database (ví dụ: storage/products/xxx.png)
            return 'storage/' . $filePath; 
        }

        // Nếu là URL web bình thường thì trả về y nguyên
        return $imageString;
    }

    /**
     * =========================================================
     * LIST PRODUCTS (ADMIN)
     * =========================================================
     */
    public function index()
    {
        return Product::with([
            'category',
            'inventory',                     // snapshot tồn kho
            'attributeValues.value.group',
            'campaignItems.campaign',        // xem sản phẩm đang sale
            'galleryMainImage',              // ảnh main trong gallery (preview)
        ])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * =========================================================
     * CREATE PRODUCT
     * =========================================================
     */
    public function store(Request $request)
    {
        // ✅ ĐÃ SỬA: Xóa bỏ điều kiện max:500 ở cột thumbnail để chứa được chuỗi Base64 dài
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255',
            'thumbnail'   => 'required|string', 
            'content'     => 'nullable|string',
            'description' => 'nullable|string',
            'price_base'  => 'required|numeric|min:0',
            'category_id' => 'required|integer|exists:categories,id',
            'status'      => 'nullable|integer',
            'attributes'  => 'array',
        ]);

        return DB::transaction(function () use ($validated, $request) {

            // ✅ Lọc và xử lý ảnh thumbnail nếu là Base64
            if (!empty($validated['thumbnail'])) {
                $validated['thumbnail'] = $this->processBase64Image($validated['thumbnail'], 'products/thumbnails');
            }

            /**
             * AUTO SLUG
             */
            $slug   = $validated['slug'] ?? Str::slug($validated['name']);
            $origin = $slug;
            $i      = 1;

            while (Product::where('slug', $slug)->exists()) {
                $slug = $origin . '-' . $i++;
            }

            $validated['slug']   = $slug;
            $validated['status'] = $validated['status'] ?? 1;

            /**
             * CREATE PRODUCT
             */
            $product = Product::create($validated);

            /**
             * INIT INVENTORY SNAPSHOT
             */
            ProductInventory::create([
                'product_id' => $product->id,
                'stock'      => 0,
                'cost_price' => 0,
            ]);

            /**
             * SAVE ATTRIBUTES
             */
            if ($request->has('attributes')) {
                foreach ($request->input('attributes', []) as $attr) {
                    ProductAttribute::create([
                        'product_id'   => $product->id,
                        'attribute_id' => $attr['id'],
                        'active'       => $attr['active'] ?? 1,
                    ]);
                }
            }

            return response()->json(
                $product->load($this->relations()),
                201
            );
        });
    }

    /**
     * =========================================================
     * SHOW PRODUCT (ADMIN)
     * =========================================================
     */
    public function show($id)
    {
        return Product::with($this->relations())
            ->findOrFail($id);
    }

    /**
     * =========================================================
     * UPDATE PRODUCT (FULL DATA)
     * =========================================================
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        // ✅ ĐÃ SỬA: Xóa bỏ điều kiện max:500 ở cột thumbnail
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'nullable|string|max:255',
            'thumbnail'   => 'required|string',
            'content'     => 'nullable|string',
            'description' => 'nullable|string',
            'price_base'  => 'required|numeric|min:0',
            'category_id' => 'required|integer|exists:categories,id',
            'status'      => 'nullable|integer',
            'attributes'  => 'array',
        ]);

        /**
         * AUTO SLUG (UPDATE)
         */
        $slug   = $validated['slug'] ?? Str::slug($validated['name']);
        $origin = $slug;
        $i      = 1;

        while (
            Product::where('slug', $slug)
                ->where('id', '!=', $product->id)
                ->exists()
        ) {
            $slug = $origin . '-' . $i++;
        }

        $validated['slug'] = $slug;

        DB::transaction(function () use ($validated, $request, $product) {

            // ✅ Xử lý nếu ADMIN cập nhật ảnh mới bằng Base64
            if (!empty($validated['thumbnail'])) {
                $validated['thumbnail'] = $this->processBase64Image($validated['thumbnail'], 'products/thumbnails');
            }

            /**
             * UPDATE PRODUCT
             */
            $product->update($validated);

            /**
             * UPDATE ATTRIBUTES
             */
            if ($request->has('attributes')) {
                ProductAttribute::where('product_id', $product->id)->delete();

                foreach ($request->input('attributes', []) as $attr) {
                    ProductAttribute::create([
                        'product_id'   => $product->id,
                        'attribute_id' => $attr['id'],
                        'active'       => $attr['active'] ?? 1,
                    ]);
                }
            }
        });

        return response()->json([
            'status' => true,
            'data'   => $product->load($this->relations()),
        ]);
    }

    /**
     * =========================================================
     * DELETE PRODUCT
     * =========================================================
     */
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            Product::destroy($id);
        });

        return response()->json([
            'status' => true,
        ]);
    }

    /**
     * =========================================================
     * RELATIONS (ADMIN)
     * =========================================================
     */
    private function relations(): array
    {
        return [
            'category',
            'inventory',
            'attributeValues.value.group',
            'campaignItems.campaign', 
            'images',                 
            'galleryMainImage',       
        ];
    }
}