<?php

declare(strict_types=1);

namespace Fixture\Deps\Spaces\Accounts
{
    use Icphp\Core\Attribute\SpaceManifest;

    #[SpaceManifest('accounts')]
    final class AccountsSpace
    {
    }

    final class Account
    {
    }
}

namespace Fixture\Deps\Spaces\OrderHistory
{
    use Icphp\Core\Attribute\DependsOn;
    use Icphp\Core\Attribute\SpaceManifest;

    #[SpaceManifest('order-history'), DependsOn('accounts')]
    final class OrderHistorySpace
    {
    }

    final class Order
    {
        public function __construct(public \Fixture\Deps\Spaces\Accounts\Account $account)
        {
        }
    }
}

namespace Fixture\Deps\Spaces\Billing
{
    use Fixture\Deps\Spaces\Accounts\Account;
    use Fixture\Deps\Spaces\OrderHistory\Order;
    use Icphp\Core\Attribute\DependsOn;
    use Icphp\Core\Attribute\SpaceManifest;

    #[SpaceManifest('billing')]
    #[DependsOn('accounts')]
    final class BillingSpace
    {
    }

    final class Invoice
    {
        public function __construct(public Account $account, public Order $order, public Payment $payment)
        {
        }
    }

    final class Payment
    {
    }
}

namespace Fixture\Deps\Spaces\Reports
{
    final class Report
    {
        public function __construct(public \Fixture\Deps\Spaces\Billing\Invoice $invoice)
        {
        }
    }
}

namespace Vendor\Spaces\Other
{
    final class Thing
    {
        public function __construct(public \Fixture\Deps\Spaces\Billing\Invoice $invoice)
        {
        }
    }
}
