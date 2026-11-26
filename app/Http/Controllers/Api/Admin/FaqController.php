<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Http\Requests\Admin\ReorderFaqsRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class FaqController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FaqResource::collection(Faq::query()->ordered()->get());
    }

    public function store(FaqRequest $request): JsonResponse
    {
        $faq = Faq::create([
            ...$request->safe()->only(['question', 'answer']),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => ((int) Faq::query()->max('sort_order')) + 1,
        ]);

        return (new FaqResource($faq))
            ->additional(['message' => 'FAQ berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(FaqRequest $request, Faq $faq): JsonResponse
    {
        $faq->update([
            ...$request->safe()->only(['question', 'answer']),
            'is_active' => $request->boolean('is_active', $faq->is_active),
        ]);

        return (new FaqResource($faq->refresh()))
            ->additional(['message' => 'FAQ berhasil diperbarui.'])
            ->response();
    }

    public function destroy(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ berhasil dihapus.']);
    }

    public function reorder(ReorderFaqsRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated('ids') as $index => $id) {
                Faq::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Urutan FAQ disimpan.']);
    }
}