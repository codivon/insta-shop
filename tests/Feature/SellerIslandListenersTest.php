<?php

namespace Tests\Feature;

use App\Livewire\Seller\Notifications\NotificationsList;
use App\Livewire\Seller\ShippingList;
use App\Livewire\Seller\SubscriptionPanel;
use App\Livewire\Seller\Support\TicketsList;
use Livewire\Attributes\On;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

/**
 * v0.72.0 — «در اپ فروشنده، وقتی تیکت ثبت می‌شود به‌طور لحظه‌ای نمایش داده
 * نمی‌شود و حتماً باید رفرش شود».
 *
 * ROOT CAUSE (silent, whole FAMILY): the seller islands' lazy children
 * carried #[On('ip-tickets-changed')] / #[On('ip-shipping-changed')] /
 * #[On('ip-notifs-changed')] / #[On('ip-sub-changed')] listeners WITHOUT the
 * `use Livewire\Attributes\On;` import. PHP resolves an unimported attribute
 * against the CURRENT namespace at reflection time — the method's attribute
 * was named `App\Livewire\Seller\Support\On` (a class that does not exist)
 * — so Livewire's attribute collector never matched `Livewire\Attributes\On`
 * and the parent's `dispatch('ip-tickets-changed')` landed NOWHERE: the list
 * only showed the new ticket after a full page refresh. The customer panels'
 * twins import the attribute correctly — which is why only the seller app
 * reported it.
 *
 * These two tests lock BOTH doors: (1) a whole-tree sweep — any `#[On]`
 * usages that resolve to anything but the real attribute are a failure, so
 * a future copy-paste of this bug cannot ship again; (2) the four repaired
 * listeners really carry the attribute and its event name.
 */
class SellerIslandListenersTest extends TestCase
{
    public function test_every_on_listener_resolves_to_the_real_livewire_attribute(): void
    {
        $violations = [];

        foreach ($this->livewireClasses() as $class) {
            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes() as $attribute) {
                    $name = $attribute->getName();

                    // A real #[On] import resolves to Livewire\Attributes\On;
                    // an UNIMPORTED one resolves namespace-locally (e.g.
                    // App\Livewire\Seller\Support\On) — Livewire never sees it.
                    if (str_ends_with($name, '\\On') && $name !== On::class) {
                        $violations[] = $class.'::'.$method->getName().' resolves to '.$name;
                    }
                }
            }

            // #[On] is also targetable at the class level.
            foreach ($reflection->getAttributes() as $attribute) {
                $name = $attribute->getName();

                if (str_ends_with($name, '\\On') && $name !== On::class) {
                    $violations[] = $class.' (class) resolves to '.$name;
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            'Dead #[On] listeners — add "use Livewire\Attributes\On;": '.implode(' | ', $violations),
        );
    }

    public function test_the_four_seller_island_children_listen_for_their_parent_events(): void
    {
        foreach ([
            [TicketsList::class, 'refreshList', 'ip-tickets-changed'],
            [ShippingList::class, 'refreshList', 'ip-shipping-changed'],
            [NotificationsList::class, 'refreshList', 'ip-notifs-changed'],
            [SubscriptionPanel::class, 'refreshPanel', 'ip-sub-changed'],
        ] as [$class, $method, $event]) {
            $attributes = (new ReflectionMethod($class, $method))->getAttributes(On::class);

            $this->assertCount(
                1,
                $attributes,
                "{$class}::{$method} must carry a real Livewire #[On] attribute",
            );

            $this->assertSame($event, $attributes[0]->newInstance()->event);
        }
    }

    /** App\Livewire class names mapped PSR-4 from the component tree. */
    private function livewireClasses(): array
    {
        $base = realpath(__DIR__.'/../../app/Livewire');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base));
        $classes = [];

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($base) + 1));
            $classes[] = 'App\\Livewire\\'.$relative;
        }

        return $classes;
    }
}
