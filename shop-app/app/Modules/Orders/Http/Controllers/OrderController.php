<?php

declare(strict_types=1);

namespace App\Modules\Orders\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Http\Requests\ListOrdersRequest;
use App\Modules\Orders\Http\Requests\PlaceOrderRequest;
use App\Modules\Orders\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\Orders\Http\Resources\OrderResource;
use App\Modules\Orders\Services\OrderService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use App\Modules\Orders\DTOs\PlaceOrderDTO;
use App\Modules\Orders\DTOs\UpdateOrderStatusDTO;
use App\Modules\Orders\Http\Requests\OrderRequest;

final class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OrderService $orders)
    {
    }

    public function store(PlaceOrderRequest $request)
    {
        $order = $this->orders->placeOrder($request->user(), PlaceOrderDTO::fromRequest($request));
        return ApiResponse::success('Order placed successfully.', 201, new OrderResource($order));
    }

    public function index(ListOrdersRequest $request)
    {
        return $this->paginated(
            $this->orders->list($request->perPage(), $request->user()->id, $request->status()),
            OrderResource::class,
            "Orders retrieved successfully."
        );
    }

    public function indexAdmin(ListOrdersRequest $request): JsonResponse
    {
        return $this->paginated(
            $this->orders->list($request->perPage(), $request->userId(), $request->status()),
            OrderResource::class,
            "Orders retrieved successfully."
        );
    }

    public function show(OrderRequest $request): JsonResponse
    {
        $request->route('order_number');
        return $this->success(data: new OrderResource($this->orders->get($request->user(), (int) $request->orderNumber())), message: 'Order retrieved successfully.');
    }

    public function updateStatus(UpdateOrderStatusRequest $request)
    {
        return $this->success(
            data:
            new OrderResource($this->orders->updateStatus(UpdateOrderStatusDTO::fromRequest($request))),
            message: 'Order status updated successfully.'
        );
    }
}
