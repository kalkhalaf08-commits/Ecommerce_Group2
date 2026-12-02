<?php

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Grpc\Services\InventoryGrpcService;
use App\Modules\Orders\DTOs\OrderPlacedPayload;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Notifications\Jobs\SendOrderStatusNotificationJob;
use App\Modules\Orders\Events\OrderPlacedEvent;
use App\Modules\Orders\Events\OrderPlacedBroadcast;
use App\Modules\Orders\Events\OrderStatusChangedBroadcast;
use App\Modules\Orders\Exceptions\InvalidStatusTransitionException;
use App\Modules\Orders\Jobs\ConfirmInventoryReservationJob;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Repositories\OrderRepositoryInterface;
use App\Modules\Users\Models\User;
use App\Shared\Exceptions\ForbiddenException;
use App\Shared\Exceptions\ResourceNotFoundException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;
use App\Modules\Orders\DTOs\PlaceOrderDTO;
use App\Modules\Products\Repositories\ProductRepositoryInterface;
use App\Shared\Exceptions\ApiException;
use App\Shared\Exceptions\NotFoundException;
use App\Modules\Orders\DTOs\UpdateOrderStatusDTO;
final class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
        private readonly InventoryGrpcService $inventory,
        private readonly Dispatcher $events,
        private readonly LoggerInterface $logger,
    ) {
    }
    public function placeOrder(User $user, PlaceOrderDTO $dto)
    {
        $requestedIds = collect($dto->orderItems)->pluck('product_id')->unique()->all();
        $products = $this->products->findActiveByIds($requestedIds)->keyBy('id');
        $missingIds = array_diff($requestedIds, $products->keys()->all());
        if (!empty($missingIds)) {
            throw new NotFoundException("Some products are not found.");
        }
        $idempotencyKey = (string) Str::uuid();
        $orderId = (string) Str::uuid();
        $stockLines = [];
        $itemRows = [];
        $totalPrice = 0;
        foreach ($dto->orderItems as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $product = $products->get($productId);
            $totalPrice += $product->price * $quantity;
            $stockLines[] = [
                'product_id' => $productId,
                'quantity' => $quantity
            ];
            $itemRows[] = [
                'product_id' => $productId,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'product_snapshot' => [
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'description' => $product->description,
                ],
            ];
        }
        $reservation = $this->inventory->reserveStock($orderId, $idempotencyKey, $stockLines);
        $reservationId = $reservation['reservation_id'];
        try {
            $order = DB::transaction(fn() => $this->orders->create([
                'id' => $orderId,
                'user_id' => $user->id,
                'reservation_id' => $reservationId,
                'status' => OrderStatus::Pending->value,
                'total_amount' => $totalPrice,
            ], $itemRows));
        } catch (Throwable $e) {
            try {
                $this->inventory->releaseReservation($reservationId);
            } catch (Throwable $releaseEx) {
            }
            //throw $e;
            throw new ApiException("Order creation failed due to an internal error. The items held for you were released and you were not charged. Please try again." . $e, 500);
        }
        // Requirement 4: الإعلان عن الطلب بعد نجاح الحفظ فقط. الرد للزبون لا ينتظر الإشعار.
        $this->announce($order, $user);
// Requirement 5: تسجيل الطلب الجديد في سجل الأحداث (Event Log) بغض النظر عن نجاح الإشعار.

     $this->logger->info('order.placed', [
            'order_id' => $order->id,
            'user_id' => $user->id,
            'reservation_id' => $reservationId,
            'total_amount' => $totalPrice,
        ]);



        return $order;
    }



    // public function placeOrder(User $user, PlaceOrderDTO $dto): Order
    // {
    //     $products = $this->products->findActiveByIds(array_keys($dto->orderItems))->keyBy('id');
    //     $unavailable = array_values(array_diff(array_keys($dto->orderItems), array_keys($products->toArray())));
    //     if ($unavailable !== []) {
    //         throw new ProductNotAvailableException($unavailable);
    //     }
    //     $reservationId = (string) Str::uuid();
    //     $stockLines = [];
    //     $itemRows = [];
    //     $totalCents = 0;
    //     foreach ($data->lines as $productId => $quantity) {
    //         $product = $products[$productId];
    //         $lineCents = $product->priceCents * $quantity;
    //         $totalCents += $lineCents;

    //         $stockLines[] = new StockLine($productId, $quantity);
    //         $itemRows[] = [
    //             'product_id' => $productId,
    //             'sku' => $product->sku,
    //             'product_name' => $product->name,
    //             'unit_price' => Money::format($product->priceCents),
    //             'quantity' => $quantity,
    //             'line_total' => Money::format($lineCents),
    //         ];
    //     }

    //     // Step 1 — hold the stock (gRPC ReserveQuantity).
    //     $this->reserveStock($reservationId, $stockLines);

    //     // Step 2 — persist inside a DB transaction; on ANY failure run the compensating transaction.
    //     try {
    //         $order = DB::transaction(fn() => $this->orders->create([
    //             'user_id' => $user->id,
    //             'reservation_id' => $reservationId,
    //             'status' => OrderStatus::Pending->value,
    //             'total_amount' => Money::format($totalCents),
    //         ], $itemRows));
    //     } catch (Throwable $e) {
    //         $this->logger->error('order.persist_failed', [
    //             'reservation_id' => $reservationId,
    //             'user_id' => $user->id,
    //             'error' => $e->getMessage(),
    //         ]);

    //         $this->releaseQuietly($reservationId, 'order_persist_failed');

    //         throw new OrderCreationFailedException($e);
    //     }

    //     // Step 3 & 4 — post-commit work must never undo or fail a persisted order.
    //     $this->confirmReservation($order);
    //     $this->announce($order, $user);

    //     return $order;
    // }

    public function list(int $perPage, ?string $userId = null, ?OrderStatus $status = null): LengthAwarePaginator
    {
        return $this->orders->paginate($perPage, $userId, $status);
    }

    public function get(User $actor, int $orderNumber): Order
    {
        $order = $this->orders->findByOrderNumber($orderNumber) ?? throw new NotFoundException('Order not found', $orderNumber);
        if (!$actor->isAdmin() && $order->user_id !== $actor->id) {
            throw new ForbiddenException('You can only view your own orders.');
        }
        return $order;
    }

    public function updateStatus(UpdateOrderStatusDTO $dto): Order
    {
        $target = $dto->status;
        $order = $this->orders->findByOrderNumber($dto->orderNumber)
            ?? throw new NotFoundException("Order with provided ID not found.");
        if (!$order->status->canTransitionTo($target)) {
            throw new InvalidStatusTransitionException($order->status, $target);
        }
        if ($target === OrderStatus::Cancelled) {
            $this->inventory->releaseReservation($order->reservation_id);
        }
        if ($target === OrderStatus::Confirmed) {
            $this->inventory->confirmReservation($order->reservation_id);
        }
        $updated = $this->orders->updateStatus($order, $target);

        // إشعار داخل التطبيق يُنفَّذ في العامل (لا ينتظره الأدمن). فشل الطابور لا يُلغي تغيير الحالة.
        try {
            SendOrderStatusNotificationJob::dispatch([
                'user_id' => (string) $updated->user_id,
                'order_id' => (string) $updated->id,
                'order_number' => (string) $updated->order_number,
                'status' => $updated->status->value,
            ]);
        } catch (Throwable $e) {
            $this->logger->warning('order.status_notification_failed', ['order_id' => $updated->id, 'error' => $e->getMessage()]);
        }

        // بث فوري لصاحب الطلب. فشل البث لا يُلغي تغيير الحالة لأن الحفظ تم فعلاً.
        try {
            $this->events->dispatch(OrderStatusChangedBroadcast::fromOrder($updated));
        } catch (Throwable $e) {
            $this->logger->warning('order.status_broadcast_failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        return $updated;
    }

    // /** @param list<StockLine> $lines */
    // // private function reserveStock(string $reservationId, array $lines): void
    // // {
    // //     try {
    // //         $this->inventory->reserveStock($reservationId, $lines);
    // //     } catch (InventoryTimeoutException $e) {
    // //         // A timeout is ambiguous: the server may have reserved right after our deadline.
    // //         // Best-effort idempotent release; the inventory TTL job is the final safety net.
    // //         $this->releaseQuietly($reservationId, 'reserve_timeout');

    // //         throw $e; // -> 504 problem document, user is told to retry
    // //     }
    // // }

    // public function confirmReservation(int $orderNumber): void
    // {
    //     try {
    //         $this->inventory->confirm($order->reservation_id);
    //     } catch (Throwable $e) {
    //         try {
    //             ConfirmInventoryReservationJob::dispatch($order->reservation_id);
    //         } catch (Throwable $queueError) {
    //             $this->logger->critical('inventory.confirm.not_scheduled', [
    //                 'order_id' => $order->id,
    //                 'reservation_id' => $order->reservation_id,
    //                 'error' => $queueError->getMessage(),
    //             ]);
    //         }
    //     }
    // }

    /**
     * يعلن عن الطلب الجديد: حدث داخلي (ينتهي في RabbitMQ) + بث فوري للأدمن.
     * فشل الإعلان لا يُلغي الطلب، لأن الطلب محفوظ فعلاً. يتأخر الإشعار فقط.
     */
    private function announce(Order $order, User $user): void
    {
        try {
            $payload = OrderPlacedPayload::from($order, $user);
            $this->events->dispatch(new OrderPlacedEvent($payload));
            $this->events->dispatch(new OrderPlacedBroadcast($payload));
        } catch (Throwable $e) {
            // مثال: RabbitMQ متوقف. الطلب محفوظ، والإشعار سيتأخر.
            $this->logger->error('order.placed_event_failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    /** Compensating transaction that must never mask the original failure. */
    // private function releaseQuietly(string $reservationId, string $reason): void
    // {
    //     try {
    //         $this->inventory->release($reservationId, $reason);
    //     } catch (Throwable $e) {
    //         $this->logger->critical('inventory.release.failed', [
    //             'reservation_id' => $reservationId,
    //             'reason' => $reason,
    //             'error' => $e->getMessage(),
    //             'note' => 'The inventory TTL job will release this PENDING reservation automatically.',
    //         ]);
    //     }
    // }
}
