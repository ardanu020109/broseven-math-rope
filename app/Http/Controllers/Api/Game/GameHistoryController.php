<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Http\Requests\Game\HistoryRequest;
use App\Http\Resources\MatchHistoryResource;
use App\Services\MatchHistoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GameHistoryController extends Controller
{
    public function __invoke(HistoryRequest $request, MatchHistoryService $history): AnonymousResourceCollection
    {
        return MatchHistoryResource::collection($history->paginate($request->user(), $request->validated()));
    }
}