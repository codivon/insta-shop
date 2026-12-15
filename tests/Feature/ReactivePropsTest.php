<?php

namespace Tests\Feature;

use App\Livewire\Customer\CategoriesGrid;
use App\Livewire\Customer\CategoryShowFeed;
use App\Livewire\Customer\CategoryShowShowcases;
use App\Livewire\Customer\HomeFeed;
use App\Livewire\Seller\WalletActivity;
use Livewire\Attributes\Reactive;
use Livewire\Component;
use Livewire\Features\SupportReactiveProps\SupportReactiveProps;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Regression: the «Cannot assign null to property App\Livewire\...» 500-class.
 *
 * v0.45.0 widened the 5 reported components' reactive props to ?string — but
 * that only patched the REPORTED instances. The root cause lives in
 * SupportReactiveProps::getPassedInProp(): a missing parent param resolves to
 * null (`$params[$name] ?? null`) and assigning null to a non-nullable typed
 * prop throws TypeError → HTTP 500 (reported from the seller wallet
 * «واریز به کیف پول» / «درخواست برداشت» modal re-hydration).
 *
 * The root fix: getPassedInProp() reflects the target property's declared
 * type and coerces a null incoming value to the zero-value of a NON-NULLABLE
 * builtin type ('' / 0 / 0.0 / false) — nullable types are NEVER touched.
 */
class ReactivePropsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SupportReactiveProps::$pendingChildParams = [];
        SupportReactiveProps::$declaredTypeCache = [];
    }

    /* ───────────── v0.45.0 fix is present on all reported components ───────────── */

    public function test_reactive_props_of_the_five_reported_components_accept_null(): void
    {
        // WalletActivity — the originally reported 500 (modal-driven re-hydration)
        foreach (['txFrom', 'txTo', 'chartMode'] as $name) {
            $type = (new ReflectionProperty(WalletActivity::class, $name))->getType();

            $this->assertNotNull($type, "WalletActivity::\${$name} must keep a declared type");
            $this->assertTrue($type->allowsNull(), "WalletActivity::\${$name} must stay nullable (?string)");
        }

        // the four customer islands that took the same pattern
        foreach ([HomeFeed::class, CategoriesGrid::class, CategoryShowFeed::class, CategoryShowShowcases::class] as $class) {
            $type = (new ReflectionProperty($class, 'search'))->getType();

            $this->assertTrue(
                $type->allowsNull(),
                $class.'::$search must stay nullable (?string) — the v0.45.0 fix',
            );
        }
    }

    /* ───────────── the root fix: null → zero-value of the declared builtin ───────────── */

    public function test_null_reactive_prop_is_coerced_to_zero_value_for_non_nullable_builtin_types(): void
    {
        $component = new class extends Component
        {
            #[Reactive]
            public string $txFrom = '';

            #[Reactive]
            public int $perPage = 10;

            #[Reactive]
            public bool $hasMore = true;

            #[Reactive]
            public ?string $chartMode = 'daily';
        };

        // what SupportReactiveProps stores on «mount.stub» — a parent that
        // passed NO value (or an explicit null) for every reactive prop
        SupportReactiveProps::$pendingChildParams['fixture-id'] = [
            'txFrom' => null,
            'perPage' => null,
            'hasMore' => null,
            'chartMode' => null,
        ];

        $txFrom = SupportReactiveProps::getPassedInProp('fixture-id', 'txFrom', $component);
        $perPage = SupportReactiveProps::getPassedInProp('fixture-id', 'perPage', $component);
        $hasMore = SupportReactiveProps::getPassedInProp('fixture-id', 'hasMore', $component);
        $chartMode = SupportReactiveProps::getPassedInProp('fixture-id', 'chartMode', $component);

        $this->assertSame('', $txFrom, 'null → "" for a non-nullable string prop');
        $this->assertSame(0, $perPage, 'null → 0 for a non-nullable int prop');
        $this->assertFalse($hasMore, 'null → false for a non-nullable bool prop');
        $this->assertNull($chartMode, 'nullable props are NEVER coerced — null stays null');

        /*
         * THE reported 500: assigning the hydrated value must not throw
         * "Cannot assign null to property ..." (before the fix, `$txFrom`
         * would be null here and this very line would fatal with TypeError).
         */
        $component->txFrom = $txFrom;
        $component->perPage = $perPage;
        $component->hasMore = $hasMore;
        $component->chartMode = $chartMode;

        $this->assertSame('', $component->txFrom);
        $this->assertSame(0, $component->perPage);
        $this->assertFalse($component->hasMore);
        $this->assertNull($component->chartMode);
    }

    public function test_null_prop_into_a_real_wallet_activity_instance_stays_null_and_assigns_cleanly(): void
    {
        $component = new WalletActivity;

        SupportReactiveProps::$pendingChildParams['wallet-activity'] = ['txFrom' => null];

        $value = SupportReactiveProps::getPassedInProp('wallet-activity', 'txFrom', $component);

        $this->assertNull($value, '?string props keep receiving null — behavior unchanged');

        // the assignment the modal re-hydration performs — no TypeError
        $component->txFrom = $value;

        $this->assertNull($component->txFrom);
    }

    public function test_non_null_values_pass_through_untouched(): void
    {
        $component = new class extends Component
        {
            #[Reactive]
            public string $statusFilter = 'all';
        };

        SupportReactiveProps::$pendingChildParams['passthrough'] = ['statusFilter' => 'paid'];

        $this->assertSame(
            'paid',
            SupportReactiveProps::getPassedInProp('passthrough', 'statusFilter', $component),
            'real values must flow through exactly as the parent passed them',
        );
    }

    public function test_missing_component_context_keeps_legacy_behavior(): void
    {
        // the old 2-arg call (Livewire internals / third parties) still works
        SupportReactiveProps::$pendingChildParams['legacy'] = ['filter' => null];

        $this->assertNull(
            SupportReactiveProps::getPassedInProp('legacy', 'filter'),
            'without a component to reflect, null passes through as before',
        );
    }
}
