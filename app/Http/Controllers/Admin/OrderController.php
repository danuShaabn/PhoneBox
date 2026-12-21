<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $status = OrderStatus::tryFrom($request->string('status')->toString());

        return Inertia::render('Admin/Orders/Index', [
            'orders' => Order::withCount('items')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'status' => $status?->value,
            'statuses' => OrderStatus::options(),
        ]);
    }

    public function show(Order $order): Response
    {
        return Inertia::render('Admin/Orders/Show', [
            // din utilizator trimitem doar ce se afișează (nu parola, rolul sau alte câmpuri)
            'order' => $order->load('items.product', 'user:id,name,email'),
            // butoanele afișate: doar statusurile permise din statusul curent
            'nextStatuses' => array_map(
                fn (OrderStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                $order->status->nextStatuses(),
            ),
        ]);
    }

    public function update(Request $request, Order $order, Mailer $mailer): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ]);

        $status = OrderStatus::from($data['status']);

        if (! $order->status->canBecome($status)) {
            return back()->with('error', __('Comanda nu poate trece din „:from” în „:to”.', [
                'from' => $order->status->label(),
                'to' => $status->label(),
            ]));
        }

        DB::transaction(function () use ($order, $status) {
            // la anulare, produsele se întorc în stoc
            if ($status === OrderStatus::Cancelled) {
                foreach ($order->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status]);
        });

        // clientul află pe email că s-a schimbat statusul (dacă vrea notificări)
        $user = $order->user;

        if ($user?->notify_orders) {
            $mailer->sendTo($user, 'Comanda #:id: :status', ['id' => $order->id, 'status' => fn () => $status->label()], 'order-status', [
                'order' => $order,
            ]);
        }

        return back()->with('success', __('Statusul comenzii: :status', ['status' => $status->label()]));
    }
}
